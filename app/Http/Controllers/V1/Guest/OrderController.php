<?php

namespace App\Http\Controllers\V1\Guest;

use App\Http\Controllers\Controller;
use App\Models\InviteCode;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Services\AuthService;
use App\Services\CouponService;
use App\Services\GuestOrderService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\PlanService;
use App\Utils\CacheKey;
use App\Utils\Dict;
use App\Utils\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ReCaptcha\ReCaptcha;

class OrderController extends Controller
{
    private const PERIODS = [
        'month_price',
        'quarter_price',
        'half_year_price',
        'year_price',
        'two_year_price',
        'three_year_price',
        'onetime_price'
    ];

    public function save(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 64) {
            abort(500, __('Please enter a valid email'));
        }
        $planId = (int) $request->input('plan_id');
        $period = (string) $request->input('period');
        if (!in_array($period, self::PERIODS, true)) {
            abort(500, __('This payment period cannot be purchased, please choose another period'));
        }
        $plan = Plan::find($planId);
        if (!$plan || !$plan->show) {
            abort(500, __('Subscription plan does not exist'));
        }
        if ($plan->{$period} === null || (int) $plan->{$period} <= 0) {
            abort(500, __('This payment period cannot be purchased, please choose another period'));
        }
        $planService = new PlanService($planId);
        if (!$planService->haveCapacity()) {
            abort(500, __('Current product is sold out'));
        }
        $this->validateRegistration($request, $email);

        $guestService = new GuestOrderService();
        $user = User::where('email', $email)->first();
        if ($user) {
            // 同一邮箱有未支付的游客订单时，先取消旧订单并清理待激活账号。
            $pendingTradeNo = $guestService->findTradeNoByEmail($email);
            $pending = $pendingTradeNo ? Order::where('trade_no', $pendingTradeNo)->first() : null;
            if ($pending && (int) $pending->status === 0) {
                if (!(new OrderService($pending))->cancel()) {
                    abort(500, __('Failed to create order'));
                }
                $user = User::where('email', $email)->first();
            }
            if ($user) {
                abort(500, __('This email is already registered, please log in to purchase'));
            }
        }

        $plainPassword = Str::random(12);
        $guestToken = Str::random(48);
        $inviteCode = $this->resolveInviteCode($request);

        DB::beginTransaction();
        try {
            $user = new User();
            $user->email = $email;
            $user->password = password_hash($plainPassword, PASSWORD_DEFAULT);
            $user->uuid = Helper::guid(true);
            $user->token = Helper::guid();
            $user->reg_ip = $request->ip();
            $user->last_login_ip = $request->ip();
            if ($inviteCode) {
                $user->invite_user_id = $inviteCode->user_id ?: null;
            }
            if (!$user->save()) {
                throw new \Exception('save user failed');
            }

            $order = new Order();
            $order->user_id = $user->id;
            $order->plan_id = $plan->id;
            $order->period = $period;
            $order->trade_no = Helper::generateOrderNo();
            $order->total_amount = (int) $plan->{$period};
            $order->type = 1;
            $orderService = new OrderService($order);
            if ($request->input('coupon_code')) {
                $couponService = new CouponService($request->input('coupon_code'));
                if (!$couponService->use($order)) {
                    abort(500, __('Coupon failed'));
                }
                $order->coupon_id = $couponService->getId();
                $orderService->setVipDiscount($user);
            }
            $orderService->setInvite($user);
            if (!$order->save()) {
                throw new \Exception('save order failed');
            }

            if ($inviteCode && !(int) config('v2board.invite_never_expire', 0)) {
                $inviteCode->status = 1;
                $inviteCode->save();
            }
            DB::commit();
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            DB::rollBack();
            abort($e->getStatusCode(), $e->getMessage());
        } catch (\Throwable $e) {
            DB::rollBack();
            abort(500, __('Failed to create order'));
        }

        $guestService->put($order->trade_no, [
            'email' => $email,
            'password' => $plainPassword,
            'token_hash' => hash('sha256', $guestToken),
            'user_id' => $user->id,
            'plan_id' => $plan->id,
        ]);
        $this->recordRegisterLimit($request);

        return response([
            'data' => [
                'trade_no' => $order->trade_no,
                'guest_token' => $guestToken,
                'email' => $email,
            ]
        ]);
    }

    public function getPaymentMethod()
    {
        $methods = Payment::select([
            'id',
            'name',
            'payment',
            'icon',
            'handling_fee_fixed',
            'handling_fee_percent'
        ])
            ->where('enable', 1)
            ->orderBy('sort', 'ASC')
            ->get();

        return response([
            'data' => $methods
        ]);
    }

    public function detail(Request $request)
    {
        [$order] = $this->resolveOrder($request);
        $order->makeHidden([
            'id',
            'user_id',
            'callback_no',
            'payment_id',
            'coupon_id',
            'commission_status',
            'commission_balance',
            'actual_commission_balance',
            'balance_amount',
            'surplus_order_ids',
            'surplus_amount',
            'refund_amount'
        ]);
        $order['plan'] = Plan::find($order->plan_id);
        return response([
            'data' => $order
        ]);
    }

    public function check(Request $request)
    {
        [$order] = $this->resolveOrder($request);
        return response([
            'data' => $order->status
        ]);
    }

    public function checkout(Request $request)
    {
        [$order] = $this->resolveOrder($request);
        if ((int) $order->status !== 0) {
            abort(500, __('Order does not exist or has been paid'));
        }

        if ((int) $order->total_amount <= 0) {
            $orderService = new OrderService($order);
            if (!$orderService->paid($order->trade_no)) abort(500, '');
            return response([
                'type' => -1,
                'data' => true
            ]);
        }

        $payment = Payment::find($request->input('method'));
        if (!$payment || $payment->enable !== 1) {
            abort(500, __('Payment method is not available'));
        }
        $paymentService = new PaymentService($payment->payment, $payment->id);
        $order->handling_amount = NULL;
        if ($payment->handling_fee_fixed || $payment->handling_fee_percent) {
            $order->handling_amount = round(($order->total_amount * ($payment->handling_fee_percent / 100)) + $payment->handling_fee_fixed);
        }
        $order->payment_id = $payment->id;
        if (!$order->save()) {
            abort(500, __('Request failed, please try again later'));
        }
        $result = $paymentService->pay([
            'trade_no' => $order->trade_no,
            'total_amount' => isset($order->handling_amount) ? ($order->total_amount + $order->handling_amount) : $order->total_amount,
            'user_id' => $order->user_id,
            'stripe_token' => $request->input('stripe_token'),
            'return_url' => url('/#/pay/' . $order->trade_no),
        ]);
        return response([
            'type' => $result['type'],
            'data' => $result['data']
        ]);
    }

    public function result(Request $request)
    {
        [$order, $guest] = $this->resolveOrder($request);
        $status = (int) $order->status;
        if ($status !== 3) {
            return response([
                'data' => [
                    'status' => $status
                ]
            ]);
        }

        $user = User::find($order->user_id);
        if (!$user) {
            abort(500, __('The user does not exist'));
        }
        if (isset($guest['user_id']) && (int) $guest['user_id'] !== (int) $order->user_id) {
            abort(500, __('Order does not exist or the payment credential has expired'));
        }
        $guestService = new GuestOrderService();
        $password = $guest ? $guestService->password($guest) : null;
        if ($guest && $password && empty($guest['notified_at'])) {
            $guestService->sendRegisterMail($order, $guest);
        }
        $authService = new AuthService($user);
        $auth = $authService->generateAuthData($request, false);
        return response([
            'data' => [
                'status' => 3,
                'email' => $user->email,
                'password' => $password,
                'token' => $auth['token'] ?? '',
                'scope' => $auth['scope'] ?? 'user',
                'auth_data' => $auth['auth_data'] ?? '',
            ]
        ]);
    }

    public function stripeKey(Request $request)
    {
        $payment = Payment::where('id', $request->input('id'))
            ->where('payment', 'StripeCredit')
            ->first();
        if (!$payment) abort(500, 'payment is not found');
        return response([
            'data' => $payment->config['stripe_pk_live']
        ]);
    }

    /**
     * @return array{0: Order, 1: array}
     */
    private function resolveOrder(Request $request): array
    {
        $tradeNo = (string) $request->input('trade_no');
        $token = (string) $request->input('guest_token');
        $guestService = new GuestOrderService();
        $guest = $guestService->verify($tradeNo, $token);
        if (!$guest) {
            abort(500, __('Order does not exist or the payment credential has expired'));
        }
        $order = Order::where('trade_no', $tradeNo)->first();
        if (!$order) {
            abort(500, __('Order does not exist'));
        }
        return [$order, $guest];
    }

    private function validateRegistration(Request $request, string $email): void
    {
        if ((int) config('v2board.stop_register', 0)) {
            abort(500, __('Registration has closed'));
        }
        if ((int) config('v2board.email_whitelist_enable', 0)) {
            if (!Helper::emailSuffixVerify($email, config('v2board.email_whitelist_suffix', Dict::EMAIL_WHITELIST_SUFFIX_DEFAULT))) {
                abort(500, __('Email suffix is not in the Whitelist'));
            }
        }
        if ((int) config('v2board.email_gmail_limit_enable', 0)) {
            $prefix = explode('@', $email)[0];
            if (strpos($prefix, '.') !== false || strpos($prefix, '+') !== false) {
                abort(500, __('Gmail alias is not supported'));
            }
        }
        if ((int) config('v2board.invite_force', 0) && !$request->input('invite_code')) {
            abort(500, __('You must use the invitation code to register'));
        }
        if ((int) config('v2board.register_limit_by_ip_enable', 0)) {
            $count = (int) Cache::get(CacheKey::get('REGISTER_IP_RATE_LIMIT', $request->ip()), 0);
            if ($count >= (int) config('v2board.register_limit_count', 3)) {
                abort(500, __('Register frequently, please try again after :minute minute', [
                    'minute' => config('v2board.register_limit_expire', 60)
                ]));
            }
        }
        if ((int) config('v2board.recaptcha_enable', 0)) {
            $recaptcha = new ReCaptcha(config('v2board.recaptcha_key'));
            if (!$recaptcha->verify($request->input('recaptcha_data'))->isSuccess()) {
                abort(500, __('Invalid code is incorrect'));
            }
        }
    }

    private function resolveInviteCode(Request $request): ?InviteCode
    {
        $code = trim((string) $request->input('invite_code'));
        if ($code === '') {
            return null;
        }
        $inviteCode = InviteCode::where('code', $code)
            ->where('status', 0)
            ->first();
        if (!$inviteCode) {
            if ((int) config('v2board.invite_force', 0)) {
                abort(500, __('Invalid invitation code'));
            }
            return null;
        }
        return $inviteCode;
    }

    private function recordRegisterLimit(Request $request): void
    {
        if (!(int) config('v2board.register_limit_by_ip_enable', 0)) {
            return;
        }
        $key = CacheKey::get('REGISTER_IP_RATE_LIMIT', $request->ip());
        $count = (int) Cache::get($key, 0);
        Cache::put($key, $count + 1, (int) config('v2board.register_limit_expire', 60) * 60);
    }
}

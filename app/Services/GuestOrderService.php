<?php

namespace App\Services;

use App\Jobs\SendEmailJob;
use App\Models\Order;
use App\Models\Plan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * 游客下单的短期注册信息。
 *
 * 不新增数据库字段：订单号 -> 邮箱、加密密码、游客令牌 hash。
 * 订单 2 小时未支付会自动取消，30 天 TTL 足够覆盖支付、展示密码和清理。
 */
class GuestOrderService
{
    private const TTL = 2592000; // 30 天
    private const PREFIX = 'GUEST_ORDER_';
    private const EMAIL_PREFIX = 'GUEST_ORDER_EMAIL_';

    public function put(string $tradeNo, array $data): void
    {
        $payload = array_merge([
            'created_at' => time(),
            'notified_at' => null,
        ], $data);
        $payload['password'] = Crypt::encryptString((string) $payload['password']);
        Cache::put(self::PREFIX . $tradeNo, $payload, self::TTL);
        if (!empty($payload['email'])) {
            Cache::put(self::EMAIL_PREFIX . $this->emailKey($payload['email']), $tradeNo, self::TTL);
        }
    }

    public function get(string $tradeNo): ?array
    {
        $data = Cache::get(self::PREFIX . $tradeNo);
        return is_array($data) ? $data : null;
    }

    public function password(array $data): ?string
    {
        if (empty($data['password'])) {
            return null;
        }
        try {
            return Crypt::decryptString($data['password']);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function verify(string $tradeNo, string $token): ?array
    {
        if ($tradeNo === '' || $token === '') {
            return null;
        }
        $data = $this->get($tradeNo);
        if (!$data || empty($data['token_hash'])) {
            return null;
        }
        if (!hash_equals((string) $data['token_hash'], hash('sha256', $token))) {
            return null;
        }
        return $data;
    }

    public function markNotified(string $tradeNo): void
    {
        $data = $this->get($tradeNo);
        if (!$data) {
            return;
        }
        $data['notified_at'] = time();
        Cache::put(self::PREFIX . $tradeNo, $data, self::TTL);
    }

    public function forget(string $tradeNo, ?string $email = null): void
    {
        $data = $this->get($tradeNo);
        if ($email === null && $data && !empty($data['email'])) {
            $email = (string) $data['email'];
        }
        Cache::forget(self::PREFIX . $tradeNo);
        if ($email) {
            Cache::forget(self::EMAIL_PREFIX . $this->emailKey($email));
        }
    }

    public function findTradeNoByEmail(string $email): ?string
    {
        $tradeNo = Cache::get(self::EMAIL_PREFIX . $this->emailKey($email));
        return is_string($tradeNo) && $tradeNo !== '' ? $tradeNo : null;
    }

    /**
     * 发送游客注册成功邮件（幂等）。
     */
    public function sendRegisterMail(Order $order, array $data, ?string $planName = null): bool
    {
        if (!empty($data['notified_at'])) {
            return false;
        }
        $tradeNo = (string) $order->trade_no;
        $password = $this->password($data);
        if (!$password) {
            return false;
        }
        if ($planName === null) {
            $plan = Plan::find($order->plan_id);
            $planName = $plan ? $plan->name : '';
        }
        $appName = config('v2board.app_name', 'V2Board');
        try {
            SendEmailJob::dispatch([
                'email' => (string) ($data['email'] ?? ''),
                'subject' => $appName . ' - ' . __('账号开通成功'),
                'template_name' => 'guestRegister',
                'template_value' => [
                    'name' => $appName,
                    'email' => (string) ($data['email'] ?? ''),
                    'password' => $password,
                    'plan' => (string) $planName,
                    'url' => config('v2board.app_url', url('/')),
                ]
            ]);
        } catch (\Throwable $e) {
            return false;
        }
        $this->markNotified($tradeNo);
        return true;
    }

    private function emailKey(string $email): string
    {
        return md5(strtolower(trim($email)));
    }
}

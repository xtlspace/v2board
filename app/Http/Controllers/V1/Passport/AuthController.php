<?php

namespace App\Http\Controllers\V1\Passport;

use App\Http\Controllers\Controller;
use App\Http\Requests\Passport\AuthForget;
use App\Http\Requests\Passport\AuthLogin;
use App\Http\Requests\Passport\AuthRegister;
use App\Jobs\SendEmailJob;
use App\Models\InviteCode;
use App\Models\Plan;
use App\Models\User;
use App\Services\AuthService;
use App\Utils\CacheKey;
use App\Utils\Dict;
use App\Utils\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use ReCaptcha\ReCaptcha;

class AuthController extends Controller
{
    public function register(AuthRegister $request)
    {
        if ((int)config('v2board.register_limit_by_ip_enable', 0)) {
            $registerCountByIP = Cache::get(CacheKey::get('REGISTER_IP_RATE_LIMIT', $request->ip())) ?? 0;
            if ((int)$registerCountByIP >= (int)config('v2board.register_limit_count', 3)) {
                abort(500, __('Register frequently, please try again after :minute minute', [
                    'minute' => config('v2board.register_limit_expire', 60)
                ]));
            }
        }
        if ((int)config('v2board.recaptcha_enable', 0)) {
            $recaptcha = new ReCaptcha(config('v2board.recaptcha_key'));
            $recaptchaResp = $recaptcha->verify($request->input('recaptcha_data'));
            if (!$recaptchaResp->isSuccess()) {
                abort(500, __('Invalid code is incorrect'));
            }
        }
        if ((int)config('v2board.email_whitelist_enable', 0)) {
            if (!Helper::emailSuffixVerify(
                $request->input('email'),
                config('v2board.email_whitelist_suffix', Dict::EMAIL_WHITELIST_SUFFIX_DEFAULT))
            ) {
                abort(500, __('Email suffix is not in the Whitelist'));
            }
        }
        if ((int)config('v2board.email_gmail_limit_enable', 0)) {
            $prefix = explode('@', $request->input('email'))[0];
            if (strpos($prefix, '.') !== false || strpos($prefix, '+') !== false) {
                abort(500, __('Gmail alias is not supported'));
            }
        }
        if ((int)config('v2board.stop_register', 0)) {
            abort(500, __('Registration has closed'));
        }
        if ((int)config('v2board.invite_force', 0)) {
            if (empty($request->input('invite_code'))) {
                abort(500, __('You must use the invitation code to register'));
            }
        }
        $email = $request->input('email');
        $cacheKeyEmail = is_string($email) ? strtolower(trim($email)) : '';
        if ((int)config('v2board.email_verify', 0)) {
            $codeAttemptKey = 'register-code:' . $cacheKeyEmail;
            if (RateLimiter::tooManyAttempts($codeAttemptKey, 5)) {
                abort(429, __('Too many requests, please try again later.'));
            }
            $inputCode = $request->input('email_code');
            if (!is_string($inputCode) || !preg_match('/^\d{6}$/', $inputCode)) {
                RateLimiter::hit($codeAttemptKey, 300);
                abort(500, __('Incorrect email verification code'));
            }
            $cachedCode = Cache::get(CacheKey::get('EMAIL_VERIFY_CODE', 'register_' . $cacheKeyEmail));
            if ($cachedCode === null || $cachedCode === '' || !hash_equals((string)$cachedCode, $inputCode)) {
                RateLimiter::hit($codeAttemptKey, 300);
                abort(500, __('Incorrect email verification code'));
            }
            RateLimiter::clear($codeAttemptKey);
        }
        $password = $request->input('password');
        $exist = User::where('email', $email)->first();
        if ($exist) {
            // 不直接返回“邮箱已存在”，降低邮箱枚举风险。
            abort(500, __('Register failed'));
        }
        $user = new User();
        $user->email = $email;
        $user->password = password_hash($password, PASSWORD_DEFAULT);
        $user->uuid = Helper::guid(true);
        $user->token = Helper::guid();
        $user->reg_ip = $request->ip();
        $user->last_login_ip = $request->ip();
        $hasValidInvite = false;
        if ($request->input('invite_code')) {
            $inviteCode = InviteCode::where('code', $request->input('invite_code'))
                ->where('status', 0)
                ->first();
            if (!$inviteCode) {
                if ((int)config('v2board.invite_force', 0)) {
                    abort(500, __('Invalid invitation code'));
                }
            } else {
                $hasValidInvite = true;
                $user->invite_user_id = $inviteCode->user_id ? $inviteCode->user_id : null;
                if (!(int)config('v2board.invite_never_expire', 0)) {
                    $inviteCode->status = 1;
                    $inviteCode->save();
                }
            }
        }

        // try out
        $tryOutPlanId = 0;
        $tryOutHour = 0;
        if ($hasValidInvite
            && (int)config('v2board.invite_try_out_plan_id', 0)
            && (float)config('v2board.invite_try_out_hour', 0) > 0) {
            $invitePlan = Plan::find(config('v2board.invite_try_out_plan_id'));
            if ($invitePlan) {
                $tryOutPlanId = $invitePlan->id;
                $tryOutPlan = $invitePlan;
                $tryOutHour = config('v2board.invite_try_out_hour', 1);
            }
        }
        if (!$tryOutPlanId && (int)config('v2board.try_out_plan_id', 0)) {
            $plan = Plan::find(config('v2board.try_out_plan_id'));
            if ($plan) {
                $tryOutPlanId = $plan->id;
                $tryOutPlan = $plan;
                $tryOutHour = config('v2board.try_out_hour', 1);
            }
        }
        if ($tryOutPlanId && isset($tryOutPlan)) {
            $user->transfer_enable = $tryOutPlan->transfer_enable * 1073741824;
            $user->device_limit = $tryOutPlan->device_limit;
            $user->plan_id = $tryOutPlan->id;
            $user->group_id = $tryOutPlan->group_id;
            $user->expired_at = time() + ($tryOutHour * 3600);
            $user->speed_limit = $tryOutPlan->speed_limit;
        }

        if (!$user->save()) {
            abort(500, __('Register failed'));
        }
        if ((int)config('v2board.email_verify', 0)) {
            Cache::forget(CacheKey::get('EMAIL_VERIFY_CODE', 'register_' . $cacheKeyEmail));
        }

        $user->last_login_at = time();
        $user->save();

        if ((int)config('v2board.register_limit_by_ip_enable', 0)) {
            Cache::put(
                CacheKey::get('REGISTER_IP_RATE_LIMIT', $request->ip()),
                (int)$registerCountByIP + 1,
                (int)config('v2board.register_limit_expire', 60) * 60
            );
        }

        $authService = new AuthService($user);

        return response()->json([
            'data' => $authService->generateAuthData($request)
        ]);
    }

    public function login(AuthLogin $request)
    {
        $email = $request->input('email');
        $password = $request->input('password');
        $ipLimitKey = 'login-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($ipLimitKey, 30)) {
            abort(429, __('Too many requests, please try again later.'));
        }

        $user = User::where('email', $email)->first();
        // 已存在的账号按 user_id 计数，彻底避免大小写/重音等邮箱变体绕过。
        $limitKey = $user ? 'user_' . $user->id : strtolower(trim((string) $email));

        if ((int)config('v2board.password_limit_enable', 1)) {
            $passwordErrorCount = (int)Cache::get(CacheKey::get('PASSWORD_ERROR_LIMIT', $limitKey), 0);
            if ($passwordErrorCount >= (int)config('v2board.password_limit_count', 5)) {
                abort(500, __('There are too many password errors, please try again after :minute minutes.', [
                    'minute' => config('v2board.password_limit_expire', 60)
                ]));
            }
        }

        if (!$user) {
            RateLimiter::hit($ipLimitKey, 600);
            abort(500, __('Incorrect email or password'));
        }
        if (!Helper::multiPasswordVerify(
            $user->password_algo,
            $user->password_salt,
            $password,
            $user->password)
        ) {
            RateLimiter::hit($ipLimitKey, 600);
            if ((int)config('v2board.password_limit_enable')) {
                Cache::put(
                    CacheKey::get('PASSWORD_ERROR_LIMIT', $limitKey),
                    (int)$passwordErrorCount + 1,
                    60 * (int)config('v2board.password_limit_expire', 60)
                );
            }
            abort(500, __('Incorrect email or password'));
        }

        if ($user->banned) {
            abort(500, __('Your account has been suspended'));
        }

        // 只有管理员主动请求 admin scope 才签发后台 token；用户面板始终是 user scope。
        $scope = $request->input('scope') === 'admin' && (int) $user->is_admin === 1 ? 'admin' : 'user';

        $authService = new AuthService($user);
        return response([
            'data' => $authService->generateAuthData($request, true, $scope)
        ]);
    }

    public function token2Login(Request $request)
    {
        if ($request->input('token')) {
            $redirect = '/#/login?verify=' . $request->input('token') . '&redirect=' . ($request->input('redirect') ? $request->input('redirect') : 'dashboard');
            if (config('v2board.app_url')) {
                $location = config('v2board.app_url') . $redirect;
            } else {
                $location = url($redirect);
            }
            return redirect()->to($location)->send();
        }

        if ($request->input('verify')) {
            $key =  CacheKey::get('TEMP_TOKEN', $request->input('verify'));
            $userId = Cache::get($key);
            if (!$userId) {
                abort(500, __('Token error'));
            }
            $user = User::find($userId);
            if (!$user) {
                abort(500, __('The user does not '));
            }
            if ($user->banned) {
                abort(500, __('Your account has been suspended'));
            }
            Cache::forget($key);
            $authService = new AuthService($user);
            return response([
                'data' => $authService->generateAuthData($request)
            ]);
        }
    }

    public function getQuickLoginUrl(Request $request)
    {
        $authorization = $request->input('auth_data') ?? $request->header('authorization');
        if (!$authorization) abort(403, '未登录或登陆已过期');

        $user = AuthService::decryptAuthData($authorization);
        if (!$user) abort(403, '未登录或登陆已过期');

        $code = Helper::guid();
        $key = CacheKey::get('TEMP_TOKEN', $code);
        Cache::put($key, $user['id'], 60);
        $redirect = '/#/login?verify=' . $code . '&redirect=' . ($request->input('redirect') ? $request->input('redirect') : 'dashboard');
        if (config('v2board.app_url')) {
            $url = config('v2board.app_url') . $redirect;
        } else {
            $url = url($redirect);
        }
        return response([
            'data' => $url
        ]);
    }

    public function forget(AuthForget $request)
    {
        $email     = $request->input('email');
        $inputCode = $request->input('email_code');
        $password  = $request->input('password');

        if (!is_string($email) || !is_string($inputCode) || !is_string($password)) {
            abort(500, __('Incorrect email verification code'));
        }

        $user = User::where('email', $email)->first();
        $cacheKeyEmail = strtolower(trim($email));
        $resetAttemptKey = 'reset-code:' . ($user ? 'user_' . $user->id : $cacheKeyEmail);

        // 与注册验证码一致：同一账号/邮箱 5 次失败后锁定 5 分钟。
        if (RateLimiter::tooManyAttempts($resetAttemptKey, 5)) {
            abort(429, __('Too many requests, please try again later.'));
        }
        if (!preg_match('/^\d{6}$/', $inputCode)) {
            RateLimiter::hit($resetAttemptKey, 300);
            abort(500, __('Incorrect email verification code'));
        }

        // 只接受“找回”用途的验证码，注册验证码不能用于改密
        $codeKey    = $user ? CacheKey::get('EMAIL_VERIFY_CODE', 'recovery_' . $user->id) : null;
        $cachedCode = $codeKey ? Cache::get($codeKey) : null;
        if (!$user || $cachedCode === null || $cachedCode === '' || !hash_equals((string)$cachedCode, $inputCode)) {
            RateLimiter::hit($resetAttemptKey, 300);
            abort(500, __('Incorrect email verification code'));
        }
        RateLimiter::clear($resetAttemptKey);
        Cache::forget($codeKey);
        $user->password      = password_hash($password, PASSWORD_DEFAULT);
        $user->password_algo = null;
        $user->password_salt = null;
        if (!$user->save()) {
            abort(500, __('Reset failed'));
        }
        (new AuthService($user))->removeAllSession();
        return response([
            'data' => true
        ]);
    }
}

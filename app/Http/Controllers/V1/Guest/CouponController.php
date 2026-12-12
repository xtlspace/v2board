<?php

namespace App\Http\Controllers\V1\Guest;

use App\Http\Controllers\Controller;
use App\Services\CouponService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class CouponController extends Controller
{
    public function check(Request $request)
    {
        if (empty($request->input('code'))) {
            abort(500, __('Coupon cannot be empty'));
        }
        $limitKey = 'guest-coupon:' . $request->ip();
        if (RateLimiter::tooManyAttempts($limitKey, 10)) {
            abort(429, __('Too many requests, please try again later.'));
        }
        RateLimiter::hit($limitKey, 60);

        $couponService = new CouponService($request->input('code'));
        $couponService->setPlanId((int) $request->input('plan_id'));
        if ($request->input('period')) {
            $couponService->setPeriod((string) $request->input('period'));
        }
        $couponService->check();
        return response([
            'data' => $couponService->getCoupon()
        ]);
    }
}

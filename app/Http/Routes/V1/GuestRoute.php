<?php
namespace App\Http\Routes\V1;

use Illuminate\Contracts\Routing\Registrar;

class GuestRoute
{
    public function map(Registrar $router)
    {
        $router->group([
            'prefix' => 'guest'
        ], function ($router) {
            // Telegram
            $router->post('/telegram/webhook', 'V1\\Guest\\TelegramController@webhook');
            // Payment
            $router->match(['get', 'post'], '/payment/notify/{method}/{uuid}', 'V1\\Guest\\PaymentController@notify');
            // Comm
            $router->get ('/comm/config', 'V1\\Guest\\CommController@config');
            // Coupon
            $router->post('/coupon/check', 'V1\\Guest\\CouponController@check');
            // Notice
            $router->get ('/notice/purchase', 'V1\\Guest\\NoticeController@purchase');
            $router->get ('/notice/home', 'V1\\Guest\\NoticeController@home');
            // Plan
            $router->get ('/plan/fetch', 'V1\\Guest\\PlanController@fetch');
            // Server
            $router->get ('/server/locations', 'V1\\Guest\\ServerController@locations');
            // Guest order
            $router->post('/order/save', 'V1\\Guest\\OrderController@save');
            $router->get ('/order/getPaymentMethod', 'V1\\Guest\\OrderController@getPaymentMethod');
            $router->get ('/order/detail', 'V1\\Guest\\OrderController@detail');
            $router->get ('/order/check', 'V1\\Guest\\OrderController@check');
            $router->post('/order/checkout', 'V1\\Guest\\OrderController@checkout');
            $router->post('/order/result', 'V1\\Guest\\OrderController@result');
            $router->post('/order/stripeKey', 'V1\\Guest\\OrderController@stripeKey');
        });
    }
}

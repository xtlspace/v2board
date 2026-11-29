<?php

namespace App\Http\Middleware;

use Closure;

class SecurityHeaders
{
    /**
     * 统一补充基础安全响应头，避免后台/用户端被第三方页面 iframe 嵌套。
     */
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if (method_exists($response, 'header')) {
            $response->header('X-Frame-Options', 'SAMEORIGIN');
            $response->header('Content-Security-Policy', "frame-ancestors 'self'");
            $response->header('X-Content-Type-Options', 'nosniff');
            $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        return $response;
    }
}

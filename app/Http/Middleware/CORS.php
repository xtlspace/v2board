<?php

namespace App\Http\Middleware;

use Closure;

class CORS
{
    public function handle($request, Closure $next)
    {
        $origin = trim((string) $request->header('origin'));
        $response = $next($request);

        // 没有 Origin 的不是跨域请求，不需要返回 CORS 头。
        if ($origin === '') {
            return $response;
        }

        $allowedOrigins = [];
        $appUrl = (string) config('v2board.app_url', '');
        if ($appUrl !== '') {
            $parts = parse_url($appUrl);
            if (!empty($parts['scheme']) && !empty($parts['host'])) {
                $allowedOrigins[] = $parts['scheme'] . '://' . $parts['host']
                    . (isset($parts['port']) ? ':' . $parts['port'] : '');
            }
        }
        $allowedOrigins[] = $request->getSchemeAndHttpHost();
        $allowedOrigins = array_map(function ($item) {
            return strtolower(rtrim($item, '/'));
        }, $allowedOrigins);

        // 只对站点自身/配置的站点返回 CORS 头，避免任意 Origin 读取接口响应。
        if (in_array(strtolower(rtrim($origin, '/')), $allowedOrigins, true)) {
            $response->header('Access-Control-Allow-Origin', $origin);
            $response->header('Access-Control-Allow-Methods', 'GET,POST,OPTIONS,HEAD');
            $response->header('Access-Control-Allow-Headers', 'Origin,Content-Type,Accept,Authorization,X-Requested-With,X-Request-With');
            $response->header('Access-Control-Allow-Credentials', 'true');
            $response->header('Access-Control-Max-Age', '10080');
            $response->header('Vary', 'Origin');
        }

        return $response;
    }
}

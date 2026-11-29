<?php

namespace App\Http\Controllers\V1\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TelegramController extends Controller
{
    public function getBotInfo()
    {
        $token = (string) config('v2board.telegram_bot_token', '');
        $cacheKey = 'telegram_bot_info_' . md5($token);
        $username = Cache::remember($cacheKey, 21600, function () {
            $telegramService = new TelegramService();
            $response = $telegramService->getMe();
            return $response->result->username ?? null;
        });

        return response([
            'data' => [
                'username' => $username
            ]
        ]);
    }

    public function unbind(Request $request)
    {
        $user = User::where('user_id', $request->user['id'])->first();
    }
}

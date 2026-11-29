<?php

namespace App\Services;

use App\Utils\CacheKey;
use App\Utils\Helper;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;

class AuthService
{
    /**
     * 会话闲置多久后失效（秒）。
     */
    private const SESSION_TTL = 604800; // 7 天

    /**
     * 管理员代登录/进入用户面板时创建的临时会话有效期（秒）。
     */
    public const ADMIN_TEMP_SESSION_TTL = 3600;

    /**
     * 活跃会话续期节流时间（秒）。
     * 每个会话最多每 30 分钟写一次缓存，过期精度约为 ±30 分钟。
     */
    private const SESSION_TOUCH_INTERVAL = 1800; // 30 分钟

    private $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function generateAuthData(Request $request, $recordLogin = true, $scope = 'user', array $sessionMeta = [], $ttl = null)
    {
        $scope = $scope === 'admin' ? 'admin' : 'user';
        $guid = Helper::guid();
        $now = time();
        $authData = JWT::encode([
            'id' => $this->user->id,
            'session' => $guid,
            'scope' => $scope,
        ], config('app.key'), 'HS256');
        if ($recordLogin) {
            $this->user->last_login_at = $now;
            $this->user->last_login_ip = $request->ip();
            $this->user->save();
        }
        self::addSession($this->user->id, $guid, array_merge([
            'ip' => $request->ip(),
            'login_at' => $now,
            'last_active_at' => $now,
            'scope' => $scope,
            'ua' => $request->userAgent(),
            'auth_data' => $authData
        ], $sessionMeta), $ttl);
        return [
            'token' => $this->user->token,
            'is_admin' => $this->user->is_admin,
            'scope' => $scope,
            'auth_data' => $authData
        ];
    }

    public static function decryptAuthData($jwt)
    {
        try {
            if (!is_string($jwt) || $jwt === '') {
                return false;
            }

            $cached = Cache::get($jwt);
            if (is_array($cached)
                && isset($cached['user'], $cached['uid'], $cached['session'], $cached['scope'])
            ) {
                if (!self::checkSession((int) $cached['uid'], (string) $cached['session'])) {
                    Cache::forget($jwt);
                    return false;
                }
                $cachedUser = $cached['user'];
                $cachedUser['token_scope'] = $cached['scope'] === 'admin' ? 'admin' : 'user';
                $cachedUser['token_session'] = (string) $cached['session'];
                return $cachedUser;
            }

            $data = (array) JWT::decode($jwt, new Key(config('app.key'), 'HS256'));
            if (empty($data['id']) || empty($data['session'])) {
                return false;
            }
            if (!self::checkSession((int) $data['id'], (string) $data['session'])) {
                Cache::forget($jwt);
                return false;
            }

            $user = User::select([
                'id',
                'email',
                'is_admin',
                'is_staff'
            ])
                ->find($data['id']);
            if (!$user) return false;

            // 旧 token 没有 scope，统一按普通用户处理，管理员需要重新登录后台。
            $scope = isset($data['scope']) && $data['scope'] === 'admin' ? 'admin' : 'user';
            if ($scope === 'admin' && (int) $user->is_admin !== 1) {
                $scope = 'user';
            }

            $userData = $user->toArray();
            $userData['token_scope'] = $scope;
            $userData['token_session'] = (string) $data['session'];

            Cache::put($jwt, [
                'user' => $userData,
                'uid' => (int) $data['id'],
                'session' => (string) $data['session'],
                'scope' => $scope,
            ], 3600);

            return $userData;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 主动注销一个 JWT 对应的会话。
     */
    public static function removeAuthData($jwt)
    {
        if (!is_string($jwt) || $jwt === '') return false;
        Cache::forget($jwt);
        try {
            $data = (array) JWT::decode($jwt, new Key(config('app.key'), 'HS256'));
        } catch (\Exception $e) {
            return false;
        }
        if (empty($data['id']) || empty($data['session'])) return false;
        self::forgetSession((int) $data['id'], (string) $data['session']);
        return true;
    }

    private static function sessionKey($userId, $session)
    {
        return CacheKey::get('USER_SESSION', $userId . '_' . $session);
    }

    private static function sessionsKey($userId)
    {
        return CacheKey::get('USER_SESSIONS', $userId);
    }

    private static function addSession($userId, $guid, $meta, $ttl = null)
    {
        $now = time();
        $ttl = $ttl === null ? self::SESSION_TTL : max(60, (int) $ttl);
        if ($ttl < self::SESSION_TTL) {
            $meta['no_extend'] = true;
        }
        $meta['login_at'] = isset($meta['login_at']) ? (int) $meta['login_at'] : $now;
        $meta['last_active_at'] = $now;
        $meta['last_touch_at'] = $now;
        $meta['expire_at'] = $now + $ttl;

        $indexKey = self::sessionsKey($userId);
        $sessions = (array) Cache::get($indexKey, []);

        // 清理索引里已经失效或已不存在的会话，避免活跃会话列表越积越多。
        foreach ($sessions as $sessionId => $oldMeta) {
            if ((string) $sessionId === (string) $guid) continue;
            if (Cache::has(self::sessionKey($userId, $sessionId))) continue;
            $migrated = self::migrateLegacySession($userId, $sessionId, (array) $oldMeta, false);
            if (!$migrated) {
                unset($sessions[$sessionId]);
            } else {
                $sessions[$sessionId] = $migrated;
            }
        }

        $sessions[$guid] = $meta;
        $sessionSaved = Cache::put(self::sessionKey($userId, $guid), $meta, $ttl);
        $indexSaved = Cache::put($indexKey, $sessions, max(self::SESSION_TTL, $ttl));
        return $sessionSaved && $indexSaved;
    }

    private static function checkSession($userId, $session)
    {
        $sessionKey = self::sessionKey($userId, $session);
        $meta = Cache::get($sessionKey);

        // 兼容升级前只存在 USER_SESSIONS 索引里的旧会话。
        if (!is_array($meta)) {
            $meta = self::migrateLegacySession($userId, $session);
            if (!$meta) return false;
        }

        $now = time();
        if (!empty($meta['expire_at']) && (int) $meta['expire_at'] <= $now) {
            self::forgetSession($userId, $session);
            return false;
        }

        // 临时会话（如管理员代登录）固定有效期，不随活跃续期。
        if (!empty($meta['no_extend'])) {
            return true;
        }

        $lastTouch = (int) ($meta['last_touch_at'] ?? $meta['last_active_at'] ?? $meta['login_at'] ?? 0);
        if ($lastTouch <= 0) $lastTouch = $now;

        // 30 分钟内已经续期过就不重复写入，降低缓存写压力。
        if ($now - $lastTouch >= self::SESSION_TOUCH_INTERVAL) {
            $meta['last_active_at'] = $now;
            $meta['last_touch_at'] = $now;
            $meta['expire_at'] = $now + self::SESSION_TTL;
            Cache::put($sessionKey, $meta, self::SESSION_TTL);
            self::updateIndexMeta($userId, $session, $meta);
        }

        return true;
    }

    /**
     * 把旧版 USER_SESSIONS 中的记录迁移成独立会话 key。
     *
     * @param array|null $legacyMeta
     * @param bool $persistIndex
     * @return array|false
     */
    private static function migrateLegacySession($userId, $session, ?array $legacyMeta = null, $persistIndex = true)
    {
        $indexKey = self::sessionsKey($userId);
        $sessions = null;

        if ($legacyMeta === null) {
            $sessions = (array) Cache::get($indexKey, []);
            if (!isset($sessions[$session])) return false;
            $legacyMeta = (array) $sessions[$session];
        }
        if (!$legacyMeta) return false;

        $now = time();
        $lastActive = (int) ($legacyMeta['last_active_at'] ?? $legacyMeta['login_at'] ?? 0);

        if (!empty($legacyMeta['no_extend']) || !empty($legacyMeta['hidden'])) {
            // 临时会话只能使用原始 expire_at，不能被迁移逻辑延长成 7 天。
            $expireAt = (int) ($legacyMeta['expire_at'] ?? 0);
        } else {
            if ($lastActive <= 0) return false;
            $expireAt = $lastActive + self::SESSION_TTL;
        }
        if ($expireAt <= $now) return false;

        $meta = $legacyMeta;
        if ($lastActive > 0) {
            $meta['last_active_at'] = $lastActive;
            $meta['last_touch_at'] = $lastActive;
        }
        $meta['expire_at'] = $expireAt;
        Cache::put(self::sessionKey($userId, $session), $meta, $expireAt - $now);

        if ($persistIndex) {
            if ($sessions === null) {
                $sessions = (array) Cache::get($indexKey, []);
            }
            $sessions[$session] = $meta;
            Cache::put($indexKey, $sessions, self::SESSION_TTL);
        }

        return $meta;
    }

    private static function updateIndexMeta($userId, $session, array $meta)
    {
        $indexKey = self::sessionsKey($userId);
        $sessions = (array) Cache::get($indexKey, []);
        $sessions[$session] = $meta;
        Cache::put($indexKey, $sessions, self::SESSION_TTL);
    }

    private static function forgetSession($userId, $session)
    {
        $sessionKey = self::sessionKey($userId, $session);
        $meta = Cache::get($sessionKey);

        if (!is_array($meta)) {
            $sessions = (array) Cache::get(self::sessionsKey($userId), []);
            $meta = isset($sessions[$session]) ? (array) $sessions[$session] : [];
        }

        if (!empty($meta['auth_data'])) {
            Cache::forget($meta['auth_data']);
        }
        Cache::forget($sessionKey);

        $indexKey = self::sessionsKey($userId);
        $sessions = (array) Cache::get($indexKey, []);
        unset($sessions[$session]);
        if (empty($sessions)) {
            Cache::forget($indexKey);
        } else {
            Cache::put($indexKey, $sessions, self::SESSION_TTL);
        }
    }

    public function getSessions()
    {
        $userId = $this->user->id;
        $indexKey = self::sessionsKey($userId);
        $sessions = (array) Cache::get($indexKey, []);
        $result = [];
        $changed = false;

        foreach ($sessions as $sessionId => $oldMeta) {
            $meta = Cache::get(self::sessionKey($userId, $sessionId));
            if (!is_array($meta)) {
                $meta = self::migrateLegacySession($userId, $sessionId, (array) $oldMeta, false);
                $changed = true;
            }
            if (!$meta) {
                unset($sessions[$sessionId]);
                $changed = true;
                continue;
            }
            $sessions[$sessionId] = $meta;
            // 管理员代登录等临时会话不在“活跃会话”列表展示。
            if (!empty($meta['hidden'])) continue;
            // 不向前端返回 session 对应的 JWT，避免一个 token 泄露后拉取全部会话。
            $publicMeta = $meta;
            unset($publicMeta['auth_data']);
            $result[$sessionId] = $publicMeta;
        }

        if ($changed) {
            if (empty($sessions)) {
                Cache::forget($indexKey);
            } else {
                Cache::put($indexKey, $sessions, self::SESSION_TTL);
            }
        }

        return $result;
    }

    public function removeSession($sessionId)
    {
        self::forgetSession($this->user->id, $sessionId);
        return true;
    }

    public function removeAllSession()
    {
        $userId = $this->user->id;
        $indexKey = self::sessionsKey($userId);
        $sessions = (array) Cache::get($indexKey, []);

        foreach ($sessions as $sessionId => $meta) {
            self::forgetSession($userId, $sessionId);
        }

        Cache::forget($indexKey);
        return true;
    }
}

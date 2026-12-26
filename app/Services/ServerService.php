<?php

namespace App\Services;

use App\Models\ServerLog;
use App\Models\ServerRoute;
use App\Models\ServerV2node;
use App\Models\User;
use App\Utils\CacheKey;
use App\Utils\Helper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ServerService
{
    public function getAvailableV2node(User $user)
    {
        $servers = [];
        $models = ServerV2node::orderBy('sort', 'ASC')->orderBy('id', 'ASC')->get()->keyBy('id');
        $customNodeIds = DB::table('v2_server_v2node_user')
            ->where('user_id', (int) $user->id)
            ->pluck('node_id')
            ->flip();
        foreach ($models as $key => $model) {
            if (!$model->show) continue;
            if ((int) ($model->access_type ?? 0) === 1) {
                if (!isset($customNodeIds[$model->id])) continue;
            } elseif (!in_array($user->group_id, $model->group_id ?: [])) {
                continue;
            }
            $data = $model->toFlatArray();
            $data['type'] = 'v2node';
            $data['last_check_at'] = Cache::get(CacheKey::get('SERVER_V2NODE_LAST_CHECK_AT', $model->id));
            if (isset($models[$model->parent_id])) {
                $data['last_check_at'] = Cache::get(CacheKey::get('SERVER_V2NODE_LAST_CHECK_AT', $model->parent_id));
                $data['created_at'] = $models[$model->parent_id]->created_at;
            }
            if (isset($data['tls_settings']) && is_array($data['tls_settings'])) {
                unset($data['tls_settings']['private_key'], $data['tls_settings']['ech_key']);
            }
            if (isset($data['encryption_settings']) && is_array($data['encryption_settings'])) {
                unset($data['encryption_settings']['private_key']);
            }
            $servers[] = $data;
        }
        return $servers;
    }

    public function getAvailableServers(User $user)
    {
        $servers = $this->getAvailableV2node($user);
        $custom = [];
        $normal = [];
        foreach ($servers as $server) {
            if ((int) ($server['access_type'] ?? 0) === 1) {
                $custom[] = $server;
            } else {
                $normal[] = $server;
            }
        }
        usort($custom, function ($a, $b) {
            $sortCompare = (int) ($a['sort'] ?? 0) <=> (int) ($b['sort'] ?? 0);
            if ($sortCompare !== 0) {
                return $sortCompare;
            }
            return (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0);
        });
        // 定制节点固定显示在节点列表最上方，内部按排序值排列。
        $servers = array_merge($custom, $normal);
        return array_map(function ($server) {
            if (strpos($server['port'], '-')) {
                $server['mport'] = (string)$server['port'];
            } else {
                $server['port'] = (int)$server['port'];
            }
            $server['is_online'] = (time() - 300 > $server['last_check_at']) ? 0 : 1;
            $server['cache_key'] = "{$server['type']}-{$server['id']}-{$server['updated_at']}-{$server['is_online']}";
            return $server;
        }, $servers);
    }

    public function getAvailableUsers($groupId)
    {
        return $this->availableUsersQuery()
            ->whereIn('group_id', $groupId)
            ->get();
    }

    public function getAvailableUsersForNode($node)
    {
        $accessType = is_array($node) ? (int) ($node['access_type'] ?? 0) : (int) ($node->access_type ?? 0);
        $nodeId = is_array($node) ? (int) ($node['id'] ?? 0) : (int) ($node->id ?? 0);
        $groupId = is_array($node) ? ($node['group_id'] ?? []) : ($node->group_id ?? []);
        if ($accessType === 1) {
            $userIds = DB::table('v2_server_v2node_user')
                ->where('node_id', $nodeId)
                ->pluck('user_id');
            if ($userIds->isEmpty()) {
                return collect();
            }
            return $this->availableUsersQuery()
                ->whereIn('id', $userIds)
                ->get();
        }
        return $this->getAvailableUsers($groupId);
    }

    private function availableUsersQuery()
    {
        return User::query()
            ->whereRaw('u + d < transfer_enable')
            ->where(function ($query) {
                $query->where('expired_at', '>=', time())
                    ->orWhere('expired_at', NULL);
            })
            ->where('banned', 0)
            ->select([
                'id',
                'uuid',
                'speed_limit',
                'device_limit'
            ]);
    }

    public function log(int $userId, int $serverId, int $u, int $d, float $rate, string $method)
    {
        if (($u + $d) < 10240) return true;
        $timestamp = strtotime(date('Y-m-d'));
        $serverLog = ServerLog::where('log_at', '>=', $timestamp)
            ->where('log_at', '<', $timestamp + 3600)
            ->where('server_id', $serverId)
            ->where('user_id', $userId)
            ->where('rate', $rate)
            ->where('method', $method)
            ->first();
        if ($serverLog) {
            try {
                $serverLog->increment('u', $u);
                $serverLog->increment('d', $d);
                return true;
            } catch (\Exception $e) {
                return false;
            }
        } else {
            $serverLog = new ServerLog();
            $serverLog->user_id = $userId;
            $serverLog->server_id = $serverId;
            $serverLog->u = $u;
            $serverLog->d = $d;
            $serverLog->rate = $rate;
            $serverLog->log_at = $timestamp;
            $serverLog->method = $method;
            return $serverLog->save();
        }
    }

    public function getAllV2node()
    {
        $servers = ServerV2node::orderBy('sort', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->map(function ($node) {
                return $node->toFlatArray();
            })
            ->toArray();
        foreach ($servers as $k => $v) {
            $servers[$k]['type'] = 'v2node';
            if (isset($v['padding_scheme'])) {
                $servers[$k]['padding_scheme'] = json_encode($v['padding_scheme']);
            }

            $apiHost = config('v2board.server_api_url', config('v2board.app_url'));
            $apiKey = config('v2board.server_token', '');
            $nodeId = (int) $v['id'];
            $apiHostArg = escapeshellarg((string) $apiHost);
            $apiKeyArg = escapeshellarg((string) $apiKey);
            $servers[$k]['install_command'] = sprintf(
                'wget -N https://raw.githubusercontent.com/wyx2685/v2node/master/script/install.sh && bash install.sh --api-host %s --node-id %d --api-key %s',
                $apiHostArg,
                $nodeId,
                $apiKeyArg
            );
        }
        return $servers;
    }

    private function mergeData(&$servers)
    {
        foreach ($servers as $k => $v) {
            $serverType = strtoupper($v['type']);
            $servers[$k]['online'] = Cache::get(CacheKey::get("SERVER_{$serverType}_ONLINE_USER", $v['parent_id'] ?? $v['id']));
            $servers[$k]['last_check_at'] = Cache::get(CacheKey::get("SERVER_{$serverType}_LAST_CHECK_AT", $v['parent_id'] ?? $v['id']));
            $servers[$k]['last_push_at'] = Cache::get(CacheKey::get("SERVER_{$serverType}_LAST_PUSH_AT", $v['parent_id'] ?? $v['id']));
            if ((time() - 300) >= $servers[$k]['last_check_at']) {
                $servers[$k]['available_status'] = 0;
            } else if ((time() - 300) >= $servers[$k]['last_push_at']) {
                $servers[$k]['available_status'] = 1;
            } else {
                $servers[$k]['available_status'] = 2;
            }
        }
    }

    public function getAllServers()
    {
        $servers = $this->getAllV2node();
        $this->mergeData($servers);
        $tmp = array_column($servers, 'sort');
        $ids = array_column($servers, 'id');
        array_multisort($tmp, SORT_ASC, $ids, SORT_ASC, $servers);
        return $servers;
    }

    public function getRoutes(array $routeIds)
    {
        $routeIds = array_map('intval', $routeIds);
        $order = implode(',', $routeIds);
        $routes = ServerRoute::select(['id', 'match', 'action', 'action_value'])
            ->whereIn('id', $routeIds)
            ->orderByRaw("FIELD(id, $order)")
            ->get();
        foreach ($routes as $k => $route) {
            $array = json_decode($route->match, true);
            if (is_array($array)) $routes[$k]['match'] = $array;
        }
        return $routes;
    }

    public function getServer($serverId, $serverType)
    {
        if ($serverType !== 'v2node') {
            return false;
        }
        $node = ServerV2node::find($serverId);
        return $node ? $node->toFlatArray() : false;
    }
}

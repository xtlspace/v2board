<?php

namespace App\Http\Controllers\V1\Server;

use App\Http\Controllers\Controller;
use App\Services\NodeIpRegistry;
use App\Services\ServerService;
use App\Services\UserDistributionService;
use App\Services\UserService;
use App\Utils\CacheKey;
use App\Utils\Helper;
use App\Utils\IpNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use MessagePack\Packer;

class UniProxyController extends Controller
{
    private $nodeType;
    private $nodeInfo;
    private $nodeId;
    private $serverService;
    private ?array $ignoredNodeIps = null;
    private ?array $nodeIpNodeIds = null;
    private ?NodeIpRegistry $nodeIpRegistry = null;

    public function __construct(Request $request)
    {
        $token = $request->input('token');
        if (empty($token)) {
            abort(500, 'token is null');
        }
        if ($token !== config('v2board.server_token')) {
            abort(500, 'token is error');
        }
        $this->nodeType = $request->input('node_type');
        if ($this->nodeType === 'hysteria2') $this->nodeType = 'hysteria';
        $this->nodeId = $request->input('node_id');
        $this->serverService = new ServerService();
        $this->nodeInfo = $this->serverService->getServer($this->nodeId, $this->nodeType);
        if (!$this->nodeInfo) abort(500, 'server is not exist');
    }

    // 后端获取用户
    public function user(Request $request)
    {
        ini_set('memory_limit', -1);
        Cache::put(CacheKey::get('SERVER_' . strtoupper($this->nodeType) . '_LAST_CHECK_AT', $this->nodeInfo['id'] ?? null), time(), 3600);
        $users = $this->serverService->getAvailableUsersForNode($this->nodeInfo)
            ->map(function ($user) {
                return array_filter($user->toArray(), function ($v) {
                    return !is_null($v);
                });
            })->toArray();

        $response['users'] = $users;
        if (strpos((string) $request->header('X-Response-Format'), 'msgpack') !== false) {
            $packer = new Packer();
            $response = $packer->pack($response);
            $eTag = sha1($response);
            if (strpos((string) $request->header('If-None-Match'), $eTag) !== false) {
                abort(304);
            }

            return response($response, 200, ['Content-Type' => 'application/x-msgpack'])->header('ETag', "\"{$eTag}\"");
        } else {
            $eTag = sha1(json_encode($response));
            if (strpos((string) $request->header('If-None-Match'), $eTag) !== false) {
                abort(304);
            }

            return response($response)->header('ETag', "\"{$eTag}\"");
        }
    }

    // 后端提交数据
    public function push(Request $request)
    {
        $data = $request->json()->all();
        if (empty($data)) {
            $data = $_POST;
        }
        if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
            // JSON decoding error
            return response([
                'error' => 'Invalid traffic data'
            ], 400);
        }
        Cache::put(CacheKey::get('SERVER_' . strtoupper($this->nodeType) . '_ONLINE_USER', $this->nodeInfo['id'] ?? null), count($data), 3600);
        Cache::put(CacheKey::get('SERVER_' . strtoupper($this->nodeType) . '_LAST_PUSH_AT', $this->nodeInfo['id'] ?? null), time(), 3600);
        $userService = new UserService();
        $userService->trafficFetch($this->nodeInfo, $this->nodeType, $data);

        return response([
            'data' => true
        ]);
    }

    // 后端获取在线数据
    public function alivelist(Request $request)
    {
        $this->rememberNodeIps($request);

        $alive = Cache::remember('ALIVE_LIST', 60, function () {
            $userService = new UserService();
            $users = $userService->getDeviceLimitedUsers();

            if ($users->isEmpty()) {
                return [];
            }

            $keys = [];
            $idMap = [];
            foreach ($users as $user) {
                $key = 'ALIVE_IP_USER_' . $user->id;
                $keys[] = $key;
                $idMap[$key] = $user->id;
            }

            $results = Cache::many($keys);
            $alive = [];
            foreach ($results as $key => $data) {
                if (is_array($data) && isset($data['alive_ip'])) {
                    $alive[$idMap[$key]] = $data['alive_ip'];
                }
            }
            return $alive;
        });
        return response()->json(['alive' => (object)$alive]);
    }

    // 后端提交在线数据
    public function alive(Request $request)
    {
        $data = $request->json()->all();
        if (empty($data)) {
            $data = $_POST;
        }
        if (empty($data)) {
            return response([
                'data' => true
            ]);
        }
        if (!is_array($data)) {
            return response([
                'error' => 'Invalid online data format'
            ], 400);
        }
        $updateAt = time();
        $cacheKeys = [];
        foreach (array_keys($data) as $uid) {
            if (!is_numeric($uid)) {
                continue;
            }
            $cacheKeys[] = 'ALIVE_IP_USER_' . $uid;
        }

        if (empty($cacheKeys)) {
            return response([
                'data' => true
            ]);
        }

        $cachedData = Cache::many($cacheKeys);
        $updates = [];
        $recordData = [];
        $chainForwardIgnore = (int) config('v2board.device_limit_chain_forward', 0) === 1;

        foreach ($data as $uid => $ips) {
            if (!is_numeric($uid) || !is_array($ips)) {
                continue; // 跳过无效数据
            }
            $key = 'ALIVE_IP_USER_' . $uid;
            $ips_array = $cachedData[$key] ?? [];

            // 更新节点数据
            $ips_array[$this->nodeType . $this->nodeId] = ['aliveips' => $ips, 'lastupdateAt' => $updateAt];
            // 清理过期数据
            foreach ($ips_array as $nodetypeid => $oldips) {
                if ($nodetypeid !== 'alive_ip' && is_array($oldips) && ($updateAt - ($oldips['lastupdateAt'] ?? 0) > 100)) {
                    unset($ips_array[$nodetypeid]);
                }
            }

            // 汇总所有节点的来源 IP，忽略对接节点 IP（每请求只读一次缓存）
            $ignoredIps = [];
            if ($chainForwardIgnore) {
                $ignoredIps = $this->chainForwardIgnoredIps();
            }

            // 计算活跃IP数量
            $count = 0;
            if (config('v2board.device_limit_mode', 0) == 1) {
                $ipmap = [];
                foreach ($ips_array as $nodetypeid => $newdata) {
                    if ($nodetypeid !== 'alive_ip' && is_array($newdata) && isset($newdata['aliveips'])) {
                        foreach ($newdata['aliveips'] as $ip_NodeId) {
                            $ip = explode("_", $ip_NodeId)[0];
                            if (IpNormalizer::isLan($ip)) {
                                continue;
                            }
                            $packed = $this->normalizeIpAddress($ip);
                            if ($chainForwardIgnore && $packed !== null && isset($ignoredIps[$packed])) {
                                continue;
                            }
                            $ipmap[$packed !== null ? $packed : $ip] = 1;
                        }
                    }
                }
                $count = count($ipmap);
            } else {
                foreach ($ips_array as $nodetypeid => $newdata) {
                    if ($nodetypeid !== 'alive_ip' && is_array($newdata) && isset($newdata['aliveips'])) {
                        if (!$chainForwardIgnore) {
                            foreach ($newdata['aliveips'] as $ip_NodeId) {
                                $ip = explode("_", $ip_NodeId)[0];
                                if (IpNormalizer::isLan($ip)) {
                                    continue;
                                }
                                $count++;
                            }
                            continue;
                        }
                        foreach ($newdata['aliveips'] as $ip_NodeId) {
                            $ip = explode("_", $ip_NodeId)[0];
                            if (IpNormalizer::isLan($ip)) {
                                continue;
                            }
                            $packed = $this->normalizeIpAddress($ip);
                            if ($packed === null || !isset($ignoredIps[$packed])) {
                                $count++;
                            }
                        }
                    }
                }
            }
            $ips_array['alive_ip'] = $count;

            // 在线记录保留全部 IP，节点 IP 用 alive_ip_node_id 标注
            $recordData[$uid] = $ips;

            $updates[$key] = $ips_array;
        }

        // 批量更新缓存
        foreach ($updates as $key => $value) {
            Cache::put($key, $value, 120);
        }

        try {
            (new UserDistributionService())->record(
                $recordData,
                (int) ($this->nodeInfo['id'] ?? 0),
                $this->nodeIpNodeIdMap()
            );
        } catch (\Throwable $e) {
            Log::warning('record alive ip history failed: ' . $e->getMessage());
        }

        return response([
            'data' => true
        ]);
    }

    /**
     * 记录 /alivelist 请求的 REMOTE_ADDR。
     */
    private function rememberNodeIps(Request $request): void
    {
        $remote = (string) $request->server('REMOTE_ADDR', '');
        $canonical = IpNormalizer::canonical($remote);
        if ($canonical !== null) {
            $this->nodeIpRegistry()->report((int) ($this->nodeInfo['id'] ?? 0), [$canonical]);
        }
    }

    private function nodeIpRegistry(): NodeIpRegistry
    {
        if ($this->nodeIpRegistry === null) {
            $this->nodeIpRegistry = new NodeIpRegistry();
        }
        return $this->nodeIpRegistry;
    }

    /**
     * 汇总全部节点上报的 IP。每请求只读一次缓存。
     */
    private function chainForwardIgnoredIps(): array
    {
        if ($this->ignoredNodeIps === null) {
            $this->ignoredNodeIps = $this->nodeIpRegistry()->packedIpSet();
        }
        return $this->ignoredNodeIps;
    }

    /**
     * 节点 IP -> 最小节点 ID 映射，供在线记录标注使用。
     */
    private function nodeIpNodeIdMap(): array
    {
        if ($this->nodeIpNodeIds === null) {
            $this->nodeIpNodeIds = $this->nodeIpRegistry()->ipNodeMap();
        }
        return $this->nodeIpNodeIds;
    }

    private function normalizeIpAddress($ip): ?string
    {
        return IpNormalizer::packed($ip);
    }

    // 后端获取配置
    public function config(Request $request)
    {
        $node = $this->nodeInfo;
        switch ($this->nodeType) {
            case 'shadowsocks':
                $response = [
                    'server_port' => $node['server_port'] ?? null,
                    'cipher' => $node['cipher'] ?? null,
                    'obfs' => $node['obfs'] ?? null,
                    'obfs_settings' => $node['obfs_settings'] ?? null
                ];

                if (($node['cipher'] ?? null) === '2022-blake3-aes-128-gcm') {
                    $response['server_key'] = Helper::getServerKey($node['created_at'] ?? 0, 16);
                }
                if (($node['cipher'] ?? null) === '2022-blake3-aes-256-gcm') {
                    $response['server_key'] = Helper::getServerKey($node['created_at'] ?? 0, 32);
                }
                break;
            case 'vless':
                $response = [
                    'server_port' => $node['server_port'] ?? null,
                    'network' => $node['network'] ?? 'tcp',
                    'networkSettings' => $node['network_settings'] ?? null,
                    'tls' => $node['tls'] ?? null,
                    'flow' => $node['flow'] ?? null,
                    'tls_settings' => $node['tls_settings'] ?? null,
                    'encryption' => $node['encryption'] ?? null,
                    'encryption_settings' => $node['encryption_settings'] ?? null
                ];
                break;
            case 'tuic':
                $response = [
                    'server_port' => $node['server_port'] ?? null,
                    'server_name' => $node['server_name'] ?? null,
                    'congestion_control' => $node['congestion_control'] ?? null,
                    'bbr_profile' => ($node['bbr_profile'] ?? null) ?: 'standard',
                    'zero_rtt_handshake' => !empty($node['zero_rtt_handshake']),
                ];
                break;
            case 'hysteria':
                $version = $node['version'] ?? null;
                $response = [
                    'version' => $version,
                    'host' => $node['host'] ?? null,
                    'server_port' => $node['server_port'] ?? null,
                    'server_name' => $node['server_name'] ?? null,
                    'up_mbps' => $node['up_mbps'] ?? 0,
                    'down_mbps' => $node['down_mbps'] ?? 0
                ];
                if ($version == 1) {
                    $response['obfs'] = $node['obfs_password'] ?? null;
                } elseif ($version == 2) {
                    if (($node['up_mbps'] ?? 0) == 0 && ($node['down_mbps'] ?? 0) == 0) {
                        $response['ignore_client_bandwidth'] = true;
                    } else {
                        $response['ignore_client_bandwidth'] = false;
                    }
                    $response['obfs'] = $node['obfs'] ?? null;
                    $response['obfs-password'] = $node['obfs_password'] ?? null;
                    $response['bbr_profile'] = ($node['bbr_profile'] ?? null) ?: 'standard';
                    $response['congestion'] = ($node['congestion'] ?? null) ?: 'bbr';
                }
                break;
            case 'anytls':
                $response = [
                    'server_port' => $node['server_port'] ?? null,
                    'server_name' => $node['server_name'] ?? null,
                    'padding_scheme' => $node['padding_scheme'] ?? null
                ];
                break;
            default:
                $response = [];
                break;
        }
        $response['base_config'] = [
            'push_interval' => (int)config('v2board.server_push_interval', 60),
            'pull_interval' => (int)config('v2board.server_pull_interval', 60)
        ];
        if (!empty($node['route_id'])) {
            $response['routes'] = $this->serverService->getRoutes($node['route_id']);
        }
        $eTag = sha1(json_encode($response));
        if (strpos((string) $request->header('If-None-Match'), $eTag) !== false) {
            abort(304);
        }

        return response($response)->header('ETag', "\"{$eTag}\"");
    }
}

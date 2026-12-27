<?php

namespace App\Http\Controllers\V1\Admin\Server;

use App\Http\Controllers\Controller;
use App\Models\ServerV2node;
use App\Services\NodeIpRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use ParagonIE_Sodium_Compat as SodiumCompat;
use App\Utils\Helper;

class V2nodeController extends Controller
{
    public function save(Request $request)
    {
        $params = $request->validate([
            'group_id' => 'nullable',
            'access_type' => 'nullable|in:0,1',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer',
            'route_id' => 'nullable|array',
            'name' => 'required',
            'parent_id' => 'nullable|integer',
            'host' => 'required',
            'listen_ip' => 'nullable',
            'port' => 'required',
            'server_port' => 'required',
            'protocol' => 'required|in:shadowsocks,vless,tuic,hysteria2,anytls',
            'tls' => 'required|in:0,1,2',
            'tls_settings' => 'nullable|array',
            'flow' => 'nullable|in:xtls-rprx-vision',
            'network' => 'required|in:tcp,ws,grpc,http,httpupgrade,xhttp',
            'network_settings' => 'nullable|array',
            'encryption' => 'nullable',
            'encryption_settings' => 'nullable|array',
            'disable_sni' => 'required|in:0,1',
            'udp_relay_mode' => 'nullable',
            'zero_rtt_handshake' => 'required|in:0,1',
            'congestion_control' => 'nullable',
            'bbr_profile' => 'nullable|in:standard,conservative,aggressive',
            'congestion' => 'nullable|in:bbr,brutal',
            'cipher' => 'nullable',
            'up_mbps' => 'nullable|numeric',
            'down_mbps' => 'nullable|numeric',
            'obfs' => 'nullable',
            'obfs_password' => 'nullable',
            'padding_scheme' => 'nullable',
            'tags' => 'nullable|array',
            'rate' => 'required',
            'speed_limit' => 'nullable|integer',
            'show' => 'nullable|in:0,1',
            'dialer_proxy_in' => 'nullable|in:0,1',
            'dialer_proxy_out' => 'nullable|in:0,1',
            'realm_ip' => 'nullable|in:0,1',
            'accept_proxy_protocol' => 'nullable|in:0,1',
            'sort' => 'nullable|integer'
        ]);
        $isCreate = !$request->input('id');
        $accessType = (int) ($params['access_type'] ?? 0) === 1 ? 1 : 0;
        if (empty($params['bbr_profile'])) {
            $params['bbr_profile'] = 'standard';
        }
        if (empty($params['congestion'])) {
            $params['congestion'] = 'bbr';
        }
        if ($params['congestion'] === 'brutal' && (float) ($params['up_mbps'] ?? 0) <= 0) {
            abort(500, 'Brutal 模式必须填写上行带宽');
        }
        $userIds = array_values(array_unique(array_map('intval', $params['user_ids'] ?? [])));
        unset($params['user_ids']);
        $params['access_type'] = $accessType;
        if ($accessType === 1) {
            $params['group_id'] = [];
            $params['parent_id'] = null;
            if (!isset($params['sort']) || $params['sort'] === '') {
                if ($isCreate) {
                    $params['sort'] = (int) ServerV2node::where('access_type', 1)->max('sort') + 1;
                } else {
                    unset($params['sort']);
                }
            } else {
                $params['sort'] = (int) $params['sort'];
            }
        } elseif (empty($params['group_id'])) {
            abort(500, '请选择权限组');
        } else {
            $userIds = [];
        }
        if ($accessType === 1 && !empty($userIds)) {
            $exists = DB::table('v2_user')->whereIn('id', $userIds)->count();
            if ($exists !== count($userIds)) {
                abort(500, '授权用户不存在');
            }
        }
        if (empty($params['listen_ip'])) {
            $params['listen_ip'] = '0.0.0.0';
        }
        if ($params['protocol'] == 'anytls' && $params['tls'] === 0) {
            $params['tls'] = 1;
        }
        if (in_array($params['protocol'], ['hysteria2', 'tuic'])) {
            $params['tls'] = 1;
        }
        if (isset($params['tls']) && (int)$params['tls'] === 2) {
            $keyPair = SodiumCompat::crypto_box_keypair();
            $params['tls_settings'] = $params['tls_settings'] ?? [];
            if (!isset($params['tls_settings']['public_key'])) {
                $params['tls_settings']['public_key'] = Helper::base64EncodeUrlSafe(SodiumCompat::crypto_box_publickey($keyPair));
            }
            if (!isset($params['tls_settings']['private_key'])) {
                $params['tls_settings']['private_key'] = Helper::base64EncodeUrlSafe(SodiumCompat::crypto_box_secretkey($keyPair));
            }
            if (!isset($params['tls_settings']['short_id'])) {
                $params['tls_settings']['short_id'] = substr(sha1($params['tls_settings']['private_key']), 0, 8);
            }
            if (!isset($params['tls_settings']['server_port'])) {
                $params['tls_settings']['server_port'] = "443";
            }
        }
        if (isset($params['tls_settings']) && !empty($params['tls_settings']['ech']) && $params['tls_settings']['ech'] === 'custom') {
            if (empty($params['tls_settings']['ech_server_name'])) {
                $params['tls_settings']['ech'] = '';
            } else {
                $outerSni = $params['tls_settings']['ech_server_name'];
                if (empty($params['tls_settings']['ech_key']) || empty($params['tls_settings']['ech_config'])) {
                    $echPair = Helper::generateEchKeyPair($outerSni);
                    if (empty($params['tls_settings']['ech_key'])) {
                        $params['tls_settings']['ech_key'] = $echPair['ech_key'];
                    }
                    if (empty($params['tls_settings']['ech_config'])) {
                        $params['tls_settings']['ech_config'] = $echPair['ech_config'];
                    }
                }
            }
        }
        if (isset($params['network_settings']) && is_array($params['network_settings'])) {
            $ns = $params['network_settings'];
            if (array_key_exists('acceptProxyProtocol', $ns)) {
                if (!array_key_exists('accept_proxy_protocol', $params)) {
                    $params['accept_proxy_protocol'] = filter_var($ns['acceptProxyProtocol'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
                }
                unset($ns['acceptProxyProtocol']);
            }
            $params['network_settings'] = empty($ns) ? null : $ns;
        }
        if (array_key_exists('accept_proxy_protocol', $params)) {
            $params['accept_proxy_protocol'] = (int) $params['accept_proxy_protocol'] === 1 ? 1 : 0;
        }
        if ($params['network'] != 'tcp' && isset($params['encryption']) && $params['encryption'] != 'mlkem768x25519plus') {
            $params['flow'] = null;
        }
        if ($params['network'] == 'xhttp' && isset($params['network_settings'])) {
            $ns = $params['network_settings'];
            if (isset($ns['extra']) && is_array($ns['extra'])) {
                $extra = $ns['extra'];
                if (isset($extra['xPaddingObfsMode'])) {
                    $extra['xPaddingObfsMode'] = filter_var($extra['xPaddingObfsMode'], FILTER_VALIDATE_BOOLEAN);
                }
                if (isset($extra['noGRPCHeader'])) {
                    $extra['noGRPCHeader'] = filter_var($extra['noGRPCHeader'], FILTER_VALIDATE_BOOLEAN);
                }
                if (isset($extra['noSSEHeader'])) {
                    $extra['noSSEHeader'] = filter_var($extra['noSSEHeader'], FILTER_VALIDATE_BOOLEAN);
                }
                if (isset($extra['scMaxBufferedPosts'])) {
                    $extra['scMaxBufferedPosts'] = (int)$extra['scMaxBufferedPosts'];
                }
                if (isset($extra['xmux']) && is_array($extra['xmux'])) {
                    $xmux = $extra['xmux'];
                    if (isset($xmux['hKeepAlivePeriod'])) {
                        $xmux['hKeepAlivePeriod'] = (int)$xmux['hKeepAlivePeriod'];
                    }
                    $extra['xmux'] = $xmux;
                }
                if (isset($extra['downloadSettings']) && is_array($extra['downloadSettings'])) {
                    $downloadSettings = $extra['downloadSettings'];
                    if (isset($downloadSettings['port'])) {
                        $downloadSettings['port'] = (int)$downloadSettings['port'];
                    }
                    $extra['downloadSettings'] = $downloadSettings;
                }
                $ns['extra'] = $extra;
            }
            $params['network_settings'] = $ns;
        }
        if (isset($params['encryption']) && $params['encryption'] == 'mlkem768x25519plus') {
            $keyPair = SodiumCompat::crypto_box_keypair();
            $params['encryption_settings'] = $params['encryption_settings'] ?? [];
            if (!isset($params['encryption_settings']['mode'])) {
                $params['encryption_settings']['mode'] = 'native';
            }
            if (isset($params['encryption_settings']['rtt'])) {
                if ($params['encryption_settings']['rtt'] == '1rtt') {
                    $params['encryption_settings']['ticket'] = '0s';
                }
            } else {
                $params['encryption_settings']['rtt'] = '0rtt';
                $params['encryption_settings']['ticket'] = '600s';
            }
            if (!isset($params['encryption_settings']['private_key'])) {
                $params['encryption_settings']['private_key'] = Helper::base64EncodeUrlSafe(SodiumCompat::crypto_box_secretkey($keyPair));
            }
            if (!isset($params['encryption_settings']['password'])) {
                $params['encryption_settings']['password'] = Helper::base64EncodeUrlSafe(SodiumCompat::crypto_box_publickey($keyPair));
            }
        }

        if (isset($params['padding_scheme'])) {
            $params['padding_scheme'] = json_decode($params['padding_scheme']);
        }

        if (!isset($params['up_mbps'])) {
            $params['up_mbps'] = 0;
        }
        if (!isset($params['down_mbps'])) {
            $params['down_mbps'] = 0;
        }
        if (!isset($params['speed_limit'])) {
            $params['speed_limit'] = 0;
        }

        if(isset($params['obfs'])) {
            if(!isset($params['obfs_password']))  $params['obfs_password'] = Helper::getServerKey($request->input('created_at'), 16);
        } else {
            $params['obfs_password'] = null;
        }

        if($params['protocol'] == 'shadowsocks' && !isset($params['cipher'])) {
            $params['cipher'] = 'aes-128-gcm';
        }

        $protocol = $params['protocol'];
        $settings = ServerV2node::defaultProtocolSettings($protocol);
        switch ($protocol) {
            case 'vless':
                $settings = [
                    'flow' => $params['flow'] ?? null,
                    'network' => $params['network'] ?? 'tcp',
                    'network_settings' => $params['network_settings'] ?? null,
                    'encryption' => $params['encryption'] ?? null,
                    'encryption_settings' => $params['encryption_settings'] ?? null,
                ];
                break;
            case 'tuic':
                $settings = [
                    'disable_sni' => (int) ($params['disable_sni'] ?? 0),
                    'udp_relay_mode' => $params['udp_relay_mode'] ?? 'native',
                    'zero_rtt_handshake' => (int) ($params['zero_rtt_handshake'] ?? 0),
                    'congestion_control' => $params['congestion_control'] ?? 'cubic',
                    'bbr_profile' => $params['bbr_profile'] ?? 'standard',
                ];
                break;
            case 'hysteria2':
                $settings = [
                    'up_mbps' => (int) ($params['up_mbps'] ?? 0),
                    'down_mbps' => (int) ($params['down_mbps'] ?? 0),
                    'obfs' => $params['obfs'] ?? null,
                    'obfs_password' => $params['obfs_password'] ?? null,
                    'congestion' => $params['congestion'] ?? 'bbr',
                    'bbr_profile' => $params['bbr_profile'] ?? 'standard',
                ];
                break;
            case 'anytls':
                $settings = [
                    'network' => $params['network'] ?? 'tcp',
                    'network_settings' => $params['network_settings'] ?? null,
                    'padding_scheme' => $params['padding_scheme'] ?? null,
                ];
                break;
            case 'shadowsocks':
                $settings = [
                    'cipher' => $params['cipher'] ?? 'aes-128-gcm',
                    'network' => $params['network'] ?? 'tcp',
                    'network_settings' => $params['network_settings'] ?? null,
                ];
                break;
        }
        foreach (ServerV2node::LEGACY_PROTOCOL_COLUMNS as $legacyColumn) {
            unset($params[$legacyColumn]);
        }
        foreach (ServerV2node::PROTOCOL_SETTINGS_COLUMNS as $settingsColumn) {
            $params[$settingsColumn] = null;
        }
        $params[ServerV2node::PROTOCOL_SETTINGS_COLUMNS[$protocol]] = $settings;

        if ($request->input('id')) {
            $server = ServerV2node::find($request->input('id'));
            if (!$server) {
                abort(500, '服务器不存在');
            }
            $oldRealmIp = (int) $server->realm_ip;
            try {
                DB::transaction(function () use ($server, $params, $accessType, $userIds) {
                    $server->update($params);
                    $this->syncNodeUsers((int) $server->id, $accessType, $userIds);
                });
            } catch (\Exception $e) {
                abort(500, '保存失败');
            }
            $this->cleanupDialerProxyRules((int) $server->id, $request, $params);
            $this->syncRealmIp(
                (int) $server->id,
                (int) $server->realm_ip,
                (string) $server->host,
                $oldRealmIp
            );
            return response([
                'data' => true
            ]);
        }

        try {
            $server = DB::transaction(function () use ($params, $accessType, $userIds) {
                $server = ServerV2node::create($params);
                $this->syncNodeUsers((int) $server->id, $accessType, $userIds);
                return $server;
            });
        } catch (\Exception $e) {
            abort(500, '创建失败');
        }
        if (!$server) {
            abort(500, '创建失败');
        }
        $this->syncRealmIp((int) $server->id, (int) $server->realm_ip, (string) $server->host, 0);
        return response([
            'data' => true
        ]);
    }

    public function drop(Request $request)
    {
        if ($request->input('id')) {
            $server = ServerV2node::find($request->input('id'));
            if (!$server) {
                abort(500, '节点ID不存在');
            }
            DB::table('v2_user_dialer_proxy')
                ->where('in_node_id', $server->id)
                ->orWhere('out_node_id', $server->id)
                ->delete();
            DB::table('v2_server_v2node_user')->where('node_id', $server->id)->delete();
            try {
                (new NodeIpRegistry())->forget((int) $server->id);
            } catch (\Throwable $e) {
            }
        }
        return response([
            'data' => $server->delete()
        ]);
    }

    public function update(Request $request)
    {
        $params = $request->validate([
            'show' => 'nullable|in:0,1',
        ]);

        $server = ServerV2node::find($request->input('id'));

        if (!$server) {
            abort(500, '该服务器不存在');
        }
        try {
            $server->update($params);
        } catch (\Exception $e) {
            abort(500, '保存失败');
        }
        if (isset($params['show']) && (int) $params['show'] === 0) {
            DB::table('v2_user_dialer_proxy')
                ->where('in_node_id', $server->id)
                ->orWhere('out_node_id', $server->id)
                ->delete();
        }
        return response([
            'data' => true
        ]);
    }

    private function syncNodeUsers(int $nodeId, int $accessType, array $userIds): void
    {
        DB::table('v2_server_v2node_user')->where('node_id', $nodeId)->delete();
        if ($accessType !== 1 || empty($userIds)) {
            return;
        }
        $now = time();
        $rows = [];
        foreach ($userIds as $userId) {
            $rows[] = [
                'node_id' => $nodeId,
                'user_id' => $userId,
                'created_at' => $now,
            ];
        }
        DB::table('v2_server_v2node_user')->insert($rows);
    }

    private function cleanupDialerProxyRules(int $nodeId, Request $request, array $params): void
    {
        if (isset($params['show']) && (int) $params['show'] === 0) {
            DB::table('v2_user_dialer_proxy')
                ->where('in_node_id', $nodeId)
                ->orWhere('out_node_id', $nodeId)
                ->delete();
            return;
        }
        if ($request->has('dialer_proxy_in') && (int) ($params['dialer_proxy_in'] ?? 0) === 0) {
            DB::table('v2_user_dialer_proxy')->where('in_node_id', $nodeId)->delete();
        }
        if ($request->has('dialer_proxy_out') && (int) ($params['dialer_proxy_out'] ?? 0) === 0) {
            DB::table('v2_user_dialer_proxy')->where('out_node_id', $nodeId)->delete();
        }
    }

    public function copy(Request $request)
    {
        $server = ServerV2node::find($request->input('id'));
        if (!$server) {
            abort(500, '服务器不存在');
        }
        $data = $server->toArray();
        unset($data['id']);
        foreach (ServerV2node::LEGACY_PROTOCOL_COLUMNS as $legacyColumn) {
            unset($data[$legacyColumn]);
        }
        $data['show'] = 0;
        $data['realm_ip'] = 0;
        if (!ServerV2node::create($data)) {
            abort(500, '复制失败');
        }

        return response([
            'data' => true
        ]);
    }

    private function syncRealmIp(int $nodeId, int $realmIp, string $host, int $oldRealmIp): void
    {
        try {
            $registry = new NodeIpRegistry();
            if ($realmIp === 1) {
                $registry->reportHost($nodeId, $host);
                return;
            }
            if ($oldRealmIp === 1) {
                $registry->forget($nodeId);
            }
        } catch (\Throwable $e) {
            Log::warning('sync realm ip failed: ' . $e->getMessage());
        }
    }
}

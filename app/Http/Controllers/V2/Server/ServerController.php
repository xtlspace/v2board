<?php

namespace App\Http\Controllers\V2\Server;

use App\Http\Controllers\Controller;
use App\Services\ServerService;
use Illuminate\Http\Request;
use App\Utils\Helper;

class ServerController extends Controller
{
    private $nodeInfo;
    private $nodeId;
    private $serverService;

    public function __construct(Request $request)
    {
        $token = $request->input('token');

        // token 为空（业务失败，不抛异常）
        if (empty($token)) {
            response()->json([
                'status' => 'fail',
                'message' => 'token is null'
            ], 200)->send();
            exit;
        }

        // token 错误
        if ($token !== config('v2board.server_token')) {
            response()->json([
                'status' => 'fail',
                'message' => 'token is error'
            ], 200)->send();
            exit;
        }

        $this->nodeId = $request->input('node_id');
        $this->serverService = new ServerService();
        $this->nodeInfo = $this->serverService->getServer($this->nodeId, "v2node");

        // 节点不存在
        if (!$this->nodeInfo) {
            response()->json([
                'status' => 'fail',
                'message' => 'server is not exist'
            ], 200)->send();
            exit;
        }
    }

    // 后端获取配置
    public function config(Request $request)
    {
        $node = $this->nodeInfo;
        $upMbps = (int) ($node['up_mbps'] ?? 0);
        $downMbps = (int) ($node['down_mbps'] ?? 0);
        $cipher = $node['cipher'] ?? null;
        $networkSettings = is_array($node['network_settings'] ?? null) ? $node['network_settings'] : [];
        unset($networkSettings['acceptProxyProtocol']);
        if ((int) ($node['accept_proxy_protocol'] ?? 0) === 1) {
            $networkSettings['acceptProxyProtocol'] = true;
        }
        $networkSettings = empty($networkSettings) ? null : $networkSettings;
        $response = [
            'listen_ip' => $node['listen_ip'] ?? null,
            'server_port' => $node['server_port'] ?? null,
            'network' => $node['network'] ?? 'tcp',
            'network_settings' => $networkSettings,
            'protocol' => $node['protocol'] ?? null,
            'tls' => $node['tls'] ?? null,
            'tls_settings' => $node['tls_settings'] ?? null,
            'encryption' => $node['encryption'] ?? null,
            'encryption_settings' => $node['encryption_settings'] ?? null,
            'flow' => $node['flow'] ?? null,
            'cipher' => $cipher,
            'congestion_control' => $node['congestion_control'] ?? null,
            'bbr_profile' => $node['bbr_profile'] ?? null,
            'congestion' => $node['congestion'] ?? 'bbr',
            'zero_rtt_handshake' => !empty($node['zero_rtt_handshake']),
            'up_mbps' => $upMbps,
            'down_mbps' => $downMbps,
            'speed_limit' => (int) ($node['speed_limit'] ?? 0),
            'obfs' => $node['obfs'] ?? null,
            'obfs_password' => $node['obfs_password'] ?? null,
            'padding_scheme' => $node['padding_scheme'] ?? null
        ];

        if ($cipher === '2022-blake3-aes-128-gcm') {
            $response['server_key'] = Helper::getServerKey($node['created_at'], 16);
        }

        if ($cipher === '2022-blake3-aes-256-gcm') {
            $response['server_key'] = Helper::getServerKey($node['created_at'], 32);
        }

        if ($upMbps === 0 && $downMbps === 0) {
            $response['ignore_client_bandwidth'] = true;
        } else {
            $response['ignore_client_bandwidth'] = false;
        }

        $response['base_config'] = [
            'push_interval' => (int)config('v2board.server_push_interval', 60),
            'pull_interval' => (int)config('v2board.server_pull_interval', 60),
            'node_report_min_traffic' => (int)config('v2board.server_node_report_min_traffic', 0),
            'device_online_min_traffic' => (int)config('v2board.server_device_online_min_traffic', 0)
        ];

        if (!empty($node['route_id'])) {
            $response['routes'] = $this->serverService->getRoutes($node['route_id']);
        }

        $rsp = json_encode($response);
        $eTag = sha1($rsp);

        // 不使用 abort(304)，避免异常路径
        if ($request->header('If-None-Match') === $eTag) {
            return response('', 304)->header('ETag', "\"{$eTag}\"");
        }

        return response($response)->header('ETag', "\"{$eTag}\"");
    }
}

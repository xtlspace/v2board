<?php

namespace App\Protocols;

use App\Utils\Helper;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Yaml\Yaml;

class ClashMeta
{
    public $flag = 'meta';
    public $flags = ['clash', 'mihomo', 'verge', 'stash'];
    private $servers;
    private $user;

    public function __construct($user, $servers)
    {
        $this->user = $user;
        $this->servers = $servers;
    }

    public function handle($defaultConfigPath = null, $customConfigPath = null)
    {
        $servers = $this->servers;
        $user = $this->user;
        $appName = config('v2board.app_name', 'V2Board');
        header("subscription-userinfo: upload={$user['u']}; download={$user['d']}; total={$user['transfer_enable']}; expire={$user['expired_at']}");
        header('profile-update-interval: 24');
        header("content-disposition:attachment;filename*=UTF-8''".rawurlencode($appName));
        $defaultConfig = $defaultConfigPath ?: base_path() . '/resources/rules/default.clash.yaml';
        $customConfig = $customConfigPath ?: base_path() . '/resources/rules/custom.clash.yaml';
        if (\File::exists($customConfig)) {
            $config = Yaml::parseFile($customConfig);
        } else {
            $config = Yaml::parseFile($defaultConfig);
        }
        $proxy = [];
        $proxies = [];

        foreach ($servers as $item) {
            // Singbox-style inline adaptation: unwrap v2node
            if (($item['type'] ?? null) === 'v2node' && isset($item['protocol'])) {
                $item['type'] = $item['protocol'];
            }
            switch ($item['type']) {
                case 'shadowsocks':
                    $proxy[] = self::buildShadowsocks($user['uuid'], $item);
                    $proxies[] = $item['name'];
                    break;
                case 'vless':
                    $proxy[] = self::buildVless($user['uuid'], $item);
                    $proxies[] = $item['name'];
                    break;
                case 'tuic':
                    $proxy[] = self::buildTuic($user['uuid'], $item);
                    $proxies[] = $item['name'];
                    break;
                case 'anytls':
                    $proxy[] = self::buildAnyTLS($user['uuid'], $item);
                    $proxies[] = $item['name'];
                    break;
                case 'hysteria':
                    $proxy[] = self::buildHysteria($user['uuid'], $item);
                    $proxies[] = $item['name'];
                    break;
                case 'hysteria2':
                    $proxy[] = $this->buildHysteria2($user['uuid'], $item);
                    $proxies[] = $item['name'];
                    break;
            }
        }

        $dialerClones = [];
        if ((int) config('v2board.dialer_proxy_enable', 0) === 1) {
            $userId = (int) ($user['id'] ?? 0);
            if ($userId > 0) {
                $rules = [];
                try {
                    $rules = DB::table('v2_user_dialer_proxy')
                        ->where('user_id', $userId)
                        ->get(['in_node_id', 'out_node_id']);
                } catch (\Throwable $e) {
                    $rules = [];
                }
                if (count($rules) > 0) {
                    $nodeIds = [];
                    foreach ($rules as $rule) {
                        $nodeIds[(int) $rule->in_node_id] = true;
                        $nodeIds[(int) $rule->out_node_id] = true;
                    }
                    $names = DB::table('v2_server_v2node')
                        ->whereIn('id', array_keys($nodeIds))
                        ->pluck('name', 'id');

                    $originalNames = $proxies;
                    $nameToIndex = array_flip($originalNames);
                    $usedNames = array_flip($originalNames);

                    foreach ($rules as $rule) {
                        $inName = $names[(int) $rule->in_node_id] ?? null;
                        $outName = $names[(int) $rule->out_node_id] ?? null;
                        if (!$inName || !$outName) {
                            continue;
                        }
                        // 入口、出口都必须是原始节点，组合节点不能再次参与
                        if (!in_array($inName, $originalNames, true) || !isset($nameToIndex[$outName])) {
                            continue;
                        }
                        $baseIndex = $nameToIndex[$outName];
                        $baseType = $proxy[$baseIndex]['type'] ?? '';
                        if (!in_array($baseType, ['ss', 'vless', 'anytls'], true)) {
                            continue;
                        }

                        $newName = $outName . '(' . $inName . ')';
                        $suffix = 2;
                        while (isset($usedNames[$newName])) {
                            $newName = $outName . '(' . $inName . ')#' . $suffix;
                            $suffix++;
                        }
                        $usedNames[$newName] = true;
                        $dialerClones[$baseIndex][] = [
                            'name' => $newName,
                            'dialer' => $inName,
                        ];
                    }
                }
            }
        }

        if (!empty($dialerClones)) {
            $newProxy = [];
            $newNames = [];
            foreach ($proxy as $index => $node) {
                $newProxy[] = $node;
                $newNames[] = $node['name'];
                if (!isset($dialerClones[$index])) {
                    continue;
                }
                foreach ($dialerClones[$index] as $cloneInfo) {
                    $clone = $node;
                    $clone['name'] = $cloneInfo['name'];
                    $clone['dialer-proxy'] = $cloneInfo['dialer'];
                    $newProxy[] = $clone;
                    $newNames[] = $cloneInfo['name'];
                }
            }
            $proxy = $newProxy;
            $proxies = $newNames;
        }

	#$config['proxies'] = array_merge($config['proxies'] ? $config['proxies'] : [], $proxy);
	$config['proxies'] = array_merge($proxy, $config['proxies'] ?? []);
        foreach ($config['proxy-groups'] as $k => $v) {
            if (!is_array($config['proxy-groups'][$k]['proxies'])) $config['proxy-groups'][$k]['proxies'] = [];
            $isFilter = false;
            foreach ($config['proxy-groups'][$k]['proxies'] as $src) {
                foreach ($proxies as $dst) {
                    if (!$this->isRegex($src)) continue;
                    $isFilter = true;
                    $config['proxy-groups'][$k]['proxies'] = array_values(array_diff($config['proxy-groups'][$k]['proxies'], [$src]));
                    if ($this->isMatch($src, $dst)) {
                        array_push($config['proxy-groups'][$k]['proxies'], $dst);
                    }
                }
                if ($isFilter) continue;
            }
            if ($isFilter) continue;
            $config['proxy-groups'][$k]['proxies'] = array_merge($config['proxy-groups'][$k]['proxies'], $proxies);
        }
        $config['proxy-groups'] = array_filter($config['proxy-groups'], function($group) {
            return $group['proxies'];
        });
        $config['proxy-groups'] = array_values($config['proxy-groups']);
        // Force the current subscription domain to be a direct rule
        //$subsDomain = $_SERVER['HTTP_HOST'];
        //if ($subsDomain) {
        //    array_unshift($config['rules'], "DOMAIN,{$subsDomain},DIRECT");
        //}

        $yaml = Yaml::dump($config, 2, 4, Yaml::DUMP_EMPTY_ARRAY_AS_SEQUENCE);
        $yaml = str_replace('$app_name', config('v2board.app_name', 'V2Board'), $yaml);
        return $yaml;
    }

    public static function buildShadowsocks($password, $server)
    {
        if ($server['cipher'] === '2022-blake3-aes-128-gcm') {
            $serverKey = Helper::getServerKey($server['created_at'], 16);
            $userKey = Helper::uuidToBase64($password, 16);
            $password = "{$serverKey}:{$userKey}";
        }
        if ($server['cipher'] === '2022-blake3-aes-256-gcm') {
            $serverKey = Helper::getServerKey($server['created_at'], 32);
            $userKey = Helper::uuidToBase64($password, 32);
            $password = "{$serverKey}:{$userKey}";
        }
        $array = [];
        $array['name'] = $server['name'];
        $array['type'] = 'ss';
        $array['server'] = $server['host'];
        $array['port'] = $server['port'];
        $array['cipher'] = $server['cipher'];
        $array['password'] = $password;
        $array['udp'] = true;
        if (isset($server['obfs']) && $server['obfs'] === 'http') {
            $array['plugin'] = 'obfs';
            $plugin_opts = [
                'mode' => 'http'
            ];
            if (isset($server['obfs-host'])) {
                $plugin_opts['host'] = $server['obfs-host'];
            } else {
                $plugin_opts['host'] = '';
            }
            if (isset($server['obfs-path'])) {
                $plugin_opts['path'] = $server['obfs-path'];
            }
            $array['plugin-opts'] = $plugin_opts;
        } else if ((($server['network'] ?? null) === 'http') && isset(($server['network_settings'] ?? [])['Host'])) {
            // Fallback like Singbox: treat http obfs specified via network_settings
            $array['plugin'] = 'obfs';
            $networkSettings = $server['network_settings'];
            $plugin_opts = [
                'mode' => 'http',
                'host' => ($networkSettings['Host'] ?? ''),
            ];
            if (isset($networkSettings['path'])) {
                $plugin_opts['path'] = $networkSettings['path'];
            }
            $array['plugin-opts'] = $plugin_opts;
        }
        return $array;
    }

    public static function buildVless($uuid, $server)
    {
        $array = [];
        $array['name'] = $server['name'];
        $array['type'] = 'vless';
        $array['server'] = $server['host'];
        $array['port'] = $server['port'];
        $array['uuid'] = $uuid;
        $array['udp'] = true;
		$array['mptcp'] = true;

        if (!empty($server['flow'])) {
            $array['flow'] = $server['flow'];
        }

        if ($server['tls']) {
            $array['tls'] = true;
            $tlsSettings = $server['tls_settings'] ?? [];
            $array['skip-cert-verify'] = ($tlsSettings['allow_insecure'] ?? 0) == 1 ? true : false;
            $array['client-fingerprint'] = !empty($tlsSettings['fingerprint']) ? $tlsSettings['fingerprint'] : 'chrome';
            if ($tlsSettings) {
                if (isset($tlsSettings['server_name']) && !empty($tlsSettings['server_name']))
                   $array['servername'] = $tlsSettings['server_name'];
                if ($server['tls'] == 2) {
                   $array['reality-opts'] = [];
                   $array['reality-opts']['public-key'] = $tlsSettings['public_key'];
                   $array['reality-opts']['short-id'] = $tlsSettings['short_id'];
				   $array['reality-opts']['support-x25519mlkem768'] = true;
                }
                if (!empty($tlsSettings['ech'])) {
                    if ($tlsSettings['ech'] === 'cloudflare') {
                        $array['ech-opts'] = [
                            'enable' => true,
                            'query-server-name' => 'cloudflare-ech.com'
                        ];
                    } elseif ($tlsSettings['ech'] === 'custom' && !empty($tlsSettings['ech_config'])) {
                        $array['ech-opts'] = [
                            'enable' => true,
                            'config' => is_array($tlsSettings['ech_config']) ? $tlsSettings['ech_config'] : [$tlsSettings['ech_config']]
                        ];
                    }
                }
            }
        }

        if ($server['network'] === 'tcp') {
            $tcpSettings = $server['network_settings'] ?? [];
            if (($tcpSettings['header']['type'] ?? null) === 'http') {
                $array['network'] = 'http';
                $request = $tcpSettings['header']['request'] ?? [];
                if (!empty($request['method']) && is_string($request['method'])) {
                    $array['http-opts']['method'] = $request['method'];
                }
                if (isset($request['path']) && $request['path'] !== '') {
                    $paths = is_array($request['path']) ? array_values($request['path']) : [$request['path']];
                    $paths = array_values(array_filter(array_map('strval', $paths), function ($item) {
                        return $item !== '';
                    }));
                    if (!empty($paths)) {
                        $array['http-opts']['path'] = $paths;
                    }
                }
                $httpHost = null;
                if (isset($request['headers']) && is_array($request['headers'])) {
                    foreach ($request['headers'] as $name => $value) {
                        // Clash http-opts.headers 不支持 Host，使用顶层 servername 承载 HTTP Host。
                        if (is_string($name) && strcasecmp($name, 'Host') === 0) {
                            $hostValues = is_array($value) ? $value : [$value];
                            foreach ($hostValues as $hostValue) {
                                if (is_scalar($hostValue) && trim((string) $hostValue) !== '') {
                                    $httpHost = trim((string) $hostValue);
                                    break 2;
                                }
                            }
                        }
                    }
                }
                if ($httpHost !== null) {
                    $array['servername'] = $httpHost;
                }
                if (isset($request['headers']) && is_array($request['headers'])) {
                    $headers = [];
                    foreach ($request['headers'] as $name => $value) {
                        if (!is_string($name) || $name === '' || $value === null
                            || strcasecmp($name, 'User-Agent') === 0
                            || strcasecmp($name, 'Host') === 0) {
                            continue;
                        }
                        if (is_array($value)) {
                            $values = array_values(array_filter(array_map('strval', $value), function ($item) {
                                return $item !== '';
                            }));
                            if (!empty($values)) {
                                $headers[$name] = $values;
                            }
                        } elseif (is_scalar($value)) {
                            $headers[$name] = [(string) $value];
                        }
                    }
                    if (!empty($headers)) {
                        $array['http-opts']['headers'] = $headers;
                    }
                }
            }
        }

        if ($server['network'] === 'ws') {
            $array['network'] = 'ws';
            if ($server['network_settings']) {
                $wsSettings = $server['network_settings'];
                $array['ws-opts'] = [];
                if (isset($wsSettings['path']) && !empty($wsSettings['path']))
                    $array['ws-opts']['path'] = $wsSettings['path'];
                if (isset($wsSettings['headers']['Host']) && !empty($wsSettings['headers']['Host']))
                    $array['ws-opts']['headers'] = ['Host' => $wsSettings['headers']['Host']];
            }
        }
        if ($server['network'] === 'grpc') {
            $array['network'] = 'grpc';
            if ($server['network_settings']) {
                $grpcSettings = $server['network_settings'];
                $array['grpc-opts'] = [];
                if (isset($grpcSettings['serviceName'])) $array['grpc-opts']['grpc-service-name'] = $grpcSettings['serviceName'];
            }
        }
        if ($server['network'] === 'xhttp') {
            $array['network'] = 'xhttp';
            if ($server['network_settings']) {
                $xhttpSettings = $server['network_settings'];
                $array['xhttp-opts'] = [];
                if (isset($xhttpSettings['path'])) $array['xhttp-opts']['path'] = $xhttpSettings['path'];
                if (isset($xhttpSettings['host'])) $array['xhttp-opts']['host'] = $xhttpSettings['host'];
                if (isset($xhttpSettings['mode'])) $array['xhttp-opts']['mode'] = $xhttpSettings['mode'];
                // 暂不支持extra
                //if (isset($xhttpSettings['extra'])) {
                    //$array['xhttp-opts']['headers'] = $xhttpSettings['extra']['headers'] ?? [];
                    //if (isset($xhttpSettings['extra']['xmux'])) {
                    //    $array['xhttp-opts']['sc-max-concurrent-posts'] = $xhttpSettings['extra']['xmux']['maxConcurrency'] ?? [];
                    //}

                //}
            }
        }

        if (isset($server['encryption']) && !empty($server['encryption']) && isset($server['encryption_settings']) && !empty($server['encryption_settings'])) {
            $encryptionSettings = $server['encryption_settings'];
            $array['encryption'] = $server['encryption'] ?? 'mlkem768x25519plus';
            $array['encryption'] .= '.' . $encryptionSettings['mode'] ?? 'native';
            $array['encryption'] .= '.' . $encryptionSettings['rtt'] ?? '1rtt';
            if (isset($encryptionSettings['client_padding']) && !empty($encryptionSettings['client_padding'])) {
                $array['encryption'] .= '.' . $encryptionSettings['client_padding'];
            }
            $array['encryption'] .= '.' . $encryptionSettings['password'] ?? '';
        }

        return $array;
    }

    public static function buildTuic($password, $server)
    {
        $array = [
            'name' => $server['name'],
            'type' => 'tuic',
            'server' => $server['host'],
            'port' => $server['port'],
            'uuid' => $password,
            'password' => $password,
            'alpn' => ['h3'],
            'fast-open' => true,
			'heartbeat-interval' =>  '5000',
			'request-timeout' =>  '4000',
            'disable-sni' => $server['disable_sni'] ? true : false,
            'reduce-rtt' => $server['zero_rtt_handshake'] ? true : false,
            'udp-relay-mode' => $server['udp_relay_mode'] ?? 'native',
            'congestion-controller' => $server['congestion_control'] ?? 'cubic',
        ];
        if (($server['congestion_control'] ?? 'cubic') === 'bbr' && !empty($server['bbr_profile'])) {
            $array['bbr-profile'] = $server['bbr_profile'];
        }
        $tlsSettings = $server['tls_settings'] ?? [];
        $array['skip-cert-verify'] = ($server['insecure'] ?? ($tlsSettings['allow_insecure'] ?? 0)) == 1 ? true : false;
        $array['sni'] = $server['server_name'] ?? ($tlsSettings['server_name'] ?? '');

        return $array;
    }

    public static function buildAnyTLS($password, $server)
    {
        $array = [
            'name' => $server['name'],
            'type' => 'anytls',
            'server' => $server['host'],
            'port' => $server['port'],
            'password' => $password,
            'client-fingerprint' => 'chrome',
            'udp' => true,
			'mptcp' => true,
            'alpn' => [
                'h2',
                'http/1.1',
            ],
        ];
        $tlsSettings = $server['tls_settings'] ?? [];
        $array['sni'] = $server['server_name'] ?? ($tlsSettings['server_name'] ?? '');
        $array['skip-cert-verify'] = ($server['insecure'] ?? ($tlsSettings['allow_insecure'] ?? 0)) == 1 ? true : false;
        return $array;
    }

    public static function buildHysteria($password, $server)
    {
        $array = [];
        $array['name'] = $server['name'];
        $array['server'] = $server['host'];

        $parts = explode(",", $server['port']);
        $firstPart = $parts[0];
        if (strpos($firstPart, '-') !== false) {
            $range = explode('-', $firstPart);
            $firstPort = $range[0];
        } else {
            $firstPort = $firstPart;
        }
        $array['port'] = (int)$firstPort;
        if (count($parts) !== 1 || strpos($parts[0], '-') !== false) {
            $array['ports'] = $server['port'];
            $array['mport'] = $server['port'];
        }
        $array['udp'] = true;
        $array['skip-cert-verify'] = ($server['insecure'] ?? ($server['allow_insecure'] ?? ($server['tls_settings']['allow_insecure'] ?? 0))) == 1 ? true : false;

        if (isset($server['server_name'])) $array['sni'] = $server['server_name'];

        if ($server['version'] === 2) {
            $array['type'] = 'hysteria2';
            $array['password'] = $password;
            if (isset($server['obfs'])){
                $array['obfs'] = $server['obfs'];
                $array['obfs-password'] = $server['obfs_password'];
            }
        } else {
            $array['type'] = 'hysteria';
            $array['auth_str'] = $password;
            if (isset($server['obfs']) && isset($server['obfs_password'])){
                $array['obfs'] = $server['obfs_password'];
            }
            //Todo:完善客户端上下行
            $array['up'] = $server['down_mbps'];
            $array['down'] = $server['up_mbps'];
            $array['protocol'] = 'udp';
        }

        return $array;
    }

    private function buildHysteria2($password, $server)
    {
        $tlsSettings = $server['tls_settings'] ?? [];
        $array = [
            'name' => $server['name'],
            'type' => 'hysteria2',
            'server' => $server['host'],
            'password' => $password,
            'skip-cert-verify' => ($tlsSettings['allow_insecure'] ?? 0) == 1 ? true : false,
            'sni' => $tlsSettings['server_name'] ?? '',
            'udp' => true,
        ];
        $parts = explode(",", $server['port']);
        $firstPart = $parts[0];
        if (strpos($firstPart, '-') !== false) {
            $range = explode('-', $firstPart);
            $firstPort = $range[0];
        } else {
            $firstPort = $firstPart;
        }
        $array['port'] = (int)$firstPort;
        if (count($parts) !== 1 || strpos($parts[0], '-') !== false) {
            $array['ports'] = $server['port'];
            $array['mport'] = $server['port'];
        }
        if (isset($server['obfs'])){
            $array['obfs'] = $server['obfs'];
            $array['obfs-password'] = $server['obfs_password'];
        }
        if (($server['congestion'] ?? 'bbr') !== 'brutal' && !empty($server['bbr_profile'])) {
            $array['bbr-profile'] = $server['bbr_profile'];
        }
        return $array;
    }

    private function isMatch($exp, $str)
    {
        return @preg_match($exp, $str);
    }

    private function isRegex($exp)
    {
        return @preg_match($exp, '') !== false;
    }
}

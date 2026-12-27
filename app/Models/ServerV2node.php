<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServerV2node extends Model
{
    protected $table = 'v2_server_v2node';
    protected $dateFormat = 'U';
    protected $guarded = ['id'];

    public const PROTOCOL_SETTINGS_COLUMNS = [
        'vless' => 'vless_settings',
        'tuic' => 'tuic_settings',
        'hysteria2' => 'hysteria2_settings',
        'anytls' => 'anytls_settings',
        'shadowsocks' => 'shadowsocks_settings',
    ];

    public const LEGACY_PROTOCOL_COLUMNS = [
        'flow',
        'network',
        'network_settings',
        'encryption',
        'encryption_settings',
        'disable_sni',
        'udp_relay_mode',
        'zero_rtt_handshake',
        'congestion_control',
        'bbr_profile',
        'congestion',
        'cipher',
        'up_mbps',
        'down_mbps',
        'obfs',
        'obfs_password',
        'padding_scheme',
    ];

    protected $casts = [
        'created_at' => 'timestamp',
        'updated_at' => 'timestamp',
        'access_type' => 'integer',
        'accept_proxy_protocol' => 'integer',
        'group_id' => 'array',
        'route_id' => 'array',
        'tags' => 'array',
        'tls_settings' => 'array',
        'vless_settings' => 'array',
        'tuic_settings' => 'array',
        'hysteria2_settings' => 'array',
        'anytls_settings' => 'array',
        'shadowsocks_settings' => 'array',
    ];

    public static function defaultProtocolSettings(string $protocol): array
    {
        switch ($protocol) {
            case 'vless':
                return [
                    'flow' => null,
                    'network' => 'tcp',
                    'network_settings' => null,
                    'encryption' => null,
                    'encryption_settings' => null,
                ];
            case 'tuic':
                return [
                    'disable_sni' => 0,
                    'udp_relay_mode' => 'native',
                    'zero_rtt_handshake' => 0,
                    'congestion_control' => 'cubic',
                    'bbr_profile' => 'standard',
                ];
            case 'hysteria2':
                return [
                    'up_mbps' => 0,
                    'down_mbps' => 0,
                    'obfs' => null,
                    'obfs_password' => null,
                    'congestion' => 'bbr',
                    'bbr_profile' => 'standard',
                ];
            case 'anytls':
                return [
                    'network' => 'tcp',
                    'network_settings' => null,
                    'padding_scheme' => null,
                ];
            case 'shadowsocks':
                return [
                    'cipher' => 'aes-128-gcm',
                    'network' => 'tcp',
                    'network_settings' => null,
                ];
            default:
                return [];
        }
    }

    public function getProtocolSettings(): array
    {
        $defaults = self::defaultProtocolSettings((string) $this->protocol);
        $column = self::PROTOCOL_SETTINGS_COLUMNS[(string) $this->protocol] ?? null;
        if (!$column) {
            return $defaults;
        }
        $settings = $this->getAttribute($column);
        if (is_string($settings)) {
            $decoded = json_decode($settings, true);
            $settings = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($settings)) {
            $settings = [];
        }
        return array_merge($defaults, $settings);
    }

    public function toFlatArray(): array
    {
        $data = $this->toArray();
        $hidden = array_merge(self::LEGACY_PROTOCOL_COLUMNS, array_values(self::PROTOCOL_SETTINGS_COLUMNS));
        foreach ($hidden as $column) {
            unset($data[$column]);
        }
        $settings = $this->getProtocolSettings();
        $flat = array_merge($data, $settings);
        if (!array_key_exists('network', $flat)) {
            $flat['network'] = 'tcp';
        }
        if (!array_key_exists('network_settings', $flat)) {
            $flat['network_settings'] = null;
        }
        return $flat;
    }
}

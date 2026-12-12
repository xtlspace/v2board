<?php

namespace App\Services;

use App\Models\ServerV2node;
use App\Utils\CacheKey;
use App\Utils\GeoCoordinates;
use App\Utils\IPLocation;
use App\Utils\IpNormalizer;
use Illuminate\Support\Facades\Cache;

/**
 * 汇总节点上报 IP 的归属地，供首页地球展示。
 *
 * 优先使用节点上报 IP；没有上报 IP 时按节点名称中的国家 / 城市兜底定位。
 * 仅返回城市级经纬度和节点名称，不暴露 IP / ISP。
 */
class NodeLocationService
{
    private const CACHE_KEY = 'GUEST_NODE_LOCATIONS_V1';
    private const CACHE_TTL = 600;

    public function getLocations(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        $data = $this->build();
        Cache::put(self::CACHE_KEY, $data, empty($data['locations']) ? 120 : self::CACHE_TTL);
        return $data;
    }

    private function build(): array
    {
        $nodes = ServerV2node::where('show', 1)
            ->orderBy('sort', 'ASC')
            ->get(['id', 'name']);
        if ($nodes->isEmpty()) {
            return ['locations' => [], 'stats' => ['nodes' => 0, 'regions' => 0, 'online' => 0]];
        }

        try {
            $registry = new NodeIpRegistry();
            $ipNodeMap = $registry->ipNodeMap();
        } catch (\Throwable $e) {
            $ipNodeMap = [];
        }
        $nodeIps = [];
        foreach ($ipNodeMap as $ip => $nodeId) {
            $nodeIps[(int) $nodeId][] = (string) $ip;
        }

        try {
            $ipLocation = new IPLocation();
        } catch (\Throwable $e) {
            $ipLocation = null;
        }

        $groups = [];
        $seenNodes = 0;
        foreach ($nodes as $node) {
            $nodeId = (int) $node->id;
            $geo = null;
            $coords = null;

            // 优先使用节点上报 IP 的真实归属地。
            if ($ipLocation && !empty($nodeIps[$nodeId])) {
                foreach ($nodeIps[$nodeId] as $ip) {
                    if (IpNormalizer::isLan($ip)) {
                        continue;
                    }
                    $geo = Cache::remember('GUEST_NODE_IP_GEO_' . md5($ip), 86400, function () use ($ipLocation, $ip) {
                        try {
                            return $ipLocation->find($ip);
                        } catch (\Throwable $e) {
                            return null;
                        }
                    });
                    $coords = GeoCoordinates::locate(is_array($geo) ? $geo : null);
                    if ($coords) {
                        break;
                    }
                }
            }

            // 没有上报 IP 或解析失败时，按节点名称中的国家 / 城市兜底定位。
            if (!$coords) {
                $coords = GeoCoordinates::fromText((string) $node->name);
                $geo = null;
            }
            if (!$coords) {
                continue;
            }
            $seenNodes++;

            $lat = round((float) $coords['lat'], 2);
            $lng = round((float) $coords['lng'], 2);
            $key = $coords['label'] . '|' . $lat . '|' . $lng;
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'key' => md5($key),
                    'label' => $coords['label'],
                    'country' => (string) ($geo['country'] ?? ''),
                    'city' => (string) ($geo['city'] ?? $geo['region'] ?? ''),
                    'lat' => $lat,
                    'lng' => $lng,
                    'count' => 0,
                    'online' => false,
                    'nodes' => [],
                ];
            }

            $lastCheckAt = (int) Cache::get(CacheKey::get('SERVER_V2NODE_LAST_CHECK_AT', $nodeId), 0);
            $online = $lastCheckAt > 0 && (time() - $lastCheckAt) <= 300;
            $groups[$key]['count']++;
            $groups[$key]['online'] = $groups[$key]['online'] || $online;
            if (count($groups[$key]['nodes']) < 30) {
                $groups[$key]['nodes'][] = [
                    'id' => $nodeId,
                    'name' => (string) $node->name,
                    'online' => $online,
                ];
            }
        }

        $locations = array_values($groups);
        usort($locations, function ($a, $b) {
            if ($a['count'] !== $b['count']) return $b['count'] <=> $a['count'];
            return strcmp($a['label'], $b['label']);
        });

        $onlineCount = 0;
        foreach ($locations as $location) {
            $onlineCount += $location['online'] ? 1 : 0;
        }

        return [
            'locations' => $locations,
            'stats' => [
                'nodes' => $seenNodes,
                'regions' => count($locations),
                'online' => $onlineCount,
            ],
        ];
    }
}

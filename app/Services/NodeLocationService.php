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

    public function getLocations(): array
    {
        $cacheKey = $this->cacheKey();
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $data = $this->build();
        $ttl = empty($data['locations']) ? IPLocation::LOCATION_CACHE_FAIL_TTL : IPLocation::LOCATION_CACHE_TTL;
        Cache::put($cacheKey, $data, $ttl);
        return $data;
    }

    /**
     * IP 库路径 / 字段映射 / 来源变化后使用新的缓存键，避免旧解析结果残留。
     */
    private function cacheSuffix(): string
    {
        return md5(json_encode([
            (string) config('v2board.ip_db_v4_path', ''),
            (string) config('v2board.ip_db_v6_path', ''),
            (string) config('v2board.ip_db_map_v4', ''),
            (string) config('v2board.ip_db_map_v6', ''),
            (string) config('v2board.ip_lookup_source_v4', ''),
            (string) config('v2board.ip_lookup_source_v6', ''),
        ]));
    }

    private function cacheKey(): string
    {
        return self::CACHE_KEY . '_' . $this->cacheSuffix();
    }

    private function build(): array
    {
        $nodes = ServerV2node::where('show', 1)
            ->where('access_type', 0)
            ->orderBy('sort', 'ASC')
            ->get(['id', 'name']);
        if ($nodes->isEmpty()) {
            return ['locations' => [], 'stats' => ['nodes' => 0, 'regions' => 0]];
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
        $geoCachePrefix = 'GUEST_NODE_IP_GEO_' . $this->cacheSuffix() . '_';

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
                    $geoKey = $geoCachePrefix . md5($ip);
                    $geo = Cache::get($geoKey, '__miss__');
                    if ($geo === '__miss__') {
                        try {
                            $value = $ipLocation->find($ip);
                        } catch (\Throwable $e) {
                            $value = null;
                        }
                        $geo = $value === null ? false : $value;
                        $ttl = $geo === false ? IPLocation::LOCATION_CACHE_FAIL_TTL : IPLocation::LOCATION_CACHE_TTL;
                        Cache::put($geoKey, $geo, $ttl);
                    }
                    if ($geo === false) {
                        $geo = null;
                    }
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
                    'country' => (string) ($coords['country'] ?? $geo['country'] ?? ''),
                    'city' => ($coords['level'] ?? 'country') === 'city' ? $coords['label'] : '',
                    'level' => $coords['level'] ?? 'country',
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

        // 每个国家只有一个地区时显示国家；有多个地区时只显示城市，不显示国家。
        $countryRegions = [];
        foreach ($locations as $location) {
            if ($location['country'] === '' || $location['level'] !== 'city') {
                continue;
            }
            $region = $location['city'] ?: $location['label'];
            if ($region !== '') {
                $countryRegions[$location['country']][$region] = true;
            }
        }
        foreach ($locations as &$location) {
            if ($location['country'] === '') {
                continue;
            }
            $regions = $countryRegions[$location['country']] ?? [];
            if (count($regions) <= 1) {
                $location['label'] = $location['country'];
                continue;
            }
            if ($location['level'] === 'country') {
                $location['label'] = '';
            } else {
                $location['label'] = $location['city'] ?: $location['label'];
            }
        }
        unset($location);

        // 多地区国家里无法定位到城市的节点不再显示，避免出现无标签或错误国家标签。
        $locations = array_values(array_filter($locations, function ($location) {
            return $location['label'] !== '';
        }));

        // 同一国家同一标签合并，避免「日本」等国家标签重复出现。
        $merged = [];
        foreach ($locations as $location) {
            $mergeKey = $location['label'] . '|' . $location['country'];
            if (!isset($merged[$mergeKey])) {
                $merged[$mergeKey] = $location;
                continue;
            }
            $merged[$mergeKey]['count'] += $location['count'];
            $merged[$mergeKey]['online'] = $merged[$mergeKey]['online'] || $location['online'];
            foreach ($location['nodes'] as $node) {
                if (count($merged[$mergeKey]['nodes']) >= 30) {
                    break;
                }
                $merged[$mergeKey]['nodes'][] = $node;
            }
        }
        $locations = array_values($merged);

        usort($locations, function ($a, $b) {
            if ($a['count'] !== $b['count']) return $b['count'] <=> $a['count'];
            return strcmp($a['label'], $b['label']);
        });

        return [
            'locations' => $locations,
            'stats' => [
                'nodes' => $seenNodes,
                'regions' => count($locations),
            ],
        ];
    }
}

<?php

namespace App\Console\Commands;

use App\Services\NodeIpRegistry;
use App\Utils\IpNormalizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackfillSubLogNodeIp extends Command
{
    protected $signature = 'v2board:backfill-sub-log-node-ip';

    protected $description = '为历史订阅记录补充节点 IP 标记';

    public function handle()
    {
        if (!Schema::hasColumn('v2_sub_log', 'node_ip_id')) {
            $this->error('请先执行数据库更新，添加 v2_sub_log.node_ip_id 字段');
            return self::FAILURE;
        }

        $ipNodeMap = [];

        try {
            foreach ((new NodeIpRegistry())->ipNodeMap() as $ip => $nodeId) {
                $canonical = IpNormalizer::canonical((string) $ip);
                $nodeId = (int) $nodeId;
                if ($canonical !== null && $nodeId > 0) {
                    $ipNodeMap[$canonical] = $nodeId;
                }
            }
        } catch (\Throwable $e) {
            // 节点 IP 缓存不可用时继续使用在线记录中的节点 IP 映射
        }

        DB::table('v2_alive_ip_history')
            ->whereNotNull('alive_ip_node_id')
            ->where('alive_ip_node_id', '>', 0)
            ->select('id', 'ip', 'alive_ip_node_id')
            ->orderBy('id')
            ->chunkById(1000, function ($rows) use (&$ipNodeMap) {
                foreach ($rows as $row) {
                    $canonical = IpNormalizer::canonical((string) $row->ip);
                    $nodeId = (int) $row->alive_ip_node_id;
                    if ($canonical !== null && $nodeId > 0 && !isset($ipNodeMap[$canonical])) {
                        $ipNodeMap[$canonical] = $nodeId;
                    }
                }
            });

        $updated = 0;
        if (!empty($ipNodeMap)) {
            DB::table('v2_sub_log')
                ->whereNull('node_ip_id')
                ->select('id', 'ip')
                ->orderBy('id')
                ->chunkById(1000, function ($rows) use (&$updated, $ipNodeMap) {
                    $groups = [];
                    foreach ($rows as $row) {
                        $canonical = IpNormalizer::canonical((string) $row->ip);
                        if ($canonical !== null && isset($ipNodeMap[$canonical])) {
                            $groups[$ipNodeMap[$canonical]][] = (int) $row->id;
                        }
                    }
                    foreach ($groups as $nodeId => $ids) {
                        foreach (array_chunk($ids, 500) as $chunk) {
                            $updated += DB::table('v2_sub_log')
                                ->whereNull('node_ip_id')
                                ->whereIn('id', $chunk)
                                ->update(['node_ip_id' => (int) $nodeId]);
                        }
                    }
                });
        }

        if ($updated > 0) {
            try {
                Cache::forever('risk_ignore_version', microtime(true));
            } catch (\Throwable $e) {
                // 风险筛查缓存最多 60 秒后自动刷新
            }
        }

        $this->info('已标记 ' . $updated . ' 条订阅记录');

        return self::SUCCESS;
    }
}

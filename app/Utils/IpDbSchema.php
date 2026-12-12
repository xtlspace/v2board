<?php

namespace App\Utils;

/**
 * 按后台配置的字段映射解析 IP 库 region 字符串。
 *
 * 映射示例：
 * - ip2region：|国家|省份|城市||ISP|
 * - ipdata：国家|省份|城市|ISP|||
 * - 旧版 ip2region：国家||省份|城市|ISP
 *
 * 也可直接填写完整字段名，程序只取国家 / 省份 / 城市 / ISP，其余字段自动忽略。
 */
class IpDbSchema
{
    public const DEFAULT_MAP = '国家|省份|城市|ISP';

    private const ALIASES = [
        '国家' => 'country',
        'country' => 'country',
        '省份' => 'region',
        '省' => 'region',
        '州' => 'region',
        'province' => 'region',
        'region' => 'region',
        '城市' => 'city',
        'city' => 'city',
        'isp' => 'isp',
        '运营商' => 'isp',
    ];

    private const IGNORED = [
        '大洲', '洲', 'continent',
        '区域', '区县', 'district',
        '补充', '补充信息', '备注',
        'asn', 'as', '组织', '机构', 'org', 'organization',
        '国家代码', '国家编码', '编码', 'code', 'country_code',
    ];

    private const PLACEHOLDERS = ['0', '-', '—', '保留', '内网IP', '未知', 'null', 'N/A', 'N/a'];

    /**
     * 将原始 region 字符串按映射解析为统一字段。
     * 映射为空或无效时使用默认映射：国家|省份|城市|ISP
     */
    public static function parse(string $region, string $map = ''): array
    {
        $positions = self::positions($map);
        if ($positions === []) {
            $positions = self::positions(self::DEFAULT_MAP);
        }

        $fields = explode('|', trim($region));
        $result = [
            'country' => '',
            'region' => '',
            'city' => '',
            'isp' => '',
        ];
        foreach ($positions as $index => $field) {
            $value = self::clean($fields[$index] ?? '');
            if ($value !== '' && $result[$field] === '') {
                $result[$field] = $value;
            }
        }
        return $result;
    }

    /**
     * 校验字段映射，返回错误信息；空映射和合法映射返回 null。
     */
    public static function validate(string $map): ?string
    {
        $seen = [];
        foreach (self::segments($map) as $index => $token) {
            if ($token === '') {
                continue;
            }
            $field = self::fieldFor($token);
            if ($field === null) {
                return '第 ' . ($index + 1) . ' 段字段「' . $token . '」无效，仅支持：国家、省份、城市、ISP，其余字段可留空';
            }
            if ($field === '') {
                continue;
            }
            if (isset($seen[$field])) {
                return '字段「' . $token . '」重复';
            }
            $seen[$field] = true;
        }
        if ($seen === [] && trim($map) !== '') {
            return '至少填写一个国家、省份、城市或 ISP 字段';
        }
        return null;
    }

    /**
     * @return array<int, string> 原始字段下标 => 统一字段名
     */
    private static function positions(string $map): array
    {
        $positions = [];
        $used = [];
        foreach (self::segments($map) as $index => $token) {
            if ($token === '') {
                continue;
            }
            $field = self::fieldFor($token);
            if ($field === null || $field === '' || isset($used[$field])) {
                continue;
            }
            $positions[$index] = $field;
            $used[$field] = true;
        }
        return $positions;
    }

    private static function segments(string $map): array
    {
        $map = str_replace('｜', '|', trim($map));
        if ($map === '') {
            return [];
        }
        return array_map('trim', explode('|', $map));
    }

    private static function fieldFor(string $token): ?string
    {
        $token = strtolower(trim($token));
        if (in_array($token, self::IGNORED, true)) {
            return '';
        }
        return self::ALIASES[$token] ?? null;
    }

    private static function clean(string $value): string
    {
        $value = trim($value);
        return in_array($value, self::PLACEHOLDERS, true) ? '' : $value;
    }
}

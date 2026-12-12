<?php

namespace App\Utils;

/**
 * 将 IP 归属地（国家 / 省 / 城市）映射为地球上的经纬度。
 *
 * 离线数据，避免首页依赖第三方地理编码服务。匹配不到城市时回退到国家中心点。
 */
class GeoCoordinates
{
    private const CITIES = [
        [['香港', 'hongkong', 'hong kong'], 22.32, 114.17, '香港'],
        [['澳门', 'macau', 'macao'], 22.20, 113.54, '澳门'],
        [['台北', 'taipei'], 25.03, 121.57, '台北'],
        [['新北', 'new taipei'], 25.01, 121.46, '新北'],
        [['台中', 'taichung'], 24.15, 120.68, '台中'],
        [['高雄', 'kaohsiung'], 22.63, 120.30, '高雄'],
        [['东京', 'tokyo'], 35.68, 139.69, '东京'],
        [['大阪', 'osaka'], 34.69, 135.50, '大阪'],
        [['名古屋', 'nagoya'], 35.18, 136.91, '名古屋'],
        [['福冈', 'fukuoka'], 33.59, 130.40, '福冈'],
        [['札幌', 'sapporo'], 43.06, 141.35, '札幌'],
        [['首尔', 'seoul'], 37.57, 126.98, '首尔'],
        [['釜山', 'busan'], 35.18, 129.08, '釜山'],
        [['新加坡', 'singapore'], 1.35, 103.82, '新加坡'],
        [['吉隆坡', 'kuala lumpur'], 3.14, 101.69, '吉隆坡'],
        [['曼谷', 'bangkok'], 13.76, 100.50, '曼谷'],
        [['胡志明市', 'ho chi minh', 'saigon'], 10.82, 106.63, '胡志明市'],
        [['河内', 'hanoi'], 21.03, 105.85, '河内'],
        [['雅加达', 'jakarta'], -6.20, 106.85, '雅加达'],
        [['马尼拉', 'manila'], 14.60, 120.98, '马尼拉'],
        [['孟买', 'mumbai', 'bombay'], 19.08, 72.88, '孟买'],
        [['新德里', 'new delhi', 'delhi'], 28.61, 77.21, '新德里'],
        [['班加罗尔', 'bangalore', 'bengaluru'], 12.97, 77.59, '班加罗尔'],
        [['迪拜', 'dubai'], 25.20, 55.27, '迪拜'],
        [['阿布扎比', 'abu dhabi'], 24.45, 54.38, '阿布扎比'],
        [['特拉维夫', 'tel aviv'], 32.09, 34.78, '特拉维夫'],
        [['伊斯坦布尔', 'istanbul'], 41.01, 28.98, '伊斯坦布尔'],
        [['利雅得', 'riyadh'], 24.71, 46.68, '利雅得'],
        [['多哈', 'doha'], 25.29, 51.53, '多哈'],
        [['北京', 'beijing'], 39.90, 116.40, '北京'],
        [['上海', 'shanghai'], 31.23, 121.47, '上海'],
        [['广州', 'guangzhou'], 23.13, 113.26, '广州'],
        [['深圳', 'shenzhen'], 22.54, 114.06, '深圳'],
        [['杭州', 'hangzhou'], 30.27, 120.15, '杭州'],
        [['南京', 'nanjing'], 32.06, 118.80, '南京'],
        [['成都', 'chengdu'], 30.57, 104.07, '成都'],
        [['重庆', 'chongqing'], 29.56, 106.55, '重庆'],
        [['武汉', 'wuhan'], 30.59, 114.31, '武汉'],
        [['西安', 'xian', "xi'an"], 34.34, 108.94, '西安'],
        [['天津', 'tianjin'], 39.34, 117.36, '天津'],
        [['苏州', 'suzhou'], 31.30, 120.58, '苏州'],
        [['青岛', 'qingdao'], 36.07, 120.38, '青岛'],
        [['大连', 'dalian'], 38.91, 121.61, '大连'],
        [['厦门', 'xiamen'], 24.48, 118.09, '厦门'],
        [['福州', 'fuzhou'], 26.07, 119.30, '福州'],
        [['长沙', 'changsha'], 28.23, 112.94, '长沙'],
        [['郑州', 'zhengzhou'], 34.75, 113.62, '郑州'],
        [['济南', 'jinan'], 36.65, 117.12, '济南'],
        [['合肥', 'hefei'], 31.82, 117.23, '合肥'],
        [['南昌', 'nanchang'], 28.68, 115.86, '南昌'],
        [['昆明', 'kunming'], 25.04, 102.71, '昆明'],
        [['贵阳', 'guiyang'], 26.65, 106.63, '贵阳'],
        [['南宁', 'nanning'], 22.82, 108.32, '南宁'],
        [['海口', 'haikou'], 20.04, 110.20, '海口'],
        [['乌鲁木齐', 'urumqi'], 43.83, 87.62, '乌鲁木齐'],
        [['兰州', 'lanzhou'], 36.06, 103.83, '兰州'],
        [['呼和浩特', 'hohhot'], 40.84, 111.75, '呼和浩特'],
        [['沈阳', 'shenyang'], 41.80, 123.43, '沈阳'],
        [['长春', 'changchun'], 43.82, 125.32, '长春'],
        [['哈尔滨', 'harbin'], 45.80, 126.53, '哈尔滨'],
        [['洛杉矶', 'los angeles', '美国la'], 34.05, -118.24, '洛杉矶'],
        [['拉斯维加斯', 'las vegas', 'lasvegas', '拉城'], 36.17, -115.14, '拉斯维加斯'],
        [['圣何塞', 'san jose', '硅谷', 'silicon valley'], 37.34, -121.89, '圣何塞'],
        [['弗里蒙特', 'fremont'], 37.55, -121.99, '弗里蒙特'],
        [['旧金山', 'san francisco'], 37.77, -122.42, '旧金山'],
        [['西雅图', 'seattle'], 47.61, -122.33, '西雅图'],
        [['达拉斯', 'dallas'], 32.78, -96.80, '达拉斯'],
        [['芝加哥', 'chicago'], 41.88, -87.63, '芝加哥'],
        [['纽约', 'new york'], 40.71, -74.01, '纽约'],
        [['阿什本', 'ashburn'], 39.04, -77.49, '阿什本'],
        [['亚特兰大', 'atlanta'], 33.75, -84.39, '亚特兰大'],
        [['迈阿密', 'miami'], 25.76, -80.19, '迈阿密'],
        [['凤凰城', 'phoenix'], 33.45, -112.07, '凤凰城'],
        [['多伦多', 'toronto'], 43.65, -79.38, '多伦多'],
        [['蒙特利尔', 'montreal'], 45.50, -73.57, '蒙特利尔'],
        [['温哥华', 'vancouver'], 49.28, -123.12, '温哥华'],
        [['圣保罗', 'sao paulo', 'são paulo'], -23.55, -46.63, '圣保罗'],
        [['圣地亚哥', 'santiago'], -33.45, -70.67, '圣地亚哥'],
        [['布宜诺斯艾利斯', 'buenos aires'], -34.60, -58.38, '布宜诺斯艾利斯'],
        [['伦敦', 'london'], 51.51, -0.13, '伦敦'],
        [['曼彻斯特', 'manchester'], 53.48, -2.24, '曼彻斯特'],
        [['阿姆斯特丹', 'amsterdam'], 52.37, 4.90, '阿姆斯特丹'],
        [['法兰克福', 'frankfurt'], 50.11, 8.68, '法兰克福'],
        [['柏林', 'berlin'], 52.52, 13.40, '柏林'],
        [['慕尼黑', 'munich', 'münchen'], 48.14, 11.58, '慕尼黑'],
        [['巴黎', 'paris'], 48.86, 2.35, '巴黎'],
        [['马赛', 'marseille'], 43.30, 5.37, '马赛'],
        [['马德里', 'madrid'], 40.42, -3.70, '马德里'],
        [['巴塞罗那', 'barcelona'], 41.39, 2.17, '巴塞罗那'],
        [['米兰', 'milan', 'milano'], 45.46, 9.19, '米兰'],
        [['罗马', 'rome', 'roma'], 41.90, 12.50, '罗马'],
        [['苏黎世', 'zurich', 'zürich'], 47.38, 8.54, '苏黎世'],
        [['日内瓦', 'geneva'], 46.20, 6.14, '日内瓦'],
        [['维也纳', 'vienna', 'wien'], 48.21, 16.37, '维也纳'],
        [['布鲁塞尔', 'brussels'], 50.85, 4.35, '布鲁塞尔'],
        [['卢森堡', 'luxembourg'], 49.61, 6.13, '卢森堡'],
        [['斯德哥尔摩', 'stockholm'], 59.33, 18.07, '斯德哥尔摩'],
        [['赫尔辛基', 'helsinki'], 60.17, 24.94, '赫尔辛基'],
        [['奥斯陆', 'oslo'], 59.91, 10.75, '奥斯陆'],
        [['哥本哈根', 'copenhagen'], 55.68, 12.57, '哥本哈根'],
        [['都柏林', 'dublin'], 53.35, -6.26, '都柏林'],
        [['华沙', 'warsaw'], 52.23, 21.01, '华沙'],
        [['布拉格', 'prague'], 50.08, 14.44, '布拉格'],
        [['布达佩斯', 'budapest'], 47.50, 19.04, '布达佩斯'],
        [['布加勒斯特', 'bucharest'], 44.43, 26.10, '布加勒斯特'],
        [['索菲亚', 'sofia'], 42.70, 23.32, '索菲亚'],
        [['雅典', 'athens'], 37.98, 23.73, '雅典'],
        [['基辅', 'kyiv', 'kiev'], 50.45, 30.52, '基辅'],
        [['莫斯科', 'moscow'], 55.76, 37.62, '莫斯科'],
        [['新西伯利亚', 'novosibirsk', '西伯利亚', 'siberia'], 55.03, 82.92, '新西伯利亚'],
        [['圣彼得堡', 'saint petersburg', 'st petersburg'], 59.93, 30.36, '圣彼得堡'],
        [['悉尼', 'sydney'], -33.87, 151.21, '悉尼'],
        [['墨尔本', 'melbourne'], -37.81, 144.96, '墨尔本'],
        [['布里斯班', 'brisbane'], -27.47, 153.03, '布里斯班'],
        [['奥克兰', 'auckland'], -36.85, 174.76, '奥克兰'],
        [['开普敦', 'cape town'], -33.92, 18.42, '开普敦'],
        [['约翰内斯堡', 'johannesburg'], -26.20, 28.05, '约翰内斯堡'],
    ];

    private const COUNTRIES = [
        [['中国香港', '香港', 'hong kong', 'hongkong', 'hk'], 22.32, 114.17, '中国香港'],
        [['中国澳门', '澳门', 'macau', 'macao', 'mo'], 22.20, 113.54, '中国澳门'],
        [['中国台湾', '台湾', 'taiwan', 'tw'], 23.70, 120.96, '中国台湾'],
        [['中国', 'china', 'cn'], 35.86, 104.20, '中国'],
        [['日本', 'japan', 'jp'], 36.20, 138.25, '日本'],
        [['韩国', 'south korea', 'korea', 'kr'], 36.50, 127.80, '韩国'],
        [['朝鲜', 'north korea'], 40.34, 127.51, '朝鲜'],
        [['新加坡', 'singapore', 'sg'], 1.35, 103.82, '新加坡'],
        [['马来西亚', 'malaysia', 'my'], 4.21, 101.98, '马来西亚'],
        [['泰国', 'thailand', 'th'], 15.87, 100.99, '泰国'],
        [['越南', 'vietnam', 'vn'], 14.06, 108.28, '越南'],
        [['印度尼西亚', 'indonesia', 'id'], -0.79, 113.92, '印度尼西亚'],
        [['菲律宾', 'philippines', 'ph'], 12.88, 121.77, '菲律宾'],
        [['印度', 'india', 'in'], 20.59, 78.96, '印度'],
        [['巴基斯坦', 'pakistan'], 30.38, 69.35, '巴基斯坦'],
        [['孟加拉国', 'bangladesh'], 23.68, 90.36, '孟加拉国'],
        [['阿联酋', 'united arab emirates', 'uae', 'ae'], 23.42, 53.85, '阿联酋'],
        [['沙特阿拉伯', 'saudi arabia', 'sa'], 23.89, 45.08, '沙特阿拉伯'],
        [['卡塔尔', 'qatar', 'qa'], 25.35, 51.18, '卡塔尔'],
        [['以色列', 'israel', 'il'], 31.05, 34.85, '以色列'],
        [['土耳其', 'turkey', 'tr'], 38.96, 35.24, '土耳其'],
        [['美国', 'united states', 'usa', 'us'], 39.50, -98.35, '美国'],
        [['加拿大', 'canada', 'ca'], 45.42, -75.70, '加拿大'],
        [['墨西哥', 'mexico', 'mx'], 19.43, -99.13, '墨西哥'],
        [['巴西', 'brazil', 'br'], -23.55, -46.63, '巴西'],
        [['阿根廷', 'argentina', 'ar'], -34.60, -58.38, '阿根廷'],
        [['智利', 'chile', 'cl'], -33.45, -70.67, '智利'],
        [['哥伦比亚', 'colombia', 'co'], 4.71, -74.07, '哥伦比亚'],
        [['秘鲁', 'peru', 'pe'], -12.05, -77.04, '秘鲁'],
        [['英国', 'united kingdom', 'uk', 'gb'], 51.51, -0.13, '英国'],
        [['德国', 'germany', 'de'], 50.11, 8.68, '德国'],
        [['法国', 'france', 'fr'], 48.86, 2.35, '法国'],
        [['荷兰', 'netherlands', 'nl'], 52.37, 4.90, '荷兰'],
        [['比利时', 'belgium', 'be'], 50.85, 4.35, '比利时'],
        [['卢森堡', 'luxembourg', 'lu'], 49.61, 6.13, '卢森堡'],
        [['瑞士', 'switzerland', 'ch'], 47.38, 8.54, '瑞士'],
        [['奥地利', 'austria', 'at'], 48.21, 16.37, '奥地利'],
        [['意大利', 'italy', 'it'], 45.46, 9.19, '意大利'],
        [['西班牙', 'spain', 'es'], 40.42, -3.70, '西班牙'],
        [['葡萄牙', 'portugal', 'pt'], 38.72, -9.14, '葡萄牙'],
        [['波兰', 'poland', 'pl'], 52.23, 21.01, '波兰'],
        [['捷克', 'czech republic', 'czechia', 'cz'], 50.08, 14.44, '捷克'],
        [['匈牙利', 'hungary', 'hu'], 47.50, 19.04, '匈牙利'],
        [['罗马尼亚', 'romania', 'ro'], 44.43, 26.10, '罗马尼亚'],
        [['保加利亚', 'bulgaria', 'bg'], 42.70, 23.32, '保加利亚'],
        [['希腊', 'greece', 'gr'], 37.98, 23.73, '希腊'],
        [['瑞典', 'sweden', 'se'], 59.33, 18.07, '瑞典'],
        [['挪威', 'norway', 'no'], 59.91, 10.75, '挪威'],
        [['丹麦', 'denmark', 'dk'], 55.68, 12.57, '丹麦'],
        [['芬兰', 'finland', 'fi'], 60.17, 24.94, '芬兰'],
        [['爱尔兰', 'ireland', 'ie'], 53.35, -6.26, '爱尔兰'],
        [['俄罗斯', 'russia', 'ru'], 55.76, 37.62, '俄罗斯'],
        [['乌克兰', 'ukraine', 'ua'], 50.45, 30.52, '乌克兰'],
        [['澳大利亚', 'australia', 'au'], -33.87, 151.21, '澳大利亚'],
        [['新西兰', 'new zealand', 'nz'], -36.85, 174.76, '新西兰'],
        [['南非', 'south africa', 'za'], -26.20, 28.05, '南非'],
        [['埃及', 'egypt', 'eg'], 30.04, 31.24, '埃及'],
        [['尼日利亚', 'nigeria', 'ng'], 6.52, 3.38, '尼日利亚'],
        [['肯尼亚', 'kenya', 'ke'], -1.29, 36.82, '肯尼亚'],
    ];

    /**
     * 港澳台按具体地区展示，不参与「国家 = 中国」的合并
     */
    private const SPECIAL_REGIONS = [
        [['香港', 'hong kong', 'hongkong', 'hk'], 22.32, 114.17, '香港'],
        [['澳门', '澳门特别行政区', 'macau', 'macao', 'mo'], 22.20, 113.54, '澳门'],
        [['台湾', '台湾省', 'taiwan', 'tw'], 23.70, 120.96, '台湾'],
    ];

    public static function locate(?array $info): ?array
    {
        if (!$info) {
            return null;
        }
        $city = (string) ($info['city'] ?? '');
        $region = (string) ($info['region'] ?? '');
        $country = (string) ($info['country'] ?? '');

        $special = self::match(self::SPECIAL_REGIONS, $city)
            ?? self::match(self::SPECIAL_REGIONS, $region)
            ?? self::match(self::SPECIAL_REGIONS, $country);
        if ($special) {
            return [
                'lat' => $special[0],
                'lng' => $special[1],
                'label' => $special[2],
                'level' => 'special',
                'country' => $special[2],
            ];
        }

        $countryHit = self::match(self::COUNTRIES, $country);
        $countryLabel = $countryHit ? $countryHit[2] : $country;

        foreach ([$city, $region] as $value) {
            $hit = self::match(self::CITIES, $value);
            if ($hit) {
                return [
                    'lat' => $hit[0],
                    'lng' => $hit[1],
                    'label' => $hit[2],
                    'level' => 'city',
                    'country' => $countryLabel,
                ];
            }
        }
        $hit = $countryHit;
        if ($hit) {
            return [
                'lat' => $hit[0],
                'lng' => $hit[1],
                'label' => $hit[2],
                'level' => 'country',
                'country' => $hit[2],
            ];
        }
        return null;
    }

    /**
     * 从节点名称中识别国家 / 城市，用于节点未上报 IP 时的兜底定位。
     */
    public static function fromText(string $text): ?array
    {
        $special = self::match(self::SPECIAL_REGIONS, $text);
        if ($special) {
            return [
                'lat' => $special[0],
                'lng' => $special[1],
                'label' => $special[2],
                'level' => 'special',
                'country' => $special[2],
            ];
        }

        $countryHit = self::match(self::COUNTRIES, $text);
        $countryLabel = $countryHit ? $countryHit[2] : '';
        $hit = self::match(self::CITIES, $text);
        if ($hit) {
            return [
                'lat' => $hit[0],
                'lng' => $hit[1],
                'label' => $hit[2],
                'level' => 'city',
                'country' => $countryLabel,
            ];
        }
        if ($countryHit) {
            return [
                'lat' => $countryHit[0],
                'lng' => $countryHit[1],
                'label' => $countryHit[2],
                'level' => 'country',
                'country' => $countryHit[2],
            ];
        }
        return null;
    }

    private static function match(array $table, string $value): ?array
    {
        $value = self::normalize($value);
        if ($value === '') {
            return null;
        }
        foreach ($table as [$aliases, $lat, $lng, $label]) {
            foreach ($aliases as $alias) {
                $alias = self::normalize($alias);
                if ($alias === '') {
                    continue;
                }
                if (mb_strlen($alias) <= 2) {
                    if ($value === $alias) {
                        return [$lat, $lng, $label];
                    }
                    // 中文短名称（如「香港」「东京」）允许包含匹配，英文两位代码仍要求精确匹配。
                    if (preg_match('/[\x{4e00}-\x{9fa5}]/u', $alias) && mb_strpos($value, $alias) !== false) {
                        return [$lat, $lng, $label];
                    }
                    continue;
                }
                if (mb_strpos($value, $alias) !== false) {
                    return [$lat, $lng, $label];
                }
            }
        }
        return null;
    }

    private static function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = str_replace(['澳門', '臺灣', '臺'], ['澳门', '台湾', '台'], $value);
        $value = str_replace([' ', "\t", "\n", '-', '_', '.', ',', '，', '。', '·'], '', $value);
        $value = str_replace(['特别行政区', '自治区', '市', '都', '省'], '', $value);
        return $value;
    }
}

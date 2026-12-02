<?php

namespace Config;

// 宣告 TestClientLocations 類別，將此元件的設定與操作集中在同一處。
final class TestClientLocations
{
    // 公開場館座標取自交通部觀光署。姓名由測試指令生成。
    public const POINTS = [
        '臺北市中正區襄陽路2號' => [25.042754, 121.51503],
        '臺北市大同區長安西路39號' => [25.050729, 121.51897],
        '臺北市中正區中山南路21號' => [25.034611, 121.52178],
        '臺北市中正區中山南路21之1號' => [25.036756, 121.51904],
        '臺北市中正區南海路49號' => [25.031569, 121.51119],
        '臺北市中山區中山北路三段181號' => [25.072411, 121.52481],
    ];

    // 保留原先測試門牌，再加入政府公開資料候選，重複地址沿用原有座標。
    public static function points(): array
    {
        // 取得本步驟後續使用的站點座標。
        $points = self::POINTS;
        // 將 JSON 解析為程式後續需要的 $source。
        $source = json_decode(file_get_contents(APPPATH . 'Database/Seeds/data/taipei-public-addresses.json'), true, flags: JSON_THROW_ON_ERROR);
        // 依序處理 $source 中的資料。
        foreach ($source as $row) {
            $points[$row['address']] ??= [$row['latitude'], $row['longitude']];
        }
        return $points;
    }
}

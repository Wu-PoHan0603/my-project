<?php

namespace App\Services;

use CodeIgniter\HTTP\Exceptions\HTTPException;
use Config\TestClientLocations;
use JsonException;

// 宣告 AddressGeocoder 類別，將此元件的設定與操作集中在同一處。
final class AddressGeocoder
{
    // 去除空白，將全形英數與常見臺／台寫法統一，便於比對門牌。
    public static function normalize(string $address): string
    {
        return str_replace('台', '臺', preg_replace('/\s+/u', '', mb_convert_kana($address, 'as', 'UTF-8')));
    }

    // 回傳一組緯經度欄位。無法確認單一結果時回傳空陣列。
    public function lookup(string $address, string $city = ''): array
    {
        // 取得本步驟後續使用的服務地址。
        $address = self::normalize($address);
        $city = self::normalize($city);
        // 地址已有縣市時保留原值，避免把縣市冠上兩次。
        if ($city !== '' && !str_contains($address, $city) && !preg_match('/^[^市縣]{2}[市縣]/u', $address)) {
            // 取得本步驟後續使用的服務地址。
            $address = $city . $address;
        }
        // 把門牌的「21-1 號」寫法轉成公開資料採用的「21 之 1 號」。
        $knownAddress = preg_replace('/(\d)-(\d+號)/u', '$1之$2', $address);
        // 取得本步驟後續使用的站點座標。
        $points = TestClientLocations::points();
        // 用 isset 檢查資料是否符合接下來操作需要的條件。
        if (isset($points[$knownAddress])) {
            [$lat, $lon] = $points[$knownAddress];
            return ['latitude' => $lat, 'longitude' => $lon];
        }

        // 內建門牌查無結果後，才使用部署者設定的外部服務。
        $base = rtrim(trim((string) env('careRoute.geocodingBaseUrl', '')), '/');
        if ($base === '') {
            return [];
        }
        // 只接受明確的 HTTP 或 HTTPS 服務根網址，排除帳密和查詢參數。
        $url = parse_url($base);
        // 用 isset 檢查資料是否符合接下來操作需要的條件。
        if (!isset($url['scheme'], $url['host']) || !in_array($url['scheme'], ['http', 'https'], true)
            || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])) {
            return [];
        }
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            // 只把地址交給已設定的服務，查詢結果限定在臺灣。
            $response = service('curlrequest')->get($base . '/search', [
                'query' => ['q' => $address, 'format' => 'jsonv2', 'addressdetails' => 1, 'countrycodes' => 'tw', 'limit' => 5],
                'headers' => ['User-Agent' => 'CareRoute/1.0', 'Accept-Language' => 'zh-TW'],
                'connect_timeout' => 2, 'timeout' => 5, 'allow_redirects' => false, 'http_errors' => false,
            ]);
            if ($response->getStatusCode() !== 200) {
                return [];
            }
            // 將 JSON 解析為程式後續需要的 $results。
            $results = json_decode($response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        } catch (HTTPException | JsonException) {
            return [];
        }
        // 抽出門牌號碼，避免只用相似路名就挑中錯誤位置。
        preg_match('/(\d+(?:[-之]\d+)?)號/u', $address, $number);
        // 有值時沿用原資料，缺值時才以預設值填入 $house。
        $house = str_replace('之', '-', $number[1] ?? '');
        // 以座標去重，同一位置的多個結果只計一次。
        $matches = [];
        foreach (is_array($results) ? $results : [] as $row) {
            // 有值時沿用原資料，缺值時才以預設值填入 $details。
            $details = $row['address'] ?? [];
            // 有值時沿用原資料，缺值時才以預設值填入 $road。
            $road = self::normalize((string) ($details['road'] ?? ''));
            // 服務有回傳城市時，城市也必須出現在原始查詢地址中。
            $locality = self::normalize((string) ($details['city'] ?? $details['county'] ?? ''));
            if ($house === '' || $road === '' || !str_contains($address, $road)
                || ($locality !== '' && !str_contains($address, $locality))
                || str_replace('之', '-', (string) ($details['house_number'] ?? '')) !== $house
                || !is_numeric($row['lat'] ?? null) || !is_numeric($row['lon'] ?? null)
                || abs((float) $row['lat']) > 90 || abs((float) $row['lon']) > 180) {
                continue;
            }
            $lat = (float) $row['lat'];
            $lon = (float) $row['lon'];
            $matches[$lat . ',' . $lon] = ['latitude' => $lat, 'longitude' => $lon];
        }
        // 有兩組以上有效座標時保留人工確認的機會。
        return count($matches) === 1 ? reset($matches) : [];
    }
}

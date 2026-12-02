<?php

namespace App\Services;

use CodeIgniter\HTTP\Exceptions\HTTPException;
use DomainException;
use JsonException;

// 宣告 RoadRouting 類別，將此元件的設定與操作集中在同一處。
class RoadRouting
{
    // 將已排好的站序交給道路服務。未設定服務時回傳 null 供地圖改畫站序線。
    public static function plan(array $points): ?array
    {
        $base = rtrim(trim((string) env('careRoute.routingBaseUrl', '')), '/');
        // 未配置道路服務時，保留由站序產生的地圖連線。
        if ($base === '') {
            return null;
        }

        $url = parse_url($base);
        // 使用部署時指定的交通模式，例如 driving。
        $profile = (string) env('careRoute.routingProfile', 'driving');
        // 用 isset 檢查資料是否符合接下來操作需要的條件。
        if (!isset($url['scheme'], $url['host']) || !in_array($url['scheme'], ['http', 'https'], true)
            || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])
            || !preg_match('/^[a-zA-Z0-9_-]+$/D', $profile)) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('道路規劃服務設定無效，請聯絡系統管理員。');
        }
        // 應用程式內部使用緯度在前，送往 OSRM 時改成經度在前。
        $coordinates = array_map(static fn (array $point): string => sprintf('%.7F,%.7F', $point[1], $point[0]), $points);
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            // 請求依站序的 GeoJSON 路線，無須取得逐向導航步驟。
            $response = service('curlrequest')->get($base . '/route/v1/' . $profile . '/' . implode(';', $coordinates), [
                'query' => ['geometries' => 'geojson', 'overview' => 'simplified', 'steps' => 'false'],
                'connect_timeout' => 3,
                'timeout' => 8,
                'allow_redirects' => false,
                'http_errors' => false,
            ]);
            // 將 JSON 解析為程式後續需要的執行結果。
            $result = json_decode($response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        } catch (HTTPException | JsonException) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('道路規劃服務暫時無法使用，請稍後重試。');
        }

        // 只採用首條道路結果，後續再檢查狀態及幾何格式。
        $route = $result['routes'][0] ?? [];
        // 有值時沿用原資料，缺值時才以預設值填入 $geometry。
        $geometry = $route['geometry']['coordinates'] ?? [];
        // 只有成功回應且包含有效線段、距離與時間時才接受道路結果。
        if ($response->getStatusCode() !== 200 || ($result['code'] ?? null) !== 'Ok'
            || ($route['geometry']['type'] ?? null) !== 'LineString'
            || !is_array($geometry) || count($geometry) < 2
            || !is_numeric($route['distance'] ?? null) || !is_numeric($route['duration'] ?? null)) {
            // 目前條件無法繼續，交由呼叫端處理例外。
            throw new DomainException('道路規劃無法產生路線，請確認起點、終點與站點是否可由道路抵達。');
        }
        // 複核每組座標，再把 GeoJSON 格式轉回地圖元件使用的順序。
        $line = [];
        // 依序處理 $geometry 中的資料。
        foreach ($geometry as $point) {
            // 用 is_array 檢查資料是否符合接下來操作需要的條件。
            if (!is_array($point) || !is_numeric($point[0] ?? null) || !is_numeric($point[1] ?? null)
                || abs((float) $point[0]) > 180 || abs((float) $point[1]) > 90) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new DomainException('道路規劃服務回傳無效座標。');
            }
            $line[] = [(float) $point[1], (float) $point[0]];
        }
        // 距離與時間維持服務原單位，前端再轉換成公里及分鐘。
        return ['line' => $line, 'distance' => (float) $route['distance'], 'duration' => (float) $route['duration']];
    }
}

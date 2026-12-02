<?php

namespace App\Services;

use CodeIgniter\HTTP\Exceptions\HTTPException;
use DomainException;
use JsonException;

class RoadRouting
{
    public static function plan(array $points): ?array
    {
        $base = rtrim(trim((string) env('careRoute.routingBaseUrl', '')), '/');
        if ($base === '') {
            return null;
        }

        $url = parse_url($base);
        $profile = (string) env('careRoute.routingProfile', 'driving');
        if (!isset($url['scheme'], $url['host']) || !in_array($url['scheme'], ['http', 'https'], true)
            || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])
            || !preg_match('/^[a-zA-Z0-9_-]+$/D', $profile)) {
            throw new DomainException('道路規劃服務設定無效，請聯絡系統管理員。');
        }
        $coordinates = array_map(static fn (array $point): string => sprintf('%.7F,%.7F', $point[1], $point[0]), $points);
        try {
            $response = service('curlrequest')->get($base . '/route/v1/' . $profile . '/' . implode(';', $coordinates), [
                'query' => ['geometries' => 'geojson', 'overview' => 'simplified', 'steps' => 'false'],
                'connect_timeout' => 3,
                'timeout' => 8,
                'allow_redirects' => false,
                'http_errors' => false,
            ]);
            $result = json_decode($response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        } catch (HTTPException | JsonException) {
            throw new DomainException('道路規劃服務暫時無法使用，請稍後重試。');
        }

        $route = $result['routes'][0] ?? [];
        $geometry = $route['geometry']['coordinates'] ?? [];
        if ($response->getStatusCode() !== 200 || ($result['code'] ?? null) !== 'Ok'
            || ($route['geometry']['type'] ?? null) !== 'LineString'
            || !is_array($geometry) || count($geometry) < 2
            || !is_numeric($route['distance'] ?? null) || !is_numeric($route['duration'] ?? null)) {
            throw new DomainException('道路規劃無法產生路線，請確認起點、終點與站點是否可由道路抵達。');
        }
        $line = [];
        foreach ($geometry as $point) {
            if (!is_array($point) || !is_numeric($point[0] ?? null) || !is_numeric($point[1] ?? null)
                || abs((float) $point[0]) > 180 || abs((float) $point[1]) > 90) {
                throw new DomainException('道路規劃服務回傳無效座標。');
            }
            $line[] = [(float) $point[1], (float) $point[0]];
        }
        return ['line' => $line, 'distance' => (float) $route['distance'], 'duration' => (float) $route['duration']];
    }
}

<?php

namespace App\Commands;

use App\Models\ClientModel;
use App\Services\AddressGeocoder;
use App\Services\DeliveryOperations;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\TestClientLocations;
use RuntimeException;
use Throwable;

// 宣告 SeedDistrictRoutes 類別，將此元件的設定與操作集中在同一處。
class SeedDistrictRoutes extends BaseCommand
{
    // 定義 group 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $group = 'App';
    // 定義 name 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $name = 'clients:seed-district-routes';
    // 定義 description 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $description = '將測試資料補至 100 筆並按臺北市行政區規劃 A–L 餐線。';

    private const DISTRICTS = ['中正區', '大同區', '中山區', '松山區', '大安區', '萬華區', '信義區', '士林區', '北投區', '內湖區', '南港區', '文山區'];

    // 在開發環境將測試案主補到 100 位，並建立同區餐線與站序。
    public function run(array $params)
    {
        if (ENVIRONMENT === 'production') {
            CLI::error('請在開發環境執行。');
            return EXIT_ERROR;
        }

        // 取得本步驟後續使用的站點座標。
        $points = TestClientLocations::points();

        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        // 建立 ClientModel，作為後續操作的資料表模型。
        $model = new ClientModel($db);
        // 開始資料庫交易，後續寫入一起提交或回復。
        $db->transException(true)->transBegin();
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            $existing = $model->withDeleted()->findAll();
            $names = array_fill_keys(array_column($existing, 'ct_name'), true);
            // 建立空的 $used，供後續逐筆填入。
            $used = [];
            $groups = array_fill_keys(self::DISTRICTS, []);
            // 盤點現有與封存資料，避免重新使用相同地址。
            foreach ($existing as $client) {
                // 取得本步驟後續使用的服務地址。
                $address = AddressGeocoder::normalize((string) $client['ct_addr']);
                $used[$address] = true;
                // 取得本步驟後續使用的餐線資料。
                $route = (int) $client['route_no'];
                if ($route < 9001 || $route > 9012) {
                    continue;
                }
                // 用 isset 檢查資料是否符合接下來操作需要的條件。
                if (!isset($points[$address]) || $client['d_date'] !== null) {
                    // 目前條件無法繼續，交由呼叫端處理例外。
                    throw new RuntimeException("餐線 {$route} 包含非本批次或已封存資料，已取消。");
                }
                $district = mb_substr($address, 3, 3);
                $groups[$district][$address] = ['id' => (int) $client['id'], 'point' => $points[$address]];
            }

            // 依行政區建立可用門牌清單，再從人數較少的區優先補入。
            $available = array_fill_keys(self::DISTRICTS, []);
            // 依序處理站點座標。
            foreach ($points as $address => $point) {
                // 用 isset 檢查資料是否符合接下來操作需要的條件。
                if (!isset($used[$address])) {
                    $available[mb_substr($address, 3, 3)][$address] = $point;
                }
            }
            $total = array_sum(array_map('count', $groups));
            while ($total < 100) {
                $districts = self::DISTRICTS;
                usort($districts, static fn ($left, $right) => count($groups[$left]) <=> count($groups[$right]));
                $selected = false;
                // 依序處理 $districts 中的資料。
                foreach ($districts as $district) {
                    // 取得本步驟後續使用的服務地址。
                    $address = array_key_first($available[$district]);
                    if ($address !== null) {
                        $groups[$district][$address] = ['id' => null, 'point' => $available[$district][$address]];
                        unset($available[$district][$address]);
                        ++$total;
                        $selected = true;
                        break;
                    }
                }
                if (!$selected) {
                    // 目前條件無法繼續，交由呼叫端處理例外。
                    throw new RuntimeException('不重複公開門牌不足 100 筆。');
                }
            }
            if ($total !== 100 || in_array([], $groups, true)) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new RuntimeException('測試案主總數或行政區分布不符合規格。');
            }

            // 建立空的 $pool，供後續逐筆填入。
            $pool = [];
            foreach (['林', '陳', '許', '張', '黃', '周', '洪', '葉', '江', '鄭', '吳', '莊', '曾', '蕭', '謝', '余', '游', '簡'] as $surname) {
                foreach (['昀安', '禾妍', '柏廷', '昱庭', '若彤', '書航', '映辰', '景澄', '宥晴', '品言', '亦宸', '沐甯', '紹謙', '祐寧', '欣蓉', '庭宇', '君穎', '芷晴', '怡蓁', '雅萱'] as $suffix) {
                    // 用 isset 檢查資料是否符合接下來操作需要的條件。
                    if (!isset($names[$surname . $suffix])) {
                        $pool[] = $surname . $suffix;
                    }
                }
            }
            // 候選姓名已排除既有資料，打散後逐一取出以免同批重複。
            shuffle($pool);
            $created = 0;
            foreach (self::DISTRICTS as $index => $district) {
                // 保留數字作為程式關聯，另用 A–L 作為人員閱讀的名稱。
                $number = 9001 + $index;
                $letter = chr(65 + $index);
                $routeTable = $db->table('delivery_routes');
                // 追加查詢條件，縮小符合的記錄範圍。
                $route = $routeTable->where('route_no', $number)->get()->getRowArray();
                // 整理 $label使用的欄位與值。
                $label = ['route_name' => $letter, 'service_area' => '臺北市' . $district];
                if ($route) {
                    // 追加查詢條件，縮小符合的記錄範圍。
                    $routeTable->where('route_no', $number)->update($label);
                } else {
                    // 新增符合欄位規則的記錄。
                    $routeTable->insert($label + ['route_no' => $number, 'created_at' => date('Y-m-d H:i:s')]);
                }
                // 每個行政區獨立從第一站編號。
                $sequence = 0;
                // 依序處理 $this 中的資料。
                foreach ($this->orderStops($groups[$district]) as $address => $stop) {
                    [$lat, $lng] = $stop['point'];
                    // 整理本次要處理的欄位資料使用的欄位與值。
                    $data = ['city' => '臺北市', 'route_no' => $number, 'delivery_order' => ++$sequence, 'latitude' => $lat, 'longitude' => $lng];
                    // 取得本步驟後續使用的記錄識別碼。
                    $id = $stop['id'];
                    if ($id === null) {
                        // 有值時沿用原資料，缺值時才以預設值填入 $name。
                        $name = array_pop($pool) ?? throw new RuntimeException('可用的測試姓名不足。');
                        // 新增符合欄位規則的記錄。
                        $id = $model->insert($data + ['ct_name' => $name, 'ct_addr' => $address]);
                        if (!$id) {
                            // 目前條件無法繼續，交由呼叫端處理例外。
                            throw new RuntimeException('案主新增失敗。');
                        }
                        ++$created;
                    } else {
                        // 更新符合查詢條件的舊記錄。
                        $model->update($id, $data);
                    }
                    // 只在尚未建立時補入公開場所的測試錨點。
                    $anchors = $db->table('care_anchors');
                    // 追加查詢條件，縮小符合的記錄範圍。
                    if (!$anchors->where('client_id', $id)->countAllResults()) {
                        // 新增符合欄位規則的記錄。
                        $anchors->insert(['client_id' => $id, 'address' => $address, 'latitude' => $lat, 'longitude' => $lng]);
                    }
                }
            }
            $routeTable = $db->table('delivery_routes');
            // 指定本次查詢需要的欄位。
            $allRoutes = $routeTable->select('id, route_name')->orderBy('route_no')->get()->getResultArray();
            // 既有餐線使用剩餘字母，不改動它們原本的案主分配。
            $availableNames = array_diff(range('M', 'Z'), array_column($allRoutes, 'route_name'));
            $renamed = 0;
            // 依序處理 $allRoutes 中的資料。
            foreach ($allRoutes as $row) {
                if ($row['route_name'] === null && $availableNames !== []) {
                    // 追加查詢條件，縮小符合的記錄範圍。
                    $routeTable->where('id', $row['id'])->update(['route_name' => array_shift($availableNames)]);
                    ++$renamed;
                }
            }
            // 提交交易中已成功執行的寫入。
            if (!$db->transStatus() || !$db->transCommit()) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new RuntimeException('資料庫交易失敗。');
            }
        } catch (Throwable $error) {
            // 取消交易中的寫入，保留原本的資料狀態。
            $db->transRollback();
            CLI::error('未套用測試餐線。' . $error->getMessage());
            return EXIT_ERROR;
        }

        foreach (self::DISTRICTS as $index => $district) {
            CLI::write(chr(65 + $index) . ' · ' . $district . ' · ' . count($groups[$district]) . ' 位');
        }
        CLI::write("新增 {$created} 位，測試案主共 {$total} 位，另更名 {$renamed} 條既有餐線。", 'green');
        return EXIT_SUCCESS;
    }

    // 以緯度較小的站出發，每次找目前站附近最近的未排站。
    private function orderStops(array $stops): array
    {
        uasort($stops, static fn ($left, $right) => $left['point'][0] <=> $right['point'][0]);
        // 建立空的 $ordered，供後續逐筆填入。
        $ordered = [];
        $next = array_key_first($stops);
        while ($next !== null) {
            $ordered[$next] = $stops[$next];
            [$lat, $lng] = $stops[$next]['point'];
            unset($stops[$next]);
            $next = null;
            // 以正無限大開始比較，第一個有效候選站一定會暫列最近。
            $shortest = INF;
            // 依序處理 $stops 中的資料。
            foreach ($stops as $address => $stop) {
                $meters = DeliveryOperations::distance($lat, $lng, $stop['point'][0], $stop['point'][1]);
                if ($meters < $shortest) {
                    $next = $address;
                    $shortest = $meters;
                }
            }
        }
        return $ordered;
    }
}

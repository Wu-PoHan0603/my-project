<?php

namespace App\Commands;

use App\Models\ClientModel;
use App\Services\AddressGeocoder;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\TestClientLocations;

// 宣告 SeedTestClients 類別，將此元件的設定與操作集中在同一處。
class SeedTestClients extends BaseCommand
{
    // 定義 group 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $group = 'App';
    // 定義 name 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $name = 'clients:seed-test';
    // 定義 description 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $description = '新增以公開場館地址建立的測試案主。';
    // 定義 usage 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $usage = 'clients:seed-test <測試餐線編號>';

    // 由終端指令呼叫，執行此作業的主要流程。
    public function run(array $params)
    {
        // 有值時沿用原資料，缺值時才以預設值填入餐線資料。
        $route = filter_var($params[0] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999999]]);
        if ($route === false || ENVIRONMENT === 'production') {
            CLI::error('請在開發環境指定有效的測試餐線編號。');
            return EXIT_ERROR;
        }

        // 取得本步驟後續使用的資料庫連線。
        $db = db_connect();
        // 建立 ClientModel，作為後續操作的資料表模型。
        $model = new ClientModel($db);
        // 開始資料庫交易，後續寫入一起提交或回復。
        $db->transException(true)->transBegin();
        // 此區段可能失敗，由對應的例外分支處理。
        try {
            // 指定本次查詢需要的欄位。
            $existing = $model->withDeleted()->select('ct_name, ct_addr, route_no')->findAll();
            $names = array_fill_keys(array_column($existing, 'ct_name'), true);
            // 建立空的 $addresses，供後續逐筆填入。
            $addresses = [];
            // 依序處理 $existing 中的資料。
            foreach ($existing as $client) {
                // 取得本步驟後續使用的服務地址。
                $address = AddressGeocoder::normalize($client['ct_addr']);
                if ((int) $client['route_no'] === $route && !isset(TestClientLocations::POINTS[$address])) {
                    // 目前條件無法繼續，交由呼叫端處理例外。
                    throw new \RuntimeException('測試餐線已有其他案主。');
                }
                $addresses[$address] = true;
            }
            // 追加查詢條件，縮小符合的記錄範圍。
            if ($db->table('delivery_routes')->where('route_no', $route)->countAllResults() === 0) {
                // 新增符合欄位規則的記錄。
                $db->table('delivery_routes')->insert(['route_no' => $route, 'created_at' => date('Y-m-d H:i:s')]);
            }
            $created = 0;
            $skipped = 0;
            $sequence = 0;
            // 整理 $suffixes使用的欄位與值。
            $suffixes = ['昀安', '禾妍', '柏廷', '昱庭', '若彤', '書航', '映辰', '景澄', '宥晴', '品言', '亦宸', '沐甯'];
            // 整理 $surnames使用的欄位與值。
            $surnames = ['林', '陳', '許', '張', '黃', '周', '洪', '葉', '江', '鄭', '吳', '莊'];
            // 建立空的 $pool，供後續逐筆填入。
            $pool = [];
            // 依序處理 $surnames 中的資料。
            foreach ($surnames as $surname) {
                // 依序處理 $suffixes 中的資料。
                foreach ($suffixes as $suffix) {
                    // 用 isset 檢查資料是否符合接下來操作需要的條件。
                    if (!isset($names[$surname . $suffix])) $pool[] = $surname . $suffix;
                }
            }
            shuffle($pool);
            foreach (TestClientLocations::POINTS as $address => [$latitude, $longitude]) {
                ++$sequence;
                // 用 isset 檢查資料是否符合接下來操作需要的條件。
                if (isset($addresses[$address])) {
                    ++$skipped;
                    continue;
                }
                // 有值時沿用原資料，缺值時才以預設值填入 $name。
                $name = array_pop($pool) ?? throw new \RuntimeException('可用的測試姓名不足。');
                // 新增符合欄位規則的記錄。
                $id = $model->insert([
                    'ct_name' => $name, 'city' => '臺北市', 'ct_addr' => $address, 'route_no' => $route,
                    'delivery_order' => $sequence, 'latitude' => $latitude, 'longitude' => $longitude,
                ]);
                if (!$id) {
                    // 目前條件無法繼續，交由呼叫端處理例外。
                    throw new \RuntimeException('案主寫入失敗。');
                }
                ++$created;
            }
            // 提交交易中已成功執行的寫入。
            if (!$db->transStatus() || !$db->transCommit()) {
                // 目前條件無法繼續，交由呼叫端處理例外。
                throw new \RuntimeException('資料庫交易失敗。');
            }
        } catch (\Throwable) {
            // 取消交易中的寫入，保留原本的資料狀態。
            $db->transRollback();
            CLI::error('測試資料寫入失敗，已取消交易。');
            return EXIT_ERROR;
        }
        CLI::write("餐線 {$route}：新增 {$created} 筆，略過 {$skipped} 筆既有地址。", 'green');
        return EXIT_SUCCESS;
    }
}

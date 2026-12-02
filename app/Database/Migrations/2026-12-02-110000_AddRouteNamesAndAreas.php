<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// 宣告 AddRouteNamesAndAreas 類別，將此元件的設定與操作集中在同一處。
class AddRouteNamesAndAreas extends Migration
{
    // 套用這份資料庫遷移定義的結構變更。
    public function up()
    {
        // 字母名稱與服務區域允許留空，相容遷移前的餐線資料。
        $this->forge->addColumn('delivery_routes', [
            'route_name' => ['type' => 'CHAR', 'constraint' => 1, 'null' => true],
            'service_area' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
        ]);
        // 資料庫唯一索引防止同一字母被兩條餐線同時採用。
        $this->forge->addUniqueKey('route_name', 'uq_delivery_routes_name');
        $this->forge->processIndexes('delivery_routes');
    }

    // 回復這份遷移所建立的結構。
    public function down()
    {
        // 回復時先移除索引，再移除這次新增的欄位。
        $this->forge->dropKey('delivery_routes', 'uq_delivery_routes_name');
        $this->forge->dropColumn('delivery_routes', ['route_name', 'service_area']);
    }
}

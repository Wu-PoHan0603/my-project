<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// 宣告 AddDeliveryOrderToClients 類別，將此元件的設定與操作集中在同一處。
class AddDeliveryOrderToClients extends Migration
{
    // 套用這份資料庫遷移定義的結構變更。
    public function up()
    {
        // 新增送餐順序欄位；尚未排序的案主可以先保持 NULL
        $this->forge->addColumn('clients', [
            'delivery_order' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
        ]);
    }

    // 回復這份遷移所建立的結構。
    public function down()
    {
        // 回復 Migration 時移除送餐順序欄位
        $this->forge->dropColumn('clients', 'delivery_order');
    }
}
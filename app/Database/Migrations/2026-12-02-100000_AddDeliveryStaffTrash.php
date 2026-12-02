<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// 宣告 AddDeliveryStaffTrash 類別，將此元件的設定與操作集中在同一處。
class AddDeliveryStaffTrash extends Migration
{
    // 套用這份資料庫遷移定義的結構變更。
    public function up()
    {
        // 空值表示正常使用，移除時只保存時間戳，資料可由回收桶還原。
        $this->forge->addColumn('delivery_staff', ['deleted_at' => ['type' => 'DATETIME', 'null' => true]]);
    }

    // 回復這份遷移所建立的結構。
    public function down()
    {
        $this->forge->dropColumn('delivery_staff', 'deleted_at');
    }
}

<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// 宣告 AddCityToClients 類別，將此元件的設定與操作集中在同一處。
class AddCityToClients extends Migration
{
    // 套用這份資料庫遷移定義的結構變更。
    public function up()
    {
        $this->forge->addColumn('clients', [
            'city' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'after'      => 'ct_name',
            ],
        ]);
    }

    // 回復這份遷移所建立的結構。
    public function down()
    {
        $this->forge->dropColumn('clients', 'city');
    }
}
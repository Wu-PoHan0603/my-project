<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// 宣告 AddCoordinatesToClients 類別，將此元件的設定與操作集中在同一處。
class AddCoordinatesToClients extends Migration
{
    // 套用這份資料庫遷移定義的結構變更。
    public function up()
    {
        $this->forge->addColumn('clients', [
            'latitude' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,7',
                'null'       => true,
            ],
            'longitude' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,7',
                'null'       => true,
            ],
        ]);
    }

    // 回復這份遷移所建立的結構。
    public function down()
    {
        $this->forge->dropColumn('clients', ['latitude', 'longitude']);
    }
}

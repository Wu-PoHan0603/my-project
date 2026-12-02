<?php

namespace Tests\Support\Database\Migrations;

use CodeIgniter\Database\Migration;

// 宣告 ExampleMigration 類別，將此元件的設定與操作集中在同一處。
class ExampleMigration extends Migration
{
    // 定義 DBGroup 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $DBGroup = 'tests';

    // 套用這份資料庫遷移定義的結構變更。
    public function up(): void
    {
        $this->forge->addField('id');
        $this->forge->addField([
            'name'       => ['type' => 'varchar', 'constraint' => 31],
            'uid'        => ['type' => 'varchar', 'constraint' => 31],
            'class'      => ['type' => 'varchar', 'constraint' => 63],
            'icon'       => ['type' => 'varchar', 'constraint' => 31],
            'summary'    => ['type' => 'varchar', 'constraint' => 255],
            'created_at' => ['type' => 'datetime', 'null' => true],
            'updated_at' => ['type' => 'datetime', 'null' => true],
            'deleted_at' => ['type' => 'datetime', 'null' => true],
        ]);

        $this->forge->addKey('name');
        $this->forge->addKey('uid');
        $this->forge->addKey(['deleted_at', 'id']);
        $this->forge->addKey('created_at');

        $this->forge->createTable('factories');
    }

    // 回復這份遷移所建立的結構。
    public function down(): void
    {
        $this->forge->dropTable('factories');
    }
}

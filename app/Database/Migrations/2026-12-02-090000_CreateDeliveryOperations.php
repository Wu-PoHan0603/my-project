<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// 宣告 CreateDeliveryOperations 類別，將此元件的設定與操作集中在同一處。
class CreateDeliveryOperations extends Migration
{
    // 套用這份資料庫遷移定義的結構變更。
    public function up()
    {
        // 整理記錄識別碼使用的欄位與值。
        $id = ['type' => 'INT', 'unsigned' => true];
        // 整理 $text使用的欄位與值。
        $text = ['type' => 'MEDIUMTEXT'];
        $optional = $text + ['null' => true];
        // 整理 $time使用的欄位與值。
        $time = ['type' => 'BIGINT', 'unsigned' => true];
        // 整理目前狀態使用的欄位與值。
        $status = ['type' => 'VARCHAR', 'constraint' => 20];

        $this->create('care_anchors', [
            'client_id' => $id,
            'address' => $text,
            'latitude' => ['type' => 'DECIMAL', 'constraint' => '10,7'],
            'longitude' => ['type' => 'DECIMAL', 'constraint' => '10,7'],
            'radius' => $id + ['null' => true],
        ], [['client_id']]);
        $this->create('care_route_versions', [
            'route_id' => $id,
            'snapshot' => $text,
            'created_at' => $time,
        ]);
        $this->create('care_tasks', [
            'route_id' => $id,
            'version_id' => $id,
            'staff_id' => $id,
            'staff_name' => $text,
            'service_date' => ['type' => 'DATE'],
            'meal' => $status,
            'status' => $status,
            'revision' => $id + ['default' => 0],
            'position' => $optional,
            'reserved' => $id + ['null' => true, 'default' => 1],
        ], [['route_id', 'service_date', 'meal', 'reserved'], ['staff_id', 'service_date', 'meal', 'reserved']]);
        $this->create('care_stops', [
            'task_id' => $id,
            'sequence' => $id,
            'client_id' => $id,
            'snapshot' => $text,
            'arrival' => $optional,
            'result' => $optional,
        ], [['task_id', 'sequence']]);
        $this->create('care_positions', [
            'task_id' => $id,
            'staff_id' => $id,
            'sampled_at' => $time,
            'position' => $text,
        ], [['task_id', 'staff_id', 'sampled_at']]);
        $this->create('care_events', [
            'actor_id' => $id,
            'task_id' => $id + ['null' => true],
            'kind' => $status,
            'details' => $text,
            'created_at' => $time,
        ]);
        $this->create('care_settings', [
            'setting' => $status,
            'value' => $id,
        ], [['setting']]);
        // 指定本次查詢需要的欄位。
        $linkedAccounts = $this->db->table('delivery_staff')->select('user_id')->where('user_id !=', null);
        // 追加查詢條件，縮小符合的記錄範圍。
        $this->db->table('users')->where('role', 'staff')->whereIn('id', $linkedAccounts)->update(['role' => 'courier']);
        // 新增符合欄位規則的記錄。
        $this->db->table('care_settings')->insert(['setting' => 'radius', 'value' => 50]);
    }

    // 回復這份遷移所建立的結構。
    public function down()
    {
        // 指定本次查詢需要的欄位。
        $linkedAccounts = $this->db->table('delivery_staff')->select('user_id')->where('user_id !=', null);
        // 追加查詢條件，縮小符合的記錄範圍。
        $this->db->table('users')->where('role', 'courier')->whereIn('id', $linkedAccounts)->update(['role' => 'staff']);
        foreach (['care_settings', 'care_events', 'care_positions', 'care_stops', 'care_tasks', 'care_route_versions', 'care_anchors'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    // 定義 create 操作，這裡的參數描述呼叫時要提供的輸入。
    private function create(string $table, array $fields, array $uniqueKeys = []): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
        ] + $fields);
        $this->forge->addPrimaryKey('id');
        // 依序處理 $uniqueKeys 中的資料。
        foreach ($uniqueKeys as $key) {
            $this->forge->addUniqueKey($key);
        }
        $attributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        $this->forge->createTable($table, true, $attributes);
    }
}

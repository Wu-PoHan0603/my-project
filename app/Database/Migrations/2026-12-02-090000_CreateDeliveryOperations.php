<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDeliveryOperations extends Migration
{
    public function up()
    {
        $id = ['type' => 'INT', 'unsigned' => true];
        $text = ['type' => 'MEDIUMTEXT'];
        $optional = $text + ['null' => true];
        $time = ['type' => 'BIGINT', 'unsigned' => true];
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
        $linkedAccounts = $this->db->table('delivery_staff')->select('user_id')->where('user_id !=', null);
        $this->db->table('users')->where('role', 'staff')->whereIn('id', $linkedAccounts)->update(['role' => 'courier']);
        $this->db->table('care_settings')->insert(['setting' => 'radius', 'value' => 50]);
    }

    public function down()
    {
        $linkedAccounts = $this->db->table('delivery_staff')->select('user_id')->where('user_id !=', null);
        $this->db->table('users')->where('role', 'courier')->whereIn('id', $linkedAccounts)->update(['role' => 'staff']);
        foreach (['care_settings', 'care_events', 'care_positions', 'care_stops', 'care_tasks', 'care_route_versions', 'care_anchors'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    private function create(string $table, array $fields, array $uniqueKeys = []): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
        ] + $fields);
        $this->forge->addPrimaryKey('id');
        foreach ($uniqueKeys as $key) {
            $this->forge->addUniqueKey($key);
        }
        $attributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        $this->forge->createTable($table, true, $attributes);
    }
}

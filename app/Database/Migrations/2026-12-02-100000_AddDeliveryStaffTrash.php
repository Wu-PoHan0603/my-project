<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeliveryStaffTrash extends Migration
{
    public function up()
    {
        $this->forge->addColumn('delivery_staff', ['deleted_at' => ['type' => 'DATETIME', 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('delivery_staff', 'deleted_at');
    }
}

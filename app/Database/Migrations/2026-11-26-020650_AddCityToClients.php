<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCityToClients extends Migration
{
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

    public function down()
    {
        $this->forge->dropColumn('clients', 'city');
    }
}
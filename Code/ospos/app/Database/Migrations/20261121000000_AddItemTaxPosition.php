<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddItemTaxPosition extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('items_taxes', [
            'tax_position' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
                'default'  => null,
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('items_taxes', 'tax_position');
    }
}

<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ConceptosPago extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id_concepto' => [
                'type'           => 'SMALLINT',
                'constraint'     => 5,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'ciclo_escolar' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => false,
            ],
            'descripcion' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'monto_base' => [
                'type'       => 'DECIMAL',
                'constraint' => '8,2',
                'default'    => '0.00',
                'null'       => false,
            ],
            'activo' => [
                'type'       => 'ENUM',
                'constraint' => ['SI', 'NO'],
                'default'    => 'SI',
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id_concepto', true);
        $this->forge->addKey('ciclo_escolar');
        $this->forge->createTable('conceptos_pago');
    }

    public function down()
    {
        $this->forge->dropTable('conceptos_pago');
    }
}
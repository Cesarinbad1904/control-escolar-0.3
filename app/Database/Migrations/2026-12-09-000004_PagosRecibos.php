<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class PagosRecibos extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id_pago' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'folio' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => false,
            ],
            'id_cuenta' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => false,
            ],
            'id_alumno' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => false,
            ],
            'id_usuario_pago' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => true,
            ],
            'monto' => [
                'type'       => 'DECIMAL',
                'constraint' => '8,2',
                'null'       => false,
            ],
            'metodo_pago' => [
                'type'       => 'ENUM',
                'constraint' => ['EFECTIVO', 'DEPOSITO', 'TRANSFERENCIA'],
                'default'    => 'EFECTIVO',
                'null'       => false,
            ],
            'referencia' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'fecha_pago' => [
                'type' => 'DATE',
                'null' => false,
            ],
            'observaciones' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'estatus' => [
                'type'       => 'ENUM',
                'constraint' => ['ACTIVO', 'CANCELADO'],
                'default'    => 'ACTIVO',
                'null'       => false,
            ],
            'motivo_cancelacion' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'fecha_cancelacion' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'cancelado_por' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id_pago', true);
        $this->forge->addUniqueKey('folio');
        $this->forge->addKey('fecha_pago');
        $this->forge->addKey('estatus');
        $this->forge->addForeignKey('id_cuenta', 'cuentas_alumnos', 'id_cuenta', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_alumno', 'alumnos_inscritos', 'id_alumno', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_usuario_pago', 'usuarios_pagos', 'id_usuario_pago', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('cancelado_por', 'usuarios_pagos', 'id_usuario_pago', 'SET NULL', 'CASCADE');
        $this->forge->createTable('pagos_recibos');
    }

    public function down()
    {
        $this->forge->dropTable('pagos_recibos');
    }
}
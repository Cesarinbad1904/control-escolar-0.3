<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CuentasAlumnos extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id_cuenta' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_alumno' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => false,
            ],
            'id_concepto' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => false,
            ],
            'ciclo_escolar' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'monto_total' => [
                'type'       => 'DECIMAL',
                'constraint' => '8,2',
                'default'    => '0.00',
                'null'       => false,
            ],
            'monto_abonado' => [
                'type'       => 'DECIMAL',
                'constraint' => '8,2',
                'default'    => '0.00',
                'null'       => false,
            ],
            'saldo_pendiente' => [
                'type'       => 'DECIMAL',
                'constraint' => '8,2',
                'default'    => '0.00',
                'null'       => false,
            ],
            'estatus' => [
                'type'       => 'ENUM',
                'constraint' => ['PENDIENTE', 'PARCIAL', 'PAGADO', 'CANCELADO'],
                'default'    => 'PENDIENTE',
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

        $this->forge->addKey('id_cuenta', true);
        $this->forge->addUniqueKey(['id_alumno', 'id_concepto', 'ciclo_escolar']);
        $this->forge->addForeignKey('id_alumno', 'alumnos_inscritos', 'id_alumno', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_concepto', 'conceptos_pago', 'id_concepto', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('cuentas_alumnos');
    }

    public function down()
    {
        $this->forge->dropTable('cuentas_alumnos');
    }
}
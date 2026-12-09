<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UsuariosPagos extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id_usuario_pago' => [
                'type'           => 'SMALLINT',
                'constraint'     => 5,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'cargo' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'default'    => 'ENCARGADO DE PAGOS',
                'null'       => false,
            ],
            'usuario' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
            ],
            'password' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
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

        $this->forge->addKey('id_usuario_pago', true);
        $this->forge->addUniqueKey('usuario');
        $this->forge->createTable('usuarios_pagos');
    }

    public function down()
    {
        $this->forge->dropTable('usuarios_pagos');
    }
}
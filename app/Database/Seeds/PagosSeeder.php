<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PagosSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();

        // 1. Crear usuario administrador de pagos inicial si no existe
        $usuarioExiste = $db->table('usuarios_pagos')
                            ->where('usuario', 'admin_pagos')
                            ->countAllResults();

        if ($usuarioExiste === 0) {
            $db->table('usuarios_pagos')->insert([
                'nombre'     => 'ENCARGADO DE TESORERÍA',
                'cargo'      => 'ADMINISTRADOR DE PAGOS',
                'usuario'    => 'admin_pagos',
                'password'   => password_hash('123456', PASSWORD_DEFAULT),
                'activo'     => 'SI',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // 2. Obtener ciclo escolar actual desde la tabla escuela
        $escuela      = $db->table('escuela')->get()->getRow();
        $cicloEscolar = ($escuela && !empty($escuela->ciclo_escolar) && $escuela->ciclo_escolar !== '0000-0000')
            ? $escuela->ciclo_escolar
            : '2026-2027';

        // 3. Catálogo base de conceptos del ciclo escolar
        $conceptosBase = [
            [
                'nombre'      => 'COOPERACIÓN ANUAL',
                'descripcion' => 'Aportación voluntaria anual de padres de familia',
                'monto_base'  => 500.00,
            ],
            [
                'nombre'      => 'COMPUTACIÓN',
                'descripcion' => 'Cuota de taller de computación del ciclo escolar',
                'monto_base'  => 350.00,
            ],
            
            /*
            [
                'nombre'      => 'INGLÉS',
                'descripcion' => 'Cuota de clase de inglés del ciclo escolar',
                'monto_base'  => 350.00,
            ],
            [
                'nombre'      => 'LIBROS',
                'descripcion' => 'Paquete de libros complementarios',
                'monto_base'  => 450.00,
            ],
            [
                'nombre'      => 'UNIFORMES',
                'descripcion' => 'Uniforme escolar oficial',
                'monto_base'  => 600.00,
            ],
            */
        ];

        $builderConceptos = $db->table('conceptos_pago');

        foreach ($conceptosBase as $concepto) {
            $existe = $builderConceptos->where('ciclo_escolar', $cicloEscolar)
                                       ->where('nombre', $concepto['nombre'])
                                       ->countAllResults();

            if ($existe === 0) {
                $builderConceptos->insert([
                    'ciclo_escolar' => $cicloEscolar,
                    'nombre'        => $concepto['nombre'],
                    'descripcion'   => $concepto['descripcion'],
                    'monto_base'    => $concepto['monto_base'],
                    'activo'        => 'SI',
                    'created_at'    => date('Y-m-d H:i:s'),
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
<?php

namespace App\Models;

use CodeIgniter\Model;

class UsuarioPagoModel extends Model
{
    protected $table            = 'usuarios_pagos';
    protected $primaryKey       = 'id_usuario_pago';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nombre',
        'cargo',
        'usuario',
        'password',
        'activo',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['hashPassword', 'limpiarCampos'];
    protected $beforeUpdate   = ['hashPassword', 'limpiarCampos'];

    protected function hashPassword(array $data): array
    {
        if (!isset($data['data']['password'])) {
            return $data;
        }

        if ($data['data']['password'] === '' || $data['data']['password'] === null) {
            unset($data['data']['password']);
            return $data;
        }

        $data['data']['password'] = password_hash((string) $data['data']['password'], PASSWORD_DEFAULT);

        return $data;
    }

    protected function limpiarCampos(array $data): array
    {
        if (!isset($data['data'])) {
            return $data;
        }

        foreach (['nombre', 'cargo', 'usuario'] as $campo) {
            if (isset($data['data'][$campo]) && is_string($data['data'][$campo])) {
                $data['data'][$campo] = trim($data['data'][$campo]);
            }
        }

        return $data;
    }
}
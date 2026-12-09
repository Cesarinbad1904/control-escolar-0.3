<?php

namespace App\Models;

use CodeIgniter\Model;

class ConceptoPagoModel extends Model
{
    protected $table            = 'conceptos_pago';
    protected $primaryKey       = 'id_concepto';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ciclo_escolar',
        'nombre',
        'descripcion',
        'monto_base',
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
    protected $beforeInsert   = ['limpiarCampos'];
    protected $beforeUpdate   = ['limpiarCampos'];

    protected function limpiarCampos(array $data): array
    {
        if (!isset($data['data'])) {
            return $data;
        }

        foreach (['ciclo_escolar', 'nombre', 'descripcion'] as $campo) {
            if (isset($data['data'][$campo]) && is_string($data['data'][$campo])) {
                $data['data'][$campo] = trim($data['data'][$campo]);
            }
        }

        return $data;
    }
}
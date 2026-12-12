<?php

namespace App\Models;

use CodeIgniter\Model;

class PagoReciboModel extends Model
{
    protected $table            = 'pagos_recibos';
    protected $primaryKey       = 'id_pago';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'folio',
        'id_cuenta',
        'id_alumno',
        'id_usuario_pago',
        'monto',
        'metodo_pago',
        'referencia',
        'fecha_pago',
        'observaciones',
        'estatus',
        'motivo_cancelacion',
        'fecha_cancelacion',
        'cancelado_por',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Obtiene un recibo completo con datos del alumno, concepto, cuenta, cobrador y cancelación.
     */
    public function getReciboDetalle(int $idPago): ?object
    {
        return $this->select([
                'pagos_recibos.*',
                'alumnos_inscritos.curp',
                'alumnos_inscritos.nombre_alumno',
                'alumnos_inscritos.primer_apellido_alumno',
                'alumnos_inscritos.segundo_apellido_alumno',
                'alumnos_inscritos.grado',
                'alumnos_inscritos.grupo',
                'cuentas_alumnos.ciclo_escolar',
                'cuentas_alumnos.monto_total',
                'cuentas_alumnos.monto_abonado',
                'cuentas_alumnos.saldo_pendiente',
                'cuentas_alumnos.estatus AS estatus_cuenta',
                'conceptos_pago.nombre AS concepto_nombre',
                'cobrador.nombre AS cobrado_por',
                'cancelador.nombre AS cancelado_por_nombre',
            ])
            ->join('alumnos_inscritos', 'alumnos_inscritos.id_alumno = pagos_recibos.id_alumno')
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->join('conceptos_pago', 'conceptos_pago.id_concepto = cuentas_alumnos.id_concepto')
            ->join('usuarios_pagos AS cobrador', 'cobrador.id_usuario_pago = pagos_recibos.id_usuario_pago', 'left')
            ->join('usuarios_pagos AS cancelador', 'cancelador.id_usuario_pago = pagos_recibos.cancelado_por', 'left')
            ->where('pagos_recibos.id_pago', $idPago)
            ->get()
            ->getRow();
    }

    /**
     * Genera el siguiente folio consecutivo del año (ej. REC-2026-00001).
     */
    public function generarSiguienteFolio(?int $anio = null): string
    {
        $anio    = $anio ?? (int) date('Y');
        $prefijo = "REC-{$anio}-";

        $ultimo = $this->select('folio')
                       ->like('folio', $prefijo, 'after')
                       ->orderBy('id_pago', 'DESC')
                       ->first();

        $siguienteNumero = 1;
        if ($ultimo && !empty($ultimo->folio)) {
            $partes          = explode('-', $ultimo->folio);
            $ultimoNum       = (int) end($partes);
            $siguienteNumero = $ultimoNum + 1;
        }

        return $prefijo . str_pad((string) $siguienteNumero, 5, '0', STR_PAD_LEFT);
    }
}

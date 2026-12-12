<?php

namespace App\Models;

use CodeIgniter\Model;

class CuentaAlumnoModel extends Model
{
    protected $table            = 'cuentas_alumnos';
    protected $primaryKey       = 'id_cuenta';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_alumno',
        'id_concepto',
        'ciclo_escolar',
        'monto_total',
        'monto_abonado',
        'saldo_pendiente',
        'estatus',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Obtiene las cuentas de un alumno en un ciclo escolar junto con el nombre del concepto.
     */
    public function getCuentasPorAlumno(int $idAlumno, ?string $cicloEscolar = null): array
    {
        $builder = $this->select('cuentas_alumnos.*, conceptos_pago.nombre AS concepto_nombre, conceptos_pago.descripcion AS concepto_descripcion')
                        ->join('conceptos_pago', 'conceptos_pago.id_concepto = cuentas_alumnos.id_concepto')
                        ->where('cuentas_alumnos.id_alumno', $idAlumno);

        if (!empty($cicloEscolar)) {
            $builder->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar);
        }

        return $builder->orderBy('conceptos_pago.nombre', 'ASC')
                       ->get()
                       ->getResult();
    }


    public function recalcularSaldo(int $idCuenta): bool
{
    $cuenta = $this->find($idCuenta);
    if (!$cuenta || $cuenta->estatus === 'CANCELADO') {
        return false;
    }

    $db = \Config\Database::connect();
    $sumaActiva = $db->table('pagos_recibos')
                     ->selectSum('monto', 'total')
                     ->where('id_cuenta', $idCuenta)
                     ->where('estatus', 'ACTIVO')
                     ->get()
                     ->getRow()
                     ->total ?? 0;

    $montoTotal   = round((float) $cuenta->monto_total, 2);
    $montoAbonado = round((float) $sumaActiva, 2);
    $saldoPend    = round(max(0, $montoTotal - $montoAbonado), 2);

    if ($montoAbonado <= 0) {
        $estatus = 'PENDIENTE';
    } elseif ($saldoPend <= 0) {
        $estatus = 'PAGADO';
    } else {
        $estatus = 'PARCIAL';
    }

    return (bool) $this->update($idCuenta, [
        'monto_abonado'   => $montoAbonado,
        'saldo_pendiente' => $saldoPend,
        'estatus'         => $estatus,
    ]);
    }
    
}
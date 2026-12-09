<?php

namespace App\Controllers\Pagos;

use App\Controllers\BaseController;
use App\Models\CuentaAlumnoModel;
use App\Models\EscuelaModel;
use App\Models\PagoReciboModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $escuelaModel = new EscuelaModel();
        $pagoModel    = new PagoReciboModel();
        $cuentaModel  = new CuentaAlumnoModel();

        $escuela      = $escuelaModel->first();
        $cicloEscolar = $escuela->ciclo_escolar ?? date('Y') . '-' . (date('Y') + 1);

        $hoy        = date('Y-m-d');
        $inicioMes  = date('Y-m-01');
        $finMes     = date('Y-m-t');

        // Total recaudado hoy
        $recaudadoHoy = $pagoModel->selectSum('monto', 'total')
                                  ->where('fecha_pago', $hoy)
                                  ->get()
                                  ->getRow()
                                  ->total ?? 0;

        // Total recaudado en el mes actual
        $recaudadoMes = $pagoModel->selectSum('monto', 'total')
                                  ->where('fecha_pago >=', $inicioMes)
                                  ->where('fecha_pago <=', $finMes)
                                  ->get()
                                  ->getRow()
                                  ->total ?? 0;

        // Total recaudado en el ciclo escolar actual
        $recaudadoCiclo = $pagoModel->selectSum('pagos_recibos.monto', 'total')
                                    ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
                                    ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
                                    ->get()
                                    ->getRow()
                                    ->total ?? 0;

        // Saldo pendiente por cobrar en el ciclo escolar (excluyendo cancelados)
        $saldoPendienteCiclo = $cuentaModel->selectSum('saldo_pendiente', 'total')
                                           ->where('ciclo_escolar', $cicloEscolar)
                                           ->where('estatus !=', 'CANCELADO')
                                           ->get()
                                           ->getRow()
                                           ->total ?? 0;

        // Desglose por método de pago en el ciclo actual
        $porMetodoRaw = $pagoModel->select('pagos_recibos.metodo_pago, SUM(pagos_recibos.monto) AS total, COUNT(pagos_recibos.id_pago) AS cantidad')
                                  ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
                                  ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
                                  ->groupBy('pagos_recibos.metodo_pago')
                                  ->get()
                                  ->getResult();

        $desgloseMetodo = [
            'EFECTIVO'      => ['total' => 0, 'cantidad' => 0],
            'DEPOSITO'      => ['total' => 0, 'cantidad' => 0],
            'TRANSFERENCIA' => ['total' => 0, 'cantidad' => 0],
        ];

        foreach ($porMetodoRaw as $fila) {
            if (isset($desgloseMetodo[$fila->metodo_pago])) {
                $desgloseMetodo[$fila->metodo_pago] = [
                    'total'    => (float) $fila->total,
                    'cantidad' => (int) $fila->cantidad,
                ];
            }
        }

        // Últimos 10 recibos emitidos
        $ultimosRecibos = $pagoModel->select([
                'pagos_recibos.id_pago',
                'pagos_recibos.folio',
                'pagos_recibos.monto',
                'pagos_recibos.metodo_pago',
                'pagos_recibos.fecha_pago',
                'alumnos_inscritos.nombre_alumno',
                'alumnos_inscritos.primer_apellido_alumno',
                'alumnos_inscritos.segundo_apellido_alumno',
                'alumnos_inscritos.grado',
                'alumnos_inscritos.grupo',
                'conceptos_pago.nombre AS concepto_nombre',
            ])
            ->join('alumnos_inscritos', 'alumnos_inscritos.id_alumno = pagos_recibos.id_alumno')
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->join('conceptos_pago', 'conceptos_pago.id_concepto = cuentas_alumnos.id_concepto')
            ->orderBy('pagos_recibos.id_pago', 'DESC')
            ->limit(10)
            ->get()
            ->getResult();

        return view('pagos/dashboard', [
            'titulo'              => 'Panel de Control de Pagos',
            'escuela'             => $escuela,
            'cicloEscolar'        => $cicloEscolar,
            'recaudadoHoy'        => (float) $recaudadoHoy,
            'recaudadoMes'        => (float) $recaudadoMes,
            'recaudadoCiclo'      => (float) $recaudadoCiclo,
            'saldoPendienteCiclo' => (float) $saldoPendienteCiclo,
            'desgloseMetodo'      => $desgloseMetodo,
            'ultimosRecibos'      => $ultimosRecibos,
        ]);
    }
}
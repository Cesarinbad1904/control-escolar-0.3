<?php

namespace App\Controllers\Direccion;

use App\Controllers\BaseController;
use App\Models\ConceptoPagoModel;
use App\Models\CuentaAlumnoModel;
use App\Models\EscuelaModel;
use App\Models\PagoReciboModel;

class PagosResumenController extends BaseController
{
    public function index()
    {
        $escuelaModel  = new EscuelaModel();
        $cuentaModel   = new CuentaAlumnoModel();
        $pagoModel     = new PagoReciboModel();
        $conceptoModel = new ConceptoPagoModel();

        $escuela      = $escuelaModel->orderBy('id_escuela', 'ASC')->first();
        $cicloEscolar = $escuela->ciclo_escolar ?? (date('Y') . '-' . (date('Y') + 1));

        $hoy       = date('Y-m-d');
        $inicioMes = date('Y-m-01');
        $finMes    = date('Y-m-t');

        // 1. Recaudación del ciclo escolar actual (solo recibos ACTIVO)
        $recaudadoCiclo = (float) ($pagoModel
            ->selectSum('pagos_recibos.monto', 'total')
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
            ->where('pagos_recibos.estatus', 'ACTIVO')
            ->get()
            ->getRow()
            ->total ?? 0);

        // Recaudado en el mes actual dentro del ciclo escolar
        $recaudadoMes = (float) ($pagoModel
            ->selectSum('pagos_recibos.monto', 'total')
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
            ->where('pagos_recibos.fecha_pago >=', $inicioMes)
            ->where('pagos_recibos.fecha_pago <=', $finMes)
            ->where('pagos_recibos.estatus', 'ACTIVO')
            ->get()
            ->getRow()
            ->total ?? 0);

        // Recaudado hoy dentro del ciclo escolar
        $recaudadoHoy = (float) ($pagoModel
            ->selectSum('pagos_recibos.monto', 'total')
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
            ->where('pagos_recibos.fecha_pago', $hoy)
            ->where('pagos_recibos.estatus', 'ACTIVO')
            ->get()
            ->getRow()
            ->total ?? 0);

        // 2. Totales de cuentas del ciclo escolar actual (excluyendo CANCELADO)
        $totalesCuentas = $cuentaModel
            ->select([
                'COALESCE(SUM(monto_total), 0) AS total_asignado',
                'COALESCE(SUM(monto_abonado), 0) AS total_abonado',
                'COALESCE(SUM(saldo_pendiente), 0) AS total_pendiente',
            ])
            ->where('ciclo_escolar', $cicloEscolar)
            ->where('estatus !=', 'CANCELADO')
            ->get()
            ->getRow();

        $totalAsignado  = (float) ($totalesCuentas->total_asignado ?? 0);
        $totalPendiente = (float) ($totalesCuentas->total_pendiente ?? 0);
        $porcentajeAvance = $totalAsignado > 0
            ? round(min(100, ($recaudadoCiclo / $totalAsignado) * 100), 1)
            : 0.0;

        // Alumnos distintos con saldo pendiente en el ciclo actual
        $alumnosConAdeudo = (int) ($cuentaModel
            ->select('COUNT(DISTINCT id_alumno) AS total_alumnos')
            ->where('ciclo_escolar', $cicloEscolar)
            ->where('estatus !=', 'CANCELADO')
            ->where('saldo_pendiente >', 0)
            ->get()
            ->getRow()
            ->total_alumnos ?? 0);

        // 3. Desglose por método de pago en el ciclo actual (solo recibos ACTIVO)
        $porMetodoRaw = $pagoModel
            ->select('pagos_recibos.metodo_pago, COALESCE(SUM(pagos_recibos.monto), 0) AS total, COUNT(pagos_recibos.id_pago) AS cantidad')
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
            ->where('pagos_recibos.estatus', 'ACTIVO')
            ->groupBy('pagos_recibos.metodo_pago')
            ->get()
            ->getResult();

        $desgloseMetodo = [
            'EFECTIVO'      => ['total' => 0.0, 'cantidad' => 0],
            'DEPOSITO'      => ['total' => 0.0, 'cantidad' => 0],
            'TRANSFERENCIA' => ['total' => 0.0, 'cantidad' => 0],
        ];

        foreach ($porMetodoRaw as $fila) {
            if (isset($desgloseMetodo[$fila->metodo_pago])) {
                $desgloseMetodo[$fila->metodo_pago] = [
                    'total'    => (float) $fila->total,
                    'cantidad' => (int) $fila->cantidad,
                ];
            }
        }

        // 4. Resumen por concepto de pago en el ciclo escolar actual
        $resumenConceptos = $conceptoModel
            ->select([
                'conceptos_pago.id_concepto',
                'conceptos_pago.nombre AS concepto_nombre',
                'COALESCE(SUM(cuentas_alumnos.monto_total), 0) AS asignado',
                'COALESCE(SUM(cuentas_alumnos.monto_abonado), 0) AS abonado',
                'COALESCE(SUM(cuentas_alumnos.saldo_pendiente), 0) AS pendiente',
            ])
            ->join(
                'cuentas_alumnos',
                "cuentas_alumnos.id_concepto = conceptos_pago.id_concepto AND cuentas_alumnos.ciclo_escolar = " . $conceptoModel->db->escape($cicloEscolar) . " AND cuentas_alumnos.estatus != 'CANCELADO'",
                'left'
            )
            ->groupBy('conceptos_pago.id_concepto, conceptos_pago.nombre')
            ->orderBy('conceptos_pago.nombre', 'ASC')
            ->get()
            ->getResult();

        // 5. Resumen por grado en el ciclo escolar actual
        $resumenGrados = $cuentaModel
            ->select([
                'alumnos_inscritos.grado',
                'COALESCE(SUM(cuentas_alumnos.monto_total), 0) AS asignado',
                'COALESCE(SUM(cuentas_alumnos.monto_abonado), 0) AS abonado',
                'COALESCE(SUM(cuentas_alumnos.saldo_pendiente), 0) AS pendiente',
            ])
            ->join('alumnos_inscritos', 'alumnos_inscritos.id_alumno = cuentas_alumnos.id_alumno')
            ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
            ->where('cuentas_alumnos.estatus !=', 'CANCELADO')
            ->groupBy('alumnos_inscritos.grado')
            ->orderBy('alumnos_inscritos.grado', 'ASC')
            ->get()
            ->getResult();

        // 6. Últimos 8 movimientos del ciclo escolar actual (solo lectura)
        $ultimosMovimientos = $pagoModel
            ->select([
                'pagos_recibos.id_pago',
                'pagos_recibos.folio',
                'pagos_recibos.monto',
                'pagos_recibos.metodo_pago',
                'pagos_recibos.fecha_pago',
                'pagos_recibos.estatus',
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
            ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
            ->orderBy('pagos_recibos.id_pago', 'DESC')
            ->limit(8)
            ->get()
            ->getResult();

        return view('direccion/pagos/index', [
            'titulo'           => 'Resumen de Pagos · Dirección',
            'escuela'          => $escuela,
            'cicloEscolar'     => $cicloEscolar,
            'recaudadoCiclo'   => $recaudadoCiclo,
            'recaudadoMes'     => $recaudadoMes,
            'recaudadoHoy'     => $recaudadoHoy,
            'totalAsignado'    => $totalAsignado,
            'totalPendiente'   => $totalPendiente,
            'porcentajeAvance' => $porcentajeAvance,
            'alumnosConAdeudo' => $alumnosConAdeudo,
            'desgloseMetodo'   => $desgloseMetodo,
            'resumenConceptos' => $resumenConceptos,
            'resumenGrados'    => $resumenGrados,
            'ultimosMovimientos' => $ultimosMovimientos,
        ]);
    }
}
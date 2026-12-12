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

        $hoy       = date('Y-m-d');
        $inicioMes = date('Y-m-01');
        $finMes    = date('Y-m-t');

        // Total recaudado hoy (solo recibos activos)
        $recaudadoHoy = $pagoModel->selectSum('monto', 'total')
                                  ->where('fecha_pago', $hoy)
                                  ->where('estatus', 'ACTIVO')
                                  ->get()
                                  ->getRow()
                                  ->total ?? 0;

        // Total recaudado en el mes actual (solo recibos activos)
        $recaudadoMes = $pagoModel->selectSum('monto', 'total')
                                  ->where('fecha_pago >=', $inicioMes)
                                  ->where('fecha_pago <=', $finMes)
                                  ->where('estatus', 'ACTIVO')
                                  ->get()
                                  ->getRow()
                                  ->total ?? 0;

        // Total recaudado en el ciclo escolar actual (solo recibos activos)
        $recaudadoCiclo = $pagoModel->selectSum('pagos_recibos.monto', 'total')
                                    ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
                                    ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
                                    ->where('pagos_recibos.estatus', 'ACTIVO')
                                    ->get()
                                    ->getRow()
                                    ->total ?? 0;

        // Saldo pendiente por cobrar en el ciclo escolar (excluyendo cuentas canceladas)
        $saldoPendienteCiclo = $cuentaModel->selectSum('saldo_pendiente', 'total')
                                           ->where('ciclo_escolar', $cicloEscolar)
                                           ->where('estatus !=', 'CANCELADO')
                                           ->get()
                                           ->getRow()
                                           ->total ?? 0;

        // Resumen de recibos cancelados en el ciclo escolar actual
        $canceladosRow = $pagoModel->select('COUNT(pagos_recibos.id_pago) AS cantidad, COALESCE(SUM(pagos_recibos.monto), 0) AS total')
                                   ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
                                   ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
                                   ->where('pagos_recibos.estatus', 'CANCELADO')
                                   ->get()
                                   ->getRow();

        $resumenCancelados = [
            'cantidad' => (int) ($canceladosRow->cantidad ?? 0),
            'total'    => (float) ($canceladosRow->total ?? 0),
        ];

        // Desglose por método de pago en el ciclo actual (solo recibos activos)
        $porMetodoRaw = $pagoModel->select('pagos_recibos.metodo_pago, SUM(pagos_recibos.monto) AS total, COUNT(pagos_recibos.id_pago) AS cantidad')
                                  ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
                                  ->where('cuentas_alumnos.ciclo_escolar', $cicloEscolar)
                                  ->where('pagos_recibos.estatus', 'ACTIVO')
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

        // Últimos 10 recibos emitidos (incluye estatus y motivo de cancelación)
        $ultimosRecibos = $pagoModel->select([
                'pagos_recibos.id_pago',
                'pagos_recibos.folio',
                'pagos_recibos.monto',
                'pagos_recibos.metodo_pago',
                'pagos_recibos.fecha_pago',
                'pagos_recibos.estatus',
                'pagos_recibos.motivo_cancelacion',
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

        // Últimos 5 recibos cancelados (para control y auditoría rápida)
        $ultimosCancelados = $pagoModel->select([
                'pagos_recibos.id_pago',
                'pagos_recibos.folio',
                'pagos_recibos.monto',
                'pagos_recibos.metodo_pago',
                'pagos_recibos.fecha_pago',
                'pagos_recibos.fecha_cancelacion',
                'pagos_recibos.motivo_cancelacion',
                'alumnos_inscritos.nombre_alumno',
                'alumnos_inscritos.primer_apellido_alumno',
                'alumnos_inscritos.segundo_apellido_alumno',
                'alumnos_inscritos.grado',
                'alumnos_inscritos.grupo',
                'conceptos_pago.nombre AS concepto_nombre',
                'cancelador.nombre AS cancelado_por_nombre',
            ])
            ->join('alumnos_inscritos', 'alumnos_inscritos.id_alumno = pagos_recibos.id_alumno')
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->join('conceptos_pago', 'conceptos_pago.id_concepto = cuentas_alumnos.id_concepto')
            ->join('usuarios_pagos AS cancelador', 'cancelador.id_usuario_pago = pagos_recibos.cancelado_por', 'left')
            ->where('pagos_recibos.estatus', 'CANCELADO')
            ->orderBy('pagos_recibos.fecha_cancelacion', 'DESC')
            ->orderBy('pagos_recibos.id_pago', 'DESC')
            ->limit(5)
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
            'resumenCancelados'   => $resumenCancelados,
            'desgloseMetodo'      => $desgloseMetodo,
            'ultimosRecibos'      => $ultimosRecibos,
            'ultimosCancelados'   => $ultimosCancelados,
        ]);
    }
}
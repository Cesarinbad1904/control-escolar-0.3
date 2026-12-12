<?php

namespace App\Controllers\Pagos;

use App\Controllers\BaseController;
use App\Models\ConceptoPagoModel;
use App\Models\EscuelaModel;
use App\Models\PagoReciboModel;

class ConsultasController extends BaseController
{
    public function index()
    {
        $escuelaModel  = new EscuelaModel();
        $conceptoModel = new ConceptoPagoModel();

        $escuelas = $escuelaModel->orderBy('id_escuela', 'ASC')->get()->getResult();
        $escuela  = $escuelas[0] ?? null;

        $filtros = $this->obtenerFiltros($escuela);
        $pagos   = $this->construirConsultaPagos($filtros)->get()->getResult();

        $totalRecaudado = 0.0;
        $porMetodo      = [
            'EFECTIVO'      => 0.0,
            'DEPOSITO'      => 0.0,
            'TRANSFERENCIA' => 0.0,
        ];

        foreach ($pagos as $pago) {
            if (($pago->estatus ?? 'ACTIVO') !== 'ACTIVO') {
                continue;
            }

            $monto = (float) $pago->monto;
            $totalRecaudado += $monto;
            if (isset($porMetodo[$pago->metodo_pago])) {
                $porMetodo[$pago->metodo_pago] += $monto;
            }
        }

        $conceptos = $conceptoModel->orderBy('ciclo_escolar', 'DESC')
                                   ->orderBy('nombre', 'ASC')
                                   ->get()
                                   ->getResult();

        $ciclos = $conceptoModel->select('ciclo_escolar')
                                ->distinct()
                                ->orderBy('ciclo_escolar', 'DESC')
                                ->get()
                                ->getResult();

        return view('pagos/consultas/index', [
            'titulo'         => 'Consultas y Reportes de Pagos',
            'escuela'        => $escuela,
            'escuelas'       => $escuelas,
            'ciclos'         => $ciclos,
            'conceptos'      => $conceptos,
            'filtros'        => $filtros,
            'pagos'          => $pagos,
            'totalRecaudado' => round($totalRecaudado, 2),
            'porMetodo'      => array_map(static fn($v) => round($v, 2), $porMetodo),
        ]);
    }

    public function exportarCsv()
    {
        $escuelaModel = new EscuelaModel();
        $escuelas     = $escuelaModel->orderBy('id_escuela', 'ASC')->get()->getResult();
        $escuela      = $escuelas[0] ?? null;

        $filtros = $this->obtenerFiltros($escuela);
        $pagos   = $this->construirConsultaPagos($filtros)->get()->getResult();

        $nombreArchivo = 'reporte_pagos_' . date('Y-m-d_His') . '.csv';

        $csv = fopen('php://temp', 'r+');
        // BOM UTF-8 para abrir correctamente con acentos en Excel
        fwrite($csv, "\xEF\xBB\xBF");

        fputcsv($csv, [
            'Folio',
            'Estatus Recibo',
            'Fecha de Pago',
            'Ciclo Escolar',
            'CURP',
            'Alumno',
            'Grado',
            'Grupo',
            'Concepto',
            'Método de Pago',
            'Referencia',
            'Monto Abonado',
            'Saldo Restante Cuenta',
            'Estatus Cuenta',
            'Cobrado Por',
            'Observaciones',
            'Motivo Cancelación',
            'Fecha Cancelación',
            'Cancelado Por',
        ]);

        foreach ($pagos as $p) {
            $nombreCompleto = trim(
                $p->primer_apellido_alumno . ' ' .
                $p->segundo_apellido_alumno . ' ' .
                $p->nombre_alumno
            );

            fputcsv($csv, [
                $p->folio,
                $p->estatus ?? 'ACTIVO',
                $p->fecha_pago,
                $p->ciclo_escolar,
                $p->curp,
                $nombreCompleto,
                $p->grado,
                $p->grupo,
                $p->concepto_nombre,
                $p->metodo_pago,
                $p->referencia ?? '',
                number_format((float) $p->monto, 2, '.', ''),
                number_format((float) $p->saldo_pendiente, 2, '.', ''),
                $p->estatus_cuenta,
                $p->cobrado_por ?? '',
                $p->observaciones ?? '',
                $p->motivo_cancelacion ?? '',
                $p->fecha_cancelacion ?? '',
                $p->cancelado_por_nombre ?? '',
            ]);
        }

        rewind($csv);
        $contenido = (string) stream_get_contents($csv);
        fclose($csv);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setBody($contenido);
    }

    private function obtenerFiltros(?object $escuela): array
    {
        $cicloDefault = $escuela->ciclo_escolar ?? '';

        return [
            'id_escuela'   => trim((string) $this->request->getGet('id_escuela')),
            'ciclo'        => $this->request->getGet('ciclo') !== null
                ? trim((string) $this->request->getGet('ciclo'))
                : $cicloDefault,
            'grado'        => trim((string) $this->request->getGet('grado')),
            'grupo'        => trim((string) $this->request->getGet('grupo')),
            'id_concepto'  => trim((string) $this->request->getGet('id_concepto')),
            'metodo_pago'  => trim((string) $this->request->getGet('metodo_pago')),
            'estatus'      => trim((string) $this->request->getGet('estatus')),      // ACTIVO | CANCELADO | ''
            'mes'          => trim((string) $this->request->getGet('mes')),          // Formato YYYY-MM
            'fecha_inicio' => trim((string) $this->request->getGet('fecha_inicio')), // Formato YYYY-MM-DD
            'fecha_fin'    => trim((string) $this->request->getGet('fecha_fin')),    // Formato YYYY-MM-DD
            'buscar'       => trim((string) $this->request->getGet('q')),
        ];
    }

    private function construirConsultaPagos(array $filtros)
    {
        $pagoModel = new PagoReciboModel();

        $builder = $pagoModel->select([
                'pagos_recibos.id_pago',
                'pagos_recibos.folio',
                'pagos_recibos.monto',
                'pagos_recibos.metodo_pago',
                'pagos_recibos.referencia',
                'pagos_recibos.fecha_pago',
                'pagos_recibos.observaciones',
                'pagos_recibos.estatus',
                'pagos_recibos.motivo_cancelacion',
                'pagos_recibos.fecha_cancelacion',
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
            ->join('usuarios_pagos AS cancelador', 'cancelador.id_usuario_pago = pagos_recibos.cancelado_por', 'left');

        if ($filtros['ciclo'] !== '' && $filtros['ciclo'] !== 'TODOS') {
            $builder->where('cuentas_alumnos.ciclo_escolar', $filtros['ciclo']);
        }

        if ($filtros['grado'] !== '') {
            $builder->where('alumnos_inscritos.grado', $filtros['grado']);
        }

        if ($filtros['grupo'] !== '') {
            $builder->where('alumnos_inscritos.grupo', $filtros['grupo']);
        }

        if ($filtros['id_concepto'] !== '') {
            $builder->where('cuentas_alumnos.id_concepto', (int) $filtros['id_concepto']);
        }

        if (in_array($filtros['metodo_pago'], ['EFECTIVO', 'DEPOSITO', 'TRANSFERENCIA'], true)) {
            $builder->where('pagos_recibos.metodo_pago', $filtros['metodo_pago']);
        }

        if (in_array($filtros['estatus'], ['ACTIVO', 'CANCELADO'], true)) {
            $builder->where('pagos_recibos.estatus', $filtros['estatus']);
        }

        if ($filtros['mes'] !== '' && preg_match('/^\d{4}-\d{2}$/', $filtros['mes'])) {
            $inicioMes = $filtros['mes'] . '-01';
            $finMes    = date('Y-m-t', strtotime($inicioMes));
            $builder->where('pagos_recibos.fecha_pago >=', $inicioMes)
                    ->where('pagos_recibos.fecha_pago <=', $finMes);
        }

        if ($filtros['fecha_inicio'] !== '') {
            $builder->where('pagos_recibos.fecha_pago >=', $filtros['fecha_inicio']);
        }

        if ($filtros['fecha_fin'] !== '') {
            $builder->where('pagos_recibos.fecha_pago <=', $filtros['fecha_fin']);
        }

        if ($filtros['buscar'] !== '') {
            $q = $filtros['buscar'];
            $builder->groupStart()
                    ->like('pagos_recibos.folio', $q)
                    ->orLike('pagos_recibos.referencia', $q)
                    ->orLike('alumnos_inscritos.curp', $q)
                    ->orLike('alumnos_inscritos.nombre_alumno', $q)
                    ->orLike('alumnos_inscritos.primer_apellido_alumno', $q)
                    ->orLike('alumnos_inscritos.segundo_apellido_alumno', $q)
                    ->groupEnd();
        }

        return $builder->orderBy('pagos_recibos.fecha_pago', 'DESC')
                       ->orderBy('pagos_recibos.id_pago', 'DESC');
    }



    public function cartera()
{
    $escuelaModel  = new EscuelaModel();
    $conceptoModel = new ConceptoPagoModel();

    $escuelas = $escuelaModel->orderBy('id_escuela', 'ASC')->get()->getResult();
    $escuela  = $escuelas[0] ?? null;

    $cicloDefault = $escuela->ciclo_escolar ?? '';

    $filtros = [
        'id_escuela'    => trim((string) $this->request->getGet('id_escuela')),
        'ciclo'         => $this->request->getGet('ciclo') !== null ? trim((string) $this->request->getGet('ciclo')) : $cicloDefault,
        'grado'         => trim((string) $this->request->getGet('grado')),
        'grupo'         => trim((string) $this->request->getGet('grupo')),
        'id_concepto'   => trim((string) $this->request->getGet('id_concepto')),
        'estatus_cuenta'=> trim((string) $this->request->getGet('estatus_cuenta')), // PENDIENTE | PARCIAL | PAGADO | DEUDA (PENDIENTE + PARCIAL)
        'buscar'        => trim((string) $this->request->getGet('q')),
    ];

    $db = \Config\Database::connect();
    $builder = $db->table('cuentas_alumnos ca')
        ->select([
            'ca.id_cuenta',
            'ca.id_alumno',
            'ca.ciclo_escolar',
            'ca.monto_total',
            'ca.monto_abonado',
            'ca.saldo_pendiente',
            'ca.estatus',
            'ca.created_at',
            'al.curp',
            'al.nombre_alumno',
            'al.primer_apellido_alumno',
            'al.segundo_apellido_alumno',
            'al.grado',
            'al.grupo',
            'cp.nombre AS concepto_nombre',
        ])
        ->join('alumnos_inscritos al', 'al.id_alumno = ca.id_alumno')
        ->join('conceptos_pago cp', 'cp.id_concepto = ca.id_concepto')
        ->where('ca.estatus !=', 'CANCELADO');

    // Filtros
    if ($filtros['ciclo'] !== '' && $filtros['ciclo'] !== 'TODOS') {
        $builder->where('ca.ciclo_escolar', $filtros['ciclo']);
    }
    if ($filtros['grado'] !== '') {
        $builder->where('al.grado', $filtros['grado']);
    }
    if ($filtros['grupo'] !== '') {
        $builder->where('al.grupo', $filtros['grupo']);
    }
    if ($filtros['id_concepto'] !== '') {
        $builder->where('ca.id_concepto', (int) $filtros['id_concepto']);
    }
    if ($filtros['estatus_cuenta'] === 'DEUDA') {
        $builder->whereIn('ca.estatus', ['PENDIENTE', 'PARCIAL']);
    } elseif (in_array($filtros['estatus_cuenta'], ['PENDIENTE', 'PARCIAL', 'PAGADO'], true)) {
        $builder->where('ca.estatus', $filtros['estatus_cuenta']);
    }
    if ($filtros['buscar'] !== '') {
        $q = $filtros['buscar'];
        $builder->groupStart()
            ->like('al.curp', $q)
            ->orLike('al.nombre_alumno', $q)
            ->orLike('al.primer_apellido_alumno', $q)
            ->orLike('al.segundo_apellido_alumno', $q)
            ->groupEnd();
    }

    $cuentas = $builder->orderBy('al.grado', 'ASC')
                       ->orderBy('al.grupo', 'ASC')
                       ->orderBy('al.primer_apellido_alumno', 'ASC')
                       ->get()
                       ->getResult();

    // Calcular KPIs de cartera
    $totalAsignado  = 0.0;
    $totalAbonado   = 0.0;
    $totalPendiente = 0.0;
    $sinNingunPago  = 0;
    $conPagoParcial = 0;

    foreach ($cuentas as $c) {
        $totalAsignado  += (float) $c->monto_total;
        $totalAbonado   += (float) $c->monto_abonado;
        $totalPendiente += (float) $c->saldo_pendiente;

        if ($c->estatus === 'PENDIENTE' && (float)$c->monto_abonado <= 0) {
            $sinNingunPago++;
        } elseif ($c->estatus === 'PARCIAL') {
            $conPagoParcial++;
        }
    }

    $conceptos = $conceptoModel->orderBy('ciclo_escolar', 'DESC')
                               ->orderBy('nombre', 'ASC')
                               ->get()
                               ->getResult();

    $ciclos = $conceptoModel->select('ciclo_escolar')
                            ->distinct()
                            ->orderBy('ciclo_escolar', 'DESC')
                            ->get()
                            ->getResult();

    return view('pagos/consultas/cartera', [
        'titulo'         => 'Reporte de Cartera y Morosidad por Alumno',
        'escuela'        => $escuela,
        'escuelas'       => $escuelas,
        'ciclos'         => $ciclos,
        'conceptos'      => $conceptos,
        'filtros'        => $filtros,
        'cuentas'        => $cuentas,
        'totalAsignado'  => $totalAsignado,
        'totalAbonado'   => $totalAbonado,
        'totalPendiente' => $totalPendiente,
        'sinNingunPago'  => $sinNingunPago,
        'conPagoParcial' => $conPagoParcial,
    ]);
}


public function carteraExportarCsv()
    {
        $escuelaModel = new EscuelaModel();
        $escuelas     = $escuelaModel->orderBy('id_escuela', 'ASC')->get()->getResult();
        $escuela      = $escuelas[0] ?? null;

        $filtros = $this->obtenerFiltrosCartera($escuela);
        $cuentas = $this->construirConsultaCartera($filtros)->get()->getResult();

        $nombreArchivo = 'reporte_cartera_morosidad_' . date('Y-m-d_His') . '.csv';

        $csv = fopen('php://temp', 'r+');
        // BOM UTF-8 para abrir correctamente con acentos en Excel
        fwrite($csv, "\xEF\xBB\xBF");

        fputcsv($csv, [
            'ID Cuenta',
            'Ciclo Escolar',
            'CURP',
            'Alumno',
            'Grado',
            'Grupo',
            'Concepto',
            'Costo Total',
            'Total Abonado',
            'Saldo Pendiente',
            '% Pagado',
            'Estatus Cuenta',
            'Fecha Asignación',
        ]);

        foreach ($cuentas as $c) {
            $nombreCompleto = trim(
                ($c->primer_apellido_alumno ?? '') . ' ' .
                ($c->segundo_apellido_alumno ?? '') . ' ' .
                ($c->nombre_alumno ?? '')
            );

            $montoTotal = (float) ($c->monto_total ?? 0);
            $abonado    = (float) ($c->monto_abonado ?? 0);
            $porcentaje = $montoTotal > 0 ? min(100, round(($abonado / $montoTotal) * 100)) : 0;

            fputcsv($csv, [
                $c->id_cuenta,
                $c->ciclo_escolar,
                $c->curp,
                $nombreCompleto,
                $c->grado,
                $c->grupo,
                $c->concepto_nombre,
                number_format($montoTotal, 2, '.', ''),
                number_format($abonado, 2, '.', ''),
                number_format((float) ($c->saldo_pendiente ?? 0), 2, '.', ''),
                $porcentaje . '%',
                $c->estatus,
                $c->created_at ?? '',
            ]);
        }

        rewind($csv);
        $contenido = (string) stream_get_contents($csv);
        fclose($csv);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setBody($contenido);
    }

    private function obtenerFiltrosCartera(?object $escuela): array
    {
        $cicloDefault = $escuela->ciclo_escolar ?? '';

        return [
            'id_escuela'     => trim((string) $this->request->getGet('id_escuela')),
            'ciclo'          => $this->request->getGet('ciclo') !== null
                ? trim((string) $this->request->getGet('ciclo'))
                : $cicloDefault,
            'grado'          => trim((string) $this->request->getGet('grado')),
            'grupo'          => trim((string) $this->request->getGet('grupo')),
            'id_concepto'    => trim((string) $this->request->getGet('id_concepto')),
            'estatus_cuenta' => trim((string) $this->request->getGet('estatus_cuenta')),
            'buscar'         => trim((string) $this->request->getGet('q')),
        ];
    }

    private function construirConsultaCartera(array $filtros)
    {
        $db = \Config\Database::connect();

        $builder = $db->table('cuentas_alumnos ca')
            ->select([
                'ca.id_cuenta',
                'ca.id_alumno',
                'ca.ciclo_escolar',
                'ca.monto_total',
                'ca.monto_abonado',
                'ca.saldo_pendiente',
                'ca.estatus',
                'ca.created_at',
                'al.curp',
                'al.nombre_alumno',
                'al.primer_apellido_alumno',
                'al.segundo_apellido_alumno',
                'al.grado',
                'al.grupo',
                'cp.nombre AS concepto_nombre',
            ])
            ->join('alumnos_inscritos al', 'al.id_alumno = ca.id_alumno')
            ->join('conceptos_pago cp', 'cp.id_concepto = ca.id_concepto')
            ->where('ca.estatus !=', 'CANCELADO');

        if ($filtros['ciclo'] !== '' && $filtros['ciclo'] !== 'TODOS') {
            $builder->where('ca.ciclo_escolar', $filtros['ciclo']);
        }

        if ($filtros['grado'] !== '') {
            $builder->where('al.grado', $filtros['grado']);
        }

        if ($filtros['grupo'] !== '') {
            $builder->where('al.grupo', strtoupper($filtros['grupo']));
        }

        if ($filtros['id_concepto'] !== '') {
            $builder->where('ca.id_concepto', (int) $filtros['id_concepto']);
        }

        if ($filtros['estatus_cuenta'] === 'DEUDA') {
            $builder->whereIn('ca.estatus', ['PENDIENTE', 'PARCIAL']);
        } elseif (in_array($filtros['estatus_cuenta'], ['PENDIENTE', 'PARCIAL', 'PAGADO'], true)) {
            $builder->where('ca.estatus', $filtros['estatus_cuenta']);
        }

        if ($filtros['buscar'] !== '') {
            $q = $filtros['buscar'];
            $builder->groupStart()
                ->like('al.curp', $q)
                ->orLike('al.nombre_alumno', $q)
                ->orLike('al.primer_apellido_alumno', $q)
                ->orLike('al.segundo_apellido_alumno', $q)
                ->groupEnd();
        }

        return $builder->orderBy('al.grado', 'ASC')
            ->orderBy('al.grupo', 'ASC')
            ->orderBy('al.primer_apellido_alumno', 'ASC');
    }
}
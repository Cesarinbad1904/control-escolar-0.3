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
        ]);

        foreach ($pagos as $p) {
            $nombreCompleto = trim(
                $p->primer_apellido_alumno . ' ' .
                $p->segundo_apellido_alumno . ' ' .
                $p->nombre_alumno
            );

            fputcsv($csv, [
                $p->folio,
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
                'usuarios_pagos.nombre AS cobrado_por',
            ])
            ->join('alumnos_inscritos', 'alumnos_inscritos.id_alumno = pagos_recibos.id_alumno')
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->join('conceptos_pago', 'conceptos_pago.id_concepto = cuentas_alumnos.id_concepto')
            ->join('usuarios_pagos', 'usuarios_pagos.id_usuario_pago = pagos_recibos.id_usuario_pago', 'left');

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
}
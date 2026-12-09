<?php

namespace App\Controllers\Pagos;

use App\Controllers\BaseController;
use App\Models\AlumnoModel;
use App\Models\ConceptoPagoModel;
use App\Models\CuentaAlumnoModel;
use App\Models\EscuelaModel;
use App\Models\PagoReciboModel;

class CobrosController extends BaseController
{
    public function index()
    {
        $escuelaModel = new EscuelaModel();
        $alumnoModel  = new AlumnoModel();

        $escuela      = $escuelaModel->first();
        $cicloEscolar = $escuela->ciclo_escolar ?? date('Y') . '-' . (date('Y') + 1);

        $buscar = trim((string) $this->request->getGet('q'));
        $grado  = trim((string) $this->request->getGet('grado'));
        $grupo  = trim((string) $this->request->getGet('grupo'));

        $builder = $alumnoModel->select([
                'alumnos_inscritos.id_alumno',
                'alumnos_inscritos.curp',
                'alumnos_inscritos.nombre_alumno',
                'alumnos_inscritos.primer_apellido_alumno',
                'alumnos_inscritos.segundo_apellido_alumno',
                'alumnos_inscritos.grado',
                'alumnos_inscritos.grupo',
                'alumnos_inscritos.mov_f',
            ])
            ->orderBy('alumnos_inscritos.grado', 'ASC')
            ->orderBy('alumnos_inscritos.grupo', 'ASC')
            ->orderBy('alumnos_inscritos.primer_apellido_alumno', 'ASC')
            ->orderBy('alumnos_inscritos.segundo_apellido_alumno', 'ASC')
            ->orderBy('alumnos_inscritos.nombre_alumno', 'ASC');

        if ($grado !== '') {
            $builder->where('alumnos_inscritos.grado', $grado);
        }

        if ($grupo !== '') {
            $builder->where('alumnos_inscritos.grupo', $grupo);
        }

        if ($buscar !== '') {
            $builder->groupStart()
                    ->like('alumnos_inscritos.curp', $buscar)
                    ->orLike('alumnos_inscritos.nombre_alumno', $buscar)
                    ->orLike('alumnos_inscritos.primer_apellido_alumno', $buscar)
                    ->orLike('alumnos_inscritos.segundo_apellido_alumno', $buscar)
                    ->groupEnd();
        }

        $alumnos = $builder->limit(100)->get()->getResult();

        $conceptoModel = new ConceptoPagoModel();
        $conceptos     = $conceptoModel->where('ciclo_escolar', $cicloEscolar)
                                       ->where('activo', 'SI')
                                       ->orderBy('nombre', 'ASC')
                                       ->get()
                                       ->getResult();

        return view('pagos/cobros/index', [
            'titulo'       => 'Cobro a Alumnos',
            'escuela'      => $escuela,
            'cicloEscolar' => $cicloEscolar,
            'alumnos'      => $alumnos,
            'conceptos'    => $conceptos,
            'filtros'      => [
                'q'     => $buscar,
                'grado' => $grado,
                'grupo' => $grupo,
            ],
        ]);
    }


    public function alumno($id = null)
    {
        $idAlumno = (int) $id;
        if ($idAlumno <= 0) {
            return redirect()->to(base_url('pagos/cobrar'))->with('error', 'Alumno no válido.');
        }

        $alumnoModel   = new AlumnoModel();
        $escuelaModel  = new EscuelaModel();
        $conceptoModel = new ConceptoPagoModel();
        $cuentaModel   = new CuentaAlumnoModel();
        $pagoModel     = new PagoReciboModel();

        $alumno = $alumnoModel->find($idAlumno);
        if (!$alumno) {
            return redirect()->to(base_url('pagos/cobrar'))->with('error', 'El alumno no existe.');
        }

        $escuela      = $escuelaModel->first();
        $cicloEscolar = $escuela->ciclo_escolar ?? date('Y') . '-' . (date('Y') + 1);

        $cuentas = $cuentaModel->getCuentasPorAlumno($idAlumno, $cicloEscolar);

        $conceptosDisponibles = $conceptoModel->where('ciclo_escolar', $cicloEscolar)
                                              ->where('activo', 'SI')
                                              ->orderBy('nombre', 'ASC')
                                              ->get()
                                              ->getResult();

        $historialPagos = $pagoModel->select([
                'pagos_recibos.*',
                'conceptos_pago.nombre AS concepto_nombre',
                'usuarios_pagos.nombre AS cobrado_por',
            ])
            ->join('cuentas_alumnos', 'cuentas_alumnos.id_cuenta = pagos_recibos.id_cuenta')
            ->join('conceptos_pago', 'conceptos_pago.id_concepto = cuentas_alumnos.id_concepto')
            ->join('usuarios_pagos', 'usuarios_pagos.id_usuario_pago = pagos_recibos.id_usuario_pago', 'left')
            ->where('pagos_recibos.id_alumno', $idAlumno)
            ->orderBy('pagos_recibos.id_pago', 'DESC')
            ->get()
            ->getResult();

        return view('pagos/cobros/alumno', [
            'titulo'               => 'Estado de Cuenta del Alumno',
            'escuela'              => $escuela,
            'cicloEscolar'         => $cicloEscolar,
            'alumno'               => $alumno,
            'cuentas'              => $cuentas,
            'conceptosDisponibles' => $conceptosDisponibles,
            'historialPagos'       => $historialPagos,
        ]);
    }


    public function asignarConcepto()
    {
        $rules = [
            'id_alumno'   => 'required|is_natural_no_zero',
            'id_concepto' => 'required|is_natural_no_zero',
            'monto_total' => 'required|decimal|greater_than[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Selecciona un concepto y un monto total mayor a cero.');
        }

        $idAlumno   = (int) $this->request->getPost('id_alumno');
        $idConcepto = (int) $this->request->getPost('id_concepto');
        $montoTotal = round((float) $this->request->getPost('monto_total'), 2);

        $escuelaModel  = new EscuelaModel();
        $conceptoModel = new ConceptoPagoModel();
        $cuentaModel   = new CuentaAlumnoModel();

        $escuela      = $escuelaModel->first();
        $cicloEscolar = $escuela->ciclo_escolar ?? date('Y') . '-' . (date('Y') + 1);
        $concepto     = $conceptoModel->find($idConcepto);

        if (!$concepto) {
            return redirect()->back()->with('error', 'El concepto seleccionado no existe.');
        }

        $cuentaExistente = $cuentaModel->where('id_alumno', $idAlumno)
                                       ->where('id_concepto', $idConcepto)
                                       ->where('ciclo_escolar', $cicloEscolar)
                                       ->first();

        if ($cuentaExistente) {
            return redirect()->to(base_url("pagos/cobrar/alumno/{$idAlumno}"))
                             ->with('error', 'Este alumno ya tiene asignado ese concepto en el ciclo escolar actual.');
        }

        $cuentaModel->insert([
            'id_alumno'       => $idAlumno,
            'id_concepto'     => $idConcepto,
            'ciclo_escolar'   => $cicloEscolar,
            'monto_total'     => $montoTotal,
            'monto_abonado'   => 0.00,
            'saldo_pendiente' => $montoTotal,
            'estatus'         => 'PENDIENTE',
        ]);

        return redirect()->to(base_url("pagos/cobrar/alumno/{$idAlumno}"))
                         ->with('success', 'Concepto asignado al estado de cuenta del alumno.');
    }
    

    public function asignarMasivo()
    {
        $rules = [
            'id_concepto' => 'required|is_natural_no_zero',
            'monto_total' => 'required|decimal|greater_than[0]',
            'grado'       => 'permit_empty|max_length[2]',
            'grupo'       => 'permit_empty|max_length[12]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Verifica el concepto y el monto para la asignación masiva.');
        }

        $idConcepto = (int) $this->request->getPost('id_concepto');
        $montoTotal = round((float) $this->request->getPost('monto_total'), 2);
        $grado      = trim((string) $this->request->getPost('grado'));
        $grupo      = trim((string) $this->request->getPost('grupo'));

        $escuelaModel  = new EscuelaModel();
        $alumnoModel   = new AlumnoModel();
        $conceptoModel = new ConceptoPagoModel();
        $cuentaModel   = new CuentaAlumnoModel();

        $escuela      = $escuelaModel->first();
        $cicloEscolar = $escuela->ciclo_escolar ?? date('Y') . '-' . (date('Y') + 1);
        $concepto     = $conceptoModel->find($idConcepto);

        if (!$concepto) {
            return redirect()->back()->with('error', 'El concepto no existe.');
        }

        $builderAlumnos = $alumnoModel->select('id_alumno')
                                      ->groupStart()
                                      ->where('mov_f IS NULL')
                                      ->orWhere('mov_f !=', 'B')
                                      ->groupEnd();

        if ($grado !== '') {
            $builderAlumnos->where('grado', $grado);
        }
        if ($grupo !== '') {
            $builderAlumnos->where('grupo', $grupo);
        }

        $alumnos = $builderAlumnos->get()->getResult();
        if (empty($alumnos)) {
            return redirect()->back()->with('error', 'No se encontraron alumnos activos con ese criterio.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $asignados = 0;
        foreach ($alumnos as $al) {
            $existe = $cuentaModel->where('id_alumno', $al->id_alumno)
                                  ->where('id_concepto', $idConcepto)
                                  ->where('ciclo_escolar', $cicloEscolar)
                                  ->countAllResults();

            if ($existe === 0) {
                $cuentaModel->insert([
                    'id_alumno'       => $al->id_alumno,
                    'id_concepto'     => $idConcepto,
                    'ciclo_escolar'   => $cicloEscolar,
                    'monto_total'     => $montoTotal,
                    'monto_abonado'   => 0.00,
                    'saldo_pendiente' => $montoTotal,
                    'estatus'         => 'PENDIENTE',
                ]);
                $asignados++;
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Ocurrió un error al asignar el concepto masivamente.');
        }

        return redirect()->to(base_url('pagos/cobrar'))
                         ->with('success', "Concepto asignado a {$asignados} alumno(s) para el ciclo {$cicloEscolar}.");
    }

    public function registrarAbono()
    {
        $rules = [
            'id_cuenta'     => 'required|is_natural_no_zero',
            'monto'         => 'required|decimal|greater_than[0]',
            'metodo_pago'   => 'required|in_list[EFECTIVO,DEPOSITO,TRANSFERENCIA]',
            'referencia'    => 'permit_empty|max_length[80]',
            'fecha_pago'    => 'required|valid_date[Y-m-d]',
            'observaciones' => 'permit_empty|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Verifica el monto, método de pago y fecha del abono.');
        }

        $idCuenta      = (int) $this->request->getPost('id_cuenta');
        $montoAbono    = round((float) $this->request->getPost('monto'), 2);
        $metodoPago    = (string) $this->request->getPost('metodo_pago');
        $referencia    = trim((string) $this->request->getPost('referencia'));
        $fechaPago     = (string) $this->request->getPost('fecha_pago');
        $observaciones = trim((string) $this->request->getPost('observaciones'));

        $cuentaModel = new CuentaAlumnoModel();
        $pagoModel   = new PagoReciboModel();

        $cuenta = $cuentaModel->find($idCuenta);
        if (!$cuenta) {
            return redirect()->back()->with('error', 'La cuenta del alumno no existe.');
        }

        if ($cuenta->estatus === 'CANCELADO') {
            return redirect()->back()->with('error', 'No es posible registrar pagos en una cuenta cancelada.');
        }

        $saldoActual = round((float) $cuenta->saldo_pendiente, 2);
        if ($saldoActual <= 0 || $cuenta->estatus === 'PAGADO') {
            return redirect()->back()->with('error', 'Este concepto ya se encuentra liquidado.');
        }

        if ($montoAbono > $saldoActual) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'El monto a pagar ($' . number_format($montoAbono, 2) . ') no puede ser mayor al saldo pendiente ($' . number_format($saldoActual, 2) . ').');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $folio       = $pagoModel->generarSiguienteFolio((int) substr($fechaPago, 0, 4));
        $idUsuario   = session()->get('id_usuario_pago');

        $idPago = $pagoModel->insert([
            'folio'           => $folio,
            'id_cuenta'       => $cuenta->id_cuenta,
            'id_alumno'       => $cuenta->id_alumno,
            'id_usuario_pago' => $idUsuario ? (int) $idUsuario : null,
            'monto'           => $montoAbono,
            'metodo_pago'     => $metodoPago,
            'referencia'      => $referencia !== '' ? $referencia : null,
            'fecha_pago'      => $fechaPago,
            'observaciones'   => $observaciones !== '' ? $observaciones : null,
        ]);

        $nuevoAbonado = round((float) $cuenta->monto_abonado + $montoAbono, 2);
        $nuevoSaldo   = round(max(0, (float) $cuenta->monto_total - $nuevoAbonado), 2);
        $nuevoEstatus = ($nuevoSaldo <= 0.00) ? 'PAGADO' : 'PARCIAL';

        $cuentaModel->update($cuenta->id_cuenta, [
            'monto_abonado'   => $nuevoAbonado,
            'saldo_pendiente' => $nuevoSaldo,
            'estatus'         => $nuevoEstatus,
        ]);

        $db->transComplete();

        if ($db->transStatus() === false || !$idPago) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'No se pudo registrar el pago. Intenta nuevamente.');
        }

        return redirect()->to(base_url("pagos/recibo/{$idPago}"))
                         ->with('success', "Pago registrado correctamente. Recibo {$folio} emitido.");
    }
}
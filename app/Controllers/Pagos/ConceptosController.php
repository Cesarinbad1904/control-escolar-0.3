<?php

namespace App\Controllers\Pagos;

use App\Controllers\BaseController;
use App\Models\ConceptoPagoModel;
use App\Models\EscuelaModel;
use App\Models\CuentaAlumnoModel;

class ConceptosController extends BaseController
{
    public function index()
    {
        $escuelaModel  = new EscuelaModel();
        $conceptoModel = new ConceptoPagoModel();

        $escuela      = $escuelaModel->first();
        $cicloActual  = $escuela->ciclo_escolar ?? date('Y') . '-' . (date('Y') + 1);
        $cicloFiltro  = trim((string) ($this->request->getGet('ciclo') ?? $cicloActual));

        $builder = $conceptoModel->orderBy('activo', 'DESC')->orderBy('nombre', 'ASC');
        if ($cicloFiltro !== '' && $cicloFiltro !== 'TODOS') {
            $builder->where('ciclo_escolar', $cicloFiltro);
        }

        $ciclosDisponibles = $conceptoModel->select('ciclo_escolar')
                                           ->distinct()
                                           ->orderBy('ciclo_escolar', 'DESC')
                                           ->get()
                                           ->getResult();

        return view('pagos/conceptos/index', [
            'titulo'            => 'Catálogo de Conceptos de Pago',
            'escuela'           => $escuela,
            'cicloActual'       => $cicloActual,
            'cicloFiltro'       => $cicloFiltro,
            'ciclosDisponibles' => $ciclosDisponibles,
            'conceptos'         => $builder->get()->getResult(),
        ]);
    }


    public function guardar()
    {
        $rules = [
            'ciclo_escolar' => 'required|max_length[20]',
            'nombre'        => 'required|min_length[2]|max_length[80]',
            'descripcion'   => 'permit_empty|max_length[150]',
            'monto_base'    => 'required|decimal|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Verifica los datos del concepto (nombre, ciclo escolar y monto válido).');
        }

        $conceptoModel = new ConceptoPagoModel();
        $ciclo         = trim((string) $this->request->getPost('ciclo_escolar'));
        $nombre        = mb_strtoupper(trim((string) $this->request->getPost('nombre')), 'UTF-8');
        $descripcion   = trim((string) $this->request->getPost('descripcion'));
        $montoBase     = round((float) $this->request->getPost('monto_base'), 2);

        $duplicado = $conceptoModel->where('ciclo_escolar', $ciclo)
                                   ->where('nombre', $nombre)
                                   ->first();

        if ($duplicado) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', "Ya existe el concepto «{$nombre}» para el ciclo escolar {$ciclo}.");
        }

        $conceptoModel->insert([
            'ciclo_escolar' => $ciclo,
            'nombre'        => $nombre,
            'descripcion'   => $descripcion !== '' ? $descripcion : null,
            'monto_base'    => $montoBase,
            'activo'        => 'SI',
        ]);

        return redirect()->to(base_url('pagos/conceptos?ciclo=' . urlencode($ciclo)))
                         ->with('success', 'Concepto de pago registrado correctamente.');
    }



    public function actualizar($id = null)
    {
        $idConcepto = (int) $id;
        if ($idConcepto <= 0) {
            return redirect()->to(base_url('pagos/conceptos'))->with('error', 'Concepto no válido.');
        }

        $rules = [
            'ciclo_escolar' => 'required|max_length[20]',
            'nombre'        => 'required|min_length[2]|max_length[80]',
            'descripcion'   => 'permit_empty|max_length[150]',
            'monto_base'    => 'required|decimal|greater_than_equal_to[0]',
            'activo'        => 'required|in_list[SI,NO]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Revisa los campos del formulario antes de guardar los cambios.');
        }

        $conceptoModel = new ConceptoPagoModel();
        $concepto      = $conceptoModel->find($idConcepto);
        if (!$concepto) {
            return redirect()->to(base_url('pagos/conceptos'))->with('error', 'El concepto no existe.');
        }

        $ciclo       = trim((string) $this->request->getPost('ciclo_escolar'));
        $nombre      = mb_strtoupper(trim((string) $this->request->getPost('nombre')), 'UTF-8');
        $descripcion = trim((string) $this->request->getPost('descripcion'));
        $montoBase   = round((float) $this->request->getPost('monto_base'), 2);
        $activo      = (string) $this->request->getPost('activo');

        $conceptoModel->update($idConcepto, [
            'ciclo_escolar' => $ciclo,
            'nombre'        => $nombre,
            'descripcion'   => $descripcion !== '' ? $descripcion : null,
            'monto_base'    => $montoBase,
            'activo'        => $activo,
        ]);

        return redirect()->to(base_url('pagos/conceptos?ciclo=' . urlencode($ciclo)))
                         ->with('success', 'Concepto actualizado correctamente.');
    }

    

    public function cambiarEstado($id = null)
    {
        $idConcepto    = (int) $id;
        $conceptoModel = new ConceptoPagoModel();
        $concepto      = $conceptoModel->find($idConcepto);

        if (!$concepto) {
            return redirect()->to(base_url('pagos/conceptos'))->with('error', 'Concepto no encontrado.');
        }

        $nuevoEstado = ($concepto->activo === 'SI') ? 'NO' : 'SI';
        $conceptoModel->update($idConcepto, ['activo' => $nuevoEstado]);

        return redirect()->back()->with('success', 'Estado del concepto actualizado.');
    }


    public function eliminar($id = null)
{
    $idConcepto = (int) $id;
    if ($idConcepto <= 0) {
        return redirect()->to(base_url('pagos/conceptos'))
                         ->with('error', 'Concepto no válido.');
    }

    $conceptoModel = new ConceptoPagoModel();
    $concepto      = $conceptoModel->find($idConcepto);

    if (!$concepto) {
        return redirect()->to(base_url('pagos/conceptos'))
                         ->with('error', 'El concepto no existe.');
    }

    // Verificar si ya existen cuentas de alumnos ligadas a este concepto
    $cuentaModel = new CuentaAlumnoModel();
    $cuentasLigadas = $cuentaModel->where('id_concepto', $idConcepto)->countAllResults();

    if ($cuentasLigadas > 0) {
        return redirect()->to(base_url('pagos/conceptos?ciclo=' . urlencode($concepto->ciclo_escolar)))
                         ->with('error', "No se puede eliminar «{$concepto->nombre}» porque ya está asignado a {$cuentasLigadas} cuenta(s) de alumno. Puedes desactivarlo para conservar el historial.");
    }

    try {
        $conceptoModel->delete($idConcepto);
    } catch (\Throwable $e) {
        return redirect()->to(base_url('pagos/conceptos?ciclo=' . urlencode($concepto->ciclo_escolar)))
                         ->with('error', 'No fue posible eliminar el concepto porque tiene registros relacionados.');
    }

    return redirect()->to(base_url('pagos/conceptos?ciclo=' . urlencode($concepto->ciclo_escolar)))
                     ->with('success', "Concepto «{$concepto->nombre}» eliminado correctamente.");
    }

}
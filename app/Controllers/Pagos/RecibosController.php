<?php

namespace App\Controllers\Pagos;

use App\Controllers\BaseController;
use App\Models\CuentaAlumnoModel;
use App\Models\EscuelaModel;
use App\Models\PagoReciboModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class RecibosController extends BaseController
{
    public function ver($id = null)
    {
        $idPago = (int) $id;
        if ($idPago <= 0) {
            return redirect()->to(base_url('pagos/cobrar'))->with('error', 'Recibo no válido.');
        }

        $pagoModel    = new PagoReciboModel();
        $escuelaModel = new EscuelaModel();

        $recibo = $pagoModel->getReciboDetalle($idPago);
        if (!$recibo) {
            return redirect()->to(base_url('pagos/cobrar'))->with('error', 'El recibo solicitado no existe.');
        }

        $escuela = $escuelaModel->first();

        return view('pagos/recibos/ver', [
            'titulo'  => 'Recibo de Pago ' . $recibo->folio,
            'recibo'  => $recibo,
            'escuela' => $escuela,
        ]);
    }

    public function pdf($id = null)
    {
        $idPago = (int) $id;
        if ($idPago <= 0) {
            return redirect()->to(base_url('pagos/cobrar'))->with('error', 'Recibo no válido.');
        }

        $pagoModel    = new PagoReciboModel();
        $escuelaModel = new EscuelaModel();

        $recibo = $pagoModel->getReciboDetalle($idPago);
        if (!$recibo) {
            return redirect()->to(base_url('pagos/cobrar'))->with('error', 'El recibo solicitado no existe.');
        }

        $escuela  = $escuelaModel->first();
        $qrBase64 = $this->generarQrBase64($recibo);

        $html = view('pagos/recibos/pdf', [
            'recibo'   => $recibo,
            'escuela'  => $escuela,
            'qrBase64' => $qrBase64,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        $nombreArchivo = 'recibo_' . preg_replace('/[^A-Za-z0-9\-_]/', '_', $recibo->folio) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $nombreArchivo . '"')
            ->setBody($dompdf->output());
    }

    public function cancelar($id = null)
    {
        $idPago = (int) $id;
        if ($idPago <= 0) {
            return redirect()->to(base_url('pagos/consultas'))
                             ->with('error', 'Recibo no válido.');
        }

        $rules = [
            'motivo_cancelacion' => 'required|min_length[5]|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Debes indicar un motivo de cancelación (mínimo 5 caracteres).');
        }

        $pagoModel   = new PagoReciboModel();
        $cuentaModel = new CuentaAlumnoModel();

        $pago = $pagoModel->find($idPago);
        if (!$pago) {
            return redirect()->to(base_url('pagos/consultas'))
                             ->with('error', 'El recibo no existe.');
        }

        if (($pago->estatus ?? 'ACTIVO') === 'CANCELADO') {
            return redirect()->back()
                             ->with('error', 'Este recibo ya se encuentra cancelado.');
        }

        $motivo    = trim((string) $this->request->getPost('motivo_cancelacion'));
        $idUsuario = session()->get('id_usuario_pago');

        $db = \Config\Database::connect();
        $db->transStart();

        $pagoModel->update($idPago, [
            'estatus'            => 'CANCELADO',
            'motivo_cancelacion' => $motivo,
            'fecha_cancelacion'  => date('Y-m-d H:i:s'),
            'cancelado_por'      => $idUsuario ? (int) $idUsuario : null,
        ]);

        $cuentaModel->recalcularSaldo((int) $pago->id_cuenta);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()
                             ->with('error', 'No se pudo cancelar el recibo. Intenta nuevamente.');
        }

        return redirect()->to(base_url("pagos/recibo/{$idPago}"))
                         ->with('success', "Recibo {$pago->folio} cancelado y saldo de la cuenta actualizado.");
    }

    private function generarQrBase64(object $recibo): ?string
    {
        $qrLib = ROOTPATH . 'vendor/phpqrcode/qrlib.php';
        if (!is_file($qrLib) || !class_exists('\QRcode')) {
            if (is_file($qrLib)) {
                require_once $qrLib;
            }
        }

        if (!class_exists('\QRcode')) {
            return null;
        }

        $qrDir = FCPATH . 'uploads/qr/';
        if (!is_dir($qrDir)) {
            mkdir($qrDir, 0775, true);
        }

        $tempFile = $qrDir . 'recibo_' . $recibo->id_pago . '_' . uniqid() . '.png';
        $estatus  = $recibo->estatus ?? 'ACTIVO';
        $textoQr  = "FOLIO:{$recibo->folio}|CURP:{$recibo->curp}|MONTO:{$recibo->monto}|FECHA:{$recibo->fecha_pago}|ESTATUS:{$estatus}";

        \QRcode::png($textoQr, $tempFile, QR_ECLEVEL_L, 3, 1);

        if (!is_file($tempFile)) {
            return null;
        }

        $dataUri = 'data:image/png;base64,' . base64_encode((string) file_get_contents($tempFile));
        @unlink($tempFile);

        return $dataUri;
    }
}
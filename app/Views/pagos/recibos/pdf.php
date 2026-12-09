<?php
$nombreAlumno = trim(
    ($recibo->primer_apellido_alumno ?? '') . ' ' .
    ($recibo->segundo_apellido_alumno ?? '') . ' ' .
    ($recibo->nombre_alumno ?? '')
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo <?= esc($recibo->folio) ?></title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            margin: 24px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #d97706;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .escuela-nombre {
            font-size: 15px;
            font-weight: bold;
            color: #111827;
        }
        .muted {
            color: #6b7280;
            font-size: 10px;
        }
        .folio-box {
            text-align: right;
        }
        .folio {
            font-size: 14px;
            font-weight: bold;
            color: #b45309;
        }
        .info-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .info-table, .detalle-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 3px 6px;
            vertical-align: top;
        }
        .detalle-table th, .detalle-table td {
            border: 1px solid #d1d5db;
            padding: 8px;
        }
        .detalle-table th {
            background: #f3f4f6;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        .text-right {
            text-align: right;
        }
        .monto-destacado {
            font-size: 13px;
            font-weight: bold;
            color: #047857;
        }
        .resumen-table {
            width: 100%;
            margin-top: 12px;
            border-collapse: collapse;
        }
        .resumen-table td {
            padding: 4px 6px;
            font-size: 10.5px;
        }
        .footer-table {
            width: 100%;
            margin-top: 22px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .qr-img {
            width: 78px;
            height: 78px;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="escuela-nombre"><?= esc($escuela->nombre ?? 'INSTITUCIÓN EDUCATIVA') ?></div>
                <div class="muted">
                    CCT: <?= esc($escuela->cct ?? '—') ?> &bull; Turno: <?= esc($escuela->turno ?? '—') ?> &bull; Ciclo: <?= esc($recibo->ciclo_escolar) ?>
                </div>
                <div class="muted">
                    <?= esc(trim(($escuela->calle_num ?? '') . ', ' . ($escuela->colonia ?? '') . ', ' . ($escuela->municipio ?? ''), ', ')) ?>
                </div>
            </td>
            <td class="folio-box">
                <div class="muted">RECIBO OFICIAL DE PAGO</div>
                <div class="folio"><?= esc($recibo->folio) ?></div>
                <div class="muted">Fecha de pago: <strong><?= esc($recibo->fecha_pago) ?></strong></div>
            </td>
        </tr>
    </table>

    <div class="info-box">
        <table class="info-table">
            <tr>
                <td><strong>Alumno:</strong> <?= esc($nombreAlumno) ?></td>
                <td><strong>Grado y Grupo:</strong> <?= esc($recibo->grado) ?>&deg; &laquo;<?= esc($recibo->grupo) ?>&raquo;</td>
            </tr>
            <tr>
                <td><strong>CURP:</strong> <?= esc($recibo->curp) ?></td>
                <td><strong>Estatus de cuenta:</strong> <?= esc($recibo->estatus_cuenta) ?></td>
            </tr>
        </table>
    </div>

    <table class="detalle-table">
        <thead>
            <tr>
                <th>Concepto</th>
                <th>Tipo de pago</th>
                <th>Referencia</th>
                <th class="text-right">Monto abonado</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong><?= esc($recibo->concepto_nombre) ?></strong></td>
                <td><?= esc($recibo->metodo_pago) ?></td>
                <td><?= esc($recibo->referencia ?? '—') ?></td>
                <td class="text-right monto-destacado">$<?= number_format((float) $recibo->monto, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <table class="resumen-table">
        <tr>
            <td><strong>Monto total del concepto:</strong> $<?= number_format((float) $recibo->monto_total, 2) ?></td>
            <td><strong>Total abonado:</strong> $<?= number_format((float) $recibo->monto_abonado, 2) ?></td>
            <td class="text-right"><strong>Saldo pendiente:</strong> $<?= number_format((float) $recibo->saldo_pendiente, 2) ?></td>
        </tr>
    </table>

    <?php if (!empty($recibo->observaciones)): ?>
        <p class="muted" style="margin-top: 10px;">
            <strong>Observaciones:</strong> <?= esc($recibo->observaciones) ?>
        </p>
    <?php endif; ?>

    <table class="footer-table">
        <tr>
            <td class="muted">
                <div><strong>Atendió:</strong> <?= esc($recibo->cobrado_por ?? 'Tesorería Escolar') ?></div>
                <div>Documento emitido electrónicamente por el Módulo de Control de Pagos.</div>
            </td>
            <?php if (!empty($qrBase64)): ?>
                <td class="text-right" style="width: 90px;">
                    <img src="<?= $qrBase64 ?>" alt="QR Recibo" class="qr-img">
                </td>
            <?php endif; ?>
        </tr>
    </table>
</body>
</html>
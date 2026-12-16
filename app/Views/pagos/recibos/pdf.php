<?php
$nombreAlumno = trim(
    ($recibo->primer_apellido_alumno ?? '') . ' ' .
    ($recibo->segundo_apellido_alumno ?? '') . ' ' .
    ($recibo->nombre_alumno ?? '')
);
$estaCancelado = (($recibo->estatus ?? 'ACTIVO') === 'CANCELADO');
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
            border-bottom: 2px solid <?= $estaCancelado ? '#dc2626' : '#d97706' ?>;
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
            color: <?= $estaCancelado ? '#b91c1c' : '#b45309' ?>;
        }
        .badge-estado {
            display: inline-block;
            padding: 2px 7px;
            font-size: 9px;
            font-weight: bold;
            border-radius: 4px;
            margin-top: 4px;
        }
        .badge-cancelado {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .badge-activo {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .alerta-cancelado {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            border-left: 4px solid #dc2626;
            color: #7f1d1d;
            padding: 9px 12px;
            border-radius: 4px;
            margin-bottom: 14px;
            font-size: 10px;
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
        .tachado {
            text-decoration: line-through;
            color: #9ca3af;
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
        .qr-box {
            display: inline-block;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 4px;
            text-align: center;
            background: #ffffff;
        }
        .qr-img {
            width: 96px;
            height: 96px;
            display: block;
        }
        .qr-caption {
            font-size: 8px;
            color: #6b7280;
            margin-top: 2px;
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
                <div class="folio <?= $estaCancelado ? 'tachado' : '' ?>"><?= esc($recibo->folio) ?></div>
                <div>
                    <span class="badge-estado <?= $estaCancelado ? 'badge-cancelado' : 'badge-activo' ?>">
                        <?= $estaCancelado ? 'RECIBO CANCELADO' : 'ACTIVO' ?>
                    </span>
                </div>
                <div class="muted" style="margin-top: 4px;">Fecha de pago: <strong><?= esc($recibo->fecha_pago) ?></strong></div>
            </td>
        </tr>
    </table>

    <?php if ($estaCancelado): ?>
        <div class="alerta-cancelado">
            <div><strong>COMPROBANTE CANCELADO — SIN VALIDEZ PARA INGRESO EN CAJA</strong></div>
            <div style="margin-top: 3px;">
                <strong>Motivo:</strong> <?= esc($recibo->motivo_cancelacion ?? 'Sin motivo especificado') ?>
            </div>
            <?php if (!empty($recibo->fecha_cancelacion) || !empty($recibo->cancelado_por_nombre)): ?>
                <div class="muted" style="color: #991b1b; margin-top: 2px;">
                    <?php if (!empty($recibo->fecha_cancelacion)): ?>
                        Fecha de cancelación: <?= esc($recibo->fecha_cancelacion) ?>
                    <?php endif; ?>
                    <?php if (!empty($recibo->cancelado_por_nombre)): ?>
                        &bull; Cancelado por: <?= esc($recibo->cancelado_por_nombre) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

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
                <td class="text-right <?= $estaCancelado ? 'tachado' : 'monto-destacado' ?>">
                    $<?= number_format((float) $recibo->monto, 2) ?>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="resumen-table">
        <tr>
            <td><strong>Monto total del concepto:</strong> $<?= number_format((float) $recibo->monto_total, 2) ?></td>
            <td><strong>Total abonado vigente:</strong> $<?= number_format((float) $recibo->monto_abonado, 2) ?></td>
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
            <td class="muted" style="vertical-align: bottom;">
                <div><strong>Atendió:</strong> <?= esc($recibo->cobrado_por ?? 'Tesorería Escolar') ?></div>
                <div>Documento emitido electrónicamente por el Módulo de Control de Pagos.</div>
            </td>
            <?php if (!empty($qrBase64)): ?>
                <td class="text-right" style="width: 112px; vertical-align: bottom;">
                    <div class="qr-box">
                        <img src="<?= $qrBase64 ?>" alt="QR Recibo" class="qr-img">
                        <div class="qr-caption">Verificación de recibo</div>
                    </div>
                </td>
            <?php endif; ?>
        </tr>
    </table>
</body>
</html>
<?= $this->extend('layouts/pagos') ?>

<?= $this->section('contenido') ?>

<?php
$nombreAlumno = trim(
    ($recibo->primer_apellido_alumno ?? '') . ' ' .
    ($recibo->segundo_apellido_alumno ?? '') . ' ' .
    ($recibo->nombre_alumno ?? '')
);
?>

<div class="max-w-3xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
        <a href="<?= base_url('pagos/cobrar/alumno/' . $recibo->id_alumno) ?>" class="btn btn-outline btn-sm">
            Volver al alumno
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()" class="btn btn-ghost btn-sm">
                Imprimir
            </button>
            <a href="<?= base_url('pagos/recibo/' . $recibo->id_pago . '/pdf') ?>" target="_blank" class="btn btn-primary btn-sm">
                Descargar / Ver PDF
            </a>

            <?php if (($recibo->estatus ?? 'ACTIVO') !== 'CANCELADO'): ?>
                <button
                    type="button"
                    class="btn btn-outline btn-error btn-sm"
                    onclick="document.getElementById('modal_cancelar_recibo').showModal()"
                >
                    Cancelar recibo
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div role="alert" class="alert alert-success text-sm print:hidden">
            <span><?= esc(session()->getFlashdata('success')) ?></span>
        </div>
    <?php endif; ?>

    <div class="card bg-base-100 shadow-lg border border-base-300">
        <div class="card-body p-6 sm:p-8 space-y-6">
            <!-- Encabezado escolar y folio -->
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-base-200 pb-4">
                <div>
                    <h1 class="text-xl font-extrabold"><?= esc($escuela->nombre ?? 'INSTITUCIÓN EDUCATIVA') ?></h1>
                    <p class="text-xs text-base-content/70 font-mono">
                        CCT: <?= esc($escuela->cct ?? '—') ?> · Turno: <?= esc($escuela->turno ?? '—') ?>
                    </p>
                    <p class="text-xs text-base-content/60">
                        <?= esc(trim(($escuela->calle_num ?? '') . ', ' . ($escuela->colonia ?? '') . ', ' . ($escuela->municipio ?? ''), ', ')) ?>
                    </p>
                </div>

                <div class="sm:text-right">
                    <span class="badge badge-primary badge-outline font-mono font-bold">RECIBO DE PAGO</span>
                    <p class="text-lg font-mono font-extrabold mt-1"><?= esc($recibo->folio) ?></p>
                    <p class="text-xs text-base-content/70">Fecha: <strong><?= esc($recibo->fecha_pago) ?></strong></p>
                    <p class="text-xs text-base-content/70">Ciclo: <strong><?= esc($recibo->ciclo_escolar) ?></strong></p>
                </div>
            </div>

            <!-- Datos del alumno -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-base-200/60 p-4 rounded-box text-sm">
                <div class="sm:col-span-2">
                    <span class="text-xs text-base-content/60 block">Alumno</span>
                    <span class="font-bold"><?= esc($nombreAlumno) ?></span>
                </div>
                <div>
                    <span class="text-xs text-base-content/60 block">Grado y Grupo</span>
                    <span class="font-bold"><?= esc($recibo->grado) ?>° · Grupo "<?= esc($recibo->grupo) ?>"</span>
                </div>
                <div class="sm:col-span-3">
                    <span class="text-xs text-base-content/60 block">CURP</span>
                    <span class="font-mono text-xs"><?= esc($recibo->curp) ?></span>
                </div>
            </div>

            <!-- Detalle del pago y saldo -->
            <div class="overflow-x-auto">
                <table class="table table-sm border border-base-200">
                    <thead>
                        <tr class="bg-base-200/50">
                            <th>Concepto</th>
                            <th>Método de pago</th>
                            <th>Referencia</th>
                            <th class="text-right">Monto abonado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="font-semibold"><?= esc($recibo->concepto_nombre) ?></td>
                            <td><span class="badge badge-outline badge-xs"><?= esc($recibo->metodo_pago) ?></span></td>
                            <td class="font-mono text-xs"><?= esc($recibo->referencia ?? '—') ?></td>
                            <td class="text-right font-extrabold text-base text-success">
                                $<?= number_format((float) $recibo->monto, 2) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Resumen de la cuenta (útil para pagos parciales) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs border-t border-base-200 pt-4">
                <div>
                    <span class="text-base-content/60 block">Monto total del concepto</span>
                    <span class="font-bold text-sm">$<?= number_format((float) $recibo->monto_total, 2) ?></span>
                </div>
                <div>
                    <span class="text-base-content/60 block">Total abonado a la fecha</span>
                    <span class="font-bold text-sm">$<?= number_format((float) $recibo->monto_abonado, 2) ?></span>
                </div>
                <div>
                    <span class="text-base-content/60 block">Saldo pendiente (<?= esc($recibo->estatus_cuenta) ?>)</span>
                    <span class="font-bold text-sm <?= (float) $recibo->saldo_pendiente > 0 ? 'text-error' : 'text-success' ?>">
                        $<?= number_format((float) $recibo->saldo_pendiente, 2) ?>
                    </span>
                </div>
            </div>

            <?php if (!empty($recibo->observaciones)): ?>
                <div class="text-xs text-base-content/75 bg-base-200/40 p-3 rounded-box">
                    <strong>Observaciones:</strong> <?= esc($recibo->observaciones) ?>
                </div>
            <?php endif; ?>

            <?php if (($recibo->estatus ?? 'ACTIVO') === 'CANCELADO'): ?>
                <div role="alert" class="alert alert-error text-sm">
                    <div>
                        <p class="font-bold">RECIBO CANCELADO</p>
                        <p class="text-xs">Motivo: <?= esc($recibo->motivo_cancelacion ?? 'Sin especificar') ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-2 text-xs text-base-content/60 pt-3 border-t border-base-200">
                <span>Atendió: <strong><?= esc($recibo->cobrado_por ?? 'Tesorería') ?></strong></span>
                <span>Comprobante generado por el Sistema de Control Escolar</span>
            </div>
        </div>
    </div>
</div>

<dialog id="modal_cancelar_recibo" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg text-error mb-2">Cancelar recibo <?= esc($recibo->folio) ?></h3>
        <p class="text-xs text-base-content/70 mb-3">
            El recibo quedará marcado como <strong>CANCELADO</strong> y el monto de <strong>$<?= number_format((float) $recibo->monto, 2) ?></strong> volverá al saldo pendiente de la cuenta del alumno.
        </p>

        <form action="<?= base_url('pagos/recibo/cancelar/' . $recibo->id_pago) ?>" method="post" class="space-y-3">
            <?= csrf_field() ?>

            <div class="form-control">
                <label class="label" for="motivo_cancelacion">
                    <span class="label-text font-medium">Motivo de cancelación *</span>
                </label>
                <textarea
                    id="motivo_cancelacion"
                    name="motivo_cancelacion"
                    rows="3"
                    minlength="5"
                    maxlength="255"
                    placeholder="Ej. Error en el monto capturado, pago duplicado o devolución..."
                    class="textarea textarea-bordered w-full text-sm"
                    required
                ></textarea>
            </div>

            <div class="modal-action">
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('modal_cancelar_recibo').close()">
                    Cerrar
                </button>
                <button type="submit" class="btn btn-error btn-sm text-white">
                    Confirmar cancelación
                </button>
            </div>
        </form>
    </div>
</dialog>

<?= $this->endSection() ?>
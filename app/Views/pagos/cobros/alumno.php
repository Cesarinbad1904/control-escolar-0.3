<?= $this->extend('layouts/pagos') ?>

<?= $this->section('contenido') ?>

<?php
$nombreAlumno = trim(
    ($alumno->primer_apellido_alumno ?? '') . ' ' .
    ($alumno->segundo_apellido_alumno ?? '') . ' ' .
    ($alumno->nombre_alumno ?? '')
);
?>

<div class="space-y-6">
    <!-- Encabezado y datos del alumno -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <div class="text-xs breadcrumbs py-0 mb-1">
                <ul>
                    <li><a href="<?= base_url('pagos/cobrar') ?>">Cobrar a alumnos</a></li>
                    <li>Estado de cuenta</li>
                </ul>
            </div>
            <h1 class="text-2xl font-bold"><?= esc($nombreAlumno) ?></h1>
            <p class="text-sm text-base-content/70 font-mono">
                CURP: <?= esc($alumno->curp) ?> · Grado: <strong><?= esc($alumno->grado) ?>°</strong> · Grupo: <strong><?= esc($alumno->grupo) ?></strong> · Ciclo: <strong><?= esc($cicloEscolar) ?></strong>
            </p>
        </div>

        <a href="<?= base_url('pagos/cobrar') ?>" class="btn btn-outline btn-sm">
            Volver a búsqueda
        </a>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div role="alert" class="alert alert-success text-sm">
            <span><?= esc(session()->getFlashdata('success')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div role="alert" class="alert alert-error text-sm">
            <span><?= esc(session()->getFlashdata('error')) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Cuentas / Conceptos del alumno -->
        <div class="card bg-base-100 shadow border border-base-300 lg:col-span-2">
            <div class="card-body">
                <h2 class="card-title text-lg mb-3">Conceptos y saldos del ciclo <?= esc($cicloEscolar) ?></h2>

                <div class="overflow-x-auto">
                    <table class="table table-zebra table-sm">
                        <thead>
                            <tr>
                                <th>Concepto</th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Abonado</th>
                                <th class="text-right">Saldo</th>
                                <th>Estatus</th>
                                <th class="text-right">Pago</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cuentas)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-6 text-base-content/60">
                                        Este alumno aún no tiene conceptos asignados en este ciclo escolar.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($cuentas as $cta): ?>
                                    <?php
                                    $saldo = (float) $cta->saldo_pendiente;
                                    $badgeClass = match ($cta->estatus) {
                                        'PAGADO'    => 'badge-success',
                                        'PARCIAL'   => 'badge-warning',
                                        'CANCELADO' => 'badge-error',
                                        default     => 'badge-info',
                                    };
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="font-semibold"><?= esc($cta->concepto_nombre) ?></div>
                                            <?php if (!empty($cta->concepto_descripcion)): ?>
                                                <div class="text-xs text-base-content/60"><?= esc($cta->concepto_descripcion) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">$<?= number_format((float) $cta->monto_total, 2) ?></td>
                                        <td class="text-right text-success font-medium">$<?= number_format((float) $cta->monto_abonado, 2) ?></td>
                                        <td class="text-right font-bold <?= $saldo > 0 ? 'text-error' : 'text-base-content/60' ?>">
                                            $<?= number_format($saldo, 2) ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= $badgeClass ?> badge-xs"><?= esc($cta->estatus) ?></span>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($saldo > 0 && $cta->estatus !== 'CANCELADO'): ?>
                                                <button
                                                    type="button"
                                                    class="btn btn-primary btn-xs"
                                                    onclick='abrirModalAbono(<?= json_encode([
                                                        'id_cuenta'       => $cta->id_cuenta,
                                                        'concepto_nombre' => $cta->concepto_nombre,
                                                        'monto_total'     => $cta->monto_total,
                                                        'monto_abonado'   => $cta->monto_abonado,
                                                        'saldo_pendiente' => $cta->saldo_pendiente,
                                                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                                >
                                                    Abonar / Pagar
                                                </button>
                                            <?php else: ?>
                                                <span class="text-xs text-base-content/50">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Asignar nuevo concepto al alumno -->
        <div class="card bg-base-100 shadow border border-base-300 h-fit">
            <div class="card-body">
                <h2 class="card-title text-lg mb-2">Asignar concepto</h2>
                <p class="text-xs text-base-content/70 mb-3">
                    Agrega un concepto individual al estado de cuenta del alumno.
                </p>

                <form action="<?= base_url('pagos/cobrar/asignar-concepto') ?>" method="post" class="space-y-3" data-parsley-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_alumno" value="<?= (int) $alumno->id_alumno ?>">

                    <div class="form-control">
                        <label class="label"><span class="label-text font-medium">Concepto *</span></label>
                        <select id="select_concepto_alumno" name="id_concepto" class="select select-bordered select-sm w-full" required onchange="autocompletarMontoAlumno()">
                            <option value="">Selecciona...</option>
                            <?php foreach ($conceptosDisponibles as $con): ?>
                                <option value="<?= $con->id_concepto ?>" data-monto="<?= esc($con->monto_base) ?>">
                                    <?= esc($con->nombre) ?> ($<?= number_format((float) $con->monto_base, 2) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-medium">Monto total ($) *</span></label>
                        <input type="number" step="0.01" min="0.01" id="monto_total_alumno" name="monto_total" class="input input-bordered input-sm w-full" required>
                    </div>

                    <button type="submit" class="btn btn-outline btn-primary btn-sm w-full">
                        Agregar al estado de cuenta
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Historial de recibos del alumno -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body">
            <h2 class="card-title text-lg mb-3">Recibos emitidos para este alumno</h2>

            <div class="overflow-x-auto">
                <table class="table table-zebra table-sm">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Concepto</th>
                            <th>Método</th>
                            <th>Referencia</th>
                            <th class="text-right">Monto abonado</th>
                            <th>Estatus</th>
                            <th>Atendió</th>
                            <th class="text-center">Comprobante</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($historialPagos)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-6 text-base-content/60">
                                    Aún no hay recibos emitidos para este alumno.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($historialPagos as $hp): ?>
                                <?php $estaCancelado = (($hp->estatus ?? 'ACTIVO') === 'CANCELADO'); ?>
                                <tr class="<?= $estaCancelado ? 'opacity-75' : '' ?>">
                                    <td class="font-mono font-semibold <?= $estaCancelado ? 'line-through text-base-content/60' : '' ?>">
                                        <?= esc($hp->folio) ?>
                                    </td>
                                    <td><?= esc($hp->fecha_pago) ?></td>
                                    <td class="font-medium"><?= esc($hp->concepto_nombre) ?></td>
                                    <td><span class="badge badge-outline badge-xs"><?= esc($hp->metodo_pago) ?></span></td>
                                    <td class="font-mono text-xs"><?= esc($hp->referencia ?? '—') ?></td>
                                    <td class="text-right font-bold <?= $estaCancelado ? 'line-through text-base-content/50' : 'text-success' ?>">
                                        $<?= number_format((float) $hp->monto, 2) ?>
                                    </td>
                                    <td>
                                        <?php if ($estaCancelado): ?>
                                            <span class="badge badge-error badge-xs">CANCELADO</span>
                                            <?php if (!empty($hp->motivo_cancelacion)): ?>
                                                <div class="text-[11px] text-error/80 max-w-44 truncate" title="<?= esc($hp->motivo_cancelacion) ?>">
                                                    <?= esc($hp->motivo_cancelacion) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge badge-success badge-outline badge-xs">ACTIVO</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-xs"><?= esc($hp->cobrado_por ?? 'Sistema') ?></td>
                                    <td class="text-center whitespace-nowrap">
                                        <a href="<?= base_url('pagos/recibo/' . $hp->id_pago) ?>" class="btn btn-ghost btn-xs">Ver</a>
                                        <a href="<?= base_url('pagos/recibo/' . $hp->id_pago . '/pdf') ?>" target="_blank" class="btn btn-outline btn-xs">PDF</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal para registrar abono parcial o pago total -->
<dialog id="modal_registrar_abono" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg mb-1">Registrar pago / abono parcial</h3>
        <p id="abono_subtitulo" class="text-xs text-base-content/70 mb-4"></p>

        <form action="<?= base_url('pagos/cobrar/registrar-abono') ?>" method="post" class="space-y-3" data-parsley-validate>
            <?= csrf_field() ?>
            <input type="hidden" id="abono_id_cuenta" name="id_cuenta">

            <div class="bg-base-200 rounded-box p-3 text-xs flex flex-wrap justify-between gap-2">
                <span>Total concepto: <strong id="abono_monto_total">$0.00</strong></span>
                <span>Abonado: <strong id="abono_monto_abonado" class="text-success">$0.00</strong></span>
                <span>Saldo pendiente: <strong id="abono_saldo_pendiente" class="text-error">$0.00</strong></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="form-control">
                    <label class="label"><span class="label-text font-medium">Monto a pagar ($) *</span></label>
                    <input type="number" step="0.01" min="0.01" id="abono_monto" name="monto" class="input input-bordered input-sm w-full" required>
                    <label class="label py-0.5">
                        <button type="button" class="label-text-alt link link-primary" onclick="llenarSaldoTotal()">
                            Pagar saldo completo
                        </button>
                    </label>
                </div>

                <div class="form-control">
                    <label class="label"><span class="label-text font-medium">Tipo / Método de pago *</span></label>
                    <select id="abono_metodo" name="metodo_pago" class="select select-bordered select-sm w-full" required>
                        <option value="EFECTIVO">EFECTIVO</option>
                        <option value="DEPOSITO">DEPÓSITO</option>
                        <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="form-control">
                    <label class="label"><span class="label-text font-medium">Fecha de pago *</span></label>
                    <input type="date" id="abono_fecha" name="fecha_pago" value="<?= date('Y-m-d') ?>" class="input input-bordered input-sm w-full" required>
                </div>

                <div class="form-control">
                    <label class="label"><span class="label-text font-medium">Referencia / Folio bancario</span></label>
                    <input type="text" id="abono_referencia" name="referencia" placeholder="Opcional" class="input input-bordered input-sm w-full">
                </div>
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text font-medium">Observaciones</span></label>
                <input type="text" id="abono_observaciones" name="observaciones" placeholder="Ej. Primer abono de 3, talla M..." class="input input-bordered input-sm w-full">
            </div>

            <div class="modal-action">
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('modal_registrar_abono').close()">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Guardar y emitir recibo</button>
            </div>
        </form>
    </div>
</dialog>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    let saldoActualModal = 0;

    function autocompletarMontoAlumno() {
        const sel = document.getElementById('select_concepto_alumno');
        const input = document.getElementById('monto_total_alumno');
        if (!sel || !input) return;
        const opt = sel.options[sel.selectedIndex];
        const montoBase = opt ? opt.getAttribute('data-monto') : '';
        if (montoBase !== null && montoBase !== '') {
            input.value = parseFloat(montoBase).toFixed(2);
        }
    }

    function abrirModalAbono(cta) {
        saldoActualModal = parseFloat(cta.saldo_pendiente || 0);
        document.getElementById('abono_id_cuenta').value = cta.id_cuenta;
        document.getElementById('abono_subtitulo').textContent = 'Concepto: ' + cta.concepto_nombre;
        document.getElementById('abono_monto_total').textContent = '$' + parseFloat(cta.monto_total || 0).toFixed(2);
        document.getElementById('abono_monto_abonado').textContent = '$' + parseFloat(cta.monto_abonado || 0).toFixed(2);
        document.getElementById('abono_saldo_pendiente').textContent = '$' + saldoActualModal.toFixed(2);

        const montoInput = document.getElementById('abono_monto');
        montoInput.max = saldoActualModal.toFixed(2);
        montoInput.value = saldoActualModal.toFixed(2);

        document.getElementById('modal_registrar_abono').showModal();
    }

    function llenarSaldoTotal() {
        const montoInput = document.getElementById('abono_monto');
        if (montoInput && saldoActualModal > 0) {
            montoInput.value = saldoActualModal.toFixed(2);
        }
    }
</script>
<?= $this->endSection() ?>

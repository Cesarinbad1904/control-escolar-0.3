<?= $this->extend('layouts/pagos') ?>

<?= $this->section('contenido') ?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Panel de Control de Pagos</h1>
            <p class="text-sm text-base-content/70">
                <?= esc($escuela->nombre ?? 'Plantel Escolar') ?> · Ciclo escolar: <strong><?= esc($cicloEscolar) ?></strong>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="<?= base_url('pagos/cobrar') ?>" class="btn btn-primary btn-sm">Registrar Pago / Cobrar</a>
            <a href="<?= base_url('pagos/conceptos') ?>" class="btn btn-outline btn-sm">Conceptos</a>
            <a href="<?= base_url('pagos/consultas') ?>" class="btn btn-outline btn-sm">Consultas y Reportes</a>
        </div>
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

    <!-- KPIs principales -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title">Recaudado hoy</div>
            <div class="stat-value text-primary text-2xl">$<?= number_format($recaudadoHoy, 2) ?></div>
            <div class="stat-desc"><?= date('d/m/Y') ?></div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title">Recaudado en el mes</div>
            <div class="stat-value text-secondary text-2xl">$<?= number_format($recaudadoMes, 2) ?></div>
            <div class="stat-desc"><?= date('m/Y') ?></div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title">Total del ciclo escolar</div>
            <div class="stat-value text-success text-2xl">$<?= number_format($recaudadoCiclo, 2) ?></div>
            <div class="stat-desc">Ciclo <?= esc($cicloEscolar) ?></div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title">Saldo pendiente por cobrar</div>
            <div class="stat-value text-warning text-2xl">$<?= number_format($saldoPendienteCiclo, 2) ?></div>
            <div class="stat-desc">Cuentas abiertas / parciales</div>
        </div>
    </div>

    <!-- Desglose por método de pago -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <?php foreach (['EFECTIVO' => 'Efectivo', 'DEPOSITO' => 'Depósito', 'TRANSFERENCIA' => 'Transferencia'] as $clave => $etiqueta): ?>
            <div class="card bg-base-100 shadow border border-base-300">
                <div class="card-body py-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-base-content/70"><?= esc($etiqueta) ?></span>
                        <span class="badge badge-ghost badge-sm">
                            <?= (int) ($desgloseMetodo[$clave]['cantidad'] ?? 0) ?> recibos
                        </span>
                    </div>
                    <p class="text-xl font-bold mt-1">
                        $<?= number_format((float) ($desgloseMetodo[$clave]['total'] ?? 0), 2) ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Últimos recibos emitidos -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body">
            <div class="flex items-center justify-between mb-3">
                <h2 class="card-title text-lg">Últimos recibos emitidos</h2>
                <a href="<?= base_url('pagos/consultas') ?>" class="link link-primary text-sm">Ver todos</a>
            </div>

            <div class="overflow-x-auto">
                <table class="table table-zebra table-sm">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Alumno</th>
                            <th>Grado / Grupo</th>
                            <th>Concepto</th>
                            <th>Método</th>
                            <th class="text-right">Monto</th>
                            <th class="text-center">Recibo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ultimosRecibos)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-6 text-base-content/60">
                                    Aún no se han registrado pagos en el sistema.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ultimosRecibos as $rec): ?>
                                <?php
                                $nombreAlumno = trim(
                                    ($rec->primer_apellido_alumno ?? '') . ' ' .
                                    ($rec->segundo_apellido_alumno ?? '') . ' ' .
                                    ($rec->nombre_alumno ?? '')
                                );
                                ?>
                                <tr>
                                    <td class="font-mono font-semibold"><?= esc($rec->folio) ?></td>
                                    <td><?= esc($rec->fecha_pago) ?></td>
                                    <td><?= esc($nombreAlumno) ?></td>
                                    <td><?= esc($rec->grado) ?>° "<?= esc($rec->grupo) ?>"</td>
                                    <td><?= esc($rec->concepto_nombre) ?></td>
                                    <td><span class="badge badge-outline badge-xs"><?= esc($rec->metodo_pago) ?></span></td>
                                    <td class="text-right font-semibold">$<?= number_format((float) $rec->monto, 2) ?></td>
                                    <td class="text-center">
                                        <a href="<?= base_url('pagos/recibo/' . $rec->id_pago) ?>" class="btn btn-ghost btn-xs">
                                            Ver
                                        </a>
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

<?= $this->endSection() ?>
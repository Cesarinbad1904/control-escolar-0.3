<?= $this->extend('layouts/pagos') ?>

<?= $this->section('contenido') ?>

<?php
$queryString = http_build_query(array_filter($filtros, static fn($v) => $v !== ''));
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <div class="text-xs breadcrumbs p-0 mb-1">
                <ul>
                    <li><a href="<?= base_url('pagos/dashboard') ?>">Pagos y Cobros</a></li>
                    <li>Consultas y Reportes</li>
                    <li class="font-semibold text-primary">Cartera y Morosidad</li>
                </ul>
            </div>
            <h1 class="text-2xl font-bold">Reporte de Cartera y Morosidad por Alumno</h1>
            <p class="text-sm text-base-content/70">
                Consulta adeudos, abonos y saldos pendientes por ciclo escolar, grado, grupo y concepto (incluyendo alumnos sin pagos registrados).
            </p>
        </div>

        <div class="flex gap-2">
            <a href="<?= base_url('pagos/consultas/cartera/exportar-csv' . ($queryString ? '?' . $queryString : '')) ?>" class="btn btn-success btn-sm text-white gap-1">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Exportar CSV
            </a>
            <button onclick="window.print()" class="btn btn-outline btn-sm gap-1 print:hidden">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Imprimir
            </button>
        </div>
    </div>

    <!-- Indicadores / KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title text-xs font-semibold">Total Asignado (Cartera)</div>
            <div class="stat-value text-2xl">$<?= number_format((float) $totalAsignado, 2) ?></div>
            <div class="stat-desc"><?= count($cuentas) ?> cuenta(s) asignada(s)</div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title text-xs font-semibold">Total Recaudado (Abonado)</div>
            <div class="stat-value text-2xl text-success">$<?= number_format((float) $totalAbonado, 2) ?></div>
            <div class="stat-desc font-medium text-success/80">
                <?= $totalAsignado > 0 ? round(($totalAbonado / $totalAsignado) * 100, 1) : 0 ?>% recaudado
            </div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title text-xs font-semibold">Saldo Pendiente (Adeudos)</div>
            <div class="stat-value text-2xl text-warning">$<?= number_format((float) $totalPendiente, 2) ?></div>
            <div class="stat-desc font-medium text-warning-content/80">
                <?= $totalAsignado > 0 ? round(($totalPendiente / $totalAsignado) * 100, 1) : 0 ?>% por cobrar
            </div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title text-xs font-semibold">Alumnos sin ningún pago</div>
            <div class="stat-value text-2xl text-error"><?= $sinNingunPago ?></div>
            <div class="stat-desc text-error/80 font-medium"><?= $conPagoParcial ?> con abono parcial</div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card bg-base-100 shadow border border-base-300 print:hidden">
        <div class="card-body py-4">
            <form method="get" action="<?= base_url('pagos/consultas/cartera') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Ciclo escolar</span></label>
                    <select name="ciclo" class="select select-bordered select-sm w-full">
                        <option value="TODOS" <?= (($filtros['ciclo'] ?? '') === 'TODOS') ? 'selected' : '' ?>>Todos los ciclos</option>
                        <?php foreach ($ciclos as $c): ?>
                            <option value="<?= esc($c->ciclo_escolar) ?>" <?= (($filtros['ciclo'] ?? '') === $c->ciclo_escolar) ? 'selected' : '' ?>>
                                <?= esc($c->ciclo_escolar) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Grado</span></label>
                    <select name="grado" class="select select-bordered select-sm w-full">
                        <option value="">Todos</option>
                        <?php foreach (['1', '2', '3', '4', '5', '6'] as $g): ?>
                            <option value="<?= $g ?>" <?= (($filtros['grado'] ?? '') === $g) ? 'selected' : '' ?>>
                                <?= $g ?>° Grado
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Grupo</span></label>
                    <select name="grupo" class="select select-bordered select-sm w-full">
                        <option value="">Todos</option>
                        <?php foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $grp): ?>
                            <option value="<?= $grp ?>" <?= (strtoupper($filtros['grupo'] ?? '') === $grp) ? 'selected' : '' ?>>
                                Grupo "<?= $grp ?>"
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Concepto</span></label>
                    <select name="id_concepto" class="select select-bordered select-sm w-full">
                        <option value="">Todos los conceptos</option>
                        <?php foreach ($conceptos as $con): ?>
                            <option value="<?= $con->id_concepto ?>" <?= (($filtros['id_concepto'] ?? '') == $con->id_concepto) ? 'selected' : '' ?>>
                                <?= esc($con->nombre) ?> (<?= esc($con->ciclo_escolar) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Estado de Cuenta</span></label>
                    <select name="estatus_cuenta" class="select select-bordered select-sm w-full">
                        <option value="">Todos</option>
                        <option value="DEUDA" <?= (($filtros['estatus_cuenta'] ?? '') === 'DEUDA') ? 'selected' : '' ?>>Con Adeudo (Pendiente / Parcial)</option>
                        <option value="PENDIENTE" <?= (($filtros['estatus_cuenta'] ?? '') === 'PENDIENTE') ? 'selected' : '' ?>>Pendientes (Sin ningún pago)</option>
                        <option value="PARCIAL" <?= (($filtros['estatus_cuenta'] ?? '') === 'PARCIAL') ? 'selected' : '' ?>>Parciales (Con abonos)</option>
                        <option value="PAGADO" <?= (($filtros['estatus_cuenta'] ?? '') === 'PAGADO') ? 'selected' : '' ?>>Totalmente Pagados</option>
                    </select>
                </div>

                <div class="form-control lg:col-span-2">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Buscar Alumno</span></label>
                    <input type="text" name="q" value="<?= esc($filtros['buscar'] ?? '') ?>" placeholder="CURP, nombre o apellidos..." class="input input-bordered input-sm w-full">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-1">Generar Reporte</button>
                    <a href="<?= base_url('pagos/consultas/cartera') ?>" class="btn btn-ghost btn-sm">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Resultados -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="card-title text-base font-bold">Alumnos con Saldo Pendiente y Adeudos</h2>
                <span class="badge badge-ghost badge-sm"><?= count($cuentas) ?> registro(s)</span>
            </div>

            <div class="overflow-x-auto">
                <table class="table table-zebra table-sm w-full">
                    <thead>
                        <tr class="bg-base-200">
                            <th>CURP</th>
                            <th>Alumno</th>
                            <th class="text-center">Grado / Grupo</th>
                            <th>Concepto</th>
                            <th class="text-right">Costo Total</th>
                            <th class="text-right">Total Abonado</th>
                            <th class="text-right">Saldo Pendiente</th>
                            <th class="text-center">% Pagado</th>
                            <th class="text-center">Estatus Cuenta</th>
                            <th class="text-center print:hidden">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cuentas)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-8 text-base-content/60">
                                    No se encontraron cuentas o adeudos con los filtros indicados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cuentas as $c): ?>
                                <?php
                                $nombreCompleto = trim(
                                    ($c->primer_apellido_alumno ?? '') . ' ' .
                                    ($c->segundo_apellido_alumno ?? '') . ' ' .
                                    ($c->nombre_alumno ?? '')
                                );
                                $porcentaje = $c->monto_total > 0 ? min(100, round(($c->monto_abonado / $c->monto_total) * 100)) : 0;
                                $esPendienteCero = ($c->estatus === 'PENDIENTE' && (float)$c->monto_abonado <= 0);
                                ?>
                                <tr class="<?= $esPendienteCero ? 'hover bg-red-50/20' : 'hover' ?>">
                                    <td class="font-mono text-xs"><?= esc($c->curp) ?></td>
                                    <td class="font-semibold text-sm"><?= esc($nombreCompleto) ?></td>
                                    <td class="text-center font-mono text-sm font-medium">
                                        <?= esc($c->grado) ?>° <span class="badge badge-ghost badge-xs">"<?= esc($c->grupo) ?>"</span>
                                    </td>
                                    <td class="text-xs"><?= esc($c->concepto_nombre) ?></td>
                                    <td class="text-right font-medium">$<?= number_format((float) $c->monto_total, 2) ?></td>
                                    <td class="text-right font-medium <?= $c->monto_abonado > 0 ? 'text-success' : 'text-base-content/50' ?>">
                                        $<?= number_format((float) $c->monto_abonado, 2) ?>
                                    </td>
                                    <td class="text-right font-bold text-sm <?= $c->saldo_pendiente > 0 ? 'text-error' : 'text-success' ?>">
                                        $<?= number_format((float) $c->saldo_pendiente, 2) ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <progress class="progress progress-<?= $porcentaje == 100 ? 'success' : ($porcentaje > 0 ? 'warning' : 'error') ?> w-12 h-1.5" value="<?= $porcentaje ?>" max="100"></progress>
                                            <span class="text-[10px] font-mono font-bold"><?= $porcentaje ?>%</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($esPendienteCero): ?>
                                            <span class="badge badge-error text-white font-semibold badge-xs px-2 py-1">PENDIENTE (Sin pagos)</span>
                                        <?php elseif ($c->estatus === 'PARCIAL'): ?>
                                            <span class="badge badge-warning text-warning-content font-semibold badge-xs px-2 py-1">PARCIAL (Con abonos)</span>
                                        <?php elseif ($c->estatus === 'PAGADO'): ?>
                                            <span class="badge badge-success text-white font-semibold badge-xs px-2 py-1">PAGADO</span>
                                        <?php else: ?>
                                            <span class="badge badge-ghost font-semibold badge-xs px-2 py-1"><?= esc($c->estatus) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center print:hidden">
                                        <a href="<?= base_url('pagos/cobrar/alumno/' . $c->id_alumno) ?>" class="btn btn-primary btn-xs font-semibold gap-1">
                                            Gestionar Cobro
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="divider my-2"></div>
            <div class="flex justify-between items-center text-xs text-base-content/60">
                <div>Mostrando <?= count($cuentas) ?> registro(s) de cartera.</div>
                <div class="font-medium text-base-content">Adeudo total de este reporte: <span class="font-bold text-error">$<?= number_format($totalPendiente, 2) ?></span></div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
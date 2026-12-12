<?= $this->extend('layouts/pagos') ?>

<?= $this->section('contenido') ?>

<?php
$queryString = http_build_query(array_filter($filtros, static fn($v) => $v !== ''));

$activosCount    = 0;
$canceladosCount = 0;
foreach ($pagos as $itemConteo) {
    if (($itemConteo->estatus ?? 'ACTIVO') === 'CANCELADO') {
        $canceladosCount++;
    } else {
        $activosCount++;
    }
}
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Consultas y Reportes de Pagos</h1>
            <p class="text-sm text-base-content/70">
                Filtra pagos por ciclo escolar, grado, grupo, concepto, tipo de pago, estatus, mes o rango de fechas.
            </p>
        </div>

        <div class="flex gap-2">
            <a href="<?= base_url('pagos/consultas/exportar-csv' . ($queryString ? '?' . $queryString : '')) ?>" class="btn btn-success btn-sm text-white">
                Exportar CSV
            </a>
        </div>
    </div>

    <!-- Formulario de filtros -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body py-4">
            <form method="get" action="<?= base_url('pagos/consultas') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <?php if (!empty($escuelas) && count($escuelas) > 1): ?>
                    <div class="form-control">
                        <label class="label py-1"><span class="label-text text-xs font-semibold">Escuela</span></label>
                        <select name="id_escuela" class="select select-bordered select-sm w-full">
                            <option value="">Todas</option>
                            <?php foreach ($escuelas as $esc): ?>
                                <option value="<?= $esc->id_escuela ?>" <?= (($filtros['id_escuela'] ?? '') == $esc->id_escuela) ? 'selected' : '' ?>>
                                    <?= esc($esc->nombre) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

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
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Tipo de pago</span></label>
                    <select name="metodo_pago" class="select select-bordered select-sm w-full">
                        <option value="">Todos</option>
                        <option value="EFECTIVO" <?= (($filtros['metodo_pago'] ?? '') === 'EFECTIVO') ? 'selected' : '' ?>>EFECTIVO</option>
                        <option value="DEPOSITO" <?= (($filtros['metodo_pago'] ?? '') === 'DEPOSITO') ? 'selected' : '' ?>>DEPÓSITO</option>
                        <option value="TRANSFERENCIA" <?= (($filtros['metodo_pago'] ?? '') === 'TRANSFERENCIA') ? 'selected' : '' ?>>TRANSFERENCIA</option>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Estatus del recibo</span></label>
                    <select name="estatus" class="select select-bordered select-sm w-full">
                        <option value="">Todos (Activos y Cancelados)</option>
                        <option value="ACTIVO" <?= (($filtros['estatus'] ?? '') === 'ACTIVO') ? 'selected' : '' ?>>ACTIVO</option>
                        <option value="CANCELADO" <?= (($filtros['estatus'] ?? '') === 'CANCELADO') ? 'selected' : '' ?>>CANCELADO</option>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Mes</span></label>
                    <input type="month" name="mes" value="<?= esc($filtros['mes'] ?? '') ?>" class="input input-bordered input-sm w-full">
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Buscar (folio, CURP, alumno)</span></label>
                    <input type="text" name="q" value="<?= esc($filtros['buscar'] ?? '') ?>" placeholder="Folio, CURP o nombre..." class="input input-bordered input-sm w-full">
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Fecha desde</span></label>
                    <input type="date" name="fecha_inicio" value="<?= esc($filtros['fecha_inicio'] ?? '') ?>" class="input input-bordered input-sm w-full">
                </div>

                <div class="form-control">
                    <label class="label py-1"><span class="label-text text-xs font-semibold">Fecha hasta</span></label>
                    <input type="date" name="fecha_fin" value="<?= esc($filtros['fecha_fin'] ?? '') ?>" class="input input-bordered input-sm w-full">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-1">Aplicar filtros</button>
                    <a href="<?= base_url('pagos/consultas') ?>" class="btn btn-ghost btn-sm">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Totales filtrados (solo recibos activos en la suma) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title">Total activo filtrado</div>
            <div class="stat-value text-primary text-2xl">$<?= number_format((float) $totalRecaudado, 2) ?></div>
            <div class="stat-desc">
                <?= $activosCount ?> activo(s) · <?= $canceladosCount ?> cancelado(s)
            </div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title">Efectivo</div>
            <div class="stat-value text-lg">$<?= number_format((float) ($porMetodo['EFECTIVO'] ?? 0), 2) ?></div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title">Depósito</div>
            <div class="stat-value text-lg">$<?= number_format((float) ($porMetodo['DEPOSITO'] ?? 0), 2) ?></div>
        </div>

        <div class="stat bg-base-100 rounded-box shadow border border-base-300">
            <div class="stat-title">Transferencia</div>
            <div class="stat-value text-lg">$<?= number_format((float) ($porMetodo['TRANSFERENCIA'] ?? 0), 2) ?></div>
        </div>
    </div>

    <!-- Tabla de resultados -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body">
            <div class="overflow-x-auto">
                <table class="table table-zebra table-sm">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Alumno</th>
                            <th>Grado / Grupo</th>
                            <th>Concepto</th>
                            <th>Tipo</th>
                            <th class="text-right">Abonado</th>
                            <th class="text-right">Saldo</th>
                            <th>Estatus</th>
                            <th class="text-center">Recibo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pagos)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-6 text-base-content/60">
                                    No se encontraron pagos con los criterios seleccionados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pagos as $p): ?>
                                <?php
                                $nombreCompleto = trim(
                                    ($p->primer_apellido_alumno ?? '') . ' ' .
                                    ($p->segundo_apellido_alumno ?? '') . ' ' .
                                    ($p->nombre_alumno ?? '')
                                );
                                $estaCancelado = (($p->estatus ?? 'ACTIVO') === 'CANCELADO');
                                ?>
                                <tr class="<?= $estaCancelado ? 'opacity-75' : '' ?>">
                                    <td class="font-mono font-semibold <?= $estaCancelado ? 'line-through text-base-content/60' : '' ?>">
                                        <?= esc($p->folio) ?>
                                    </td>
                                    <td class="whitespace-nowrap"><?= esc($p->fecha_pago) ?></td>
                                    <td><?= esc($nombreCompleto) ?></td>
                                    <td class="whitespace-nowrap"><?= esc($p->grado) ?>° "<?= esc($p->grupo) ?>"</td>
                                    <td><?= esc($p->concepto_nombre) ?></td>
                                    <td><span class="badge badge-outline badge-xs"><?= esc($p->metodo_pago) ?></span></td>
                                    <td class="text-right font-bold <?= $estaCancelado ? 'line-through text-base-content/50' : 'text-success' ?>">
                                        $<?= number_format((float) $p->monto, 2) ?>
                                    </td>
                                    <td class="text-right font-medium">$<?= number_format((float) $p->saldo_pendiente, 2) ?></td>
                                    <td>
                                        <?php if ($estaCancelado): ?>
                                            <span class="badge badge-error badge-xs">CANCELADO</span>
                                            <?php if (!empty($p->motivo_cancelacion)): ?>
                                                <div class="text-[11px] text-error/80 max-w-44 truncate" title="<?= esc($p->motivo_cancelacion) ?>">
                                                    <?= esc($p->motivo_cancelacion) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge badge-success badge-outline badge-xs">ACTIVO</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center whitespace-nowrap">
                                        <a href="<?= base_url('pagos/recibo/' . $p->id_pago) ?>" class="btn btn-ghost btn-xs">Ver</a>
                                        <a href="<?= base_url('pagos/recibo/' . $p->id_pago . '/pdf') ?>" target="_blank" class="btn btn-outline btn-xs">PDF</a>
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
<?= $this->extend('layouts/main') ?>

<?= $this->section('contenido') ?>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Encabezado ejecutivo (solo consulta) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-base-300 pb-4">
        <div>
            <h1 class="text-2xl font-extrabold">Resumen de cooperaciones</h1>
            <p class="text-xs text-base-content/70">
                <?= esc($escuela->nombre ?? 'Institución Educativa') ?> · Consulta ejecutiva del ciclo escolar <strong><?= esc($cicloEscolar) ?></strong>
            </p>
        </div>
        <span class="badge badge-outline badge-info self-start sm:self-auto">Solo consulta · Ciclo <?= esc($cicloEscolar) ?></span>
    </div>

    <!-- KPIs principales -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card bg-base-100 shadow border border-base-300">
            <div class="card-body p-4">
                <span class="text-xs text-base-content/60">Total recaudado (ciclo)</span>
                <p class="text-2xl font-extrabold text-success mt-1">$<?= number_format($recaudadoCiclo, 2) ?></p>
                <span class="text-xs text-base-content/70 mt-1">
                    Mes: <strong>$<?= number_format($recaudadoMes, 2) ?></strong> · Hoy: <strong>$<?= number_format($recaudadoHoy, 2) ?></strong>
                </span>
            </div>
        </div>

        <div class="card bg-base-100 shadow border border-base-300">
            <div class="card-body p-4">
                <span class="text-xs text-base-content/60">Saldo pendiente por cobrar</span>
                <p class="text-2xl font-extrabold text-error mt-1">$<?= number_format($totalPendiente, 2) ?></p>
                <span class="text-xs text-base-content/70 mt-1">
                    Cuentas activas del ciclo <?= esc($cicloEscolar) ?>
                </span>
            </div>
        </div>

        <div class="card bg-base-100 shadow border border-base-300">
            <div class="card-body p-4">
                <span class="text-xs text-base-content/60">Monto asignado vs. avance</span>
                <p class="text-2xl font-extrabold mt-1"><?= number_format($porcentajeAvance, 1) ?>%</p>
                <span class="text-xs text-base-content/70 mt-1">
                    Asignado: <strong>$<?= number_format($totalAsignado, 2) ?></strong>
                </span>
            </div>
        </div>

        <div class="card bg-base-100 shadow border border-base-300">
            <div class="card-body p-4">
                <span class="text-xs text-base-content/60">Alumnos con saldo pendiente</span>
                <p class="text-2xl font-extrabold mt-1"><?= (int) $alumnosConAdeudo ?></p>
                <span class="text-xs text-base-content/70 mt-1">
                    Con saldo mayor a $0.00 en el ciclo
                </span>
            </div>
        </div>
    </div>

    <!-- Recaudación por método de pago -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body p-5 space-y-3">
            <h2 class="text-base font-bold">Recaudación por método de pago (recibos activos)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-base-200/60 p-3.5 rounded-box">
                    <span class="text-xs text-base-content/60 block">Efectivo</span>
                    <span class="text-lg font-extrabold">$<?= number_format($desgloseMetodo['EFECTIVO']['total'], 2) ?></span>
                    <span class="text-xs text-base-content/60 block"><?= $desgloseMetodo['EFECTIVO']['cantidad'] ?> recibo(s)</span>
                </div>
                <div class="bg-base-200/60 p-3.5 rounded-box">
                    <span class="text-xs text-base-content/60 block">Depósito</span>
                    <span class="text-lg font-extrabold">$<?= number_format($desgloseMetodo['DEPOSITO']['total'], 2) ?></span>
                    <span class="text-xs text-base-content/60 block"><?= $desgloseMetodo['DEPOSITO']['cantidad'] ?> recibo(s)</span>
                </div>
                <div class="bg-base-200/60 p-3.5 rounded-box">
                    <span class="text-xs text-base-content/60 block">Transferencia</span>
                    <span class="text-lg font-extrabold">$<?= number_format($desgloseMetodo['TRANSFERENCIA']['total'], 2) ?></span>
                    <span class="text-xs text-base-content/60 block"><?= $desgloseMetodo['TRANSFERENCIA']['cantidad'] ?> recibo(s)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Desgloses por concepto y por grado -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card bg-base-100 shadow border border-base-300">
            <div class="card-body p-5 space-y-3">
                <h2 class="text-base font-bold">Resumen por concepto</h2>
                <div class="overflow-x-auto">
                    <table class="table table-sm border border-base-200">
                        <thead>
                            <tr class="bg-base-200/50">
                                <th>Concepto</th>
                                <th class="text-right">Recaudado</th>
                                <th class="text-right">Pendiente</th>
                                <th class="text-right">% Avance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($resumenConceptos)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-xs text-base-content/60 py-4">
                                        Sin conceptos registrados para este ciclo.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($resumenConceptos as $item): ?>
                                    <?php
                                    $asig = (float) $item->asignado;
                                    $abon = (float) $item->abonado;
                                    $pend = (float) $item->pendiente;
                                    $pct  = $asig > 0 ? round(min(100, ($abon / $asig) * 100), 1) : 0.0;
                                    ?>
                                    <tr>
                                        <td class="font-medium"><?= esc($item->concepto_nombre) ?></td>
                                        <td class="text-right text-success font-semibold">$<?= number_format($abon, 2) ?></td>
                                        <td class="text-right text-error font-semibold">$<?= number_format($pend, 2) ?></td>
                                        <td class="text-right font-mono text-xs"><?= number_format($pct, 1) ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card bg-base-100 shadow border border-base-300">
            <div class="card-body p-5 space-y-3">
                <h2 class="text-base font-bold">Resumen por grado</h2>
                <div class="overflow-x-auto">
                    <table class="table table-sm border border-base-200">
                        <thead>
                            <tr class="bg-base-200/50">
                                <th>Grado</th>
                                <th class="text-right">Recaudado</th>
                                <th class="text-right">Pendiente</th>
                                <th class="text-right">% Avance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($resumenGrados)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-xs text-base-content/60 py-4">
                                        Sin cuentas asignadas por grado en este ciclo.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($resumenGrados as $g): ?>
                                    <?php
                                    $asigG = (float) $g->asignado;
                                    $abonG = (float) $g->abonado;
                                    $pendG = (float) $g->pendiente;
                                    $pctG  = $asigG > 0 ? round(min(100, ($abonG / $asigG) * 100), 1) : 0.0;
                                    ?>
                                    <tr>
                                        <td class="font-semibold"><?= esc($g->grado) ?>° grado</td>
                                        <td class="text-right text-success font-semibold">$<?= number_format($abonG, 2) ?></td>
                                        <td class="text-right text-error font-semibold">$<?= number_format($pendG, 2) ?></td>
                                        <td class="text-right font-mono text-xs"><?= number_format($pctG, 1) ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Últimos movimientos (solo lectura) -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body p-5 space-y-3">
            <h2 class="text-base font-bold">Últimos movimientos registrados</h2>
            <div class="overflow-x-auto">
                <table class="table table-sm border border-base-200">
                    <thead>
                        <tr class="bg-base-200/50">
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Alumno</th>
                            <th>Grado/Grupo</th>
                            <th>Concepto</th>
                            <th>Método</th>
                            <th class="text-right">Monto</th>
                            <th>Estatus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ultimosMovimientos)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-xs text-base-content/60 py-4">
                                    No hay recibos registrados en el ciclo escolar actual.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ultimosMovimientos as $mov): ?>
                                <?php
                                $alumno = trim(
                                    ($mov->primer_apellido_alumno ?? '') . ' ' .
                                    ($mov->segundo_apellido_alumno ?? '') . ' ' .
                                    ($mov->nombre_alumno ?? '')
                                );
                                $esCancelado = strtoupper((string) ($mov->estatus ?? 'ACTIVO')) === 'CANCELADO';
                                ?>
                                <tr class="<?= $esCancelado ? 'opacity-65' : '' ?>">
                                    <td class="font-mono text-xs font-bold"><?= esc($mov->folio) ?></td>
                                    <td class="text-xs"><?= esc($mov->fecha_pago) ?></td>
                                    <td class="font-medium"><?= esc($alumno) ?></td>
                                    <td class="text-xs"><?= esc($mov->grado) ?>° "<?= esc($mov->grupo) ?>"</td>
                                    <td class="text-xs"><?= esc($mov->concepto_nombre) ?></td>
                                    <td><span class="badge badge-outline badge-xs"><?= esc($mov->metodo_pago) ?></span></td>
                                    <td class="text-right font-bold <?= $esCancelado ? 'line-through text-base-content/50' : 'text-success' ?>">
                                        $<?= number_format((float) $mov->monto, 2) ?>
                                    </td>
                                    <td>
                                        <?php if ($esCancelado): ?>
                                            <span class="badge badge-error badge-xs">CANCELADO</span>
                                        <?php else: ?>
                                            <span class="badge badge-success badge-outline badge-xs">ACTIVO</span>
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
</div>

<?= $this->endSection() ?>
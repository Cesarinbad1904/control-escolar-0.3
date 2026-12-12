<?= $this->extend('layouts/pagos') ?>

<?= $this->section('contenido') ?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Cobro a Alumnos y Abonos Parciales</h1>
            <p class="text-sm text-base-content/70">
                Selecciona un alumno para revisar su estado de cuenta o registrar abonos, o asigna un concepto de forma masiva.
            </p>
        </div>

        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('modal_asignacion_masiva').showModal()">
            Asignación masiva de concepto
        </button>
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

    <!-- Filtros de búsqueda -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body py-4">
            <form method="get" action="<?= base_url('pagos/cobrar') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div class="form-control lg:col-span-2">
                    <label class="label py-1" for="q">
                        <span class="label-text text-xs font-semibold">CURP, nombre o apellidos</span>
                    </label>
                    <input
                        type="text"
                        id="q"
                        name="q"
                        value="<?= esc($filtros['q'] ?? '') ?>"
                        placeholder="Buscar alumno..."
                        class="input input-bordered input-sm w-full"
                    >
                </div>

                <div class="form-control">
                    <label class="label py-1" for="grado">
                        <span class="label-text text-xs font-semibold">Grado</span>
                    </label>
                    <select id="grado" name="grado" class="select select-bordered select-sm w-full">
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

                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-1">Buscar</button>
                    <a href="<?= base_url('pagos/cobrar') ?>" class="btn btn-ghost btn-sm">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Resultados de alumnos -->
    <div class="card bg-base-100 shadow border border-base-300">
        <div class="card-body">
            <div class="flex items-center justify-between mb-3">
                <h2 class="card-title text-lg">Alumnos encontrados</h2>
                <span class="badge badge-ghost badge-sm"><?= count($alumnos) ?> registro(s)</span>
            </div>

            <div class="overflow-x-auto">
                <table class="table table-zebra table-sm">
                    <thead>
                        <tr>
                            <th>CURP</th>
                            <th>Alumno</th>
                            <th>Grado / Grupo</th>
                            <th>Estatus escolar</th>
                            <th class="text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($alumnos)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-6 text-base-content/60">
                                    No se encontraron alumnos con los filtros indicados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($alumnos as $al): ?>
                                <?php
                                $nombreCompleto = trim(
                                    ($al->primer_apellido_alumno ?? '') . ' ' .
                                    ($al->segundo_apellido_alumno ?? '') . ' ' .
                                    ($al->nombre_alumno ?? '')
                                );
                                $esBaja = (($al->mov_f ?? '') === 'B');
                                ?>
                                <tr>
                                    <td class="font-mono text-xs"><?= esc($al->curp) ?></td>
                                    <td class="font-semibold"><?= esc($nombreCompleto) ?></td>
                                    <td class="font-mono text-sm"><?= esc($al->grado) ?>° · <span class="badge badge-ghost badge-sm"><?= esc($al->grupo) ?></span></td>
                                    <td>
                                        <?php if ($esBaja): ?>
                                            <span class="badge badge-error badge-outline badge-xs">BAJA</span>
                                        <?php else: ?>
                                            <span class="badge badge-success badge-outline badge-xs">ACTIVO</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right">
                                        <a href="<?= base_url('pagos/cobrar/alumno/' . $al->id_alumno) ?>" class="btn btn-primary btn-xs">
                                            Gestionar pagos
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

<!-- Modal de asignación masiva -->
<dialog id="modal_asignacion_masiva" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg mb-1">Asignación masiva de concepto</h3>
        <p class="text-xs text-base-content/70 mb-4">
            Asigna un concepto a todos los alumnos activos o filtra por grado y grupo para el ciclo <strong><?= esc($cicloEscolar) ?></strong>.
        </p>

        <form action="<?= base_url('pagos/cobrar/asignar-masivo') ?>" method="post" class="space-y-3" data-parsley-validate>
            <?= csrf_field() ?>

            <div class="form-control">
                <label class="label"><span class="label-text font-medium">Concepto *</span></label>
                <select id="masivo_concepto" name="id_concepto" class="select select-bordered select-sm w-full" required onchange="autocompletarMontoMasivo()">
                    <option value="">Selecciona un concepto...</option>
                    <?php foreach ($conceptos as $con): ?>
                        <option value="<?= $con->id_concepto ?>" data-monto="<?= esc($con->monto_base) ?>">
                            <?= esc($con->nombre) ?> ($<?= number_format((float) $con->monto_base, 2) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text font-medium">Monto total a asignar ($) *</span></label>
                <input type="number" step="0.01" min="0.01" id="masivo_monto" name="monto_total" class="input input-bordered input-sm w-full" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="form-control">
                    <label class="label"><span class="label-text font-medium">Grado (opcional)</span></label>
                    <select name="grado" class="select select-bordered select-sm w-full">
                        <option value="">Todos los grados</option>
                        <?php foreach (['1', '2', '3', '4', '5', '6'] as $g): ?>
                            <option value="<?= $g ?>"><?= $g ?>° Grado</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-control">
                    <label class="label"><span class="label-text font-medium">Grupo (opcional)</span></label>
                    <select name="grupo" class="select select-bordered select-sm w-full">
                        <option value="">Todos los grupos</option>
                        <?php foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $grp): ?>
                            <option value="<?= $grp ?>">Grupo "<?= $grp ?>"</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="modal-action">
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('modal_asignacion_masiva').close()">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Asignar concepto</button>
            </div>
        </form>
    </div>
</dialog>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function autocompletarMontoMasivo() {
        const sel = document.getElementById('masivo_concepto');
        const montoInput = document.getElementById('masivo_monto');
        if (!sel || !montoInput) return;
        const opt = sel.options[sel.selectedIndex];
        const montoBase = opt ? opt.getAttribute('data-monto') : '';
        if (montoBase !== null && montoBase !== '') {
            montoInput.value = parseFloat(montoBase).toFixed(2);
        }
    }
</script>
<?= $this->endSection() ?>

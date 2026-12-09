<?= $this->extend('layouts/pagos') ?>

<?= $this->section('contenido') ?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Catálogo de Conceptos de Pago</h1>
            <p class="text-sm text-base-content/70">
                Administra conceptos como cooperación anual, computación, inglés, libros, uniformes y montos base.
            </p>
        </div>

        <form method="get" action="<?= base_url('pagos/conceptos') ?>" class="flex items-center gap-2">
            <select name="ciclo" class="select select-bordered select-sm" onchange="this.form.submit()">
                <option value="TODOS" <?= $cicloFiltro === 'TODOS' ? 'selected' : '' ?>>Todos los ciclos</option>
                <?php if (!empty($cicloActual)): ?>
                    <option value="<?= esc($cicloActual) ?>" <?= $cicloFiltro === $cicloActual ? 'selected' : '' ?>>
                        Actual: <?= esc($cicloActual) ?>
                    </option>
                <?php endif; ?>
                <?php foreach ($ciclosDisponibles as $c): ?>
                    <?php if ($c->ciclo_escolar !== $cicloActual): ?>
                        <option value="<?= esc($c->ciclo_escolar) ?>" <?= $cicloFiltro === $c->ciclo_escolar ? 'selected' : '' ?>>
                            <?= esc($c->ciclo_escolar) ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </form>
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
        <!-- Formulario nuevo concepto -->
        <div class="card bg-base-100 shadow border border-base-300 h-fit">
            <div class="card-body">
                <h2 class="card-title text-lg mb-2">Nuevo concepto</h2>

                <form action="<?= base_url('pagos/conceptos/guardar') ?>" method="post" class="space-y-3" data-parsley-validate>
                    <?= csrf_field() ?>

                    <div class="form-control">
                        <label class="label" for="ciclo_escolar">
                            <span class="label-text font-medium">Ciclo escolar *</span>
                        </label>
                        <input
                            type="text"
                            id="ciclo_escolar"
                            name="ciclo_escolar"
                            value="<?= esc(old('ciclo_escolar', $cicloActual)) ?>"
                            class="input input-bordered input-sm w-full"
                            required
                        >
                    </div>

                    <div class="form-control">
                        <label class="label" for="nombre">
                            <span class="label-text font-medium">Nombre del concepto *</span>
                        </label>
                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            value="<?= esc(old('nombre')) ?>"
                            placeholder="Ej. COOPERACIÓN ANUAL, INGLÉS, LIBROS"
                            class="input input-bordered input-sm w-full uppercase"
                            required
                        >
                    </div>

                    <div class="form-control">
                        <label class="label" for="monto_base">
                            <span class="label-text font-medium">Monto base ($) *</span>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            id="monto_base"
                            name="monto_base"
                            value="<?= esc(old('monto_base', '0.00')) ?>"
                            class="input input-bordered input-sm w-full"
                            required
                        >
                    </div>

                    <div class="form-control">
                        <label class="label" for="descripcion">
                            <span class="label-text font-medium">Descripción (opcional)</span>
                        </label>
                        <input
                            type="text"
                            id="descripcion"
                            name="descripcion"
                            value="<?= esc(old('descripcion')) ?>"
                            placeholder="Detalle breve del concepto"
                            class="input input-bordered input-sm w-full"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-full mt-2">
                        Guardar concepto
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabla de conceptos -->
        <div class="card bg-base-100 shadow border border-base-300 lg:col-span-2">
            <div class="card-body">
                <h2 class="card-title text-lg mb-2">Conceptos registrados</h2>

                <div class="overflow-x-auto">
                    <table class="table table-zebra table-sm">
                        <thead>
                            <tr>
                                <th>Ciclo</th>
                                <th>Concepto</th>
                                <th>Descripción</th>
                                <th class="text-right">Monto base</th>
                                <th>Estado</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($conceptos)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-6 text-base-content/60">
                                        No hay conceptos registrados para el filtro seleccionado.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($conceptos as $con): ?>
                                    <tr>
                                        <td class="whitespace-nowrap"><?= esc($con->ciclo_escolar) ?></td>
                                        <td class="font-semibold"><?= esc($con->nombre) ?></td>
                                        <td class="text-xs text-base-content/70"><?= esc($con->descripcion ?? '—') ?></td>
                                        <td class="text-right font-semibold">$<?= number_format((float) $con->monto_base, 2) ?></td>
                                        <td>
                                            <?php if ($con->activo === 'SI'): ?>
                                                <span class="badge badge-success badge-xs">ACTIVO</span>
                                            <?php else: ?>
                                                <span class="badge badge-ghost badge-xs">INACTIVO</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right whitespace-nowrap">
                                            <button
                                                type="button"
                                                class="btn btn-outline btn-xs"
                                                onclick='abrirModalEditarConcepto(<?= json_encode($con, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                            >
                                                Editar
                                            </button>

                                            <button
                                                    type="button"
                                                    class="btn btn-outline btn-error btn-xs"
                                                    onclick='abrirModalEliminarConcepto(<?= json_encode([
                                                        'id_concepto'   => $con->id_concepto,
                                                        'nombre'        => $con->nombre,
                                                        'ciclo_escolar' => $con->ciclo_escolar,
                                                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                                >
                                                    Eliminar
                                             </button>

                                            <form action="<?= base_url('pagos/conceptos/estado/' . $con->id_concepto) ?>" method="post" class="inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-ghost btn-xs">
                                                    <?= $con->activo === 'SI' ? 'Desactivar' : 'Activar' ?>
                                                </button>
                                            </form>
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
</div>

<!-- Modal editar concepto -->
<dialog id="modal_editar_concepto" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg mb-3">Editar concepto de pago</h3>
        <form id="form_editar_concepto" method="post" class="space-y-3">
            <?= csrf_field() ?>

            <div class="form-control">
                <label class="label"><span class="label-text">Ciclo escolar</span></label>
                <input type="text" id="edit_ciclo" name="ciclo_escolar" class="input input-bordered input-sm w-full" required>
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text">Nombre del concepto</span></label>
                <input type="text" id="edit_nombre" name="nombre" class="input input-bordered input-sm w-full uppercase" required>
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text">Monto base ($)</span></label>
                <input type="number" step="0.01" min="0" id="edit_monto" name="monto_base" class="input input-bordered input-sm w-full" required>
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text">Descripción</span></label>
                <input type="text" id="edit_descripcion" name="descripcion" class="input input-bordered input-sm w-full">
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text">Estado</span></label>
                <select id="edit_activo" name="activo" class="select select-bordered select-sm w-full">
                    <option value="SI">ACTIVO</option>
                    <option value="NO">INACTIVO</option>
                </select>
            </div>

            <div class="modal-action">
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('modal_editar_concepto').close()">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Guardar cambios</button>
            </div>
        </form>
    </div>
</dialog>


<!-- Modal confirmar eliminación de concepto -->
<dialog id="modal_eliminar_concepto" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg text-error mb-2">Confirmar eliminación</h3>
        <p class="text-sm text-base-content/80">
            ¿Deseas eliminar permanentemente el concepto <strong id="del_concepto_nombre"></strong> del ciclo <strong id="del_concepto_ciclo"></strong>?
        </p>
        <p class="text-xs text-base-content/60 mt-2">
            Solo se podrá eliminar si no tiene cuentas o pagos asignados a alumnos.
        </p>

        <form id="form_eliminar_concepto" method="post" class="modal-action">
            <?= csrf_field() ?>
            <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('modal_eliminar_concepto').close()">
                Cancelar
            </button>
            <button type="submit" class="btn btn-error btn-sm text-white">
                Sí, eliminar
            </button>
        </form>
    </div>
</dialog>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function abrirModalEditarConcepto(concepto) {
        const form = document.getElementById('form_editar_concepto');
        form.action = "<?= base_url('pagos/conceptos/actualizar/') ?>" + concepto.id_concepto;
        document.getElementById('edit_ciclo').value = concepto.ciclo_escolar || '';
        document.getElementById('edit_nombre').value = concepto.nombre || '';
        document.getElementById('edit_monto').value = concepto.monto_base || '0.00';
        document.getElementById('edit_descripcion').value = concepto.descripcion || '';
        document.getElementById('edit_activo').value = concepto.activo || 'SI';
        document.getElementById('modal_editar_concepto').showModal();
    }

    function abrirModalEliminarConcepto(concepto) {
    document.getElementById('form_eliminar_concepto').action = "<?= base_url('pagos/conceptos/eliminar/') ?>" + concepto.id_concepto;
    document.getElementById('del_concepto_nombre').textContent = concepto.nombre || '';
    document.getElementById('del_concepto_ciclo').textContent = concepto.ciclo_escolar || '';
    document.getElementById('modal_eliminar_concepto').showModal();
}

</script>
<?= $this->endSection() ?>
<?= $this->extend('layouts/pagos') ?>

<?= $this->section('contenido') ?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold">Usuarios del Módulo de Pagos</h1>
        <p class="text-sm text-base-content/70">
            Administra las cuentas con acceso por contraseña a la tesorería y control de pagos.
        </p>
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
        <!-- Nuevo usuario -->
        <div class="card bg-base-100 shadow border border-base-300 h-fit">
            <div class="card-body">
                <h2 class="card-title text-lg mb-2">Nuevo encargado</h2>

                <form action="<?= base_url('pagos/usuarios/guardar') ?>" method="post" class="space-y-3" data-parsley-validate>
                    <?= csrf_field() ?>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-medium">Nombre completo *</span></label>
                        <input type="text" name="nombre" value="<?= esc(old('nombre')) ?>" class="input input-bordered input-sm w-full uppercase" required>
                    </div>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-medium">Cargo *</span></label>
                        <input type="text" name="cargo" value="<?= esc(old('cargo', 'ENCARGADO DE PAGOS')) ?>" class="input input-bordered input-sm w-full uppercase" required>
                    </div>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-medium">Usuario de acceso *</span></label>
                        <input type="text" name="usuario" value="<?= esc(old('usuario')) ?>" class="input input-bordered input-sm w-full" required>
                    </div>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-medium">Contraseña *</span></label>
                        <input type="password" name="password" minlength="6" class="input input-bordered input-sm w-full" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-full mt-2">Crear usuario</button>
                </form>
            </div>
        </div>

        <!-- Listado de usuarios -->
        <div class="card bg-base-100 shadow border border-base-300 lg:col-span-2">
            <div class="card-body">
                <h2 class="card-title text-lg mb-2">Cuentas registradas</h2>

                <div class="overflow-x-auto">
                    <table class="table table-zebra table-sm">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Cargo</th>
                                <th>Usuario</th>
                                <th>Estado</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td class="font-semibold"><?= esc($u->nombre) ?></td>
                                    <td class="text-xs"><?= esc($u->cargo) ?></td>
                                    <td class="font-mono text-xs"><?= esc($u->usuario) ?></td>
                                    <td>
                                        <?php if ($u->activo === 'SI'): ?>
                                            <span class="badge badge-success badge-xs">ACTIVO</span>
                                        <?php else: ?>
                                            <span class="badge badge-ghost badge-xs">INACTIVO</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="btn btn-outline btn-xs"
                                            onclick='abrirModalEditarUsuario(<?= json_encode([
                                                'id_usuario_pago' => $u->id_usuario_pago,
                                                'nombre'          => $u->nombre,
                                                'cargo'           => $u->cargo,
                                                'usuario'         => $u->usuario,
                                                'activo'          => $u->activo,
                                            ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        >
                                            Editar
                                        </button>

                                        <form action="<?= base_url('pagos/usuarios/estado/' . $u->id_usuario_pago) ?>" method="post" class="inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-ghost btn-xs">
                                                <?= $u->activo === 'SI' ? 'Desactivar' : 'Activar' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal editar usuario -->
<dialog id="modal_editar_usuario" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg mb-3">Editar usuario de pagos</h3>
        <form id="form_editar_usuario" method="post" class="space-y-3">
            <?= csrf_field() ?>

            <div class="form-control">
                <label class="label"><span class="label-text">Nombre completo</span></label>
                <input type="text" id="edit_u_nombre" name="nombre" class="input input-bordered input-sm w-full uppercase" required>
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text">Cargo</span></label>
                <input type="text" id="edit_u_cargo" name="cargo" class="input input-bordered input-sm w-full uppercase" required>
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text">Usuario</span></label>
                <input type="text" id="edit_u_usuario" name="usuario" class="input input-bordered input-sm w-full" required>
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text">Nueva contraseña (dejar vacío para conservar)</span></label>
                <input type="password" id="edit_u_password" name="password" minlength="6" class="input input-bordered input-sm w-full">
            </div>

            <div class="form-control">
                <label class="label"><span class="label-text">Estado</span></label>
                <select id="edit_u_activo" name="activo" class="select select-bordered select-sm w-full">
                    <option value="SI">ACTIVO</option>
                    <option value="NO">INACTIVO</option>
                </select>
            </div>

            <div class="modal-action">
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('modal_editar_usuario').close()">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Guardar cambios</button>
            </div>
        </form>
    </div>
</dialog>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function abrirModalEditarUsuario(u) {
        document.getElementById('form_editar_usuario').action = "<?= base_url('pagos/usuarios/actualizar/') ?>" + u.id_usuario_pago;
        document.getElementById('edit_u_nombre').value = u.nombre || '';
        document.getElementById('edit_u_cargo').value = u.cargo || '';
        document.getElementById('edit_u_usuario').value = u.usuario || '';
        document.getElementById('edit_u_password').value = '';
        document.getElementById('edit_u_activo').value = u.activo || 'SI';
        document.getElementById('modal_editar_usuario').showModal();
    }
</script>
<?= $this->endSection() ?>
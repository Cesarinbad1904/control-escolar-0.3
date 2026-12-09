<!DOCTYPE html>
<html lang="es" data-theme="corporate">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo ?? 'Acceso a Control de Pagos') ?></title>
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="bg-base-200 min-h-screen flex items-center justify-center p-4">

    <div class="card w-full max-w-md bg-base-100 shadow-xl border border-base-300">
        <div class="card-body">
            <div class="text-center mb-4">
                <div class="badge badge-primary badge-outline mb-2">CONTROL DE PAGOS</div>
                <h1 class="text-2xl font-bold text-base-content">Tesorería Escolar</h1>
                <?php if (!empty($escuela)): ?>
                    <p class="text-sm text-base-content/70 mt-1">
                        <?= esc($escuela->nombre ?? '') ?>
                        <?php if (!empty($escuela->ciclo_escolar)): ?>
                            · Ciclo <?= esc($escuela->ciclo_escolar) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>

            <?php if (session()->getFlashdata('error')): ?>
                <div role="alert" class="alert alert-error text-sm mb-3">
                    <span><?= esc(session()->getFlashdata('error')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('success')): ?>
                <div role="alert" class="alert alert-success text-sm mb-3">
                    <span><?= esc(session()->getFlashdata('success')) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('pagos/autenticar') ?>" method="post" class="space-y-4">
                <?= csrf_field() ?>

                <div class="form-control">
                    <label class="label" for="usuario">
                        <span class="label-text font-medium">Usuario</span>
                    </label>
                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        value="<?= esc(old('usuario')) ?>"
                        class="input input-bordered w-full"
                        placeholder="Ej. admin_pagos"
                        required
                        autofocus
                    >
                </div>

                <div class="form-control">
                    <label class="label" for="password">
                        <span class="label-text font-medium">Contraseña</span>
                    </label>
                    <div class="join w-full">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="input input-bordered join-item w-full"
                            placeholder="••••••••"
                            required
                        >
                        <button
                            type="button"
                            class="btn btn-outline join-item"
                            onclick="togglePassword()"
                            title="Mostrar u ocultar contraseña"
                        >
                            Ver
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-full mt-2">
                    Iniciar sesión
                </button>
            </form>

            <div class="divider text-xs text-base-content/50">OTROS ACCESOS</div>

            <div class="flex justify-between text-xs">
                <a href="<?= base_url('/') ?>" class="link link-hover">Inicio</a>
                <a href="<?= base_url('direccion/login') ?>" class="link link-hover">Dirección</a>
                <a href="<?= base_url('docentes/login') ?>" class="link link-hover">Docentes</a>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
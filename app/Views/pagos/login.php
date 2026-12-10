<!DOCTYPE html>
<html lang="es" data-theme="corporate">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo ?? 'Acceso a Control de Pagos') ?> | Control Escolar</title>
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="min-h-screen bg-base-200 flex items-center justify-center p-4">

    <div class="w-full max-w-md">
        <div class="card bg-base-100 shadow-xl border border-base-300">
            <div class="card-body p-8">

                <!-- Encabezado e Ícono -->
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-amber-600 text-white mb-3 shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold text-base-content">Control de Pagos</h1>
                    <p class="text-sm text-base-content/60 mt-1">Tesorería, Cobros y Emisión de Recibos</p>

                    <?php if (!empty($escuela)): ?>
                        <div class="mt-2 flex flex-wrap items-center justify-center gap-1.5 text-xs text-base-content/70">
                            <span class="font-semibold"><?= esc($escuela->nombre ?? '') ?></span>
                            <?php if (!empty($escuela->ciclo_escolar)): ?>
                                <span class="badge badge-sm badge-outline">Ciclo <?= esc($escuela->ciclo_escolar) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Alertas -->
                <?php if (session()->getFlashdata('error')): ?>
                    <div role="alert" class="alert alert-error text-sm py-3 mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-5 w-5" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span><?= esc(session()->getFlashdata('error')) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('success')): ?>
                    <div role="alert" class="alert alert-success text-sm py-3 mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-5 w-5" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span><?= esc(session()->getFlashdata('success')) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Formulario -->
                <form action="<?= base_url('pagos/autenticar') ?>" method="post" class="space-y-4">
                    <?= csrf_field() ?>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend font-semibold">Usuario de Tesorería</legend>
                        <label class="input validator w-full flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4 opacity-60 shrink-0">
                                <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM12.735 14c.618 0 1.093-.561.872-1.139a6.002 6.002 0 0 0-11.215 0c-.22.578.254 1.139.872 1.139h9.47Z" />
                            </svg>
                            <input
                                type="text"
                                id="usuario"
                                name="usuario"
                                value="<?= esc(old('usuario')) ?>"
                                placeholder="Ej. admin_pagos"
                                class="grow"
                                required
                                autofocus
                            />
                        </label>
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend font-semibold">Contraseña</legend>
                        <label class="input validator w-full flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4 opacity-60 shrink-0">
                                <path fill-rule="evenodd" d="M14 6a4 4 0 0 1-4.899 3.899l-1.955 1.955a.5.5 0 0 1-.353.146H5v1.5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1-.5-.5v-2.293a.5.5 0 0 1 .146-.353l3.955-3.955A4 4 0 1 1 14 6Zm-4-2a.75.75 0 0 0 0 1.5.5.5 0 0 1 .5.5.75.75 0 0 0 1.5 0 2 2 0 0 0-2-2Z" clip-rule="evenodd" />
                            </svg>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="••••••••"
                                class="grow"
                                required
                            />
                            <button
                                type="button"
                                id="btnTogglePass"
                                onclick="togglePassword()"
                                class="btn btn-ghost btn-xs text-base-content/60"
                                title="Mostrar u ocultar contraseña"
                                aria-label="Mostrar u ocultar contraseña"
                            >
                                <svg id="iconoOjo" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </label>
                    </fieldset>

                    <div class="pt-2">
                        <button type="submit" class="btn bg-amber-600 hover:bg-amber-700 text-white border-none w-full text-base">
                            Ingresar a Control de Pagos
                        </button>
                    </div>
                </form>

                <div class="divider text-xs text-base-content/40 my-5">Acceso restringido a personal autorizado</div>

                <div class="flex items-center justify-between text-xs">
                    <a href="<?= base_url('/') ?>" class="link link-hover text-base-content/60">← Inicio</a>
                    <a href="<?= base_url('direccion/login') ?>" class="link link-primary font-medium">Ir a Dirección Escolar →</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            if (!input) return;
            input.type = (input.type === 'password') ? 'text' : 'password';
        }
    </script>
</body>
</html>
<?php
$uriActual = uri_string();
$nombreUsuarioPagos = session()->get('pagos_nombre') ?? 'Encargado de Pagos';
$cargoUsuarioPagos  = session()->get('pagos_cargo') ?? 'TESORERÍA / COBROS';
$usuarioLoginPagos  = session()->get('pagos_usuario') ?? '';
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo ?? 'Control de Pagos') ?> · <?= esc($escuela->nombre ?? 'Sistema de Control Escolar') ?></title>

    <script>
        const temaPagosGuardado = localStorage.getItem('tema_pagos') || localStorage.getItem('tema_sistema') || 'light';
        document.documentElement.setAttribute('data-theme', temaPagosGuardado);
    </script>

    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">

    <script src="<?= base_url('assets/js/jquery.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/parsley.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/i18n/es.js') ?>"></script>
    <link rel="stylesheet" href="<?= base_url('assets/js/parsley.css') ?>">

    <script>
        if (window.Parsley) {
            window.Parsley.setLocale('es');
        }
    </script>
</head>
<body class="bg-base-200 min-h-screen">

<div class="drawer lg:drawer-open">
    <input id="pagos-drawer" type="checkbox" class="drawer-toggle" />

    <!-- Contenido Principal -->
    <div class="drawer-content flex flex-col min-h-screen">

        <!-- Barra Superior (Navbar) -->
        <header class="navbar bg-base-100 border-b border-base-300 px-4 lg:px-6 sticky top-0 z-20 shadow-2xs">
            <div class="flex-none lg:hidden">
                <label for="pagos-drawer" aria-label="Abrir menú lateral" class="btn btn-square btn-ghost btn-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </label>
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2.5">
                    <span class="badge bg-amber-500/15 text-amber-700 border-amber-300 font-semibold hidden sm:inline-flex">
                        PAGOS
                    </span>
                    <span class="font-bold text-sm sm:text-base truncate">
                        <?= esc($escuela->nombre ?? 'Sistema de Control Escolar') ?>
                    </span>
                    <?php if (!empty($escuela->ciclo_escolar)): ?>
                        <span class="badge badge-primary badge-outline badge-sm hidden md:inline-flex font-mono">
                            Ciclo <?= esc($escuela->ciclo_escolar) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex-none flex items-center gap-2 sm:gap-3">
                <!-- Interruptor Tema Claro / Oscuro -->
                <label class="swap swap-rotate btn btn-ghost btn-circle btn-sm" title="Cambiar tema claro / oscuro">
                    <input type="checkbox" id="toggle_tema_pagos" onchange="cambiarTemaPagos(this)" />
                    <svg class="swap-off h-5 w-5 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M5.64,17l-.71.71a1,1,0,0,0,0,1.41,1,1,0,0,0,1.41,0l.71-.71A1,1,0,0,0,5.64,17ZM5,12a1,1,0,0,0-1-1H3a1,1,0,0,0,0,2H4A1,1,0,0,0,5,12Zm7-7a1,1,0,0,0,1-1V3a1,1,0,0,0-2,0V4A1,1,0,0,0,12,5ZM5.64,7.05a1,1,0,0,0,.7.29,1,1,0,0,0,.71-.29,1,1,0,0,0,0-1.41l-.71-.71A1,1,0,0,0,4.93,6.34Zm12,.29a1,1,0,0,0,.7-.29l.71-.71a1,1,0,1,0-1.41-1.41L17,5.64a1,1,0,0,0,0,1.41A1,1,0,0,0,17.66,7.34ZM21,11H20a1,1,0,0,0,0,2h1a1,1,0,0,0,0-2Zm-9,8a1,1,0,0,0-1,1v1a1,1,0,0,0,2,0V20A1,1,0,0,0,12,19ZM18.36,17A1,1,0,0,0,17,18.36l.71.71a1,1,0,0,0,1.41,0,1,1,0,0,0,0-1.41ZM12,6.5A5.5,5.5,0,1,0,17.5,12,5.51,5.51,0,0,0,12,6.5Zm0,9A3.5,3.5,0,1,1,15.5,12,3.5,3.5,0,0,1,12,15.5Z"/>
                    </svg>
                    <svg class="swap-on h-5 w-5 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M21.64,13a1,1,0,0,0-1.05-.14,8.05,8.05,0,0,1-3.37.73A8.15,8.15,0,0,1,9.08,5.49a8.59,8.59,0,0,1,.25-2A1,1,0,0,0,8,2.36,10.14,10.14,0,1,0,22,14.05,1,1,0,0,0,21.64,13Zm-9.5,6.69A8.14,8.14,0,0,1,7.08,5.22v.27A10.15,10.15,0,0,0,17.22,15.63a9.79,9.79,0,0,0,2.1-.22A8.11,8.11,0,0,1,12.14,19.73Z"/>
                    </svg>
                </label>

                <!-- Usuario en sesión -->
                <div class="hidden sm:flex flex-col text-right leading-tight">
                    <span class="text-xs font-bold"><?= esc($nombreUsuarioPagos) ?></span>
                    <span class="text-[11px] text-base-content/60"><?= esc($cargoUsuarioPagos) ?></span>
                </div>

                <a href="<?= base_url('pagos/logout') ?>" class="btn btn-outline btn-error btn-xs sm:btn-sm">
                    Salir
                </a>
            </div>
        </header>

        <!-- Área Principal -->
        <main class="p-4 sm:p-6 flex-1">
            <?= $this->renderSection('contenido') ?>
        </main>
    </div>

    <!-- Menú Lateral (Sidebar) -->
    <aside class="drawer-side z-30">
        <label for="pagos-drawer" aria-label="Cerrar menú lateral" class="drawer-overlay"></label>

        <div class="menu bg-base-100 text-base-content min-h-full w-72 p-4 border-r border-base-300 flex flex-col justify-between">
            <div class="space-y-4">
                <!-- Encabezado del Sidebar -->
                <div class="px-2 py-2 border-b border-base-200">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-amber-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="font-extrabold text-sm leading-tight">Tesorería Escolar</p>
                            <p class="text-[11px] text-base-content/60 font-mono">
                                <?= $usuarioLoginPagos !== '' ? '@' . esc($usuarioLoginPagos) : 'Módulo de Pagos' ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Navegación Principal -->
                <ul class="menu menu-sm gap-1 p-0">
                    <li class="menu-title text-[11px] uppercase tracking-wider text-base-content/50">Operación</li>

                    <li>
                        <a href="<?= base_url('pagos/dashboard') ?>" class="<?= str_starts_with($uriActual, 'pagos/dashboard') || $uriActual === 'pagos' ? 'active font-semibold' : '' ?>">
                            Panel principal
                        </a>
                    </li>

                    <li>
                        <a href="<?= base_url('pagos/cobrar') ?>" class="<?= str_starts_with($uriActual, 'pagos/cobrar') ? 'active font-semibold' : '' ?>">
                            Cobrar / Abonos parciales
                        </a>
                    </li>

                    <li>
                        <a href="<?= base_url('pagos/conceptos') ?>" class="<?= str_starts_with($uriActual, 'pagos/conceptos') ? 'active font-semibold' : '' ?>">
                            Conceptos de pago
                        </a>
                    </li>

                    <li class="menu-title text-[11px] uppercase tracking-wider text-base-content/50 mt-2">Reportes y Acceso</li>

                    <li>
                        <a href="<?= base_url('pagos/consultas') ?>" class="<?= str_starts_with($uriActual, 'pagos/consultas') ? 'active font-semibold' : '' ?>">
                            Consultas y reportes
                        </a>
                    </li>

                    <li>
                        <a href="<?= base_url('pagos/usuarios') ?>" class="<?= str_starts_with($uriActual, 'pagos/usuarios') ? 'active font-semibold' : '' ?>">
                            Usuarios de pagos
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Pie del Sidebar -->
            <div class="pt-4 border-t border-base-200 space-y-2">
                <a href="<?= base_url('/') ?>" class="btn btn-ghost btn-xs w-full justify-start">
                    Ir a la portada principal
                </a>
                <a href="<?= base_url('pagos/logout') ?>" class="btn btn-outline btn-error btn-xs w-full">
                    Cerrar sesión
                </a>
            </div>
        </div>
    </aside>
</div>

<?= $this->renderSection('scripts') ?>

<script>
    const TEMA_PAGOS_CLARO  = 'light';
    const TEMA_PAGOS_OSCURO = 'dark';

    document.addEventListener('DOMContentLoaded', () => {
        const actual = localStorage.getItem('tema_pagos') || localStorage.getItem('tema_sistema') || TEMA_PAGOS_CLARO;
        const chk = document.getElementById('toggle_tema_pagos');
        if (chk) {
            chk.checked = (actual === TEMA_PAGOS_OSCURO);
        }
    });

    function cambiarTemaPagos(checkbox) {
        const nuevoTema = checkbox.checked ? TEMA_PAGOS_OSCURO : TEMA_PAGOS_CLARO;
        document.documentElement.setAttribute('data-theme', nuevoTema);
        localStorage.setItem('tema_pagos', nuevoTema);
    }
</script>

</body>
</html>
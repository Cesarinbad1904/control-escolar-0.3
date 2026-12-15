<?php
$uriActual          = uri_string();
$nombreUsuarioPagos = session()->get('pagos_nombre') ?? 'Encargado de Pagos';
$cargoUsuarioPagos  = session()->get('pagos_cargo') ?? 'TESORERÍA / COBROS';
$usuarioLoginPagos  = session()->get('pagos_usuario') ?? '';

$activoDashboard = str_starts_with($uriActual, 'pagos/dashboard') || $uriActual === 'pagos';
$activoCobrar    = str_starts_with($uriActual, 'pagos/cobrar');
$activoConceptos = str_starts_with($uriActual, 'pagos/conceptos');
$activoCartera   = str_starts_with($uriActual, 'pagos/consultas/cartera');
$activoConsultas = str_starts_with($uriActual, 'pagos/consultas') && !$activoCartera;
$activoUsuarios  = str_starts_with($uriActual, 'pagos/usuarios');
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
<body class="bg-base-200 text-base-content min-h-screen antialiased">

<div class="drawer lg:drawer-open">
    <input id="pagos-drawer" type="checkbox" class="drawer-toggle" />

    <!-- Contenido Principal -->
    <div class="drawer-content flex flex-col min-h-screen bg-base-200">

        <!-- Barra Superior (Navbar) -->
        <header class="navbar bg-base-100 border-b border-base-300 px-4 lg:px-6 sticky top-0 z-20 shadow-xs">
            <div class="flex-none lg:hidden">
                <label for="pagos-drawer" aria-label="Abrir menú lateral" class="btn btn-square btn-ghost btn-sm">
                    <!-- Heroicon: bars-3 -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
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
                    <!-- Heroicon: sun -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="swap-off w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591 1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                    </svg>
                    <!-- Heroicon: moon -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="swap-on w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                    </svg>
                </label>

                <!-- Usuario en sesión -->
                <div class="hidden sm:flex flex-col text-right leading-tight">
                    <span class="text-xs font-bold"><?= esc($nombreUsuarioPagos) ?></span>
                    <span class="text-[11px] text-base-content/60"><?= esc($cargoUsuarioPagos) ?></span>
                </div>

                <a href="<?= base_url('pagos/logout') ?>" class="btn btn-outline btn-error btn-xs sm:btn-sm gap-1.5">
                    <!-- Heroicon: arrow-right-on-rectangle -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    <span>Salir</span>
                </a>
            </div>
        </header>

        <!-- Área Principal -->
        <main class="p-4 sm:p-6 flex-1">
            <?= $this->renderSection('contenido') ?>
        </main>
    </div>

    <!-- Menú Lateral Oscuro (Sidebar) -->
    <aside class="drawer-side z-30">
        <label for="pagos-drawer" aria-label="Cerrar menú lateral" class="drawer-overlay"></label>

        <div class="bg-neutral text-neutral-content min-h-full w-72 p-4 border-r border-neutral-content/10 flex flex-col justify-between shadow-xl">
            <div class="space-y-5">
                <!-- Encabezado del Sidebar -->
                <div class="px-2 py-3 border-b border-neutral-content/15">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-amber-500 text-neutral-950 shadow-sm shrink-0">
                            <!-- Heroicon: banknotes -->
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="font-extrabold text-sm leading-tight text-neutral-content truncate">Tesorería Escolar</p>
                            <p class="text-[11px] text-neutral-content/65 font-mono truncate">
                                <?= $usuarioLoginPagos !== '' ? '@' . esc($usuarioLoginPagos) : 'Módulo de Pagos' ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Navegación Principal -->
                <ul class="menu menu-sm gap-1.5 p-0 w-full">
                    <li class="menu-title text-[11px] uppercase tracking-wider text-neutral-content/50 px-3 pt-1">
                        Operación
                    </li>

                    <li>
                        <a href="<?= base_url('pagos/dashboard') ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?= $activoDashboard ? 'bg-amber-500 text-neutral-950 font-semibold shadow-xs' : 'text-neutral-content/80 hover:bg-neutral-content/10 hover:text-neutral-content' ?>">
                            <!-- Heroicon: squares-2x2 -->
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                            </svg>
                            <span>Panel principal</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= base_url('pagos/cobrar') ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?= $activoCobrar ? 'bg-amber-500 text-neutral-950 font-semibold shadow-xs' : 'text-neutral-content/80 hover:bg-neutral-content/10 hover:text-neutral-content' ?>">
                            <!-- Heroicon: credit-card -->
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                            </svg>
                            <span>Cobrar / Abonos parciales</span>
                        </a>
                    </li>

                    <?php if(session()->get('pagos_usuario') === 'root'): ?> 
                    <li>
                        <a href="<?= base_url('pagos/conceptos') ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?= $activoConceptos ? 'bg-amber-500 text-neutral-950 font-semibold shadow-xs' : 'text-neutral-content/80 hover:bg-neutral-content/10 hover:text-neutral-content' ?>">
                            <!-- Heroicon: tag -->
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                            </svg>
                            <span>Conceptos de pago</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <li class="menu-title text-[11px] uppercase tracking-wider text-neutral-content/50 px-3 pt-3">
                        Reportes y Acceso
                    </li>

                    <li>
                        <a href="<?= base_url('pagos/consultas') ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?= $activoConsultas ? 'bg-amber-500 text-neutral-950 font-semibold shadow-xs' : 'text-neutral-content/80 hover:bg-neutral-content/10 hover:text-neutral-content' ?>">
                            <!-- Heroicon: document-chart-bar -->
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 9v5.25m3-3v3m3-6v6M6.75 3h5.625c.621 0 1.125.504 1.125 1.125v17.25c0 .621-.504 1.125-1.125 1.125h-5.625a1.125 1.125 0 0 1-1.125-1.125V4.125C5.625 3.504 6.129 3 6.75 3Z" />
                            </svg>
                            <span>Consultas y reportes</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= base_url('pagos/consultas/cartera') ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?= $activoCartera ? 'bg-amber-500 text-neutral-950 font-semibold shadow-xs' : 'text-neutral-content/80 hover:bg-neutral-content/10 hover:text-neutral-content' ?>">
                            <!-- Heroicon: banknotes -->
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                            </svg>
                            <span>Cartera y morosidad</span>
                        </a>
                    </li>

                    <?php if(session()->get('pagos_usuario') === 'root'): ?> 
                    <li>
                        <a href="<?= base_url('pagos/usuarios') ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?= $activoUsuarios ? 'bg-amber-500 text-neutral-950 font-semibold shadow-xs' : 'text-neutral-content/80 hover:bg-neutral-content/10 hover:text-neutral-content' ?>">
                            <!-- Heroicon: users -->
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            <span>Usuarios de pagos</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Pie del Sidebar -->
            <div class="pt-4 border-t border-neutral-content/15 space-y-2">
                <a href="<?= base_url('/') ?>"
                   class="btn btn-ghost btn-sm w-full justify-start gap-2.5 text-neutral-content/80 hover:text-neutral-content hover:bg-neutral-content/10">
                    <!-- Heroicon: home -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    <span>Portada principal</span>
                </a>

                <a href="<?= base_url('pagos/logout') ?>"
                   class="btn btn-outline btn-error btn-sm w-full justify-center gap-2">
                    <!-- Heroicon: arrow-right-on-rectangle -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    <span>Cerrar sesión</span>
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
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($escuela->nombre ?? 'Sistema de Control Escolar') ?></title>
   <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="min-h-screen bg-base-200/70 flex flex-col justify-between">

    <!-- Barra Superior Institucional -->
    <header class="navbar bg-base-100 border-b border-base-200 px-4 lg:px-10 shadow-xs">
        <div class="flex-1">
            <a href="<?= base_url('/') ?>" class="flex items-center gap-3">
                <div class="p-2 bg-primary text-primary-content rounded-xl shadow-xs">
                    <svg xmlns="http://w3.org" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    </svg>
                </div>
                <div>
                    <span class="font-bold text-base sm:text-lg text-base-content block leading-tight">
                        <?= esc($escuela->nombre ?? 'ESCUELA PRIMARIA') ?>
                    </span>
                    <span class="text-xs text-base-content/60 font-mono">
                        CCT: <?= esc($escuela->cct ?? '15EPR0000A') ?> • Turno <?= esc($escuela->turno ?? 'MATUTINO') ?>
                    </span>
                </div>
            </a>
        </div>

        <div class="flex-none">
            <span class="badge badge-primary badge-outline font-bold py-3 px-3 text-xs sm:text-sm">
                Ciclo <?= esc($escuela->ciclo_escolar ?? '2026-2027') ?>
            </span>
        </div>
    </header>

    <!-- Contenido Principal -->
    <main class="container mx-auto px-4 py-10 max-w-6xl flex-1 flex flex-col justify-center">
        
        <!-- Hero / Bienvenida -->
        <div class="text-center max-w-3xl mx-auto mb-12">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-bold uppercase tracking-wider mb-4">
                Plataforma Integral de Gestión Educativa
            </div>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-base-content tracking-tight leading-tight">
                Sistema de Control Escolar
            </h1>
            <p class="text-sm sm:text-base text-base-content/70 mt-4 leading-relaxed">
                Selecciona el perfil correspondiente para realizar trámites de inscripción en línea, gestión docente o administración académica del plantel.
            </p>
        </div>

        <!-- Tarjetas de Acceso por Perfil -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">

            <!-- TARJETA 1: PADRES DE FAMILIA Y TUTORES -->
            <div class="card bg-base-100 shadow-md border border-base-200 hover:border-primary hover:shadow-xl transition-all duration-200">
                <div class="card-body p-7 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-primary/10 text-primary flex items-center justify-center mb-5">
                            <svg xmlns="http://w3.org" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <span class="badge badge-primary badge-sm font-semibold mb-2">Trámites en Línea</span>
                        <h2 class="card-title text-xl font-bold text-base-content mb-2">
                            Padres y Tutores
                        </h2>
                        <p class="text-sm text-base-content/70 leading-relaxed">
                            Realiza el proceso de inscripción o reinscripción <!-- validando la CURP del alumno y completando su ficha de datos personales, tutores e historial médico.-->
                        </p>
                    </div>

                    <div class="card-actions mt-6 pt-4 border-t border-base-200">
                        <a href="<?= base_url('inscripciones/registro') ?>" class="btn btn-primary w-full gap-2">
                            Iniciar Inscripción
                            <svg xmlns="http://w3.org" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- TARJETA 2: PERSONAL DOCENTE -->
            <div class="card bg-base-100 shadow-md border border-base-200 hover:border-emerald-500 hover:shadow-xl transition-all duration-200">
                <div class="card-body p-7 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center mb-5">
                            <svg xmlns="http://w3.org" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <span class="badge badge-success text-white badge-sm font-semibold mb-2">Gestión de Grupo</span>
                        <h2 class="card-title text-xl font-bold text-base-content mb-2">
                            Portal Docentes
                        </h2>
                        <p class="text-sm text-base-content/70 leading-relaxed">
                            <!-- Accede a tu grupo asignado para consultar el directorio de emergencia, imprimir listas de asistencia, capturar calificaciones trimestrales y actualizar tu expediente. -->
                        </p>
                    </div>

                    <div class="card-actions mt-6 pt-4 border-t border-base-200">
                        <?php $rutaDocente = (session()->get('docente_logged_in') && session()->get('rol') === 'docente') ? 'docentes/panel' : 'docentes/login'; ?>
                        <a href="<?= base_url($rutaDocente) ?>" class="btn bg-emerald-600 hover:bg-emerald-700 text-white border-none w-full gap-2">
                            <?= session()->get('docente_logged_in') ? 'Ir a Mi Panel Docente' : 'Acceso Docentes' ?>
                            <svg xmlns="http://w3.org" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

                       <!-- TARJETA 3: DIRECCIÓN ESCOLAR -->
            <div class="card bg-base-100 shadow-md border border-base-200 hover:border-neutral hover:shadow-xl transition-all duration-200">
                <div class="card-body p-7 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 rounded-2xl bg-neutral text-neutral-content flex items-center justify-center mb-5">
                            <svg xmlns="http://w3.org" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <span class="badge badge-neutral badge-sm font-semibold mb-2">Administración</span>
                        <h2 class="card-title text-xl font-bold text-base-content mb-2">
                            Dirección Escolar
                        </h2>
                        <p class="text-sm text-base-content/70 leading-relaxed">
                            <!--  Administración general del plantel estadística oficial por edades, autorización de alumnos, plantilla docente, generación de listas y concentrados académicos.-->
                        </p>
                    </div>

                    <div class="card-actions mt-6 pt-4 border-t border-base-200">
                        <?php $rutaDireccion = (session()->get('direccion_logged_in') && session()->get('rol') === 'direccion') ? 'direccion/panel' : 'direccion/login'; ?>
                        <a href="<?= base_url($rutaDireccion) ?>" class="btn btn-neutral w-full gap-2">
                            <?= session()->get('direccion_logged_in') ? 'Ir a Dirección Escolar' : 'Acceso Dirección' ?>
                            <svg xmlns="http://w3.org" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>


            
            <!-- TARJETA 4: CONTROL DE PAGOS / COBROS -->
        <div class="card bg-base-100 shadow-md border border-base-200 hover:border-amber-500 hover:shadow-xl transition-all duration-200">
            <div class="card-body p-7 flex flex-col justify-between">
                <div>
                    <div class="w-14 h-14 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center mb-5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <span class="badge bg-amber-500/15 text-amber-700 border-amber-300 badge-sm font-semibold mb-2">Tesorería <!-- y Cobros --></span>
                    <h2 class="card-title text-xl font-bold text-base-content mb-2">
                        Control de Pagos
                    </h2>
                    <p class="text-sm text-base-content/70 leading-relaxed">
                        <!--Registra cuotas y abonos parciales por concepto, emite recibos con folio y consulta reportes por grupo, fecha o método de pago.-->
                    </p>
                </div>

                <div class="card-actions mt-6 pt-4 border-t border-base-200">
                    <?php $rutaPagos = (session()->get('pagos_logged_in') && session()->get('rol') === 'pagos') ? 'pagos/dashboard' : 'pagos/login'; ?>
                    <a href="<?= base_url($rutaPagos) ?>" class="btn bg-amber-600 hover:bg-amber-700 text-white border-none w-full gap-2">
                        <?= session()->get('pagos_logged_in') ? 'Ir a Control de Pagos' : 'Acceso a Cobros' ?>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>


        </div>
    </main>

    <!-- Pie de Página Institucional -->
    <footer class="bg-base-100 border-t border-base-200 py-6 px-4 text-xs text-base-content/70">
        <div class="container mx-auto max-w-6xl flex flex-col md:flex-row items-center justify-between gap-4 text-center md:text-left">
            <div>
                <p class="font-bold text-base-content"><?= esc($escuela->nombre ?? 'ESCUELA PRIMARIA') ?></p>
                <p>
                    <?= esc(trim(($escuela->calle_num ?? '') . ', ' . ($escuela->colonia ?? '') . ', ' . ($escuela->municipio ?? ''), ', ')) ?>
                </p>
            </div>
            <div class="flex flex-wrap justify-center md:justify-end gap-4 font-mono">
                <?php if (!empty($escuela->telefono)): ?>
                    <span>Tel: <strong><?= esc($escuela->telefono) ?></strong></span>
                <?php endif; ?>
                <?php if (!empty($escuela->email)): ?>
                    <span>Email: <strong><?= esc($escuela->email) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
    </footer>

</body>
</html>

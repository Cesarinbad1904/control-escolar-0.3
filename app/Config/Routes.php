<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Prueba de PdfDom 
$routes->get('pdf/generar', 'PdfController::generar'); //prueba

$routes->get('pdf/ficha_inscripcion/(:segment)', '\App\Controllers\PdfController::generarfi/$1'); // Ruta GET (para enlaces desde tablas o botones)
$routes->post('pdf/ficha_inscripcion', 'PdfController::generarfi'); // Generar ficha de inscripción (método post)
$routes->get('pdf/historial_medico/(:segment)', '\App\Controllers\PdfController::generarhm/$1'); // Generar historial médico (método get)
$routes->post('pdf/historial_medico', 'PdfController::generarhm'); // Generar historial médico (método post)


// End Point ruta para las localidades (recibe la clave del municipio)
$routes->get('api/localidades/(:segment)', 'LocalidadesController::getByMunicipio/$1');


// Grupo de rutas públicas para inscripciones 
$routes->group('inscripciones', ['namespace'=>'\App\Controllers\Inscripciones'], function ($routes) {

    $routes->get('registro', 'RegistroController::index'); // Mostrar el formulario para búsqueda de CURP
    $routes->post('buscar_inscrito', 'RegistroController::buscar_inscrito'); 
    $routes->post('edit', 'RegistroController::edit'); // mostrar formulario de edición (post)
    $routes->get('edit/(:num)', 'RegistroController::edit/$1'); // Ruta GET: recibe el ID en la URL (ej. /edit/15 o /inscripciones/edit/15)

    $routes->post('update/(:num)', 'RegistroController::update/$1'); // Actualizar alumno (post)
    $routes->get('new', 'RegistroController::new'); // Mostrar el formulario de inscripción
    $routes->post('create', 'RegistroController::create'); // Crear un nuevo alumno 

});




// ========== Rutas públicas para Consulta de Padres de Familia ===============
$routes->group('consulta', ['namespace' => 'App\Controllers\Consulta'], static function ($routes) {
    $routes->get('calificaciones', 'CalificacionesController::index');
    $routes->post('calificaciones/buscar', 'CalificacionesController::buscar');
});



//Rutas públicas de acceso para Dirección Escolar
$routes->group('direccion', ['namespace' => 'App\Controllers\Direccion'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('autenticar', 'AuthController::autenticar');
    $routes->get('logout', 'AuthController::logout');
});


// ======= Grupo exclusivo y protegido para Dirección Escolar ===================
$routes->group('direccion', [
    'namespace' => 'App\Controllers\Direccion',
    'filter'    => 'direccionAuth'
], static function ($routes) {
   
$routes->get('panel', 'DashboardController::index'); // Dashboard

// Módulo de Alumnos Inscritos
    $routes->get('alumnos', 'AlumnosController::index');
    $routes->get('alumnos/por-grupo', 'AlumnosController::porGrupo');
    $routes->get('alumnos/ver/(:num)', 'AlumnosController::ver/$1');
    $routes->post('alumnos/movimiento', 'AlumnosController::registrarMovimiento');
    $routes->post('alumnos/grado-grupo', 'AlumnosController::actualizarGradoGrupo');
    $routes->post('alumnos/eliminar', 'AlumnosController::eliminar');
    $routes->get('alumnos/constancia-ins/(:num)', 'AlumnosController::constIns/$1');

    $routes->get('alumnos/edit/(:num)', 'AlumnosController::edit/$1'); // Ruta GET: recibe el ID en la URL (ej. /edit/15 o /inscripciones/edit/15)
    $routes->post('alumnos/update/(:num)', 'AlumnosController::update/$1'); // Actualizar alumno (post)

    // Estadística por edades (Formato estadístico)
    $routes->get('alumnos/estadistica-edades', 'AlumnosController::estadisticaEdades');

    // Libro de Inscripción y exportación CSV
    $routes->get('alumnos/libro-inscripcion', 'AlumnosController::libroInscripcion');
    $routes->get('alumnos/libro-inscripcion/exportar', 'AlumnosController::exportarLibroCsv');

   
    //  =========== Módulo de Tutores ========================
    $routes->get('tutores', 'TutoresController::index');


    // Módulo de Alumnos Base (Autorización de Inscripción / Alta)
    $routes->get('alumnos-base/nuevo', 'AlumnosBaseController::nuevo');
    $routes->post('alumnos-base/guardar', 'AlumnosBaseController::guardar');
    $routes->get('alumnos-base', 'AlumnosBaseController::index');
    $routes->post('alumnos-base/grado-grupo', 'AlumnosBaseController::actualizarGradoGrupo');
    $routes->get('alumnos-base/por-grupo', 'AlumnosBaseController::porGrupo'); // Consulta por grupo en Padrón Autorizado (alumnos_base)
    $routes->get('alumnos-base/estadistica', 'AlumnosBaseController::estadistica'); // Estadística por grado y grupo en Padrón Autorizado (alumnos_base)
    // Eliminar alumno autorizado del padrón base (solo si no está inscrito)
    $routes->post('alumnos-base/eliminar', 'AlumnosBaseController::eliminar');


    // Generador de Listas Personalizadas
    $routes->get('listas/generador', 'ListasController::generador');


    // Consulta de Calificaciones por Grupo en Dirección Escolar
    $routes->get('calificaciones', 'CalificacionesController::index');

   
    // Control de Periodos de Captura de Calificaciones
    $routes->get('calificaciones/control', 'CalificacionesController::control');
    $routes->post('calificaciones/guardar-global', 'CalificacionesController::guardarGlobal');
    $routes->post('calificaciones/guardar-docentes', 'CalificacionesController::guardarDocentes');

   
    // Monitor de Avance de Captura de Calificaciones
    $routes->get('calificaciones/avance', 'CalificacionesController::avance');


    // Administración de Docentes (Plantilla Docente)
    $routes->get('docentes', 'DocentesController::index');
    $routes->post('docentes/guardar', 'DocentesController::guardar');
    $routes->post('docentes/asignacion', 'DocentesController::actualizarAsignacion');
    $routes->post('docentes/password', 'DocentesController::resetPassword');
    $routes->get('docentes/ver/(:num)', 'DocentesController::ver/$1');

 
    // Eliminar docente de la plantilla
    $routes->post('docentes/eliminar', 'DocentesController::eliminar');

    // Configuración de Datos de la Escuela
    $routes->get('escuela', 'EscuelaController::index');
    $routes->post('escuela/actualizar', 'EscuelaController::actualizar');

    // Gestión de Usuarios Administrativos de Dirección
    $routes->get('usuarios', 'UsuariosController::index');
    $routes->post('usuarios/guardar', 'UsuariosController::guardar');
    $routes->post('usuarios/editar', 'UsuariosController::editar');
    $routes->post('usuarios/password', 'UsuariosController::cambiarPassword');
    $routes->post('usuarios/eliminar', 'UsuariosController::eliminar');

    // ==============  Constancias ===============
    // Vista o endpoint para generar la constancia por ID del alumno
    $routes->get('constancias/calificaciones/(:num)', 'ConstanciaController::calificaciones/$1');
    $routes->get('constancias/inscripcion/(:num)', 'ConstanciaController::inscripcion/$1');


    // ===== Archivos compartidos por docentes =========== 
    $routes->get('archivos', 'ArchivosController::index');
    $routes->get('archivos/descargar/(:num)', 'ArchivosController::descargar/$1');
    $routes->post('archivos/marcar-revisado/(:num)', 'ArchivosController::marcarRevisado/$1');


    // Resumen de Pagos para Dirección Escolar (solo consulta, ciclo actual)
    $routes->get('pagos', 'PagosResumenController::index');
  
});





// ========== Rutas públicas de acceso para Docentes ==========================
$routes->group('docentes', ['namespace' => 'App\Controllers\Docentes'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('autenticar', 'AuthController::autenticar');
    $routes->get('logout', 'AuthController::logout');
});


// Grupo exclusivo y protegido para Docentes
$routes->group('docentes', ['namespace' => 'App\Controllers\Docentes', 
'filter'    => 'docenteAuth'
], static function ($routes) {

    $routes->get('panel', 'DashboardController::index');
    $routes->get('mi-grupo', 'AlumnosController::miGrupo');
    $routes->get('mi-grupo/ver/(:num)', 'AlumnosController::ver/$1'); 

     // Nueva ruta: Generador de Listas Personalizadas
    $routes->get('listas', 'AlumnosController::generadorListas');

    // Módulo de Calificaciones
    $routes->get('calificaciones', 'CalificacionesController::index');
    $routes->post('calificaciones/guardar', 'CalificacionesController::guardar');
    $routes->get('calificaciones/concentrado', 'CalificacionesController::concentrado');
  

    // Perfil del Docente (Expediente y Cambio de Contraseña)
    $routes->get('mi-perfil', 'PerfilController::index');
    $routes->post('mi-perfil/actualizar-datos', 'PerfilController::actualizarDatos');
    $routes->post('mi-perfil/actualizar-password', 'PerfilController::actualizarPassword');

    // Archivos compartidos a dirección
    $routes->get('archivos', 'ArchivosController::index');
    $routes->post('archivos/subir', 'ArchivosController::subir');
    $routes->post('archivos/eliminar/(:num)', 'ArchivosController::eliminar/$1');

});
// ==========================================================================


// =========================================================================
// MÓDULO DE CONTROL DE PAGOS / TESORERÍA
// =========================================================================

// Acceso público (login / autenticación / cierre de sesión)
$routes->get('pagos/login', 'Pagos\AuthController::login');
$routes->post('pagos/autenticar', 'Pagos\AuthController::autenticar');
$routes->get('pagos/logout', 'Pagos\AuthController::logout');

// Rutas protegidas del módulo de pagos
$routes->group('pagos', ['filter' => 'pagosAuth'], static function ($routes) {

    // Panel principal (resumen del día, mes y ciclo)
    $routes->get('/', 'Pagos\DashboardController::index');
    $routes->get('dashboard', 'Pagos\DashboardController::index');

    // Catálogo de conceptos de pago (cooperación, inglés, computación, libros, uniformes...)
    $routes->get('conceptos', 'Pagos\ConceptosController::index');
    $routes->post('conceptos/guardar', 'Pagos\ConceptosController::guardar');
    $routes->post('conceptos/actualizar/(:num)', 'Pagos\ConceptosController::actualizar/$1');
    $routes->post('conceptos/estado/(:num)', 'Pagos\ConceptosController::cambiarEstado/$1');
    $routes->post('conceptos/eliminar/(:num)', 'Pagos\ConceptosController::eliminar/$1');

    // Cobro a alumnos, asignación de cargos y pagos parciales
    $routes->get('cobrar', 'Pagos\CobrosController::index');
    $routes->get('cobrar/alumno/(:num)', 'Pagos\CobrosController::alumno/$1');
    $routes->post('cobrar/asignar-concepto', 'Pagos\CobrosController::asignarConcepto');
    $routes->post('cobrar/asignar-masivo', 'Pagos\CobrosController::asignarMasivo');
    $routes->post('cobrar/registrar-abono', 'Pagos\CobrosController::registrarAbono');

    // Emisión automática y reimpresión de recibos
    $routes->get('recibo/(:num)', 'Pagos\RecibosController::ver/$1');
    $routes->get('recibo/(:num)/pdf', 'Pagos\RecibosController::pdf/$1');
    $routes->post('recibo/cancelar/(:num)', 'Pagos\RecibosController::cancelar/$1');

    // Consultas y reportes (por grupo, escuela/ciclo, concepto, tipo de pago, fecha, mes)
    $routes->get('consultas', 'Pagos\ConsultasController::index');
    $routes->get('consultas/exportar-csv', 'Pagos\ConsultasController::exportarCsv');

    $routes->get('consultas/cartera', 'Pagos\ConsultasController::cartera');
    $routes->get('consultas/cartera/exportar-csv', 'Pagos\ConsultasController::carteraExportarCsv');

    // Administración de usuarios del módulo de pagos
    $routes->get('usuarios', 'Pagos\UsuariosController::index');
    $routes->post('usuarios/guardar', 'Pagos\UsuariosController::guardar');
    $routes->post('usuarios/actualizar/(:num)', 'Pagos\UsuariosController::actualizar/$1');
    $routes->post('usuarios/estado/(:num)', 'Pagos\UsuariosController::cambiarEstado/$1');
});


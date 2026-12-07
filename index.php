<?php
declare(strict_types=1);
/**
 * Front Controller: único punto de entrada del sistema.
 * Rutas:  index.php?modulo=<inicio|matriculas|alumnos|pagos|morosidad|tramites|kardex|notas|asistencia|docentes|periodos|panel|configuracion>&accion=<accion>
 */
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/MatriculaController.php';
require_once __DIR__ . '/controllers/PagoController.php';
require_once __DIR__ . '/controllers/PanelController.php';
require_once __DIR__ . '/controllers/AlumnoController.php';
require_once __DIR__ . '/controllers/PeriodoController.php';
require_once __DIR__ . '/controllers/ConfiguracionController.php';
require_once __DIR__ . '/controllers/DocenteController.php';
require_once __DIR__ . '/controllers/NotaController.php';
require_once __DIR__ . '/controllers/AsistenciaController.php';
require_once __DIR__ . '/controllers/MorosidadController.php';
require_once __DIR__ . '/controllers/TramiteController.php';
require_once __DIR__ . '/controllers/KardexController.php';

AuthController::requerirLogin();

// Control de acceso por rol (no basta con ocultar el menú)
$modulo = (string)($_GET['modulo'] ?? 'inicio');
if (!AuthController::moduloPermitido($modulo)) {
    if (isset($_GET['modulo'])) $_SESSION['flash'] = ['tipo' => 'error', 'msg' => 'No tiene permiso para acceder a ese módulo.'];
    header('Location: ' . BASE_URL . '/index.php?modulo=' . AuthController::moduloInicial());
    exit;
}

$ruta = ($_GET['modulo'] ?? 'inicio') . '.' . ($_GET['accion'] ?? 'index');

match ($ruta) {
    'matriculas.index'      => (new MatriculaController())->listar(),
    'matriculas.guardar'    => (new MatriculaController())->guardar(),
    'matriculas.actualizar' => (new MatriculaController())->actualizar(),
    'matriculas.estado'     => (new MatriculaController())->estado(),
    'matriculas.eliminar'   => (new MatriculaController())->eliminar(),
    'matriculas.excel'      => (new MatriculaController())->exportarExcel(),
    'matriculas.pdf'        => (new MatriculaController())->exportarPdf(),
    'alumnos.index'         => (new AlumnoController())->index(),
    'alumnos.guardar'       => (new AlumnoController())->guardar(),
    'alumnos.acceso'        => (new AlumnoController())->acceso(),
    'docentes.index'        => (new DocenteController())->index(),
    'docentes.guardar'      => (new DocenteController())->guardar(),
    'docentes.clave'        => (new DocenteController())->clave(),
    'docentes.asignar'      => (new DocenteController())->asignar(),
    'docentes.desasignar'   => (new DocenteController())->desasignar(),
    'notas.index'           => (new NotaController())->index(),
    'notas.evaluacion'      => (new NotaController())->evaluacionGuardar(),
    'notas.evaluacion_eliminar' => (new NotaController())->evaluacionEliminar(),
    'notas.guardar'         => (new NotaController())->guardar(),
    'asistencia.index'      => (new AsistenciaController())->index(),
    'asistencia.guardar'    => (new AsistenciaController())->guardar(),
    'morosidad.index'       => (new MorosidadController())->index(),
    'morosidad.tarifa'      => (new MorosidadController())->tarifaGuardar(),
    'morosidad.generar'     => (new MorosidadController())->generar(),
    'morosidad.exportar'    => (new MorosidadController())->exportar(),
    'tramites.index'        => (new TramiteController())->index(),
    'tramites.emitir'       => (new TramiteController())->emitir(),
    'tramites.ver'          => (new TramiteController())->ver(),
    'tramites.anular'       => (new TramiteController())->anular(),
    'kardex.index'          => (new KardexController())->index(),
    'periodos.index'        => (new PeriodoController())->index(),
    'periodos.guardar'      => (new PeriodoController())->guardar(),
    'periodos.activar'      => (new PeriodoController())->activar(),
    'periodos.cerrar'       => (new PeriodoController())->cerrar(),
    'configuracion.index'   => (new ConfiguracionController())->index(),
    'configuracion.guardar' => (new ConfiguracionController())->guardar(),
    'pagos.index'           => (new PagoController())->index(),
    'pagos.guardar'         => (new PagoController())->guardar(),
    'pagos.anular'          => (new PagoController())->anular(),
    'pagos.recibo'          => (new PagoController())->recibo(),
    'pagos.exportar'        => (new PagoController())->exportar(),
    'panel.index'           => (new PanelController())->index(),
    'panel.curso_agregar'   => (new PanelController())->cursoAgregar(),
    'panel.curso_eliminar'  => (new PanelController())->cursoEliminar(),
    'panel.usuario_agregar' => (new PanelController())->usuarioAgregar(),
    'panel.usuario_clave'   => (new PanelController())->usuarioClave(),
    'panel.usuario_eliminar'=> (new PanelController())->usuarioEliminar(),
    default                 => (new MatriculaController())->inicio(),
};

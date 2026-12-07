<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/AsistenciaDAO.php';
require_once __DIR__ . '/../models/dao/NotaDAO.php';
require_once __DIR__ . '/../models/dao/MatriculaCursoDAO.php';

/** Control de asistencia por clase (docente: solo sus cursos · ADMIN: todos). */
class AsistenciaController extends BaseController
{
    private AsistenciaDAO $asistencia;
    private MatriculaCursoDAO $matCursos;

    public function __construct()
    {
        $this->exigirRol(['ADMIN', 'DOCENTE'], 'inicio');
        $this->asistencia = new AsistenciaDAO();
        $this->matCursos = new MatriculaCursoDAO();
    }

    public function index(): void
    {
        $dao = new PeriodoDAO();
        $periodos = $dao->listar();
        $sel = $this->periodoDeTrabajo($periodos, $dao->activo());
        $docenteId = null;
        if ($this->rol() === 'DOCENTE') {
            $doc = (new DocenteDAO())->porUsuarioId($this->usuarioId());
            $docenteId = $doc ? (int)$doc['id'] : -1;
        }
        $asignaciones = $sel ? (new DocenteDAO())->asignaciones($sel, $docenteId) : [];
        $asig = $this->asignacionAutorizada((int)($_GET['asignacion'] ?? 0));
        if ($asig && (int)$asig['periodo_id'] !== $sel) $asig = null;

        $fecha = $_GET['fecha'] ?? date('Y-m-d');
        if (!fecha_valida((string)$fecha) || $fecha > date('Y-m-d')) $fecha = date('Y-m-d');

        $datos = ['periodos' => $periodos, 'periodoSel' => $sel, 'asignaciones' => $asignaciones, 'asig' => $asig, 'fecha' => $fecha,
                  'alumnos' => [], 'sesion' => null, 'estados' => [], 'sesiones' => [], 'conteos' => [], 'puedeEditar' => false];
        if ($asig) {
            $this->matCursos->sincronizarFaltantes($sel);
            $datos['alumnos'] = $this->matCursos->alumnosDeCurso((int)$asig['curso_id'], (int)$asig['periodo_id']);
            $datos['sesion'] = $this->asistencia->sesion((int)$asig['id'], $fecha);
            $datos['estados'] = $datos['sesion'] ? $this->asistencia->estadosDeSesion((int)$datos['sesion']['id']) : [];
            $datos['sesiones'] = $this->asistencia->sesiones((int)$asig['id']);
            $datos['conteos'] = $this->asistencia->conteos((int)$asig['id']);
            $datos['puedeEditar'] = (int)$asig['cerrado'] === 0;
        }
        $this->render('asistencia', $datos, 'Control de Asistencia');
    }

    public function guardar(): void
    {
        $this->exigirPost('asistencia');
        $a = $this->asignacionAutorizada((int)($_POST['asignacion_id'] ?? 0));
        if (!$a) $this->volver('asistencia', 'error', 'No tiene acceso a esa unidad didáctica.');
        $extra = '&periodo=' . (int)$a['periodo_id'] . '&asignacion=' . (int)$a['id'];
        if ((int)$a['cerrado'] === 1) $this->volver('asistencia', 'error', 'El periodo está cerrado: la asistencia ya no se puede modificar.', $extra);
        $fecha = (string)($_POST['fecha'] ?? '');
        if (!fecha_valida($fecha)) $this->volver('asistencia', 'error', 'Fecha no válida.', $extra);
        $extra .= '&fecha=' . $fecha;
        if ($fecha > date('Y-m-d')) $this->volver('asistencia', 'error', 'No se puede registrar asistencia de una fecha futura.', $extra);
        if ($fecha < $a['fecha_inicio'] || $fecha > $a['fecha_fin']) $this->volver('asistencia', 'error', 'La fecha está fuera de las fechas del periodo (' . fecha_es($a['fecha_inicio']) . ' – ' . fecha_es($a['fecha_fin']) . ').', $extra);
        $tema = mb_substr(trim($_POST['tema'] ?? ''), 0, 150);
        $mcValidos = array_map('intval', array_column($this->matCursos->alumnosDeCurso((int)$a['curso_id'], (int)$a['periodo_id']), 'mc_id'));
        if (!$mcValidos) $this->volver('asistencia', 'error', 'No hay alumnos matriculados en esta unidad didáctica.', $extra);
        $estados = [];
        foreach ((array)($_POST['est'] ?? []) as $mc => $e) $estados[(int)$mc] = (string)$e;
        try {
            $this->asistencia->guardar((int)$a['id'], $fecha, $tema, $estados, $mcValidos, $_SESSION[SESION_KEY]['nombre']);
            (new NotaDAO())->recalcularAsignacion((int)$a['id']);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('asistencia', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo guardar la asistencia.', $extra);
        }
        $this->volver('asistencia', 'ok', 'Asistencia del ' . fecha_es($fecha) . ' guardada.', $extra);
    }
}

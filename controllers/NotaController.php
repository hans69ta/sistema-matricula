<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/NotaDAO.php';
require_once __DIR__ . '/../models/dao/MatriculaCursoDAO.php';

/** Registro de notas por unidad didáctica (docente: solo las suyas · ADMIN: todas). */
class NotaController extends BaseController
{
    private NotaDAO $notas;
    private MatriculaCursoDAO $matCursos;

    public function __construct()
    {
        $this->exigirRol(['ADMIN', 'DOCENTE'], 'inicio');
        $this->notas = new NotaDAO();
        $this->matCursos = new MatriculaCursoDAO();
    }

    private function extra(array $a): string { return '&periodo=' . (int)$a['periodo_id'] . '&asignacion=' . (int)$a['id']; }

    /** Asignación autorizada y con periodo abierto (para modificar). */
    private function asignacionEditable(): array
    {
        $a = $this->asignacionAutorizada((int)($_POST['asignacion_id'] ?? 0));
        if (!$a) $this->volver('notas', 'error', 'No tiene acceso a esa unidad didáctica.');
        if ((int)$a['cerrado'] === 1) $this->volver('notas', 'error', 'El periodo está cerrado: las notas ya no se pueden modificar.', $this->extra($a));
        return $a;
    }

    public function index(): void
    {
        $dao = new PeriodoDAO();
        $periodos = $dao->listar();
        $sel = $this->periodoDeTrabajo($periodos, $dao->activo());
        $docenteId = null;
        if ($this->rol() === 'DOCENTE') {
            $doc = (new DocenteDAO())->porUsuarioId($this->usuarioId());
            $docenteId = $doc ? (int)$doc['id'] : -1;      // -1: usuario docente sin ficha → no ve nada
        }
        $asignaciones = $sel ? (new DocenteDAO())->asignaciones($sel, $docenteId) : [];

        $asig = $this->asignacionAutorizada((int)($_GET['asignacion'] ?? 0));
        if ($asig && (int)$asig['periodo_id'] !== $sel) $asig = null;

        $datos = ['periodos' => $periodos, 'periodoSel' => $sel, 'asignaciones' => $asignaciones, 'asig' => $asig,
                  'evaluaciones' => [], 'alumnos' => [], 'notas' => [], 'sumaPesos' => 0.0, 'puedeEditar' => false];
        if ($asig) {
            $this->matCursos->sincronizarFaltantes($sel);
            $datos['evaluaciones'] = $this->notas->evaluaciones((int)$asig['id']);
            $datos['alumnos'] = $this->matCursos->alumnosDeCurso((int)$asig['curso_id'], (int)$asig['periodo_id']);
            $datos['notas'] = $this->notas->notasDeAsignacion((int)$asig['id']);
            $datos['sumaPesos'] = $this->notas->sumaPesos((int)$asig['id']);
            $datos['puedeEditar'] = (int)$asig['cerrado'] === 0;
        }
        $this->render('notas', $datos, 'Registro de Notas');
    }

    public function evaluacionGuardar(): void
    {
        $this->exigirPost('notas');
        $a = $this->asignacionEditable();
        $extra = $this->extra($a);
        $nombre = trim(preg_replace('/\s+/', ' ', $_POST['nombre'] ?? ''));
        $peso = (float)str_replace(',', '.', trim($_POST['peso'] ?? '0'));
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 60) $this->volver('notas', 'error', 'El nombre de la evaluación debe tener entre 2 y 60 caracteres.', $extra);
        if ($peso <= 0 || $peso > 100) $this->volver('notas', 'error', 'El peso debe estar entre 0.01 y 100.', $extra);
        if ($this->notas->sumaPesos((int)$a['id']) + $peso > 100.001) $this->volver('notas', 'error', 'La suma de pesos no puede superar 100 %.', $extra);
        $this->notas->crearEvaluacion((int)$a['id'], $nombre, $peso);
        $this->notas->recalcularAsignacion((int)$a['id']);
        $this->volver('notas', 'ok', 'Evaluación agregada.', $extra);
    }

    public function evaluacionEliminar(): void
    {
        $this->exigirPost('notas');
        $a = $this->asignacionEditable();
        $ev = $this->notas->obtenerEvaluacion((int)($_POST['id'] ?? 0));
        if (!$ev || (int)$ev['asignacion_id'] !== (int)$a['id']) $this->volver('notas', 'error', 'Evaluación no encontrada.', $this->extra($a));
        $this->notas->eliminarEvaluacion((int)$ev['id']);
        $this->notas->recalcularAsignacion((int)$a['id']);
        $this->volver('notas', 'ok', 'Evaluación eliminada junto con sus notas.', $this->extra($a));
    }

    public function guardar(): void
    {
        $this->exigirPost('notas');
        $a = $this->asignacionEditable();
        $extra = $this->extra($a);
        $mcValidos = array_map('intval', array_column($this->matCursos->alumnosDeCurso((int)$a['curso_id'], (int)$a['periodo_id']), 'mc_id'));
        try {
            $n = $this->notas->guardarNotas((int)$a['id'], (array)($_POST['notas'] ?? []), $mcValidos, $_SESSION[SESION_KEY]['nombre']);
            $this->notas->recalcularAsignacion((int)$a['id']);
        } catch (InvalidArgumentException $e) {
            $this->volver('notas', 'error', $e->getMessage(), $extra);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('notas', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudieron guardar las notas.', $extra);
        }
        $this->volver('notas', 'ok', 'Notas guardadas correctamente.', $extra);
    }
}

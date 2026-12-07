<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/DocenteDAO.php';
require_once __DIR__ . '/../models/dao/CursoDAO.php';
require_once __DIR__ . '/../models/dao/UsuarioDAO.php';

/** Docentes y asignación de unidades didácticas por periodo (solo ADMIN). */
class DocenteController extends BaseController
{
    private DocenteDAO $docentes;

    public function __construct()
    {
        $this->exigirAdmin('inicio');
        $this->docentes = new DocenteDAO();
    }

    public function index(): void
    {
        $periodos = (new PeriodoDAO())->listar();
        $activo = (new PeriodoDAO())->activo();
        $sel = $this->periodoDeTrabajo($periodos, $activo);
        $this->render('docentes', [
            'docentes' => $this->docentes->listar(),
            'periodos' => $periodos,
            'periodoSel' => $sel,
            'asignaciones' => $sel ? $this->docentes->asignaciones($sel) : [],
            'carreras' => (new CursoDAO())->carreras(),
        ], 'Docentes');
    }

    public function guardar(): void
    {
        $this->exigirPost('docentes');
        $d = [];
        foreach (['dni', 'nombre', 'apellido', 'correo', 'telefono'] as $c) $d[$c] = trim($_POST[$c] ?? '');
        $usuario = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';
        $patron = '/^[\p{L}][\p{L} \'\-]{1,78}$/u';
        $err = [];
        if (!preg_match('/^\d{8}$/', $d['dni'])) $err[] = 'El DNI debe tener exactamente 8 dígitos.';
        if (!preg_match($patron, $d['nombre'])) $err[] = 'Nombre inválido.';
        if (!preg_match($patron, $d['apellido'])) $err[] = 'Apellido inválido.';
        if ($d['correo'] !== '' && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) $err[] = 'Correo no válido.';
        if ($d['telefono'] !== '' && !preg_match('/^[0-9+\-() ]{6,25}$/', $d['telefono'])) $err[] = 'Teléfono no válido.';
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario)) $err[] = 'Usuario: 3 a 50 caracteres (letras, números, punto, guion).';
        if (strlen($password) < 8) $err[] = 'La contraseña debe tener al menos 8 caracteres.';
        if (!$err && $this->docentes->existeDni($d['dni'])) $err[] = 'Ya existe un docente con ese DNI.';
        if (!$err && (new UsuarioDAO())->buscarPorUsuario($usuario)) $err[] = 'Ese nombre de usuario ya existe.';
        if ($err) $this->volver('docentes', 'error', implode(' ', $err));
        try {
            $this->docentes->crear($d, $usuario, $password);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('docentes', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo registrar al docente.');
        }
        $this->volver('docentes', 'ok', "Docente registrado. Usuario de acceso: «{$usuario}».");
    }

    public function clave(): void
    {
        $this->exigirPost('docentes');
        $doc = $this->docentes->obtener((int)($_POST['id'] ?? 0));
        $password = $_POST['password'] ?? '';
        if (!$doc || !$doc['usuario_id']) $this->volver('docentes', 'error', 'El docente no tiene usuario de acceso.');
        if (strlen($password) < 8) $this->volver('docentes', 'error', 'La contraseña debe tener al menos 8 caracteres.');
        (new UsuarioDAO())->cambiarClave((int)$doc['usuario_id'], $password);
        $this->volver('docentes', 'ok', 'Contraseña de «' . $doc['usuario'] . '» actualizada.');
    }

    public function asignar(): void
    {
        $this->exigirPost('docentes');
        $docenteId = (int)($_POST['docente_id'] ?? 0);
        $cursoId = (int)($_POST['curso_id'] ?? 0);
        $periodoId = (int)($_POST['periodo_id'] ?? 0);
        $extra = '&periodo=' . $periodoId;
        $periodo = (new PeriodoDAO())->obtener($periodoId);
        if (!$this->docentes->obtener($docenteId)) $this->volver('docentes', 'error', 'Seleccione un docente.', $extra);
        if (!$periodo) $this->volver('docentes', 'error', 'Seleccione un periodo.', $extra);
        if ((int)$periodo['cerrado'] === 1) $this->volver('docentes', 'error', 'El periodo está cerrado.', $extra);
        $st = Conexion::get()->prepare('SELECT 1 FROM cursos WHERE id = :id');
        $st->execute([':id' => $cursoId]);
        if (!$st->fetchColumn()) $this->volver('docentes', 'error', 'Seleccione carrera, semestre y unidad didáctica.', $extra);
        if ($this->docentes->cursoAsignado($cursoId, $periodoId)) $this->volver('docentes', 'error', 'Esa unidad didáctica ya tiene docente en este periodo.', $extra);
        try {
            $this->docentes->asignar($docenteId, $cursoId, $periodoId);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('docentes', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo asignar.', $extra);
        }
        $this->volver('docentes', 'ok', 'Unidad didáctica asignada.', $extra);
    }

    public function desasignar(): void
    {
        $this->exigirPost('docentes');
        $extra = '&periodo=' . (int)($_POST['periodo_id'] ?? 0);
        $ok = $this->docentes->quitarAsignacion((int)($_POST['id'] ?? 0));
        $this->volver('docentes', $ok ? 'ok' : 'error',
            $ok ? 'Asignación retirada.' : 'No se puede retirar: ya tiene evaluaciones o asistencia registradas.', $extra);
    }
}

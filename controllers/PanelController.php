<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/CursoDAO.php';
require_once __DIR__ . '/../models/dao/UsuarioDAO.php';

/** Panel de Control (solo ADMIN): unidades didácticas por carrera y usuarios del sistema. */
class PanelController extends BaseController
{
    private CursoDAO $cursos;
    private UsuarioDAO $usuarios;

    public function __construct()
    {
        $this->exigirAdmin('inicio');
        $this->cursos = new CursoDAO();
        $this->usuarios = new UsuarioDAO();
    }

    public function index(): void
    {
        $tab = ($_GET['tab'] ?? 'cursos') === 'usuarios' ? 'usuarios' : 'cursos';
        $fCarrera = trim($_GET['carrera'] ?? '');
        $fSemestre = in_array($_GET['semestre'] ?? '', SEMESTRES, true) ? $_GET['semestre'] : '';
        $this->render('panel', [
            'tab' => $tab,
            'carreras' => $this->cursos->carreras(),
            'fCarrera' => $fCarrera,
            'fSemestre' => $fSemestre,
            'cursosLista' => $tab === 'cursos' ? $this->cursos->buscar($fCarrera ?: null, $fSemestre ?: null) : [],
            'usuariosLista' => $tab === 'usuarios' ? $this->usuarios->listar() : [],
        ], 'Panel de Control');
    }

    public function cursoAgregar(): void
    {
        $this->exigirPost('panel');
        $carrera = trim(preg_replace('/\s+/', ' ', $_POST['carrera'] ?? ''));
        $semestre = $_POST['semestre'] ?? '';
        $nombre = trim(preg_replace('/\s+/', ' ', $_POST['nombre'] ?? ''));
        $creditos = (int)($_POST['creditos'] ?? 0);
        $t = '&tab=cursos';

        if (!preg_match('/^[\p{L}\d .,&()\/\-]{3,100}$/u', $carrera)) $this->volver('panel', 'error', 'Carrera no válida (3 a 100 caracteres).', $t);
        if (!in_array($semestre, SEMESTRES, true)) $this->volver('panel', 'error', 'Semestre no válido.', $t);
        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 150) $this->volver('panel', 'error', 'El nombre del curso debe tener entre 3 y 150 caracteres.', $t);
        if ($creditos < 1 || $creditos > 10) $this->volver('panel', 'error', 'Los créditos deben estar entre 1 y 10.', $t);
        if ($this->cursos->existe($carrera, $semestre, $nombre)) $this->volver('panel', 'error', 'Esa unidad didáctica ya existe en la carrera y semestre indicados.', $t);

        try {
            $this->cursos->crear($carrera, $semestre, $nombre, $creditos);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('panel', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo agregar el curso.', $t);
        }
        $this->volver('panel', 'ok', "Unidad didáctica «{$nombre}» agregada a $carrera ($semestre).",
            $t . '&carrera=' . urlencode($carrera) . '&semestre=' . urlencode($semestre));
    }

    public function cursoEliminar(): void
    {
        $this->exigirPost('panel');
        $t = '&tab=cursos&carrera=' . urlencode($_POST['f_carrera'] ?? '') . '&semestre=' . urlencode($_POST['f_semestre'] ?? '');
        try {
            $ok = $this->cursos->eliminar((int)($_POST['id'] ?? 0));
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('panel', 'error', 'No se puede eliminar: la unidad didáctica está en uso (matrículas, docentes asignados o notas).', $t);
        }
        $this->volver('panel', $ok ? 'ok' : 'error', $ok ? 'Unidad didáctica eliminada.' : 'No se pudo eliminar.', $t);
    }

    public function usuarioAgregar(): void
    {
        $this->exigirPost('panel');
        $nombre = trim($_POST['nombre'] ?? '');
        $usuario = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';
        $rol = $_POST['rol'] ?? '';
        $t = '&tab=usuarios';

        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) $this->volver('panel', 'error', 'Nombre inválido.', $t);
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario)) $this->volver('panel', 'error', 'Usuario: 3 a 50 caracteres (letras, números, punto, guion).', $t);
        if (strlen($password) < 6) $this->volver('panel', 'error', 'La contraseña debe tener al menos 6 caracteres.', $t);
        if (!in_array($rol, ['ADMIN', 'PERSONAL'], true)) $this->volver('panel', 'error', 'Rol no válido.', $t);
        if ($this->usuarios->buscarPorUsuario($usuario)) $this->volver('panel', 'error', 'Ese nombre de usuario ya existe.', $t);

        $this->usuarios->crear($nombre, $usuario, $password, $rol);
        $this->volver('panel', 'ok', "Usuario «{$usuario}» creado.", $t);
    }

    public function usuarioClave(): void
    {
        $this->exigirPost('panel');
        $t = '&tab=usuarios';
        $password = $_POST['password'] ?? '';
        if (strlen($password) < 6) $this->volver('panel', 'error', 'La contraseña debe tener al menos 6 caracteres.', $t);
        $u = $this->usuarios->obtener((int)($_POST['id'] ?? 0));
        if (!$u) $this->volver('panel', 'error', 'Usuario no encontrado.', $t);
        $this->usuarios->cambiarClave((int)$u['id'], $password);
        $this->volver('panel', 'ok', "Contraseña de «{$u['usuario']}» actualizada.", $t);
    }

    public function usuarioEliminar(): void
    {
        $this->exigirPost('panel');
        $t = '&tab=usuarios';
        $u = $this->usuarios->obtener((int)($_POST['id'] ?? 0));
        if (!$u) $this->volver('panel', 'error', 'Usuario no encontrado.', $t);
        if ((int)$u['id'] === (int)$_SESSION[SESION_KEY]['id']) $this->volver('panel', 'error', 'No puede eliminar su propio usuario.', $t);
        if ($u['rol'] === 'ADMIN' && $this->usuarios->contarAdmins() <= 1) $this->volver('panel', 'error', 'Debe existir al menos un administrador.', $t);
        $this->usuarios->eliminar((int)$u['id']);
        $this->volver('panel', 'ok', "Usuario «{$u['usuario']}» eliminado.", $t);
    }
}

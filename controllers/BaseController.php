<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../models/dao/ConfiguracionDAO.php';
require_once __DIR__ . '/../models/dao/PeriodoDAO.php';
require_once __DIR__ . '/../models/dao/DocenteDAO.php';

/** Clase base de los controladores: render con layout, CSRF, redirecciones y roles. */
abstract class BaseController
{
    /** Renderiza una vista dentro del layout (menú lateral + barra superior). */
    protected function render(string $vista, array $datos = [], string $titulo = ''): void
    {
        $datos['usuario'] = $_SESSION[SESION_KEY];
        $datos['csrf'] = csrf_token();
        $datos['flash'] = $_SESSION['flash'] ?? null;
        $datos['old'] = $_SESSION['old'] ?? [];
        $datos['titulo'] = $titulo;
        $datos['moduloActual'] = $_GET['modulo'] ?? 'inicio';
        $datos['esAdmin'] = $this->esAdmin();
        try {
            $datos['inst'] = (new ConfiguracionDAO())->obtener();
            $datos['periodoActivo'] = (new PeriodoDAO())->activo();
            Conexion::get()->query('SELECT 1 FROM tramites LIMIT 1');   // existe si ya se importó actualizacion_v4.sql
            $datos['faltaActualizacion'] = false;
        } catch (PDOException $e) {
            // Aún no se importó actualizacion_v3.sql / actualizacion_v4.sql
            error_log($e->getMessage());
            $datos['inst'] = ConfiguracionDAO::porDefecto();
            $datos['periodoActivo'] = null;
            $datos['faltaActualizacion'] = true;
        }
        unset($_SESSION['flash'], $_SESSION['old']);
        extract($datos, EXTR_SKIP);
        require __DIR__ . '/../views/partials/header.php';
        require __DIR__ . '/../views/' . $vista . '.php';
        require __DIR__ . '/../views/partials/footer.php';
    }

    protected function rol(): string { return (string)($_SESSION[SESION_KEY]['rol'] ?? ''); }
    protected function usuarioId(): int { return (int)($_SESSION[SESION_KEY]['id'] ?? 0); }

    /** Permite la acción solo a los roles indicados. */
    protected function exigirRol(array $roles, string $modulo = 'inicio'): void
    {
        if (!in_array($this->rol(), $roles, true)) $this->volver($modulo, 'error', 'No tiene permiso para esta acción.');
    }

    /**
     * Asignación (docente ↔ curso ↔ periodo) a la que puede acceder el usuario: ADMIN todas,
     * DOCENTE solo las suyas. Devuelve null si no existe o no le corresponde.
     */
    protected function asignacionAutorizada(int $id): ?array
    {
        if ($id <= 0) return null;
        $a = (new DocenteDAO())->obtenerAsignacion($id);
        if (!$a) return null;
        if ($this->esAdmin()) return $a;
        return ($this->rol() === 'DOCENTE' && (int)$a['usuario_id'] === $this->usuarioId()) ? $a : null;
    }

    /** Periodo elegido para notas/asistencia: ?periodo=ID, o el activo, o el más reciente. */
    protected function periodoDeTrabajo(array $periodos, ?array $activo): int
    {
        $p = $_GET['periodo'] ?? null;
        if ($p !== null && ctype_digit((string)$p)) {
            foreach ($periodos as $per) if ((int)$per['id'] === (int)$p) return (int)$p;
        }
        if ($activo) return (int)$activo['id'];
        return $periodos ? (int)$periodos[0]['id'] : 0;
    }

    protected function esAdmin(): bool { return ($_SESSION[SESION_KEY]['rol'] ?? '') === 'ADMIN'; }

    protected function exigirAdmin(string $modulo = 'inicio'): void
    {
        if (!$this->esAdmin()) $this->volver($modulo, 'error', 'Acción permitida solo para administradores.');
    }

    protected function exigirPost(string $modulo): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido($_POST['csrf'] ?? null)) {
            $this->volver($modulo, 'error', 'Solicitud no válida. Intente nuevamente.');
        }
    }

    protected function volver(string $modulo, string $tipo, string $msg, string $extra = ''): never
    {
        $_SESSION['flash'] = ['tipo' => $tipo === 'ok' ? 'ok' : 'error', 'msg' => $msg];
        header('Location: ' . BASE_URL . '/index.php?modulo=' . $modulo . $extra);
        exit;
    }

    /** Periodo elegido en el filtro (?periodo=ID | todos). Por defecto, el periodo activo. */
    protected function periodoSeleccionado(?array $activo): ?int
    {
        $p = $_GET['periodo'] ?? null;
        if ($p === 'todos') return null;
        if ($p !== null && ctype_digit((string)$p)) return (int)$p;
        return $activo ? (int)$activo['id'] : null;
    }
}

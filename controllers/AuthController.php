<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../models/dao/UsuarioDAO.php';

/** Controlador de autenticación: login, logout y protección de rutas. */
class AuthController
{
    public static function autenticado(): bool
    {
        return isset($_SESSION[SESION_KEY]) && is_array($_SESSION[SESION_KEY]) && isset($_SESSION[SESION_KEY]['nombre']);
    }

    public static function requerirLogin(): void
    {
        if (!self::autenticado()) {
            header('Location: ' . BASE_URL . '/login/index.php');
            exit;
        }
    }

    /** ¿El rol del usuario en sesión puede entrar a este módulo? (ver ROL_MODULOS) */
    public static function moduloPermitido(string $modulo): bool
    {
        $permitidos = ROL_MODULOS[$_SESSION[SESION_KEY]['rol'] ?? ''] ?? [];
        return in_array('*', $permitidos, true) || in_array($modulo, $permitidos, true);
    }

    /** Módulo con el que arranca cada rol. */
    public static function moduloInicial(): string
    {
        return ($_SESSION[SESION_KEY]['rol'] ?? '') === 'DOCENTE' ? 'notas' : 'inicio';
    }

    /** Procesa el formulario de login. Devuelve mensaje de error o null. */
    public static function login(): ?string
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;
        if (!csrf_valido($_POST['csrf'] ?? null)) return 'Sesión expirada. Recargue la página.';

        $usuario = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($usuario === '' || $password === '') return 'Ingrese usuario y contraseña.';

        try {
            $u = (new UsuarioDAO())->autenticar($usuario, $password);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return DEBUG ? 'Error de base de datos: ' . $e->getMessage() : 'Error interno. Intente nuevamente.';
        }
        if (!$u) return 'Credenciales incorrectas.';

        session_regenerate_id(true);
        $_SESSION[SESION_KEY] = $u;
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . BASE_URL . '/login/index.php');
        exit;
    }
}

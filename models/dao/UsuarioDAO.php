<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de usuarios: acceso a la tabla `usuarios`. */
class UsuarioDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    public function buscarPorUsuario(string $usuario): ?array
    {
        $st = $this->db->prepare('SELECT id, nombre, usuario, password, rol FROM usuarios WHERE usuario = :u LIMIT 1');
        $st->execute([':u' => $usuario]);
        return $st->fetch() ?: null;
    }

    /** Devuelve los datos del usuario si las credenciales son correctas. */
    public function autenticar(string $usuario, string $password): ?array
    {
        $u = $this->buscarPorUsuario($usuario);
        if ($u && password_verify($password, $u['password'])) {
            unset($u['password']);
            return $u;
        }
        return null;
    }

    public function listar(): array
    {
        return $this->db->query('SELECT id, nombre, usuario, rol, creado_en FROM usuarios ORDER BY id')->fetchAll();
    }


    public function crear(string $nombre, string $usuario, string $password, string $rol): int
    {
        $st = $this->db->prepare('INSERT INTO usuarios (nombre, usuario, password, rol) VALUES (:n, :u, :p, :r)');
        $st->execute([':n' => $nombre, ':u' => $usuario, ':p' => password_hash($password, PASSWORD_DEFAULT), ':r' => $rol]);
        return (int)$this->db->lastInsertId();
    }

    public function cambiarClave(int $id, string $password): bool
    {
        $st = $this->db->prepare('UPDATE usuarios SET password = :p WHERE id = :id');
        $st->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => $id]);
        return $st->rowCount() > 0;
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare('SELECT id, nombre, usuario, rol FROM usuarios WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function eliminar(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM usuarios WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }

    public function contarAdmins(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'ADMIN'")->fetchColumn();
    }
}

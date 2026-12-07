<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO del acceso al portal del estudiante (usuario = DNI) y del control de intentos de login. */
class AlumnoAccesoDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    /** Alumno + datos de acceso por DNI (acceso = null si nunca se le generó clave). */
    public function porDni(string $dni): ?array
    {
        $st = $this->db->prepare('SELECT a.id AS alumno_id, a.dni, a.nombre, a.apellido, x.password_hash, x.debe_cambiar, x.activo
                                  FROM alumnos a LEFT JOIN alumno_acceso x ON x.alumno_id = a.id WHERE a.dni = :d');
        $st->execute([':d' => $dni]);
        return $st->fetch() ?: null;
    }

    /** Crea o reinicia el acceso con una clave temporal (obliga a cambiarla en el primer ingreso). */
    public function generar(int $alumnoId, string $claveTemporal): void
    {
        $st = $this->db->prepare('INSERT INTO alumno_acceso (alumno_id, password_hash, debe_cambiar, activo) VALUES (:a, :h, 1, 1)
                                  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), debe_cambiar = 1, activo = 1');
        $st->execute([':a' => $alumnoId, ':h' => password_hash($claveTemporal, PASSWORD_DEFAULT)]);
    }

    public function cambiarClave(int $alumnoId, string $clave): void
    {
        $st = $this->db->prepare('UPDATE alumno_acceso SET password_hash = :h, debe_cambiar = 0 WHERE alumno_id = :a');
        $st->execute([':h' => password_hash($clave, PASSWORD_DEFAULT), ':a' => $alumnoId]);
    }

    public function hashActual(int $alumnoId): ?string
    {
        $st = $this->db->prepare('SELECT password_hash FROM alumno_acceso WHERE alumno_id = :a');
        $st->execute([':a' => $alumnoId]);
        $h = $st->fetchColumn();
        return $h === false ? null : (string)$h;
    }

    public function registrarLogin(int $alumnoId): void
    {
        $this->db->prepare('UPDATE alumno_acceso SET ultimo_login = NOW() WHERE alumno_id = :a')->execute([':a' => $alumnoId]);
    }

    // ---- Protección contra fuerza bruta ----
    /** ¿Demasiados intentos fallidos recientes para este DNI o esta IP? */
    public function bloqueado(string $dni, string $ip): bool
    {
        $st = $this->db->prepare('SELECT
              (SELECT COUNT(*) FROM login_intentos WHERE dni = :d AND exito = 0 AND creado_en > (NOW() - INTERVAL ' . (int)LOGIN_VENTANA_MIN . ' MINUTE)) AS por_dni,
              (SELECT COUNT(*) FROM login_intentos WHERE ip = :i AND exito = 0 AND creado_en > (NOW() - INTERVAL ' . (int)LOGIN_VENTANA_MIN . ' MINUTE)) AS por_ip');
        $st->execute([':d' => $dni, ':i' => $ip]);
        $f = $st->fetch();
        return (int)$f['por_dni'] >= LOGIN_MAX_INTENTOS || (int)$f['por_ip'] >= LOGIN_MAX_INTENTOS * 4;
    }

    public function registrarIntento(string $dni, string $ip, bool $exito): void
    {
        $this->db->prepare('INSERT INTO login_intentos (dni, ip, exito) VALUES (:d, :i, :e)')->execute([':d' => $dni, ':i' => $ip, ':e' => $exito ? 1 : 0]);
        if ($exito) $this->db->prepare('DELETE FROM login_intentos WHERE dni = :d AND exito = 0')->execute([':d' => $dni]);
        if (random_int(1, 50) === 1) $this->db->exec('DELETE FROM login_intentos WHERE creado_en < (NOW() - INTERVAL 2 DAY)');
    }
}

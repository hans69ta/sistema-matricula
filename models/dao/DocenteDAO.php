<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de docentes (con su usuario de acceso) y de la asignación docente ↔ unidad didáctica ↔ periodo. */
class DocenteDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    public function listar(): array
    {
        return $this->db->query('SELECT d.*, u.usuario, (SELECT COUNT(*) FROM asignaciones a WHERE a.docente_id = d.id) AS asignaciones
                                 FROM docentes d LEFT JOIN usuarios u ON u.id = d.usuario_id ORDER BY d.apellido, d.nombre')->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare('SELECT d.*, u.usuario FROM docentes d LEFT JOIN usuarios u ON u.id = d.usuario_id WHERE d.id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function existeDni(string $dni): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM docentes WHERE dni = :d LIMIT 1');
        $st->execute([':d' => $dni]);
        return (bool)$st->fetchColumn();
    }

    /** Crea el usuario (rol DOCENTE) y la ficha del docente en una sola transacción. */
    public function crear(array $d, string $usuario, string $password): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO usuarios (nombre, usuario, password, rol) VALUES (:n, :u, :p, \'DOCENTE\')')
                     ->execute([':n' => $d['nombre'] . ' ' . $d['apellido'], ':u' => $usuario, ':p' => password_hash($password, PASSWORD_DEFAULT)]);
            $uid = (int)$this->db->lastInsertId();
            $this->db->prepare('INSERT INTO docentes (dni, nombre, apellido, correo, telefono, usuario_id) VALUES (:d, :n, :a, :c, :t, :u)')
                     ->execute([':d' => $d['dni'], ':n' => $d['nombre'], ':a' => $d['apellido'],
                                ':c' => $d['correo'] !== '' ? $d['correo'] : null, ':t' => $d['telefono'] !== '' ? $d['telefono'] : null, ':u' => $uid]);
            $id = (int)$this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (Throwable $t) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $t;
        }
    }

    public function porUsuarioId(int $usuarioId): ?array
    {
        $st = $this->db->prepare('SELECT * FROM docentes WHERE usuario_id = :u');
        $st->execute([':u' => $usuarioId]);
        return $st->fetch() ?: null;
    }

    private const SEL_ASIG = 'SELECT a.id, a.docente_id, a.curso_id, a.periodo_id, c.carrera, c.semestre, c.nombre_curso, c.creditos,
                                     p.nombre AS periodo, p.cerrado, p.fecha_inicio, p.fecha_fin,
                                     d.nombre AS doc_nombre, d.apellido AS doc_apellido, d.usuario_id
                              FROM asignaciones a JOIN cursos c ON c.id = a.curso_id
                              JOIN periodos p ON p.id = a.periodo_id JOIN docentes d ON d.id = a.docente_id';

    /** Asignaciones de un periodo; si se indica docente, solo las suyas. */
    public function asignaciones(int $periodoId, ?int $docenteId = null): array
    {
        $sql = self::SEL_ASIG . ' WHERE a.periodo_id = :p' . ($docenteId ? ' AND a.docente_id = :d' : '') . ' ORDER BY c.carrera, c.semestre, c.id';
        $st = $this->db->prepare($sql);
        $st->execute($docenteId ? [':p' => $periodoId, ':d' => $docenteId] : [':p' => $periodoId]);
        return $st->fetchAll();
    }

    public function obtenerAsignacion(int $id): ?array
    {
        $st = $this->db->prepare(self::SEL_ASIG . ' WHERE a.id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function cursoAsignado(int $cursoId, int $periodoId): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM asignaciones WHERE curso_id = :c AND periodo_id = :p');
        $st->execute([':c' => $cursoId, ':p' => $periodoId]);
        return (bool)$st->fetchColumn();
    }

    public function asignar(int $docenteId, int $cursoId, int $periodoId): int
    {
        $st = $this->db->prepare('INSERT INTO asignaciones (docente_id, curso_id, periodo_id) VALUES (:d, :c, :p)');
        $st->execute([':d' => $docenteId, ':c' => $cursoId, ':p' => $periodoId]);
        return (int)$this->db->lastInsertId();
    }

    /** Quita una asignación solo si todavía no tiene evaluaciones ni sesiones. */
    public function quitarAsignacion(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM asignaciones WHERE id = :id
                                  AND NOT EXISTS (SELECT 1 FROM evaluaciones e WHERE e.asignacion_id = :id2)
                                  AND NOT EXISTS (SELECT 1 FROM sesiones s WHERE s.asignacion_id = :id3)');
        $st->execute([':id' => $id, ':id2' => $id, ':id3' => $id]);
        return $st->rowCount() > 0;
    }
}

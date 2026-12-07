<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de sesiones de clase y asistencia por alumno. */
class AsistenciaDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    public function sesion(int $asignacionId, string $fecha): ?array
    {
        $st = $this->db->prepare('SELECT * FROM sesiones WHERE asignacion_id = :a AND fecha = :f');
        $st->execute([':a' => $asignacionId, ':f' => $fecha]);
        return $st->fetch() ?: null;
    }

    public function sesiones(int $asignacionId): array
    {
        $st = $this->db->prepare('SELECT * FROM sesiones WHERE asignacion_id = :a ORDER BY fecha DESC');
        $st->execute([':a' => $asignacionId]);
        return $st->fetchAll();
    }

    /** [matricula_curso_id] => estado, de una sesión. */
    public function estadosDeSesion(int $sesionId): array
    {
        $st = $this->db->prepare('SELECT matricula_curso_id AS mc, estado FROM asistencias WHERE sesion_id = :s');
        $st->execute([':s' => $sesionId]);
        $res = [];
        foreach ($st->fetchAll() as $f) $res[(int)$f['mc']] = $f['estado'];
        return $res;
    }

    /**
     * Registra (o corrige) la asistencia de un día.
     * @param array $estados [matricula_curso_id] => P|F|T|J
     * @param int[] $mcValidos
     */
    public function guardar(int $asignacionId, string $fecha, string $tema, array $estados, array $mcValidos, string $usuario): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO sesiones (asignacion_id, fecha, tema, registrado_por) VALUES (:a, :f, :t, :u)
                                ON DUPLICATE KEY UPDATE tema = VALUES(tema), registrado_por = VALUES(registrado_por)')
                     ->execute([':a' => $asignacionId, ':f' => $fecha, ':t' => $tema !== '' ? $tema : null, ':u' => $usuario]);
            $sid = (int)$this->sesion($asignacionId, $fecha)['id'];
            $ups = $this->db->prepare('INSERT INTO asistencias (sesion_id, matricula_curso_id, estado) VALUES (:s, :m, :e)
                                       ON DUPLICATE KEY UPDATE estado = VALUES(estado)');
            foreach ($mcValidos as $mc) {
                $e = $estados[$mc] ?? 'P';
                if (!isset(ESTADOS_ASISTENCIA[$e])) $e = 'P';
                $ups->execute([':s' => $sid, ':m' => $mc, ':e' => $e]);
            }
            $this->db->commit();
            return $sid;
        } catch (Throwable $t) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $t;
        }
    }

    /** Conteo por alumno: [matricula_curso_id] => [P,F,T,J]. */
    public function conteos(int $asignacionId): array
    {
        $st = $this->db->prepare("SELECT a.matricula_curso_id AS mc, SUM(a.estado = 'P') AS p, SUM(a.estado = 'F') AS f,
                                         SUM(a.estado = 'T') AS t, SUM(a.estado = 'J') AS j
                                  FROM asistencias a JOIN sesiones s ON s.id = a.sesion_id
                                  WHERE s.asignacion_id = :a GROUP BY a.matricula_curso_id");
        $st->execute([':a' => $asignacionId]);
        $res = [];
        foreach ($st->fetchAll() as $f) $res[(int)$f['mc']] = ['P' => (int)$f['p'], 'F' => (int)$f['f'], 'T' => (int)$f['t'], 'J' => (int)$f['j']];
        return $res;
    }
}

<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de matrículas (tabla `estudiantes`): cada fila = una matrícula de un alumno en un periodo. */
class EstudianteDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    /** Lista matrículas; filtros opcionales por prefijo de DNI y por periodo. */
    public function listar(?string $dni = null, ?int $periodoId = null): array
    {
        $w = []; $p = [];
        if ($dni !== null && $dni !== '') { $w[] = 'e.dni LIKE :d'; $p[':d'] = preg_replace('/\D/', '', $dni) . '%'; }
        if ($periodoId) { $w[] = 'e.periodo_id = :p'; $p[':p'] = $periodoId; }
        $sql = 'SELECT e.*, p.nombre AS periodo FROM estudiantes e LEFT JOIN periodos p ON p.id = e.periodo_id'
             . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY e.id DESC';
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM estudiantes WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    /** ¿Ya existe una matrícula del DNI en esa carrera dentro del mismo periodo? */
    public function existeMatricula(string $dni, string $carrera, ?int $periodoId, ?int $excluirId = null): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM estudiantes WHERE dni = :d AND carrera = :c AND (periodo_id <=> :p) AND id <> :x LIMIT 1');
        $st->execute([':d' => $dni, ':c' => $carrera, ':p' => $periodoId ?: null, ':x' => $excluirId ?? 0]);
        return (bool)$st->fetchColumn();
    }

    public function crear(string $nombre, string $apellido, string $dni, string $semestre, string $carrera,
                          array $cursos, int $alumnoId, int $periodoId): int
    {
        $st = $this->db->prepare('INSERT INTO estudiantes (nombre, apellido, dni, semestre, carrera, cursos_matriculados, alumno_id, periodo_id, estado, estado_fecha)
                                  VALUES (:n, :a, :d, :s, :c, :j, :al, :pe, \'MATRICULADO\', CURDATE())');
        $st->execute([':n' => $nombre, ':a' => $apellido, ':d' => $dni, ':s' => $semestre, ':c' => $carrera,
                      ':j' => json_encode($cursos, JSON_UNESCAPED_UNICODE), ':al' => $alumnoId, ':pe' => $periodoId]);
        return (int)$this->db->lastInsertId();
    }

    /** Edita carrera, semestre y cursos (los datos personales se editan en la ficha del alumno). */
    public function actualizar(int $id, string $semestre, string $carrera, array $cursos): void
    {
        $st = $this->db->prepare('UPDATE estudiantes SET semestre = :s, carrera = :c, cursos_matriculados = :j WHERE id = :id');
        $st->execute([':s' => $semestre, ':c' => $carrera, ':j' => json_encode($cursos, JSON_UNESCAPED_UNICODE), ':id' => $id]);
    }

    public function cambiarEstado(int $id, string $estado, string $fecha, string $motivo): void
    {
        $st = $this->db->prepare('UPDATE estudiantes SET estado = :e, estado_fecha = :f, estado_motivo = :m WHERE id = :id');
        $st->execute([':e' => $estado, ':f' => $fecha, ':m' => $motivo !== '' ? $motivo : null, ':id' => $id]);
    }

    public function eliminar(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM estudiantes WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }

    /** Contadores de matriculados por carrera (incluye carreras con 0). */
    public function contarPorCarrera(array $carreras, ?int $periodoId = null): array
    {
        $res = array_fill_keys($carreras, 0);
        foreach ($this->contar('carrera', $periodoId) as $f) $res[$f['k']] = (int)$f['total'];
        return $res;
    }

    public function contarPorSemestre(?int $periodoId = null): array
    {
        $res = array_fill_keys(SEMESTRES, 0);
        foreach ($this->contar('semestre', $periodoId) as $f) $res[$f['k']] = (int)$f['total'];
        return $res;
    }

    private function contar(string $columna, ?int $periodoId): array
    {
        $sql = "SELECT $columna AS k, COUNT(*) AS total FROM estudiantes WHERE estado = 'MATRICULADO'"
             . ($periodoId ? ' AND periodo_id = :p' : '') . " GROUP BY $columna";
        $st = $this->db->prepare($sql);
        $st->execute($periodoId ? [':p' => $periodoId] : []);
        return $st->fetchAll();
    }
}

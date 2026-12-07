<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/**
 * Cursos de cada matrícula en forma relacional (tabla `matricula_cursos`).
 * La matrícula sigue guardando su JSON; esta tabla se mantiene sincronizada y es la que usan
 * notas, asistencia y kardex.
 */
class MatriculaCursoDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    /** IDs de curso de una matrícula (fila de `estudiantes`), con respaldo para el formato antiguo sin IDs. */
    public function idsDeMatricula(array $m): array
    {
        $j = json_decode((string)($m['cursos_matriculados'] ?? ''), true);
        $lista = is_array($j) ? ($j['cursos'] ?? $j) : [];
        $ids = []; $nombres = [];
        foreach ($lista as $c) {
            if (is_array($c) && !empty($c['id'])) $ids[] = (int)$c['id'];
            elseif (is_array($c) && !empty($c['nombre'])) $nombres[] = (string)$c['nombre'];
            elseif (is_string($c)) $nombres[] = $c;
        }
        if ($nombres) {
            $in = implode(',', array_fill(0, count($nombres), '?'));
            $st = $this->db->prepare("SELECT id FROM cursos WHERE carrera = ? AND semestre = ? AND nombre_curso IN ($in)");
            $st->execute([$m['carrera'], $m['semestre'], ...$nombres]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) $ids[] = (int)$id;
        }
        return array_values(array_unique($ids));
    }

    /** Deja `matricula_cursos` igual a la lista de cursos. No borra cursos que ya tengan notas o asistencia. */
    public function sincronizar(int $matriculaId, array $cursoIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $cursoIds))));
        $mid = (int)$matriculaId;
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $this->db->prepare("INSERT IGNORE INTO matricula_cursos (matricula_id, curso_id) SELECT $mid, c.id FROM cursos c WHERE c.id IN ($in)")
                     ->execute($ids);
            $cond = " AND mc.curso_id NOT IN ($in)";
            $par = $ids;
        } else {
            $cond = '';
            $par = [];
        }
        $this->db->prepare("DELETE mc FROM matricula_cursos mc WHERE mc.matricula_id = $mid $cond
                            AND NOT EXISTS (SELECT 1 FROM notas n WHERE n.matricula_curso_id = mc.id)
                            AND NOT EXISTS (SELECT 1 FROM asistencias a WHERE a.matricula_curso_id = mc.id)")
                 ->execute($par);
    }

    /** Copia desde el JSON las matrículas que todavía no tienen filas (matrículas anteriores a la v4). */
    public function sincronizarFaltantes(?int $periodoId = null, ?int $alumnoId = null): void
    {
        $w = ['NOT EXISTS (SELECT 1 FROM matricula_cursos mc WHERE mc.matricula_id = e.id)'];
        $p = [];
        if ($periodoId) { $w[] = 'e.periodo_id = :p'; $p[':p'] = $periodoId; }
        if ($alumnoId) { $w[] = 'e.alumno_id = :a'; $p[':a'] = $alumnoId; }
        $st = $this->db->prepare('SELECT e.id, e.carrera, e.semestre, e.cursos_matriculados FROM estudiantes e WHERE ' . implode(' AND ', $w));
        $st->execute($p);
        foreach ($st->fetchAll() as $m) {
            $ids = $this->idsDeMatricula($m);
            if ($ids) $this->sincronizar((int)$m['id'], $ids);
        }
    }

    /** Alumnos matriculados en un curso durante un periodo (para notas y asistencia). */
    public function alumnosDeCurso(int $cursoId, int $periodoId): array
    {
        $st = $this->db->prepare("SELECT mc.id AS mc_id, e.id AS matricula_id, e.dni, e.nombre, e.apellido,
                                         mc.nota_final, mc.asistencia_pct, mc.estado_curso
                                  FROM matricula_cursos mc JOIN estudiantes e ON e.id = mc.matricula_id
                                  WHERE mc.curso_id = :c AND e.periodo_id = :p AND e.estado = 'MATRICULADO'
                                  ORDER BY e.apellido, e.nombre");
        $st->execute([':c' => $cursoId, ':p' => $periodoId]);
        return $st->fetchAll();
    }

    /** ¿La matrícula ya tiene notas o asistencia registradas? (impide eliminarla) */
    public function tieneRegistros(int $matriculaId): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM matricula_cursos mc
                                  WHERE mc.matricula_id = :m AND (EXISTS (SELECT 1 FROM notas n WHERE n.matricula_curso_id = mc.id)
                                                              OR EXISTS (SELECT 1 FROM asistencias a WHERE a.matricula_curso_id = mc.id)) LIMIT 1');
        $st->execute([':m' => $matriculaId]);
        return (bool)$st->fetchColumn();
    }
}

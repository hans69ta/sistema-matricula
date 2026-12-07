<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de evaluaciones y notas por unidad didáctica; calcula nota final, asistencia y estado del curso. */
class NotaDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    public function evaluaciones(int $asignacionId): array
    {
        $st = $this->db->prepare('SELECT * FROM evaluaciones WHERE asignacion_id = :a ORDER BY orden, id');
        $st->execute([':a' => $asignacionId]);
        return $st->fetchAll();
    }

    public function obtenerEvaluacion(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM evaluaciones WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function sumaPesos(int $asignacionId): float
    {
        $st = $this->db->prepare('SELECT COALESCE(SUM(peso), 0) FROM evaluaciones WHERE asignacion_id = :a');
        $st->execute([':a' => $asignacionId]);
        return (float)$st->fetchColumn();
    }

    public function crearEvaluacion(int $asignacionId, string $nombre, float $peso): int
    {
        $st = $this->db->prepare('INSERT INTO evaluaciones (asignacion_id, nombre, peso, orden)
                                  VALUES (:a, :n, :p, (SELECT COALESCE(MAX(x.orden), 0) + 1 FROM evaluaciones x WHERE x.asignacion_id = :a2))');
        $st->execute([':a' => $asignacionId, ':n' => $nombre, ':p' => $peso, ':a2' => $asignacionId]);
        return (int)$this->db->lastInsertId();
    }

    public function eliminarEvaluacion(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM evaluaciones WHERE id = :id');
        $st->execute([':id' => $id]);
    }

    /** Notas de una asignación: [matricula_curso_id][evaluacion_id] => valor. */
    public function notasDeAsignacion(int $asignacionId): array
    {
        $st = $this->db->prepare('SELECT n.matricula_curso_id AS mc, n.evaluacion_id AS ev, n.valor
                                  FROM notas n JOIN evaluaciones ev ON ev.id = n.evaluacion_id WHERE ev.asignacion_id = :a');
        $st->execute([':a' => $asignacionId]);
        $res = [];
        foreach ($st->fetchAll() as $f) $res[(int)$f['mc']][(int)$f['ev']] = $f['valor'];
        return $res;
    }

    /**
     * Guarda las notas enviadas desde la grilla. Valida rango y pertenencia; vacío = borra la nota.
     * @param array $entrada   [mc_id][evaluacion_id] => texto
     * @param int[] $mcValidos IDs de matricula_cursos que pertenecen a la asignación
     * @throws InvalidArgumentException si alguna nota no es válida (no se guarda nada)
     */
    public function guardarNotas(int $asignacionId, array $entrada, array $mcValidos, string $usuario): int
    {
        $evals = array_map('intval', array_column($this->evaluaciones($asignacionId), 'id'));
        $ups = $this->db->prepare('INSERT INTO notas (evaluacion_id, matricula_curso_id, valor, registrado_por) VALUES (:e, :m, :v, :u)
                                   ON DUPLICATE KEY UPDATE valor = VALUES(valor), registrado_por = VALUES(registrado_por)');
        $del = $this->db->prepare('DELETE FROM notas WHERE evaluacion_id = :e AND matricula_curso_id = :m');
        $n = 0;
        $this->db->beginTransaction();
        try {
            foreach ($entrada as $mc => $porEval) {
                $mc = (int)$mc;
                if (!in_array($mc, $mcValidos, true) || !is_array($porEval)) continue;
                foreach ($porEval as $ev => $v) {
                    $ev = (int)$ev;
                    if (!in_array($ev, $evals, true)) continue;
                    $v = str_replace(',', '.', trim((string)$v));
                    if ($v === '') { $del->execute([':e' => $ev, ':m' => $mc]); continue; }
                    if (!is_numeric($v) || (float)$v < 0 || (float)$v > NOTA_MAX) {
                        throw new InvalidArgumentException('Las notas deben estar entre 0 y ' . NOTA_MAX . '.');
                    }
                    $ups->execute([':e' => $ev, ':m' => $mc, ':v' => round((float)$v, 2), ':u' => $usuario]);
                    $n++;
                }
            }
            $this->db->commit();
        } catch (Throwable $t) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $t;
        }
        return $n;
    }

    /** Recalcula nota final, % de asistencia y estado de un curso matriculado. */
    public function recalcular(int $mcId): void
    {
        $st = $this->db->prepare('SELECT mc.id, mc.curso_id, e.periodo_id FROM matricula_cursos mc
                                  JOIN estudiantes e ON e.id = mc.matricula_id WHERE mc.id = :id');
        $st->execute([':id' => $mcId]);
        $mc = $st->fetch();
        if (!$mc) return;

        $final = null;
        $as = $this->db->prepare('SELECT id FROM asignaciones WHERE curso_id = :c AND periodo_id = :p');
        $as->execute([':c' => $mc['curso_id'], ':p' => $mc['periodo_id']]);
        $asigId = (int)$as->fetchColumn();
        if ($asigId) {
            $evs = $this->evaluaciones($asigId);
            $nq = $this->db->prepare('SELECT evaluacion_id, valor FROM notas WHERE matricula_curso_id = :m');
            $nq->execute([':m' => $mcId]);
            $notas = [];
            foreach ($nq->fetchAll() as $f) $notas[(int)$f['evaluacion_id']] = (float)$f['valor'];
            $peso = 0.0; $suma = 0.0; $completo = count($evs) > 0;
            foreach ($evs as $ev) {
                $peso += (float)$ev['peso'];
                if (isset($notas[(int)$ev['id']])) $suma += $notas[(int)$ev['id']] * (float)$ev['peso'] / 100;
                else $completo = false;
            }
            if ($completo && abs($peso - 100) < 0.01) $final = REDONDEAR_NOTA_FINAL ? (float)round($suma) : round($suma, 2);
        }

        $aq = $this->db->prepare("SELECT COALESCE(SUM(estado IN ('P','T')), 0) AS pres, COALESCE(SUM(estado IN ('P','T','F')), 0) AS tot
                                  FROM asistencias WHERE matricula_curso_id = :m");
        $aq->execute([':m' => $mcId]);
        $a = $aq->fetch();
        $pct = ((int)$a['tot']) > 0 ? round(((int)$a['pres']) * 100 / (int)$a['tot'], 2) : null;

        if ($final === null) $estado = 'CURSANDO';
        elseif ($pct !== null && $pct < ASISTENCIA_MINIMA) $estado = 'INHABILITADO';
        elseif ($final >= NOTA_MINIMA) $estado = 'APROBADO';
        else $estado = 'DESAPROBADO';

        $up = $this->db->prepare('UPDATE matricula_cursos SET nota_final = :n, asistencia_pct = :a, estado_curso = :e WHERE id = :id');
        $up->execute([':n' => $final, ':a' => $pct, ':e' => $estado, ':id' => $mcId]);
    }

    public function recalcularAsignacion(int $asignacionId): void
    {
        $st = $this->db->prepare('SELECT mc.id FROM matricula_cursos mc
                                  JOIN estudiantes e ON e.id = mc.matricula_id
                                  JOIN asignaciones a ON a.curso_id = mc.curso_id AND a.periodo_id = e.periodo_id
                                  WHERE a.id = :a');
        $st->execute([':a' => $asignacionId]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) $this->recalcular((int)$id);
    }

    public function recalcularPeriodo(int $periodoId): void
    {
        $st = $this->db->prepare('SELECT mc.id FROM matricula_cursos mc
                                  JOIN estudiantes e ON e.id = mc.matricula_id
                                  JOIN asignaciones a ON a.curso_id = mc.curso_id AND a.periodo_id = e.periodo_id
                                  WHERE a.periodo_id = :p');
        $st->execute([':p' => $periodoId]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) $this->recalcular((int)$id);
    }

    /**
     * Notas del alumno para el portal: matrículas → cursos → evaluaciones calificadas.
     * @return array<int,array> una entrada por matrícula (más reciente primero)
     */
    public function detalleAlumno(int $alumnoId): array
    {
        $st = $this->db->prepare('SELECT mc.id AS mc_id, e.id AS matricula_id, e.carrera, e.semestre, e.estado, p.nombre AS periodo,
                                         c.nombre_curso, c.creditos, mc.nota_final, mc.asistencia_pct, mc.estado_curso
                                  FROM matricula_cursos mc
                                  JOIN estudiantes e ON e.id = mc.matricula_id
                                  LEFT JOIN periodos p ON p.id = e.periodo_id
                                  JOIN cursos c ON c.id = mc.curso_id
                                  WHERE e.alumno_id = :a ORDER BY p.fecha_inicio DESC, e.id DESC, c.id');
        $st->execute([':a' => $alumnoId]);
        $evs = $this->db->prepare('SELECT n.matricula_curso_id AS mc_id, ev.nombre, ev.peso, n.valor
                                   FROM notas n JOIN evaluaciones ev ON ev.id = n.evaluacion_id
                                   JOIN matricula_cursos mc ON mc.id = n.matricula_curso_id
                                   JOIN estudiantes e ON e.id = mc.matricula_id
                                   WHERE e.alumno_id = :a ORDER BY ev.orden, ev.id');
        $evs->execute([':a' => $alumnoId]);
        $porMc = [];
        foreach ($evs->fetchAll() as $f) $porMc[(int)$f['mc_id']][] = $f;

        $res = [];
        foreach ($st->fetchAll() as $f) {
            $mid = (int)$f['matricula_id'];
            if (!isset($res[$mid])) {
                $res[$mid] = ['matricula_id' => $mid, 'periodo' => $f['periodo'], 'carrera' => $f['carrera'],
                              'semestre' => $f['semestre'], 'estado' => $f['estado'], 'cursos' => []];
            }
            $f['evals'] = $porMc[(int)$f['mc_id']] ?? [];
            $res[$mid]['cursos'][] = $f;
        }
        return array_values($res);
    }
}

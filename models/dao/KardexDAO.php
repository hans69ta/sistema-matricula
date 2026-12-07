<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/MatriculaCursoDAO.php';

/** Kardex: trayectoria académica completa del alumno (se calcula desde matrículas, cursos y notas). */
class KardexDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    /** Búsqueda de alumnos por prefijo de DNI o por nombre/apellido (máx. 25). */
    public function buscar(string $q): array
    {
        $q = trim($q);
        if ($q === '') return [];
        if (ctype_digit($q)) {
            $st = $this->db->prepare('SELECT id, dni, nombre, apellido FROM alumnos WHERE dni LIKE :q ORDER BY apellido, nombre LIMIT 25');
            $st->execute([':q' => $q . '%']);
        } else {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $st = $this->db->prepare('SELECT id, dni, nombre, apellido FROM alumnos
                                      WHERE CONCAT(apellido, \' \', nombre) LIKE :q OR CONCAT(nombre, \' \', apellido) LIKE :q2
                                      ORDER BY apellido, nombre LIMIT 25');
            $st->execute([':q' => $like, ':q2' => $like]);
        }
        return $st->fetchAll();
    }

    /**
     * @return array{matriculas:array,promedio:?float,creditos_cursados:int,creditos_aprobados:int}
     * Cada matrícula: datos + periodo + cursos[] (nota_final, asistencia_pct, estado_curso).
     */
    public function kardex(int $alumnoId): array
    {
        (new MatriculaCursoDAO())->sincronizarFaltantes(null, $alumnoId);
        $st = $this->db->prepare('SELECT e.id AS matricula_id, e.carrera, e.semestre, e.estado, e.estado_fecha, e.estado_motivo,
                                         p.nombre AS periodo, p.fecha_inicio, p.fecha_fin, p.cerrado,
                                         c.id AS curso_id, c.nombre_curso, c.creditos, mc.nota_final, mc.asistencia_pct, mc.estado_curso
                                  FROM estudiantes e
                                  LEFT JOIN periodos p ON p.id = e.periodo_id
                                  LEFT JOIN matricula_cursos mc ON mc.matricula_id = e.id
                                  LEFT JOIN cursos c ON c.id = mc.curso_id
                                  WHERE e.alumno_id = :a ORDER BY p.fecha_inicio, e.id, c.id');
        $st->execute([':a' => $alumnoId]);
        $mats = [];
        $pond = 0.0; $credNota = 0; $credCursados = 0; $credAprob = 0;
        foreach ($st->fetchAll() as $f) {
            $mid = (int)$f['matricula_id'];
            if (!isset($mats[$mid])) {
                $mats[$mid] = ['matricula_id' => $mid, 'carrera' => $f['carrera'], 'semestre' => $f['semestre'], 'estado' => $f['estado'],
                               'estado_fecha' => $f['estado_fecha'], 'estado_motivo' => $f['estado_motivo'], 'periodo' => $f['periodo'],
                               'fecha_inicio' => $f['fecha_inicio'], 'fecha_fin' => $f['fecha_fin'], 'cerrado' => $f['cerrado'], 'cursos' => []];
            }
            if ($f['curso_id'] === null) continue;
            $mats[$mid]['cursos'][] = ['curso_id' => (int)$f['curso_id'], 'nombre' => $f['nombre_curso'], 'creditos' => (int)$f['creditos'],
                                       'nota_final' => $f['nota_final'], 'asistencia_pct' => $f['asistencia_pct'], 'estado_curso' => $f['estado_curso']];
            $credCursados += (int)$f['creditos'];
            if ($f['nota_final'] !== null) { $pond += (float)$f['nota_final'] * (int)$f['creditos']; $credNota += (int)$f['creditos']; }
            if ($f['estado_curso'] === 'APROBADO') $credAprob += (int)$f['creditos'];
        }
        return ['matriculas' => array_values($mats), 'promedio' => $credNota > 0 ? $pond / $credNota : null,
                'creditos_cursados' => $credCursados, 'creditos_aprobados' => $credAprob];
    }

    /** [curso_id => nota_final] de las unidades APROBADAS del alumno en una carrera (mejor nota si se repitió). */
    public function aprobadasPorCarrera(int $alumnoId, string $carrera): array
    {
        (new MatriculaCursoDAO())->sincronizarFaltantes(null, $alumnoId);
        $st = $this->db->prepare("SELECT mc.curso_id, MAX(mc.nota_final) AS nota
                                  FROM matricula_cursos mc JOIN estudiantes e ON e.id = mc.matricula_id
                                  WHERE e.alumno_id = :a AND e.carrera = :c AND mc.estado_curso = 'APROBADO' GROUP BY mc.curso_id");
        $st->execute([':a' => $alumnoId, ':c' => $carrera]);
        $res = [];
        foreach ($st->fetchAll() as $f) $res[(int)$f['curso_id']] = (float)$f['nota'];
        return $res;
    }
}

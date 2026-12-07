<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de cursos: catálogo de unidades didácticas por carrera y semestre. */
class CursoDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    /** Carreras base + las que existan en el catálogo. */
    public function carreras(): array
    {
        $res = CARRERAS_BASE;
        $filas = $this->db->query('SELECT DISTINCT carrera FROM cursos ORDER BY carrera')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($filas as $c) {
            if (!in_array($c, $res, true)) $res[] = $c;
        }
        return $res;
    }

    public function listar(string $carrera, string $semestre): array
    {
        $st = $this->db->prepare('SELECT id, nombre_curso AS nombre, creditos FROM cursos
                                  WHERE carrera = :c AND semestre = :s ORDER BY id');
        $st->execute([':c' => $carrera, ':s' => $semestre]);
        return $st->fetchAll();
    }

    /** Cursos por ID, restringidos a la carrera/semestre (no confía en el cliente). */
    public function porIds(array $ids, string $carrera, string $semestre): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) return [];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->db->prepare("SELECT id, nombre_curso AS nombre, creditos FROM cursos
                                  WHERE carrera = ? AND semestre = ? AND id IN ($in) ORDER BY id");
        $st->execute([$carrera, $semestre, ...$ids]);
        return $st->fetchAll();
    }

    /** Listado para el Panel de Control, con filtros opcionales. */
    public function buscar(?string $carrera = null, ?string $semestre = null): array
    {
        $w = []; $p = [];
        if ($carrera) { $w[] = 'carrera = :c'; $p[':c'] = $carrera; }
        if ($semestre) { $w[] = 'semestre = :s'; $p[':s'] = $semestre; }
        $sql = 'SELECT id, carrera, semestre, nombre_curso, creditos FROM cursos'
             . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY carrera, semestre, id';
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function existe(string $carrera, string $semestre, string $nombre): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM cursos WHERE carrera = :c AND semestre = :s AND nombre_curso = :n LIMIT 1');
        $st->execute([':c' => $carrera, ':s' => $semestre, ':n' => $nombre]);
        return (bool)$st->fetchColumn();
    }

    public function crear(string $carrera, string $semestre, string $nombre, int $creditos): int
    {
        $st = $this->db->prepare('INSERT INTO cursos (carrera, semestre, nombre_curso, creditos) VALUES (:c, :s, :n, :cr)');
        $st->execute([':c' => $carrera, ':s' => $semestre, ':n' => $nombre, ':cr' => $creditos]);
        return (int)$this->db->lastInsertId();
    }

    public function eliminar(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM cursos WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }
}

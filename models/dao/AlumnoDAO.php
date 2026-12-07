<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de la ficha única del alumno (una persona, varias matrículas). */
class AlumnoDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    private const CAMPOS = ['dni', 'nombre', 'apellido', 'fecha_nacimiento', 'sexo', 'telefono', 'correo',
                            'direccion', 'apoderado_nombre', 'apoderado_telefono'];

    public function listar(): array
    {
        return $this->db->query('SELECT a.*, (SELECT COUNT(*) FROM estudiantes e WHERE e.alumno_id = a.id) AS matriculas,
                                        (SELECT COUNT(*) FROM alumno_acceso x WHERE x.alumno_id = a.id) AS tiene_acceso
                                 FROM alumnos a ORDER BY a.apellido, a.nombre')->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM alumnos WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function porDni(string $dni): ?array
    {
        $st = $this->db->prepare('SELECT * FROM alumnos WHERE dni = :d LIMIT 1');
        $st->execute([':d' => $dni]);
        return $st->fetch() ?: null;
    }

    public function existeDni(string $dni, ?int $excluirId = null): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM alumnos WHERE dni = :d AND id <> :x LIMIT 1');
        $st->execute([':d' => $dni, ':x' => $excluirId ?? 0]);
        return (bool)$st->fetchColumn();
    }

    /** Alta mínima desde una matrícula (DNI + nombres). */
    public function crearBasico(string $dni, string $nombre, string $apellido): int
    {
        return $this->crear(['dni' => $dni, 'nombre' => $nombre, 'apellido' => $apellido]);
    }

    public function crear(array $d): int
    {
        $cols = self::CAMPOS;
        $st = $this->db->prepare('INSERT INTO alumnos (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')');
        $st->execute($this->parametros($d));
        return (int)$this->db->lastInsertId();
    }

    /** Actualiza la ficha y mantiene sincronizadas las copias en las matrículas. */
    public function actualizar(int $id, array $d): void
    {
        $sets = implode(', ', array_map(fn($c) => "$c = :$c", self::CAMPOS));
        $st = $this->db->prepare("UPDATE alumnos SET $sets WHERE id = :id");
        $st->execute($this->parametros($d) + [':id' => $id]);
        $sync = $this->db->prepare('UPDATE estudiantes SET nombre = :n, apellido = :a, dni = :d WHERE alumno_id = :id');
        $sync->execute([':n' => $d['nombre'], ':a' => $d['apellido'], ':d' => $d['dni'], ':id' => $id]);
    }

    private function parametros(array $d): array
    {
        $p = [];
        foreach (self::CAMPOS as $c) {
            $v = isset($d[$c]) ? trim((string)$d[$c]) : '';
            $p[':' . $c] = $v === '' ? null : $v;
        }
        return $p;
    }
}

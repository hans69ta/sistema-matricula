<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de periodos académicos (ej. 2026-I). Solo uno puede estar activo. */
class PeriodoDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    public function listar(): array
    {
        return $this->db->query('SELECT p.*, (SELECT COUNT(*) FROM estudiantes e WHERE e.periodo_id = p.id) AS matriculas
                                 FROM periodos p ORDER BY p.fecha_inicio DESC, p.id DESC')->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM periodos WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    /** Periodo activo y no cerrado (o null). */
    public function activo(): ?array
    {
        return $this->db->query('SELECT * FROM periodos WHERE activo = 1 AND cerrado = 0 ORDER BY id DESC LIMIT 1')->fetch() ?: null;
    }

    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM periodos WHERE nombre = :n AND id <> :x LIMIT 1');
        $st->execute([':n' => $nombre, ':x' => $excluirId ?? 0]);
        return (bool)$st->fetchColumn();
    }

    public function crear(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO periodos (nombre, fecha_inicio, fecha_cierre_matricula, fecha_fin, turno, tipo_evaluacion)
                                  VALUES (:n, :i, :c, :f, :t, :e)');
        $st->execute([':n' => $d['nombre'], ':i' => $d['fecha_inicio'], ':c' => $d['fecha_cierre_matricula'],
                      ':f' => $d['fecha_fin'], ':t' => $d['turno'], ':e' => $d['tipo_evaluacion']]);
        return (int)$this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $st = $this->db->prepare('UPDATE periodos SET nombre = :n, fecha_inicio = :i, fecha_cierre_matricula = :c,
                                  fecha_fin = :f, turno = :t, tipo_evaluacion = :e WHERE id = :id');
        $st->execute([':n' => $d['nombre'], ':i' => $d['fecha_inicio'], ':c' => $d['fecha_cierre_matricula'],
                      ':f' => $d['fecha_fin'], ':t' => $d['turno'], ':e' => $d['tipo_evaluacion'], ':id' => $id]);
    }

    /** Activa un periodo y desactiva los demás (una sola transacción). */
    public function activar(int $id): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->exec('UPDATE periodos SET activo = 0');
            $st = $this->db->prepare('UPDATE periodos SET activo = 1 WHERE id = :id AND cerrado = 0');
            $st->execute([':id' => $id]);
            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cerrar(int $id): void
    {
        $st = $this->db->prepare('UPDATE periodos SET cerrado = 1, activo = 0 WHERE id = :id');
        $st->execute([':id' => $id]);
    }
}

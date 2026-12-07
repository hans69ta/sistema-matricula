<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de pagos: tabla `pagos` (cada pago pertenece a una matrícula/estudiante). Los pagos no se borran: se anulan. */
class PagoDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    private const SELECT = 'SELECT p.*, e.nombre, e.apellido, e.dni, e.carrera, e.semestre
                            FROM pagos p JOIN estudiantes e ON e.id = p.estudiante_id';

    public function listar(?string $dni = null, ?int $estudianteId = null, ?int $limite = null): array
    {
        $w = ['p.anulado = 0']; $p = [];
        if ($dni) { $w[] = 'e.dni LIKE :d'; $p[':d'] = preg_replace('/\D/', '', $dni) . '%'; }
        if ($estudianteId) { $w[] = 'p.estudiante_id = :e'; $p[':e'] = $estudianteId; }
        $sql = self::SELECT . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY p.fecha_pago DESC, p.id DESC';
        if ($limite) $sql .= ' LIMIT ' . (int)$limite;
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE p.id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function crear(int $estudianteId, string $concepto, float $monto, string $metodo, string $fecha, string $obs, string $registradoPor): int
    {
        $st = $this->db->prepare('INSERT INTO pagos (estudiante_id, concepto, monto, metodo, fecha_pago, observacion, registrado_por)
                                  VALUES (:e, :c, :m, :me, :f, :o, :r)');
        $st->execute([':e' => $estudianteId, ':c' => $concepto, ':m' => $monto, ':me' => $metodo,
                      ':f' => $fecha, ':o' => $obs, ':r' => $registradoPor]);
        return (int)$this->db->lastInsertId();
    }

    /** Anulación lógica: el pago queda registrado (auditoría) pero deja de contar en totales y morosidad. */
    public function anular(int $id, string $motivo, string $usuario): bool
    {
        $st = $this->db->prepare('UPDATE pagos SET anulado = 1, anulado_motivo = :m, anulado_por = :u, anulado_en = NOW() WHERE id = :id AND anulado = 0');
        $st->execute([':m' => $motivo, ':u' => $usuario, ':id' => $id]);
        return $st->rowCount() > 0;
    }

    /** Pagos anulados (auditoría), los más recientes primero. */
    public function anulados(int $limite = 50): array
    {
        return $this->db->query(self::SELECT . ' WHERE p.anulado = 1 ORDER BY p.anulado_en DESC, p.id DESC LIMIT ' . (int)$limite)->fetchAll();
    }

    public function contarPorEstudiante(int $estudianteId): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM pagos WHERE estudiante_id = :e');
        $st->execute([':e' => $estudianteId]);
        return (int)$st->fetchColumn();
    }

    public function totalEstudiante(int $estudianteId): float
    {
        $st = $this->db->prepare('SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE estudiante_id = :e AND anulado = 0');
        $st->execute([':e' => $estudianteId]);
        return (float)$st->fetchColumn();
    }

    /** KPIs: ingresos de hoy, del mes y total acumulado. */
    public function resumen(): array
    {
        return $this->db->query("SELECT
            COALESCE(SUM(CASE WHEN fecha_pago = CURDATE() THEN monto END), 0) AS hoy,
            COALESCE(SUM(CASE WHEN YEAR(fecha_pago) = YEAR(CURDATE()) AND MONTH(fecha_pago) = MONTH(CURDATE()) THEN monto END), 0) AS mes,
            COALESCE(SUM(monto), 0) AS total, COUNT(*) AS n FROM pagos WHERE anulado = 0")->fetch();
    }

    /** Ingresos de los últimos $meses meses (incluye meses en 0). Clave: 'YYYY-MM'. */
    public function ingresosPorMes(int $meses = 6): array
    {
        $res = [];
        for ($i = $meses - 1; $i >= 0; $i--) {
            $res[date('Y-m', strtotime("first day of -$i month"))] = 0.0;
        }
        $desde = array_key_first($res) . '-01';
        $st = $this->db->prepare("SELECT DATE_FORMAT(fecha_pago, '%Y-%m') AS ym, SUM(monto) AS total
                                  FROM pagos WHERE anulado = 0 AND fecha_pago >= :d GROUP BY ym");
        $st->execute([':d' => $desde]);
        foreach ($st as $f) {
            if (isset($res[$f['ym']])) $res[$f['ym']] = (float)$f['total'];
        }
        return $res;
    }
}

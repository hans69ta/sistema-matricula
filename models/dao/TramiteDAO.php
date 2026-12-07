<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de trámites: cada documento emitido guarda una copia fija (snapshot JSON) de sus datos. */
class TramiteDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    private const SELECT = 'SELECT t.*, a.dni, a.nombre, a.apellido, a.sexo FROM tramites t JOIN alumnos a ON a.id = t.alumno_id';

    /** Inserta el trámite con correlativo anual y código de verificación único. Devuelve el ID. */
    public function crear(string $tipo, int $alumnoId, ?int $matriculaId, array $datos, ?int $pagoId, string $usuario): int
    {
        $anio = (int)date('Y');
        $propia = !$this->db->inTransaction();   // si el llamador ya abrió una transacción, se une a ella
        if ($propia) $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT COALESCE(MAX(numero), 0) + 1 FROM tramites WHERE anio = :a FOR UPDATE');
            $st->execute([':a' => $anio]);
            $numero = (int)$st->fetchColumn();
            $ins = $this->db->prepare('INSERT INTO tramites (anio, numero, tipo, alumno_id, matricula_id, codigo, datos, pago_id, emitido_por)
                                       VALUES (:an, :nu, :ti, :al, :ma, :co, :da, :pa, :us)');
            $ins->execute([':an' => $anio, ':nu' => $numero, ':ti' => $tipo, ':al' => $alumnoId, ':ma' => $matriculaId,
                           ':co' => strtoupper(bin2hex(random_bytes(6))),
                           ':da' => json_encode($datos, JSON_UNESCAPED_UNICODE), ':pa' => $pagoId, ':us' => $usuario]);
            $id = (int)$this->db->lastInsertId();
            if ($propia) $this->db->commit();
            return $id;
        } catch (Throwable $t) {
            if ($propia && $this->db->inTransaction()) $this->db->rollBack();
            throw $t;
        }
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE t.id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function porCodigo(string $codigo): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE t.codigo = :c');
        $st->execute([':c' => strtoupper($codigo)]);
        return $st->fetch() ?: null;
    }

    public function listar(?string $dni = null, ?int $alumnoId = null, bool $incluirAnulados = true, int $limite = 200): array
    {
        $w = []; $p = [];
        if ($dni) { $w[] = 'a.dni LIKE :d'; $p[':d'] = preg_replace('/\D/', '', $dni) . '%'; }
        if ($alumnoId) { $w[] = 't.alumno_id = :al'; $p[':al'] = $alumnoId; }
        if (!$incluirAnulados) $w[] = 't.anulado = 0';
        $sql = self::SELECT . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY t.id DESC LIMIT ' . (int)$limite;
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function anular(int $id, string $motivo, string $usuario): bool
    {
        $st = $this->db->prepare('UPDATE tramites SET anulado = 1, anulado_motivo = :m, anulado_por = :u, anulado_en = NOW() WHERE id = :id AND anulado = 0');
        $st->execute([':m' => $motivo, ':u' => $usuario, ':id' => $id]);
        return $st->rowCount() > 0;
    }
}

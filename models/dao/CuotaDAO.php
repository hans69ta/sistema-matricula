<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/**
 * Tarifas, cronograma de cuotas (matrícula + pensiones) y estado financiero / morosidad.
 *
 * Regla de conciliación: los pagos NO nacen ligados a una cuota. Para cada matrícula y concepto
 * ('Matrícula' / 'Pensión mensual') el total pagado (sin anulados) se aplica en orden cronológico
 * a las cuotas (la más antigua primero). Una cuota con saldo y fecha de vencimiento anterior a hoy está VENCIDA.
 */
class CuotaDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    // ------------------------------------------------------------------ Tarifas
    /** @return array<string,array> tarifas indexadas por carrera */
    public function tarifas(): array
    {
        $res = [];
        foreach ($this->db->query('SELECT * FROM tarifas ORDER BY carrera')->fetchAll() as $t) $res[$t['carrera']] = $t;
        return $res;
    }

    public function tarifa(string $carrera): ?array
    {
        $st = $this->db->prepare('SELECT * FROM tarifas WHERE carrera = :c');
        $st->execute([':c' => $carrera]);
        return $st->fetch() ?: null;
    }

    public function guardarTarifa(string $carrera, float $matricula, float $pension, int $nroCuotas, int $dia): void
    {
        $st = $this->db->prepare('INSERT INTO tarifas (carrera, monto_matricula, monto_pension, nro_cuotas, dia_vencimiento)
                                  VALUES (:c, :m, :p, :n, :d)
                                  ON DUPLICATE KEY UPDATE monto_matricula = VALUES(monto_matricula), monto_pension = VALUES(monto_pension),
                                                          nro_cuotas = VALUES(nro_cuotas), dia_vencimiento = VALUES(dia_vencimiento)');
        $st->execute([':c' => $carrera, ':m' => $matricula, ':p' => $pension, ':n' => $nroCuotas, ':d' => $dia]);
    }

    // ------------------------------------------------------------------ Generación del cronograma
    public function tieneCuotas(int $matriculaId): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM cuotas WHERE matricula_id = :m LIMIT 1');
        $st->execute([':m' => $matriculaId]);
        return (bool)$st->fetchColumn();
    }

    /**
     * Crea el cronograma de una matrícula según la tarifa de su carrera.
     * Sin $retroactivo se omiten las cuotas cuyo vencimiento ya pasó (matrícula tardía: no nace deuda vieja).
     * Con $retroactivo se crean todas y los pagos ya registrados se aplican solos (útil para matrículas anteriores).
     * @return int cuotas creadas (0 si ya tenía cronograma, o no hay tarifa/periodo)
     */
    public function generarParaMatricula(int $matriculaId, bool $retroactivo = false): int
    {
        if ($this->tieneCuotas($matriculaId)) return 0;
        $st = $this->db->prepare('SELECT id, carrera, periodo_id FROM estudiantes WHERE id = :id');
        $st->execute([':id' => $matriculaId]);
        $m = $st->fetch();
        if (!$m || !$m['periodo_id']) return 0;
        $pq = $this->db->prepare('SELECT * FROM periodos WHERE id = :id');
        $pq->execute([':id' => $m['periodo_id']]);
        $per = $pq->fetch();
        $t = $this->tarifa((string)$m['carrera']);
        if (!$per || !$t) return 0;

        $hoy = new DateTimeImmutable('today');
        $ins = $this->db->prepare('INSERT INTO cuotas (matricula_id, concepto, numero, monto, fecha_vencimiento) VALUES (:m, :c, :n, :mo, :f)');
        $creadas = 0;

        if ((float)$t['monto_matricula'] > 0) {
            $f = new DateTimeImmutable((string)$per['fecha_cierre_matricula']);
            if ($retroactivo || $f >= $hoy) {
                $ins->execute([':m' => $matriculaId, ':c' => 'Matrícula', ':n' => 0, ':mo' => $t['monto_matricula'], ':f' => $f->format('Y-m-d')]);
                $creadas++;
            }
        }
        if ((float)$t['monto_pension'] > 0) {
            $dia = min(28, max(1, (int)$t['dia_vencimiento']));
            $n = min(12, max(0, (int)$t['nro_cuotas']));
            $base = new DateTimeImmutable(substr((string)$per['fecha_inicio'], 0, 7) . '-01');
            for ($i = 0; $i < $n; $i++) {
                $mes = $base->modify("+$i month");
                $f = $mes->setDate((int)$mes->format('Y'), (int)$mes->format('n'), $dia);
                if (!$retroactivo && $f < $hoy) continue;
                $ins->execute([':m' => $matriculaId, ':c' => 'Pensión mensual', ':n' => $i + 1, ':mo' => $t['monto_pension'], ':f' => $f->format('Y-m-d')]);
                $creadas++;
            }
        }
        return $creadas;
    }

    /** Genera el cronograma de las matrículas MATRICULADAS del periodo que aún no lo tienen. [matrículas, cuotas] */
    public function generarPendientes(int $periodoId, bool $retroactivo): array
    {
        $st = $this->db->prepare("SELECT e.id FROM estudiantes e WHERE e.periodo_id = :p AND e.estado = 'MATRICULADO'
                                  AND NOT EXISTS (SELECT 1 FROM cuotas c WHERE c.matricula_id = e.id)");
        $st->execute([':p' => $periodoId]);
        $mats = 0; $cuotas = 0;
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $n = $this->generarParaMatricula((int)$id, $retroactivo);
            if ($n > 0) { $mats++; $cuotas += $n; }
        }
        return [$mats, $cuotas];
    }

    /** Al retirar o reservar matrícula se anulan las cuotas que vencen después de esa fecha. */
    public function anularFuturas(int $matriculaId, string $fecha): void
    {
        $st = $this->db->prepare('UPDATE cuotas SET anulada = 1 WHERE matricula_id = :m AND fecha_vencimiento > :f AND anulada = 0');
        $st->execute([':m' => $matriculaId, ':f' => $fecha]);
    }

    // ------------------------------------------------------------------ Estado financiero y morosidad
    /**
     * Estado de cuenta de las matrículas que tienen cronograma.
     * Cada elemento: datos de la matrícula + contacto + cuotas[] (con pagado/saldo/estado) + totales + moroso/deuda_vencida/dias_atraso.
     */
    public function estadoFinanciero(?int $periodoId = null, ?int $matriculaId = null, ?int $alumnoId = null): array
    {
        $w = ['EXISTS (SELECT 1 FROM cuotas cx WHERE cx.matricula_id = e.id AND cx.anulada = 0)'];
        $p = [];
        if ($periodoId) { $w[] = 'e.periodo_id = :p'; $p[':p'] = $periodoId; }
        if ($matriculaId) { $w[] = 'e.id = :m'; $p[':m'] = $matriculaId; }
        if ($alumnoId) { $w[] = 'e.alumno_id = :a'; $p[':a'] = $alumnoId; }
        $st = $this->db->prepare('SELECT e.id, e.alumno_id, e.dni, e.nombre, e.apellido, e.carrera, e.semestre, e.estado, e.periodo_id,
                                         pe.nombre AS periodo, a.telefono, a.correo, a.apoderado_nombre, a.apoderado_telefono
                                  FROM estudiantes e LEFT JOIN periodos pe ON pe.id = e.periodo_id LEFT JOIN alumnos a ON a.id = e.alumno_id
                                  WHERE ' . implode(' AND ', $w) . ' ORDER BY e.apellido, e.nombre, e.id');
        $st->execute($p);
        $mats = $st->fetchAll();
        if (!$mats) return [];

        $ids = array_map('intval', array_column($mats, 'id'));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $cq = $this->db->prepare("SELECT * FROM cuotas WHERE anulada = 0 AND matricula_id IN ($in) ORDER BY fecha_vencimiento, numero, id");
        $cq->execute($ids);
        $porMat = [];
        foreach ($cq->fetchAll() as $c) $porMat[(int)$c['matricula_id']][(string)$c['concepto']][] = $c;

        $pq = $this->db->prepare("SELECT estudiante_id, concepto, SUM(monto) AS total FROM pagos
                                  WHERE anulado = 0 AND estudiante_id IN ($in) GROUP BY estudiante_id, concepto");
        $pq->execute($ids);
        $pagado = [];
        foreach ($pq->fetchAll() as $f) $pagado[(int)$f['estudiante_id']][(string)$f['concepto']] = (int)round((float)$f['total'] * 100);

        $hoy = new DateTimeImmutable('today');
        $res = [];
        foreach ($mats as $m) {
            $mid = (int)$m['id'];
            $cuotas = []; $total = 0; $aplicado = 0; $vencida = 0; $sobrante = 0;
            $primeraVencida = null; $proxima = null;
            foreach (($porMat[$mid] ?? []) as $concepto => $lista) {
                $resto = $pagado[$mid][$concepto] ?? 0;
                foreach ($lista as $c) {
                    $monto = (int)round((float)$c['monto'] * 100);
                    $ap = min($monto, $resto);
                    $resto -= $ap;
                    $saldo = $monto - $ap;
                    $venc = new DateTimeImmutable((string)$c['fecha_vencimiento']);
                    if ($saldo <= 0) $estado = 'PAGADA';
                    elseif ($venc < $hoy) $estado = 'VENCIDA';
                    elseif ($ap > 0) $estado = 'PARCIAL';
                    else $estado = 'PENDIENTE';
                    $total += $monto; $aplicado += $ap;
                    if ($estado === 'VENCIDA') {
                        $vencida += $saldo;
                        if ($primeraVencida === null || $venc < $primeraVencida) $primeraVencida = $venc;
                    } elseif ($saldo > 0 && ($proxima === null || $venc < $proxima)) {
                        $proxima = $venc;
                    }
                    $c['pagado'] = $ap / 100; $c['saldo'] = $saldo / 100; $c['estado'] = $estado;
                    $cuotas[] = $c;
                }
                $sobrante += $resto;
            }
            usort($cuotas, fn($a, $b) => [$a['fecha_vencimiento'], $a['numero']] <=> [$b['fecha_vencimiento'], $b['numero']]);
            $res[] = $m + [
                'cuotas' => $cuotas,
                'total' => $total / 100, 'pagado' => $aplicado / 100, 'saldo' => ($total - $aplicado) / 100,
                'deuda_vencida' => $vencida / 100,
                'dias_atraso' => $primeraVencida ? (int)$hoy->diff($primeraVencida)->days : 0,
                'proxima' => $proxima ? $proxima->format('Y-m-d') : null,
                'sobrante' => $sobrante / 100,
                'moroso' => $vencida > 0,
            ];
        }
        return $res;
    }

    /** Resumen para el panel de inicio y la cabecera de Morosidad. */
    public function resumen(?int $periodoId = null): array
    {
        $morosos = 0; $deuda = 0.0; $porCobrar = 0.0; $n = 0;
        foreach ($this->estadoFinanciero($periodoId) as $f) {
            $n++;
            $porCobrar += $f['saldo'];
            if ($f['moroso']) { $morosos++; $deuda += $f['deuda_vencida']; }
        }
        return ['morosos' => $morosos, 'deuda' => $deuda, 'por_cobrar' => $porCobrar, 'matriculas' => $n];
    }

    /** Deuda vencida total de un alumno (todas sus matrículas). */
    public function deudaAlumno(int $alumnoId): float
    {
        $d = 0.0;
        foreach ($this->estadoFinanciero(null, null, $alumnoId) as $f) $d += $f['deuda_vencida'];
        return $d;
    }

    /** [matricula_id => deuda vencida] de las matrículas morosas (para marcarlas en Pagos). */
    public function mapaMorosos(): array
    {
        $res = [];
        foreach ($this->estadoFinanciero() as $f) if ($f['moroso']) $res[(int)$f['id']] = $f['deuda_vencida'];
        return $res;
    }
}

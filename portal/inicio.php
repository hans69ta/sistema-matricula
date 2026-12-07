<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
$al = portal_alumno();
$id = (int)$al['alumno_id'];
$error = null;
try {
    $kardex = (new KardexDAO())->kardex($id);
    $fin = (new CuotaDAO())->estadoFinanciero(null, null, $id);
    $mats = array_values(array_filter((new EstudianteDAO())->listar($al['dni']), fn($m) => (int)$m['alumno_id'] === $id));
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = 'No se pudo cargar su información. Intente más tarde.';
    $kardex = ['promedio' => null, 'creditos_aprobados' => 0, 'creditos_cursados' => 0, 'matriculas' => []]; $fin = []; $mats = [];
}
$deuda = array_sum(array_column($fin, 'deuda_vencida'));
$prox = null;
foreach ($fin as $f) if ($f['proxima'] && ($prox === null || $f['proxima'] < $prox)) $prox = $f['proxima'];
$vigente = null;
foreach ($mats as $m) if ($m['estado'] === 'MATRICULADO') { $vigente = $m; break; }
portal_top('Inicio', 'inicio', $al);
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if ($deuda > 0): ?>
  <div class="alert err"><?= ico('alerta') ?> Tiene pensiones vencidas por <strong><?= soles($deuda) ?></strong>. Regularice su pago en tesorería para no tener restricciones en sus trámites. <a href="<?= BASE_URL ?>/portal/cuenta.php">Ver estado de cuenta</a></div>
<?php endif; ?>
<div class="p-card">
  <h2>Hola, <?= e($al['nombre']) ?></h2>
  <?php if ($vigente): ?>
    <p>Matrícula vigente: <strong><?= e($vigente['carrera']) ?></strong> · <?= e($vigente['semestre']) ?> · Periodo <?= e($vigente['periodo'] ?? '') ?></p>
  <?php else: ?><p class="mut">No tiene una matrícula vigente en este momento.</p><?php endif; ?>
</div>
<div class="p-kpis">
  <div class="p-kpi"><b><?= $kardex['promedio'] !== null ? e(number_format($kardex['promedio'], 2)) : '—' ?></b><span>Promedio ponderado</span></div>
  <div class="p-kpi"><b><?= (int)$kardex['creditos_aprobados'] ?></b><span>Créditos aprobados</span></div>
  <div class="p-kpi"><b class="<?= $deuda > 0 ? 'bad' : 'good' ?>"><?= $deuda > 0 ? soles($deuda) : 'Al día' ?></b><span>Estado de pensiones<?= $prox ? ' · próximo vencimiento ' . e(fecha_es($prox)) : '' ?></span></div>
</div>
<div class="p-card">
  <h2>¿Qué desea hacer?</h2>
  <a class="btn" href="<?= BASE_URL ?>/portal/notas.php"><?= ico('notas') ?> Ver mis notas</a>
  <a class="btn out" href="<?= BASE_URL ?>/portal/cuenta.php"><?= ico('pagos') ?> Estado de cuenta</a>
  <a class="btn out" href="<?= BASE_URL ?>/portal/documentos.php"><?= ico('tramites') ?> Mis documentos</a>
</div>
<?php portal_bottom();

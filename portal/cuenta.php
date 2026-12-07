<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
$al = portal_alumno();
$id = (int)$al['alumno_id'];
$error = null; $fin = []; $pagos = [];
try {
    $fin = (new CuotaDAO())->estadoFinanciero(null, null, $id);
    $pagos = array_values(array_filter((new PagoDAO())->listar($al['dni']), fn($p) => $p['dni'] === $al['dni']));
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = 'No se pudo cargar su estado de cuenta.';
}
$clase = ['PAGADA' => 'ok', 'VENCIDA' => 'bad', 'PARCIAL' => 'warn', 'PENDIENTE' => ''];
portal_top('Estado de cuenta', 'cuenta', $al);
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php foreach ($fin as $f): ?>
<div class="p-card">
  <h2><?= e($f['periodo'] ?? 'Sin periodo') ?> · <?= e($f['carrera']) ?></h2>
  <?php if ($f['moroso']): ?><div class="alert err"><?= ico('alerta') ?> Deuda vencida: <strong><?= soles($f['deuda_vencida']) ?></strong> (<?= (int)$f['dias_atraso'] ?> días de atraso).</div>
  <?php else: ?><div class="alert ok"><?= ico('ok') ?> Está al día en sus pagos.</div><?php endif; ?>
  <div class="tw"><table>
    <thead><tr><th>Concepto</th><th>Vence</th><th class="num">Monto</th><th class="num">Pagado</th><th class="num">Saldo</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($f['cuotas'] as $c): ?>
      <tr><td><?= $c['numero'] > 0 ? 'Pensión ' . (int)$c['numero'] : 'Matrícula' ?></td><td><?= e(fecha_es($c['fecha_vencimiento'])) ?></td>
        <td class="num"><?= soles($c['monto']) ?></td><td class="num"><?= soles($c['pagado']) ?></td><td class="num"><?= soles($c['saldo']) ?></td>
        <td><span class="pill <?= e($clase[$c['estado']] ?? '') ?>"><?= e(ucfirst(strtolower($c['estado']))) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endforeach; ?>
<?php if (!$fin && !$error): ?><div class="p-card empty">Aún no tiene un cronograma de cuotas registrado.</div><?php endif; ?>

<div class="p-card">
  <h2>Mis pagos</h2>
  <div class="tw"><table>
    <thead><tr><th>Recibo</th><th>Fecha</th><th>Concepto</th><th>Método</th><th class="num">Monto</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pagos as $p): ?>
      <tr><td><?= e(nro_recibo((int)$p['id'])) ?></td><td><?= e(fecha_es($p['fecha_pago'])) ?></td><td><?= e($p['concepto']) ?></td><td><?= e($p['metodo']) ?></td>
        <td class="num"><strong><?= soles($p['monto']) ?></strong></td><td><a href="<?= BASE_URL ?>/portal/recibo.php?id=<?= (int)$p['id'] ?>" target="_blank"><?= ico('recibo') ?> Recibo</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$pagos): ?><tr><td colspan="6" class="empty">Aún no tiene pagos registrados.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php portal_bottom();

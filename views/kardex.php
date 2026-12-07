<?php
/**
 * Kardex del alumno (secretaría).
 * @var string $q @var array $resultados @var array|null $alumno @var array|null $kardex @var float $deuda
 */
$u = BASE_URL . '/index.php?modulo=kardex';
?>
<section class="card no-print">
  <form method="get" action="<?= BASE_URL ?>/index.php" class="search">
    <input type="hidden" name="modulo" value="kardex">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Buscar alumno por DNI o nombre…" autofocus>
    <button class="btn btn-primary" type="submit">Buscar</button>
  </form>
  <?php if ($resultados): ?>
    <div class="table-wrap mt"><table>
      <thead><tr><th>DNI</th><th>Alumno</th><th></th></tr></thead>
      <tbody><?php foreach ($resultados as $r): ?>
        <tr><td><?= e($r['dni']) ?></td><td><?= e($r['apellido'] . ', ' . $r['nombre']) ?></td><td class="acc"><a class="btn btn-outline btn-sm" href="<?= $u ?>&alumno=<?= (int)$r['id'] ?>">Ver kardex</a></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php elseif ($q !== '' && !$alumno): ?><p class="empty">Sin resultados para «<?= e($q) ?>».</p><?php endif; ?>
</section>

<?php if ($alumno && $kardex): ?>
<section class="card">
  <div class="card-head">
    <h2><?= e($alumno['apellido'] . ', ' . $alumno['nombre']) ?> <span class="badge">DNI <?= e($alumno['dni']) ?></span></h2>
    <div class="actions no-print">
      <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?modulo=tramites&dni=<?= e($alumno['dni']) ?>"><?= ico('tramites') ?> Trámites</a>
      <button type="button" class="btn btn-pdf" onclick="window.print()"><?= ico('imprimir') ?> Imprimir</button>
    </div>
  </div>
  <?php if ($deuda > 0): ?><div class="alert alert-error"><?= ico('alerta') ?> Deuda vencida de <?= soles($deuda) ?>. <a class="link" href="<?= BASE_URL ?>/index.php?modulo=morosidad&ver=todos">Ver en Morosidad</a></div><?php endif; ?>
  <?php require __DIR__ . '/partials/kardex_tabla.php'; ?>
</section>
<?php endif; ?>

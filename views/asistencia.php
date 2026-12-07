<?php
/**
 * Control de asistencia.
 * @var array $periodos @var int $periodoSel @var array $asignaciones @var array|null $asig @var string $fecha
 * @var array $alumnos @var array|null $sesion @var array $estados [mc]=>P/F/T/J @var array $sesiones @var array $conteos @var bool $puedeEditar
 */
$u = BASE_URL . '/index.php?modulo=asistencia';
require __DIR__ . '/partials/selector_asignacion.php';
if (!$asig) return;
$base = $u . '&periodo=' . (int)$periodoSel . '&asignacion=' . (int)$asig['id'];
?>
<section class="card">
  <div class="card-head">
    <h2><?= e($asig['nombre_curso']) ?></h2>
    <span class="mut"><?= e($asig['carrera'] . ' · ' . $asig['semestre']) ?> · <?= count($sesiones) ?> clase(s) registrada(s)</span>
  </div>
  <?php if (!$puedeEditar): ?><div class="alert alert-info"><?= ico('candado') ?> Periodo cerrado: la asistencia está en modo solo lectura.</div><?php endif; ?>

  <form method="get" action="<?= BASE_URL ?>/index.php" class="row-inline">
    <input type="hidden" name="modulo" value="asistencia">
    <input type="hidden" name="periodo" value="<?= (int)$periodoSel ?>">
    <input type="hidden" name="asignacion" value="<?= (int)$asig['id'] ?>">
    <label>Fecha de la clase<input type="date" name="fecha" value="<?= e($fecha) ?>" max="<?= date('Y-m-d') ?>" min="<?= e($asig['fecha_inicio']) ?>" class="auto-submit"></label>
    <?php if ($sesion): ?><span class="pill est-aprobado">Ya registrada</span><?php else: ?><span class="pill pill-warn">Sin registrar</span><?php endif; ?>
  </form>

  <?php if (!$alumnos): ?>
    <p class="empty">No hay alumnos matriculados en esta unidad didáctica durante este periodo.</p>
  <?php else: ?>
  <form method="post" action="<?= $u ?>&accion=guardar">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="asignacion_id" value="<?= (int)$asig['id'] ?>">
    <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
    <label>Tema de la clase (opcional)<input type="text" name="tema" maxlength="150" value="<?= e($sesion['tema'] ?? '') ?>"<?= $puedeEditar ? '' : ' disabled' ?>></label>
    <?php if ($puedeEditar): ?>
    <div class="marcar">Marcar a todos: <?php foreach (ESTADOS_ASISTENCIA as $k => $t): ?><button type="button" class="btn btn-outline btn-sm" data-marcar="<?= $k ?>"><?= e($t) ?></button> <?php endforeach; ?></div>
    <?php endif; ?>
    <div class="table-wrap"><table>
      <thead><tr><th>#</th><th>Alumno</th><th>Asistencia del <?= e(fecha_es($fecha)) ?></th></tr></thead>
      <tbody>
      <?php foreach ($alumnos as $i => $al): $mc = (int)$al['mc_id']; $actual = $estados[$mc] ?? 'P'; ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= e($al['apellido'] . ', ' . $al['nombre']) ?></strong><br><small class="mut"><?= e($al['dni']) ?></small></td>
          <td class="radios">
            <?php foreach (ESTADOS_ASISTENCIA as $k => $t): ?>
              <label class="radio-as as-<?= strtolower($k) ?>"><input type="radio" name="est[<?= $mc ?>]" value="<?= $k ?>"<?= $actual === $k ? ' checked' : '' ?><?= $puedeEditar ? '' : ' disabled' ?>><span><?= e($t) ?></span></label>
            <?php endforeach; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if ($puedeEditar): ?><button class="btn btn-primary mt" type="submit"><?= ico('guardar') ?> Guardar asistencia</button><?php endif; ?>
  </form>
  <?php endif; ?>
</section>

<?php if ($alumnos && $sesiones): ?>
<section class="card">
  <div class="card-head"><h2>Resumen de asistencia</h2></div>
  <p class="hint">Tardanza cuenta como asistencia; la falta justificada no entra en el porcentaje. Mínimo: <?= ASISTENCIA_MINIMA ?> %.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Alumno</th><th class="num">Presente</th><th class="num">Tardanza</th><th class="num">Falta</th><th class="num">Justif.</th><th class="num">% asistencia</th></tr></thead>
    <tbody>
    <?php foreach ($alumnos as $al): $c = $conteos[(int)$al['mc_id']] ?? ['P' => 0, 'F' => 0, 'T' => 0, 'J' => 0];
          $pct = $al['asistencia_pct']; $riesgo = $pct !== null && (float)$pct < ASISTENCIA_MINIMA; ?>
      <tr>
        <td><?= e($al['apellido'] . ', ' . $al['nombre']) ?></td>
        <td class="num"><?= $c['P'] ?></td><td class="num"><?= $c['T'] ?></td><td class="num"><?= $c['F'] ?></td><td class="num"><?= $c['J'] ?></td>
        <td class="num"><strong class="<?= $riesgo ? 'bad-txt' : '' ?>"><?= $pct !== null ? e(number_format((float)$pct, 0)) . ' %' : '—' ?></strong><?= $riesgo ? ' ' . ico('alerta') : '' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="mt"><small class="mut">Clases registradas:</small>
    <?php foreach (array_slice($sesiones, 0, 20) as $s): ?><a class="chip" href="<?= $base ?>&fecha=<?= e($s['fecha']) ?>"><?= e(fecha_es($s['fecha'])) ?></a> <?php endforeach; ?></p>
</section>
<?php endif; ?>

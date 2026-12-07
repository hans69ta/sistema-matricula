<?php
/**
 * Registro de notas.
 * @var array $periodos @var int $periodoSel @var array $asignaciones @var array|null $asig
 * @var array $evaluaciones @var array $alumnos @var array $notas [mc][ev]=>valor @var float $sumaPesos
 * @var bool $puedeEditar @var string $csrf @var bool $esAdmin
 */
$u = BASE_URL . '/index.php?modulo=notas';
require __DIR__ . '/partials/selector_asignacion.php';
if (!$asig) return;
$hid = '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="asignacion_id" value="' . (int)$asig['id'] . '">';
$pesoOk = abs($sumaPesos - 100) < 0.01;
?>
<section class="card">
  <div class="card-head">
    <h2><?= e($asig['nombre_curso']) ?> <span class="badge"><?= (int)$asig['creditos'] ?> cr.</span></h2>
    <span class="mut"><?= e($asig['carrera'] . ' · ' . $asig['semestre'] . ' · Docente: ' . $asig['doc_apellido'] . ', ' . $asig['doc_nombre']) ?></span>
  </div>
  <?php if (!$puedeEditar): ?><div class="alert alert-info"><?= ico('candado') ?> Periodo cerrado: las notas están en modo solo lectura.</div><?php endif; ?>
  <p class="hint">Escala 0 – <?= NOTA_MAX ?> · nota aprobatoria <?= NOTA_MINIMA ?> · asistencia mínima <?= ASISTENCIA_MINIMA ?> %. La nota final se calcula sola cuando todas las evaluaciones tienen nota y los pesos suman 100 %.</p>

  <h3 class="sub">Evaluaciones y pesos</h3>
  <div class="chips">
    <?php foreach ($evaluaciones as $ev): ?>
      <span class="chip"><?= e($ev['nombre']) ?> · <strong><?= e(nota_eval_fmt($ev['peso'])) ?> %</strong>
        <?php if ($puedeEditar): ?>
        <form method="post" action="<?= $u ?>&accion=evaluacion_eliminar" class="inline" data-confirm="¿Eliminar «<?= e($ev['nombre']) ?>» y todas sus notas?">
          <?= $hid ?><input type="hidden" name="id" value="<?= (int)$ev['id'] ?>"><button class="chip-x" aria-label="Eliminar evaluación">×</button>
        </form>
        <?php endif; ?>
      </span>
    <?php endforeach; ?>
    <?php if (!$evaluaciones): ?><span class="mut">Aún no hay evaluaciones. Agregue la primera (ej.: Unidad 1, Examen final).</span><?php endif; ?>
  </div>
  <p class="<?= $pesoOk ? 'ok-txt' : 'warn-txt' ?>">Suma de pesos: <strong><?= e(nota_eval_fmt($sumaPesos) ?: '0') ?> %</strong><?= $pesoOk ? ' ' . ico('ok') : ' — debe llegar a 100 % para calcular la nota final' ?></p>
  <?php if ($puedeEditar): ?>
  <form method="post" action="<?= $u ?>&accion=evaluacion" class="row-inline">
    <?= $hid ?>
    <label>Nombre<input type="text" name="nombre" required maxlength="60" placeholder="Ej.: Unidad 1"></label>
    <label>Peso (%)<input type="number" name="peso" required min="0.01" max="100" step="0.01" placeholder="25"></label>
    <button class="btn btn-outline" type="submit">+ Agregar evaluación</button>
  </form>
  <?php endif; ?>
</section>

<section class="card">
  <div class="card-head"><h2>Notas de los alumnos <span class="badge"><?= count($alumnos) ?></span></h2></div>
  <?php if (!$alumnos): ?>
    <p class="empty">No hay alumnos matriculados (estado «Matriculado») en esta unidad didáctica durante este periodo.</p>
  <?php elseif (!$evaluaciones): ?>
    <p class="empty">Defina primero las evaluaciones para poder registrar notas.</p>
  <?php else: ?>
  <form method="post" action="<?= $u ?>&accion=guardar">
    <?= $hid ?>
    <div class="table-wrap"><table class="tabla-notas">
      <thead><tr><th>#</th><th>Alumno</th>
        <?php foreach ($evaluaciones as $ev): ?><th class="num"><?= e($ev['nombre']) ?><br><small><?= e(nota_eval_fmt($ev['peso'])) ?> %</small></th><?php endforeach; ?>
        <th class="num">Final</th><th>Asist.</th><th>Estado</th></tr></thead>
      <tbody>
      <?php foreach ($alumnos as $i => $al): $mc = (int)$al['mc_id']; ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= e($al['apellido'] . ', ' . $al['nombre']) ?></strong><br><small class="mut"><?= e($al['dni']) ?></small></td>
          <?php foreach ($evaluaciones as $ev): $v = $notas[$mc][(int)$ev['id']] ?? null; ?>
            <td class="num"><input class="nota" type="number" name="notas[<?= $mc ?>][<?= (int)$ev['id'] ?>]" min="0" max="<?= NOTA_MAX ?>" step="0.01"
                   value="<?= e(nota_eval_fmt($v)) ?>"<?= $puedeEditar ? '' : ' disabled' ?>></td>
          <?php endforeach; ?>
          <td class="num"><strong class="<?= $al['nota_final'] !== null && (float)$al['nota_final'] < NOTA_MINIMA ? 'bad-txt' : '' ?>"><?= e(nota_fmt($al['nota_final'])) ?></strong></td>
          <td><?= $al['asistencia_pct'] !== null ? e(number_format((float)$al['asistencia_pct'], 0)) . ' %' : '—' ?></td>
          <td><span class="pill est-<?= e(strtolower($al['estado_curso'])) ?>"><?= e(ESTADOS_CURSO[$al['estado_curso']] ?? $al['estado_curso']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if ($puedeEditar): ?><button class="btn btn-primary mt" type="submit"><?= ico('guardar') ?> Guardar notas</button><?php endif; ?>
  </form>
  <?php endif; ?>
</section>

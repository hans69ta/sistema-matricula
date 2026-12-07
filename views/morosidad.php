<?php
/**
 * Morosidad y pensiones.
 * @var array $periodos @var int|null $periodoSel @var string $ver morosos|todos @var array $lista
 * @var array $resumen @var array $tarifas @var array $carreras @var string $csrf @var bool $esAdmin
 */
$u = BASE_URL . '/index.php?modulo=morosidad';
$pp = $periodoSel === null ? 'todos' : (string)$periodoSel;
$tab = ($_GET['tab'] ?? '') === 'tarifas' ? 'tarifas' : 'lista';
$estCuota = ['PAGADA' => 'est-aprobado', 'VENCIDA' => 'est-desaprobado', 'PARCIAL' => 'pill-warn', 'PENDIENTE' => 'pill-info'];
require __DIR__ . '/partials/filtro_periodo.php';
?>
<section class="kpis kpis-3">
  <article class="kpi"><span class="kpi-ico c4"><?= ico('morosidad') ?></span><div><div class="kpi-num"><?= (int)$resumen['morosos'] ?></div><div class="kpi-lbl">Alumnos morosos (de <?= (int)$resumen['matriculas'] ?> con cronograma)</div></div></article>
  <article class="kpi"><span class="kpi-ico c2"><?= ico('dinero') ?></span><div><div class="kpi-num"><?= soles($resumen['deuda']) ?></div><div class="kpi-lbl">Deuda vencida</div></div></article>
  <article class="kpi"><span class="kpi-ico c3"><?= ico('recibo') ?></span><div><div class="kpi-num"><?= soles($resumen['por_cobrar']) ?></div><div class="kpi-lbl">Total por cobrar (vencido + por vencer)</div></div></article>
</section>

<div class="tabs">
  <a class="<?= $tab === 'lista' ? 'active' : '' ?>" href="<?= $u ?>&periodo=<?= e($pp) ?>">Estado de pensiones</a>
  <?php if ($esAdmin): ?><a class="<?= $tab === 'tarifas' ? 'active' : '' ?>" href="<?= $u ?>&periodo=<?= e($pp) ?>&tab=tarifas">Tarifas y cronogramas</a><?php endif; ?>
</div>

<?php if ($tab === 'lista'): ?>
<section class="card">
  <div class="card-head">
    <h2><?= $ver === 'todos' ? 'Todas las matrículas con cronograma' : 'Alumnos con deuda vencida' ?> <span class="badge"><?= count($lista) ?></span></h2>
    <div class="actions">
      <a class="btn btn-outline" href="<?= $u ?>&periodo=<?= e($pp) ?>&ver=<?= $ver === 'todos' ? 'morosos' : 'todos' ?>"><?= $ver === 'todos' ? 'Ver solo morosos' : 'Ver todos' ?></a>
      <a class="btn btn-xls" href="<?= $u ?>&accion=exportar&periodo=<?= e($pp) ?>&ver=<?= e($ver) ?>">Excel</a>
    </div>
  </div>
  <p class="hint">Los pagos de «Matrícula» y «Pensión mensual» se aplican automáticamente a las cuotas, de la más antigua a la más reciente. Una cuota con saldo y fecha anterior a hoy está vencida.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Alumno</th><th>Carrera / Semestre</th><th>Contacto</th><th class="num">Pagado</th><th class="num">Deuda vencida</th><th>Atraso</th><th>Próx. venc.</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $f): ?>
      <tr class="<?= $f['moroso'] ? 'fila-moroso' : '' ?>">
        <td><strong><?= e($f['apellido'] . ', ' . $f['nombre']) ?></strong><br><small class="mut"><?= e($f['dni']) ?> · <?= e(ESTADOS_MATRICULA[$f['estado']] ?? $f['estado']) ?></small></td>
        <td><?= e($f['carrera']) ?><br><small class="mut"><?= e($f['semestre']) ?></small></td>
        <td><?= e($f['telefono'] ?? '') ?><?php if (!empty($f['apoderado_telefono'])): ?><br><small class="mut">Apod.: <?= e($f['apoderado_telefono']) ?></small><?php endif; ?></td>
        <td class="num"><?= soles($f['pagado']) ?> <small class="mut">/ <?= soles($f['total']) ?></small></td>
        <td class="num"><strong class="<?= $f['moroso'] ? 'bad-txt' : '' ?>"><?= soles($f['deuda_vencida']) ?></strong></td>
        <td><?= $f['moroso'] ? '<span class="pill est-desaprobado">' . (int)$f['dias_atraso'] . ' días</span>' : '<span class="pill est-aprobado">Al día</span>' ?></td>
        <td><?= e(fecha_es($f['proxima'])) ?></td>
        <td class="acc"><a class="btn-icon btn-pay" title="Registrar pago" href="<?= BASE_URL ?>/index.php?modulo=pagos&estudiante=<?= (int)$f['id'] ?>"><?= ico('pagos') ?></a></td>
      </tr>
      <?php if ($ver === 'todos' || $f['moroso']): ?>
      <tr class="fila-detalle"><td colspan="8">
        <?php foreach ($f['cuotas'] as $c): ?>
          <span class="cuota-chip <?= e($estCuota[$c['estado']] ?? '') ?>" title="<?= e($c['concepto']) ?>"><?= $c['numero'] > 0 ? 'Pensión ' . (int)$c['numero'] : 'Matrícula' ?> · <?= e(fecha_es($c['fecha_vencimiento'])) ?> · <?= $c['saldo'] > 0 ? 'debe ' . soles($c['saldo']) : 'pagada' ?></span>
        <?php endforeach; ?>
      </td></tr>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="8" class="empty"><?= $ver === 'todos' ? 'No hay matrículas con cronograma en este periodo. Configure las tarifas y genere los cronogramas.' : 'No hay alumnos con deuda vencida.' ?></td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<?php elseif ($esAdmin): ?>
<div class="grid2">
  <section class="card">
    <h2>Tarifas por carrera</h2>
    <p class="hint">Cada carrera define el monto de matrícula, el monto de la pensión mensual, cuántas pensiones tiene el periodo y el día del mes en que vencen (1 a 28). Las pensiones empiezan en el mes de inicio del periodo.</p>
    <?php foreach ($carreras as $c): $t = $tarifas[$c] ?? null; ?>
      <form method="post" action="<?= $u ?>&accion=tarifa" class="tarifa-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="carrera" value="<?= e($c) ?>">
        <strong><?= e($c) ?></strong><?= $t ? '' : ' <span class="pill pill-warn">sin tarifa</span>' ?>
        <div class="row4">
          <label>Matrícula S/<input type="number" name="monto_matricula" step="0.01" min="0" value="<?= e($t['monto_matricula'] ?? '0') ?>"></label>
          <label>Pensión S/<input type="number" name="monto_pension" step="0.01" min="0" value="<?= e($t['monto_pension'] ?? '0') ?>"></label>
          <label>N.º pensiones<input type="number" name="nro_cuotas" min="0" max="12" value="<?= e($t['nro_cuotas'] ?? '5') ?>"></label>
          <label>Día venc.<input type="number" name="dia_vencimiento" min="1" max="28" value="<?= e($t['dia_vencimiento'] ?? '5') ?>"></label>
        </div>
        <button class="btn btn-outline btn-sm" type="submit">Guardar tarifa</button>
      </form>
    <?php endforeach; ?>
  </section>
  <section class="card">
    <h2>Generar cronogramas del periodo activo</h2>
    <p class="hint">Las matrículas nuevas reciben su cronograma automáticamente si su carrera ya tiene tarifa. Use este botón para las matrículas <strong>anteriores</strong> que todavía no lo tienen.</p>
    <form method="post" action="<?= $u ?>&accion=generar" data-confirm="¿Generar los cronogramas pendientes del periodo activo?">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <label class="check"><input type="checkbox" name="retroactivo" value="1"> Incluir cuotas ya vencidas (aplica los pagos registrados y revela la deuda real)</label>
      <p class="hint">Sin marcar, solo se crean las cuotas que aún no han vencido, así nadie queda moroso de golpe. Marcada, se crean todas y los pagos ya registrados se descuentan en orden cronológico.</p>
      <button class="btn btn-primary" type="submit">Generar cronogramas</button>
    </form>
  </section>
</div>
<?php endif; ?>

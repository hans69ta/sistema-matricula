<?php
/**
 * Inicio: estadísticas generales.
 * @var array<string,int>   $stats        Estudiantes por carrera
 * @var int                 $totalEst     Total de matriculados
 * @var array<string,int>   $porSemestre  Estudiantes por semestre
 * @var array               $resumen      Ingresos hoy / mes / total / n
 * @var array<string,float> $ingresos     Ingresos por mes ('YYYY-MM' => monto)
 * @var array               $ultimos      Últimas matrículas
 * @var array               $ultimosPagos Últimos pagos
 * @var array               $periodos     Periodos académicos
 * @var int|null            $periodoSel   Periodo seleccionado (null = todos)
 * @var array                $morosidad    morosos / deuda / por_cobrar / matriculas
 */
$meses = ['01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr', '05' => 'May', '06' => 'Jun',
          '07' => 'Jul', '08' => 'Ago', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic'];
$maxCar = max(1, ...array_values($stats));
$maxSem = max(1, ...array_values($porSemestre));
$maxIng = max(1.0, ...array_values($ingresos));
?>
<?php require __DIR__ . '/partials/filtro_periodo.php'; ?>
<section class="kpis">
  <article class="kpi"><span class="kpi-ico c1"><?= ico('birrete') ?></span><div><div class="kpi-num"><?= (int)$totalEst ?></div><div class="kpi-lbl">Estudiantes matriculados</div></div></article>
  <article class="kpi"><span class="kpi-ico c2"><?= ico('dinero') ?></span><div><div class="kpi-num"><?= soles($resumen['hoy']) ?></div><div class="kpi-lbl">Ingresos de hoy</div></div></article>
  <article class="kpi"><span class="kpi-ico c3"><?= ico('calendario') ?></span><div><div class="kpi-num"><?= soles($resumen['mes']) ?></div><div class="kpi-lbl">Ingresos del mes</div></div></article>
  <article class="kpi"><span class="kpi-ico c4"><?= ico('banco') ?></span><div><div class="kpi-num"><?= soles($resumen['total']) ?></div><div class="kpi-lbl">Total recaudado · <?= (int)$resumen['n'] ?> pagos</div></div></article>
</section>

<?php if ($morosidad['morosos'] > 0): ?>
  <div class="alert alert-error"><?= ico('morosidad') ?> <strong><?= (int)$morosidad['morosos'] ?></strong> alumno(s) con pensiones vencidas por un total de <strong><?= soles($morosidad['deuda']) ?></strong>.
    <a class="link" href="<?= BASE_URL ?>/index.php?modulo=morosidad&periodo=<?= $periodoSel === null ? 'todos' : (int)$periodoSel ?>">Ver detalle →</a></div>
<?php endif; ?>

<div class="grid-dash">
  <section class="card">
    <h2>Estudiantes por carrera</h2>
    <?php foreach ($stats as $carrera => $n): ?>
      <div class="bar-row">
        <div class="bar-top"><span><?= e($carrera) ?></span><strong><?= (int)$n ?></strong></div>
        <div class="bar"><i style="width:<?= round($n / $maxCar * 100) ?>%"></i></div>
      </div>
    <?php endforeach; ?>
  </section>
  <section class="card">
    <h2>Ingresos de los últimos 6 meses</h2>
    <div class="vchart">
      <?php foreach ($ingresos as $ym => $monto): ?>
        <div class="vcol">
          <span class="vval"><?= $monto > 0 ? number_format($monto, 0) : '' ?></span>
          <div class="vbar" style="height:<?= max(2, round($monto / $maxIng * 100)) ?>%"></div>
          <span class="vlbl"><?= e($meses[substr($ym, 5, 2)]) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<div class="grid-dash">
  <section class="card">
    <h2>Estudiantes por semestre</h2>
    <?php foreach ($porSemestre as $sem => $n): ?>
      <div class="bar-row">
        <div class="bar-top"><span><?= e($sem) ?></span><strong><?= (int)$n ?></strong></div>
        <div class="bar"><i class="alt" style="width:<?= round($n / $maxSem * 100) ?>%"></i></div>
      </div>
    <?php endforeach; ?>
  </section>
  <section class="card">
    <div class="card-head"><h2>Últimas matrículas</h2><a class="link" href="<?= BASE_URL ?>/index.php?modulo=matriculas">Ver todas →</a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Estudiante</th><th>Carrera</th><th>Semestre</th></tr></thead>
      <tbody>
      <?php foreach ($ultimos as $f): ?>
        <tr><td><strong><?= e($f['nombre'] . ' ' . $f['apellido']) ?></strong><br><small class="mut"><?= e($f['dni']) ?></small></td><td><?= e($f['carrera']) ?></td><td><?= e($f['semestre']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$ultimos): ?><tr><td colspan="3" class="empty">Aún no hay matrículas.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</div>

<section class="card">
  <div class="card-head"><h2>Últimos pagos</h2><a class="link" href="<?= BASE_URL ?>/index.php?modulo=pagos">Ir a Pagos →</a></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Recibo</th><th>Fecha</th><th>Estudiante</th><th>Concepto</th><th>Método</th><th class="num">Monto</th></tr></thead>
    <tbody>
    <?php foreach ($ultimosPagos as $p): ?>
      <tr><td><?= e(nro_recibo((int)$p['id'])) ?></td><td><?= e(fecha_es($p['fecha_pago'])) ?></td>
          <td><?= e($p['nombre'] . ' ' . $p['apellido']) ?></td><td><?= e($p['concepto']) ?></td><td><?= e($p['metodo']) ?></td>
          <td class="num"><strong><?= soles($p['monto']) ?></strong></td></tr>
    <?php endforeach; ?>
    <?php if (!$ultimosPagos): ?><tr><td colspan="6" class="empty">Aún no hay pagos registrados.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

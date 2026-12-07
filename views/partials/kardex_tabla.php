<?php
/**
 * Tabla de kardex (la usan el módulo Kardex del personal y el portal del estudiante).
 * @var array $kardex  Resultado de KardexDAO::kardex()
 */
?>
<div class="kpis kpis-3 kardex-kpis">
  <article class="kpi"><span class="kpi-ico c1"><?= ico('estrella') ?></span><div><div class="kpi-num"><?= $kardex['promedio'] !== null ? e(number_format($kardex['promedio'], 2)) : '—' ?></div><div class="kpi-lbl">Promedio ponderado general</div></div></article>
  <article class="kpi"><span class="kpi-ico c2"><?= ico('ok') ?></span><div><div class="kpi-num"><?= (int)$kardex['creditos_aprobados'] ?></div><div class="kpi-lbl">Créditos aprobados</div></div></article>
  <article class="kpi"><span class="kpi-ico c3"><?= ico('kardex') ?></span><div><div class="kpi-num"><?= (int)$kardex['creditos_cursados'] ?></div><div class="kpi-lbl">Créditos matriculados</div></div></article>
</div>
<?php if (!$kardex['matriculas']): ?><p class="empty">El alumno aún no tiene matrículas.</p><?php endif; ?>
<?php foreach (array_reverse($kardex['matriculas']) as $m): ?>
  <div class="kardex-bloque">
    <h3 class="sub"><?= e($m['periodo'] ?? 'Sin periodo') ?> · <?= e($m['carrera']) ?> · <?= e($m['semestre']) ?>
      <span class="pill <?= $m['estado'] === 'MATRICULADO' ? 'est-cursando' : 'pill-warn' ?>"><?= e(ESTADOS_MATRICULA[$m['estado']] ?? $m['estado']) ?></span></h3>
    <div class="table-wrap"><table>
      <thead><tr><th>Unidad didáctica</th><th class="num">Créditos</th><th class="num">Nota final</th><th class="num">Asistencia</th><th>Resultado</th></tr></thead>
      <tbody>
      <?php foreach ($m['cursos'] as $c): ?>
        <tr>
          <td><?= e($c['nombre']) ?></td><td class="num"><?= (int)$c['creditos'] ?></td>
          <td class="num"><strong class="<?= $c['nota_final'] !== null && (float)$c['nota_final'] < NOTA_MINIMA ? 'bad-txt' : '' ?>"><?= e(nota_fmt($c['nota_final'])) ?></strong></td>
          <td class="num"><?= $c['asistencia_pct'] !== null ? e(number_format((float)$c['asistencia_pct'], 0)) . ' %' : '—' ?></td>
          <td><span class="pill est-<?= e(strtolower($c['estado_curso'])) ?>"><?= e(ESTADOS_CURSO[$c['estado_curso']] ?? $c['estado_curso']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$m['cursos']): ?><tr><td colspan="5" class="empty">Sin unidades didácticas registradas.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
<?php endforeach; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
$al = portal_alumno();
$id = (int)$al['alumno_id'];
$error = null; $bloques = [];
try {
    (new MatriculaCursoDAO())->sincronizarFaltantes(null, $id);
    $bloques = (new NotaDAO())->detalleAlumno($id);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = 'No se pudieron cargar sus notas.';
}
portal_top('Mis notas', 'notas', $al);
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<p class="mut">Las notas se actualizan en cuanto su docente las registra. Nota aprobatoria: <?= NOTA_MINIMA ?> · asistencia mínima: <?= ASISTENCIA_MINIMA ?> %.</p>
<?php foreach ($bloques as $b): ?>
<div class="p-card">
  <h2><?= e($b['periodo'] ?? 'Sin periodo') ?> · <?= e($b['carrera']) ?> · <?= e($b['semestre']) ?></h2>
  <div class="tw"><table>
    <thead><tr><th>Unidad didáctica</th><th>Evaluaciones</th><th class="num">Nota final</th><th class="num">Asistencia</th><th>Resultado</th></tr></thead>
    <tbody>
    <?php foreach ($b['cursos'] as $c): ?>
      <tr>
        <td><strong><?= e($c['nombre_curso']) ?></strong><br><small class="mut"><?= (int)$c['creditos'] ?> créditos</small></td>
        <td><?php foreach ($c['evals'] as $ev): ?><span class="cuota pill"><?= e($ev['nombre']) ?> (<?= e(nota_eval_fmt($ev['peso'])) ?>%): <strong><?= e(nota_eval_fmt($ev['valor'])) ?></strong></span> <?php endforeach; ?>
            <?php if (!$c['evals']): ?><span class="mut">Sin notas aún</span><?php endif; ?></td>
        <td class="num"><strong class="<?= $c['nota_final'] !== null && (float)$c['nota_final'] < NOTA_MINIMA ? 'bad' : '' ?>"><?= e(nota_fmt($c['nota_final'])) ?></strong></td>
        <td class="num"><?= $c['asistencia_pct'] !== null ? e(number_format((float)$c['asistencia_pct'], 0)) . ' %' : '—' ?></td>
        <td><span class="pill <?= $c['estado_curso'] === 'APROBADO' ? 'ok' : (in_array($c['estado_curso'], ['DESAPROBADO', 'INHABILITADO'], true) ? 'bad' : '') ?>"><?= e(ESTADOS_CURSO[$c['estado_curso']] ?? $c['estado_curso']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endforeach; ?>
<?php if (!$bloques && !$error): ?><div class="p-card empty">Aún no tiene unidades didácticas registradas.</div><?php endif; ?>
<?php portal_bottom();

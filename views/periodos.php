<?php
/**
 * Periodos académicos (solo ADMIN).
 * @var array      $lista Periodos con conteo de matrículas
 * @var array|null $edit  Periodo en edición
 * @var array      $old   Datos previos del formulario (si hubo error)
 * @var string     $csrf  Token CSRF
 */
$u = BASE_URL . '/index.php?modulo=periodos';
$v = fn(string $k): string => (string)($old[$k] ?? $edit[$k] ?? '');
$editId = (int)($edit['id'] ?? 0);
?>
<div class="grid2">
  <section class="card">
    <h2><?= $editId ? 'Editar Periodo' : 'Apertura del Periodo Académico' ?></h2>
    <form method="post" action="<?= $u ?>&accion=guardar" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= $editId ?>">
      <label>Nombre del periodo<input type="text" name="nombre" required maxlength="20" placeholder="Ej.: 2027-I" value="<?= e($v('nombre')) ?>"></label>
      <label>Fecha de inicio<input type="date" name="fecha_inicio" required value="<?= e($v('fecha_inicio')) ?>"></label>
      <label>Cierre de matrícula<input type="date" name="fecha_cierre_matricula" required value="<?= e($v('fecha_cierre_matricula')) ?>"></label>
      <label>Fecha final<input type="date" name="fecha_fin" required value="<?= e($v('fecha_fin')) ?>"></label>
      <small class="hint">Las fechas deben estar en orden ascendente.</small>
      <div class="row2">
        <label>Turno<select name="turno" required><?= opciones(TURNOS, $v('turno')) ?></select></label>
        <label>Tipo de evaluación<select name="tipo_evaluacion" required><?= opciones(TIPOS_EVALUACION, $v('tipo_evaluacion')) ?></select></label>
      </div>
      <button class="btn btn-primary btn-block" type="submit"><?= $editId ? 'Guardar cambios' : 'Guardar periodo' ?></button>
      <?php if ($editId): ?><a class="btn btn-outline btn-block mt" href="<?= $u ?>">Cancelar edición</a><?php endif; ?>
    </form>
  </section>

  <section class="card">
    <div class="card-head"><h2>Periodos <span class="badge"><?= count($lista) ?></span></h2></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Periodo</th><th>Inicio</th><th>Cierre matrícula</th><th>Fin</th><th>Turno</th><th>Evaluación</th><th>Matríc.</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $p):
            $cerrado = (int)$p['cerrado'] === 1; $activo = (int)$p['activo'] === 1;
        ?>
          <tr>
            <td><strong><?= e($p['nombre']) ?></strong></td>
            <td><?= e(fecha_es($p['fecha_inicio'])) ?></td>
            <td><?= e(fecha_es($p['fecha_cierre_matricula'])) ?></td>
            <td><?= e(fecha_es($p['fecha_fin'])) ?></td>
            <td><?= e($p['turno']) ?></td>
            <td><?= e($p['tipo_evaluacion']) ?></td>
            <td><span class="pill"><?= (int)$p['matriculas'] ?></span></td>
            <td><span class="pill <?= $cerrado ? 'pill-bad' : ($activo ? 'pill-all' : 'pill-warn') ?>"><?= $cerrado ? 'Cerrado' : ($activo ? 'Activo' : 'Inactivo') ?></span></td>
            <td class="acc">
              <a class="btn-icon btn-edit" title="Editar" href="<?= $u ?>&editar=<?= (int)$p['id'] ?>"><?= ico('editar') ?></a>
              <?php /* NUEVO (Google Calendar): agregar las fechas del periodo al calendario */
                    require_once __DIR__ . '/../models/services/CalendarioHelper.php'; ?>
              <details class="cal" style="display:inline-block;position:relative">
                <summary class="btn-icon" title="Agregar a Google Calendar" style="cursor:pointer;list-style:none"><?= ico('calendario') ?></summary>
                <div style="position:absolute;z-index:5;right:0;background:#fff;border:1px solid #ccc;border-radius:8px;padding:8px;min-width:220px;text-align:left;font-size:13px">
                  <?php foreach (CalendarioHelper::eventosPeriodo($p) as $ev): ?>
                    <a target="_blank" rel="noopener" style="display:block;padding:3px 0"
                       href="<?= e(CalendarioHelper::urlGoogle($ev['titulo'], (string)$ev['fecha'], $ev['detalle'])) ?>"><?= e($ev['titulo']) ?></a>
                  <?php endforeach; ?>
                  <a style="display:block;padding:3px 0;border-top:1px solid #eee;margin-top:4px"
                     href="<?= BASE_URL ?>/ajax/calendario.php?periodo=<?= (int)$p['id'] ?>"><?= ico('descargar') ?> Descargar todo (.ics)</a>
                </div>
              </details>
              <?php if (!$cerrado && !$activo): ?>
              <form method="post" action="<?= $u ?>&accion=activar" data-confirm="¿Activar el periodo <?= e($p['nombre']) ?>? Las nuevas matrículas se registrarán en él.">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button class="btn-icon btn-pay" title="Activar" aria-label="Activar"><?= ico('ok') ?></button>
              </form>
              <?php endif; ?>
              <?php if (!$cerrado): ?>
              <form method="post" action="<?= $u ?>&accion=cerrar" data-confirm="¿Cerrar el periodo <?= e($p['nombre']) ?>? No podrá volver a activarse.">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button class="btn-icon btn-del" title="Cerrar periodo" aria-label="Cerrar periodo"><?= ico('candado') ?></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$lista): ?><tr><td colspan="9" class="empty">Aún no hay periodos. Cree el primero.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

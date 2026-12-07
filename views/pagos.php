<?php
/**
 * Módulo Pagos del estudiante.
 * @var array      $estudiantes  Matrículas (para el selector)
 * @var array      $lista        Pagos
 * @var array      $resumen      hoy / mes / total / n
 * @var array|null $estSel       Estudiante filtrado (estado de cuenta)
 * @var float      $totalSel     Total pagado por ese estudiante
 * @var int|null   $ultimoRecibo ID del último pago registrado
 * @var string     $csrf         Token CSRF
 * @var bool       $esAdmin      ¿Es administrador?
 * @var array|null $finSel       Estado financiero (cuotas) del estudiante filtrado
 * @var array      $morosos      [matricula_id => deuda vencida]
 * @var array      $anulados     Pagos anulados (solo administrador)
 */
$u = BASE_URL . '/index.php?modulo=pagos';
$preId = $estSel ? (int)$estSel['id'] : 0;
?>
<section class="kpis kpis-3">
  <article class="kpi"><span class="kpi-ico c2"><?= ico('dinero') ?></span><div><div class="kpi-num"><?= soles($resumen['hoy']) ?></div><div class="kpi-lbl">Ingresos de hoy</div></div></article>
  <article class="kpi"><span class="kpi-ico c3"><?= ico('calendario') ?></span><div><div class="kpi-num"><?= soles($resumen['mes']) ?></div><div class="kpi-lbl">Ingresos del mes</div></div></article>
  <article class="kpi"><span class="kpi-ico c4"><?= ico('banco') ?></span><div><div class="kpi-num"><?= soles($resumen['total']) ?></div><div class="kpi-lbl">Total recaudado · <?= (int)$resumen['n'] ?> pagos</div></div></article>
</section>

<?php if ($ultimoRecibo): ?>
  <div class="alert alert-ok">Pago registrado. <a class="link" target="_blank" href="<?= $u ?>&accion=recibo&id=<?= (int)$ultimoRecibo ?>"><?= ico('recibo') ?> Ver / imprimir recibo <?= e(nro_recibo((int)$ultimoRecibo)) ?></a></div>
<?php endif; ?>

<div class="grid2">
  <section class="card">
    <h2>Registrar Pago</h2>
    <form method="post" action="<?= $u ?>&accion=guardar">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <label>Estudiante
        <input type="text" id="filtroEst" class="mb" placeholder="Filtrar por DNI o nombre…" autocomplete="off">
        <select name="estudiante_id" id="estSelect" required>
          <option value="">Seleccione un estudiante…</option>
          <?php foreach ($estudiantes as $f): ?>
            <option value="<?= (int)$f['id'] ?>"<?= $preId === (int)$f['id'] ? ' selected' : '' ?>><?= isset($morosos[(int)$f['id']]) ? '[Moroso] ' : '' ?><?= e($f['dni'] . ' — ' . $f['apellido'] . ', ' . $f['nombre'] . ' · ' . $f['carrera'] . ' · ' . $f['semestre']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="row2">
        <label>Concepto<select name="concepto" required><?= opciones(CONCEPTOS) ?></select></label>
        <label>Método de pago<select name="metodo" required><?= opciones(METODOS) ?></select></label>
      </div>
      <div class="row2">
        <label>Monto (S/)<input type="number" name="monto" step="0.01" min="0.01" max="100000" required placeholder="0.00"></label>
        <label>Fecha de pago<input type="date" name="fecha" required value="<?= date('Y-m-d') ?>"></label>
      </div>
      <label>Observación (opcional)<input type="text" name="observacion" maxlength="255" placeholder="Ej.: Pensión de octubre"></label>
      <button class="btn btn-primary btn-block" type="submit">Registrar pago</button>
    </form>
  </section>

  <section class="card">
    <div class="card-head">
      <h2>Historial de Pagos <span class="badge" id="contador"><?= count($lista) ?></span></h2>
      <div class="actions">
        <a class="btn btn-pdf" id="btnPdf" href="<?= $u ?>&accion=exportar&formato=pdf" target="_blank">PDF</a>
        <a class="btn btn-xls" id="btnExcel" href="<?= $u ?>&accion=exportar&formato=excel">Excel</a>
      </div>
    </div>

    <?php if ($finSel): ?>
      <div class="alert <?= $finSel['moroso'] ? 'alert-error' : 'alert-ok' ?>">
        <?php if ($finSel['moroso']): ?><?= ico('alerta') ?> <strong>Moroso:</strong> deuda vencida de <strong><?= soles($finSel['deuda_vencida']) ?></strong> (<?= (int)$finSel['dias_atraso'] ?> días de atraso).
        <?php else: ?><?= ico('ok') ?> Al día en sus pensiones. Saldo total del cronograma: <?= soles($finSel['saldo']) ?>.<?php endif; ?>
        <div class="mt"><?php foreach ($finSel['cuotas'] as $c): ?><span class="cuota-chip est-<?= $c['estado'] === 'PAGADA' ? 'aprobado' : ($c['estado'] === 'VENCIDA' ? 'desaprobado' : 'cursando') ?>"><?= $c['numero'] > 0 ? 'Pensión ' . (int)$c['numero'] : 'Matrícula' ?> · <?= e(fecha_es($c['fecha_vencimiento'])) ?> · <?= $c['saldo'] > 0 ? 'debe ' . soles($c['saldo']) : 'pagada' ?></span> <?php endforeach; ?></div>
      </div>
    <?php endif; ?>
    <?php if ($estSel): ?>
      <div class="cuenta">
        <div><strong>Estado de cuenta:</strong> <?= e($estSel['nombre'] . ' ' . $estSel['apellido']) ?> · DNI <?= e($estSel['dni']) ?><br>
          <small class="mut"><?= e($estSel['carrera'] . ' · ' . $estSel['semestre']) ?></small></div>
        <div class="cuenta-total"><?= soles($totalSel) ?><small>total pagado</small></div>
        <a class="btn btn-outline" href="<?= $u ?>">Ver todos los pagos</a>
      </div>
    <?php endif; ?>

    <div class="search">
      <input type="text" id="buscar" inputmode="numeric" maxlength="8" placeholder="Buscar por DNI…">
      <button type="button" class="btn btn-outline" id="verTodos">Ver Todos</button>
    </div>
    <div class="table-wrap">
      <table id="tabla">
        <thead><tr><th>Recibo</th><th>Fecha</th><th>Estudiante</th><th>Concepto</th><th>Método</th><th class="num">Monto</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $p): ?>
          <tr data-dni="<?= e($p['dni']) ?>" data-monto="<?= e($p['monto']) ?>">
            <td><?= e(nro_recibo((int)$p['id'])) ?></td>
            <td><?= e(fecha_es($p['fecha_pago'])) ?></td>
            <td><a class="link" href="<?= $u ?>&estudiante=<?= (int)$p['estudiante_id'] ?>"><strong><?= e($p['nombre'] . ' ' . $p['apellido']) ?></strong></a><br><small class="mut"><?= e($p['dni']) ?></small></td>
            <td><?= e($p['concepto']) ?><?php if ($p['observacion']): ?><br><small class="mut"><?= e($p['observacion']) ?></small><?php endif; ?></td>
            <td><span class="pill"><?= e($p['metodo']) ?></span></td>
            <td class="num"><strong><?= soles($p['monto']) ?></strong></td>
            <td class="acc">
              <a class="btn-icon btn-pay" title="Recibo" target="_blank" href="<?= $u ?>&accion=recibo&id=<?= (int)$p['id'] ?>"><?= ico('recibo') ?></a>
              <?php if ($esAdmin): ?>
              <form method="post" action="<?= $u ?>&accion=anular" data-motivo="Motivo de la anulación del pago <?= e(nro_recibo((int)$p['id'])) ?> de <?= e(soles($p['monto'])) ?>:">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="motivo" value="">
                <button class="btn-icon btn-del" title="Anular pago" aria-label="Anular pago"><?= ico('eliminar') ?></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
          <tr id="sinResultados"><td colspan="7" class="empty">No hay pagos para mostrar.</td></tr>
        </tbody>
        <tfoot><tr><td colspan="5" class="num">Total mostrado:</td><td class="num"><strong id="totalVisible">S/ 0.00</strong></td><td></td></tr></tfoot>
      </table>
    </div>
  </section>
</div>

<?php if ($esAdmin && $anulados): ?>
<section class="card">
  <div class="card-head"><h2>Pagos anulados (auditoría) <span class="badge"><?= count($anulados) ?></span></h2></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Recibo</th><th>Estudiante</th><th>Concepto</th><th class="num">Monto</th><th>Motivo</th><th>Anulado por</th></tr></thead>
    <tbody>
    <?php foreach ($anulados as $p): ?>
      <tr class="fila-anulada"><td><a class="link" target="_blank" href="<?= $u ?>&accion=recibo&id=<?= (int)$p['id'] ?>"><?= e(nro_recibo((int)$p['id'])) ?></a></td>
        <td><?= e($p['nombre'] . ' ' . $p['apellido']) ?><br><small class="mut"><?= e($p['dni']) ?></small></td><td><?= e($p['concepto']) ?></td>
        <td class="num"><?= soles($p['monto']) ?></td><td><?= e($p['anulado_motivo']) ?></td>
        <td><?= e($p['anulado_por']) ?><br><small class="mut"><?= e(fecha_es($p['anulado_en'])) ?></small></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>

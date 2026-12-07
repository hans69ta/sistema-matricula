<?php
/**
 * Trámites y documentos oficiales.
 * @var array $lista @var string $dniFiltro @var array $carreras @var int|null $ultimoTramite @var array $old @var string $csrf @var bool $esAdmin
 */
$u = BASE_URL . '/index.php?modulo=tramites';
?>
<?php if ($ultimoTramite): ?>
  <div class="alert alert-ok">Documento emitido. <a class="link" target="_blank" href="<?= $u ?>&accion=ver&id=<?= (int)$ultimoTramite ?>"><?= ico('tramites') ?> Ver / imprimir / guardar como PDF</a></div>
<?php endif; ?>
<div class="grid2">
  <section class="card">
    <h2>Emitir documento</h2>
    <form method="post" action="<?= $u ?>&accion=emitir" id="formTramite">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <label>DNI del alumno<input type="text" name="dni" required inputmode="numeric" maxlength="8" pattern="\d{8}" title="8 dígitos" value="<?= e($old['dni'] ?? $dniFiltro) ?>"></label>
      <label>Tipo de documento
        <select name="tipo" id="tipoTramite" required>
          <?php foreach (TIPOS_TRAMITE as $k => $t): ?><option value="<?= $k ?>"<?= ($old['tipo'] ?? '') === $k ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </label>
      <div id="camposModular" hidden>
        <div class="row2">
          <label>Módulo<select name="modulo"><?php foreach (MODULOS_SEMESTRES as $m => [$d, $h]): ?><option value="<?= e($m) ?>"><?= e($m) ?> (<?= e(SEMESTRES[$d - 1] . ' a ' . SEMESTRES[$h - 1]) ?>)</option><?php endforeach; ?></select></label>
          <label>Carrera<select name="carrera"><option value="">La de su última matrícula</option><?php foreach ($carreras as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
        </div>
        <p class="hint">Solo se emite si el alumno aprobó todas las unidades didácticas del módulo.</p>
      </div>
      <h3 class="sub">Cobro (opcional)</h3>
      <div class="row2">
        <label>Monto (S/)<input type="number" name="monto" step="0.01" min="0" max="10000" value="0"></label>
        <label>Método<select name="metodo"><?= opciones(METODOS) ?></select></label>
      </div>
      <p class="hint">Si el monto es mayor a 0 se registra un pago «Constancia / Certificado» con su recibo.</p>
      <?php if ($esAdmin): ?><label class="check"><input type="checkbox" name="forzar" value="1"> Emitir aunque tenga deuda vencida (solo administrador)</label><?php endif; ?>
      <button class="btn btn-primary btn-block" type="submit">Emitir documento</button>
    </form>
    <?php if (BLOQUEAR_TRAMITE_MOROSO): ?><p class="hint"><?= ico('candado') ?> Los alumnos con deuda vencida no pueden recibir documentos hasta regularizarla.</p><?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head"><h2>Documentos emitidos <span class="badge"><?= count($lista) ?></span></h2></div>
    <form method="get" action="<?= BASE_URL ?>/index.php" class="search">
      <input type="hidden" name="modulo" value="tramites">
      <input type="text" name="dni" inputmode="numeric" maxlength="8" value="<?= e($dniFiltro) ?>" placeholder="Filtrar por DNI…">
      <button class="btn btn-outline" type="submit">Filtrar</button>
    </form>
    <div class="table-wrap"><table>
      <thead><tr><th>N.º</th><th>Fecha</th><th>Alumno</th><th>Documento</th><th>Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($lista as $t): ?>
        <tr class="<?= $t['anulado'] ? 'fila-anulada' : '' ?>">
          <td><?= e(nro_tramite((int)$t['anio'], (int)$t['numero'])) ?></td>
          <td><?= e(fecha_es($t['emitido_en'])) ?></td>
          <td><strong><?= e($t['apellido'] . ', ' . $t['nombre']) ?></strong><br><small class="mut"><?= e($t['dni']) ?></small></td>
          <td><?= e(TIPOS_TRAMITE[$t['tipo']] ?? $t['tipo']) ?><?= $t['anulado'] ? '<br><span class="pill est-desaprobado">Anulado</span> <small class="mut">' . e($t['anulado_motivo']) . '</small>' : '' ?></td>
          <td class="acc">
            <a class="btn-icon btn-pay" title="Ver / imprimir" target="_blank" href="<?= $u ?>&accion=ver&id=<?= (int)$t['id'] ?>"><?= ico('tramites') ?></a>
            <?php if ($esAdmin && !$t['anulado']): ?>
            <form method="post" action="<?= $u ?>&accion=anular" data-motivo="Motivo de la anulación del documento <?= e(nro_tramite((int)$t['anio'], (int)$t['numero'])) ?>:">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="motivo" value="">
              <button class="btn-icon btn-del" title="Anular documento" aria-label="Anular documento"><?= ico('eliminar') ?></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$lista): ?><tr><td colspan="5" class="empty">No hay documentos emitidos.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</div>

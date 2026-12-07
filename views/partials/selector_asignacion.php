<?php
/**
 * Selector de periodo + unidad didáctica (notas y asistencia).
 * @var array  $periodos      Periodos
 * @var int    $periodoSel    Periodo elegido
 * @var array  $asignaciones  Asignaciones disponibles para el usuario
 * @var array|null $asig      Asignación elegida
 * @var string $moduloActual  notas | asistencia
 * @var bool   $esAdmin
 */
?>
<form method="get" action="<?= BASE_URL ?>/index.php" class="filtro-periodo selector-asig">
  <input type="hidden" name="modulo" value="<?= e($moduloActual) ?>">
  <label>Periodo académico
    <select name="periodo" class="auto-submit">
      <?php foreach ($periodos as $per): ?>
        <option value="<?= (int)$per['id'] ?>"<?= (int)$per['id'] === (int)$periodoSel ? ' selected' : '' ?>><?= e($per['nombre']) ?><?= $per['activo'] ? ' (activo)' : '' ?><?= $per['cerrado'] ? ' · cerrado' : '' ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Unidad didáctica
    <select name="asignacion" class="auto-submit">
      <option value="">Seleccione…</option>
      <?php foreach ($asignaciones as $a): ?>
        <option value="<?= (int)$a['id'] ?>"<?= $asig && (int)$asig['id'] === (int)$a['id'] ? ' selected' : '' ?>><?= e($a['carrera'] . ' · ' . $a['semestre'] . ' · ' . $a['nombre_curso']) ?><?= $esAdmin ? e(' — ' . $a['doc_apellido']) : '' ?></option>
      <?php endforeach; ?>
    </select>
  </label>
</form>
<?php if (!$asignaciones): ?>
  <div class="alert alert-info">No hay unidades didácticas asignadas<?= $esAdmin ? ' en este periodo. Asígnelas en el módulo Docentes.' : ' a su usuario en este periodo. Consulte con la administración.' ?></div>
<?php endif; ?>

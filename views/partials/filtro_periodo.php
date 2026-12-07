<?php
/**
 * Filtro por periodo académico (se incluye en Inicio y Matrículas).
 * @var array    $periodos     Todos los periodos
 * @var int|null $periodoSel   Periodo seleccionado (null = todos)
 * @var string   $moduloActual Módulo actual
 */
?>
<form method="get" action="<?= BASE_URL ?>/index.php" class="filtro-periodo">
  <input type="hidden" name="modulo" value="<?= e($moduloActual) ?>">
  <label>Periodo académico
    <select name="periodo" class="auto-submit">
      <option value="todos"<?= $periodoSel === null ? ' selected' : '' ?>>Todos los periodos</option>
      <?php foreach ($periodos as $per): ?>
        <option value="<?= (int)$per['id'] ?>"<?= $periodoSel === (int)$per['id'] ? ' selected' : '' ?>><?= e($per['nombre']) ?><?= $per['activo'] ? ' (activo)' : '' ?><?= $per['cerrado'] ? ' · cerrado' : '' ?></option>
      <?php endforeach; ?>
    </select>
  </label>
</form>

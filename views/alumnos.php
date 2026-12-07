<?php
/**
 * Módulo Alumnos: ficha única de cada persona.
 * @var array      $lista Alumnos con conteo de matrículas
 * @var array|null $edit  Alumno en edición
 * @var array      $old   Datos previos del formulario (si hubo error)
 * @var string     $csrf  Token CSRF
 * @var array|null $acceso Clave temporal recién generada para el portal (se muestra una sola vez)
 */
$u = BASE_URL . '/index.php?modulo=alumnos';
$v = fn(string $k): string => (string)($old[$k] ?? $edit[$k] ?? '');
$editId = (int)($edit['id'] ?? 0);
?>
<?php if ($acceso): ?>
  <div class="alert alert-info acceso-temp">
    <?= ico('llave') ?> <strong>Acceso al portal de <?= e($acceso['nombre']) ?></strong><br>
    Usuario (DNI): <code><?= e($acceso['dni']) ?></code> · Clave temporal: <code><?= e($acceso['clave']) ?></code><br>
    <small>Entregue estos datos al alumno. La clave se muestra una sola vez y deberá cambiarla en su primer ingreso. Portal: <?= e((isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . BASE_URL) ?>/portal/</small>
  </div>
<?php endif; ?>
<div class="grid2">
  <section class="card">
    <h2><?= $editId ? 'Editar Alumno' : 'Nuevo Alumno' ?></h2>
    <form method="post" action="<?= $u ?>&accion=guardar" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= $editId ?>">
      <label>DNI<input type="text" name="dni" required inputmode="numeric" maxlength="8" pattern="\d{8}" title="8 dígitos" value="<?= e($v('dni')) ?>"></label>
      <div class="row2">
        <label>Nombres<input type="text" name="nombre" required maxlength="80" value="<?= e($v('nombre')) ?>"></label>
        <label>Apellidos<input type="text" name="apellido" required maxlength="80" value="<?= e($v('apellido')) ?>"></label>
      </div>
      <div class="row2">
        <label>Fecha de nacimiento<input type="date" name="fecha_nacimiento" max="<?= date('Y-m-d') ?>" value="<?= e($v('fecha_nacimiento')) ?>"></label>
        <label>Sexo
          <select name="sexo">
            <option value="">—</option>
            <option value="M"<?= $v('sexo') === 'M' ? ' selected' : '' ?>>Masculino</option>
            <option value="F"<?= $v('sexo') === 'F' ? ' selected' : '' ?>>Femenino</option>
          </select>
        </label>
      </div>
      <div class="row2">
        <label>Teléfono<input type="text" name="telefono" maxlength="25" value="<?= e($v('telefono')) ?>"></label>
        <label>Correo<input type="text" name="correo" maxlength="120" value="<?= e($v('correo')) ?>"></label>
      </div>
      <label>Dirección<input type="text" name="direccion" maxlength="255" value="<?= e($v('direccion')) ?>"></label>
      <div class="row2">
        <label>Apoderado / contacto de emergencia<input type="text" name="apoderado_nombre" maxlength="120" value="<?= e($v('apoderado_nombre')) ?>"></label>
        <label>Teléfono del apoderado<input type="text" name="apoderado_telefono" maxlength="25" value="<?= e($v('apoderado_telefono')) ?>"></label>
      </div>
      <button class="btn btn-primary btn-block" type="submit"><?= $editId ? 'Guardar cambios' : 'Registrar alumno' ?></button>
      <?php if ($editId): ?><a class="btn btn-outline btn-block mt" href="<?= $u ?>">Cancelar edición</a><?php endif; ?>
    </form>
  </section>

  <section class="card">
    <div class="card-head"><h2>Alumnos registrados <span class="badge"><?= count($lista) ?></span></h2></div>
    <div class="search"><input type="text" id="buscarAlumno" placeholder="Buscar por DNI o nombre…"></div>
    <div class="table-wrap">
      <table id="tablaAlumnos">
        <thead><tr><th>DNI</th><th>Alumno</th><th>Contacto</th><th>Apoderado</th><th>Matrículas</th><th>Acción</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $a): ?>
          <tr data-buscar="<?= e(mb_strtolower($a['dni'] . ' ' . $a['nombre'] . ' ' . $a['apellido'])) ?>">
            <td><?= e($a['dni']) ?></td>
            <td><strong><?= e($a['apellido'] . ', ' . $a['nombre']) ?></strong><?php if ($a['fecha_nacimiento']): ?><br><small class="mut">Nac. <?= e(fecha_es($a['fecha_nacimiento'])) ?></small><?php endif; ?></td>
            <td><?= e($a['telefono'] ?? '') ?><?php if ($a['correo']): ?><br><small class="mut"><?= e($a['correo']) ?></small><?php endif; ?></td>
            <td><?= e($a['apoderado_nombre'] ?? '—') ?><?php if ($a['apoderado_telefono']): ?><br><small class="mut"><?= e($a['apoderado_telefono']) ?></small><?php endif; ?></td>
            <td><span class="pill"><?= (int)$a['matriculas'] ?></span></td>
            <td class="acc">
              <a class="btn-icon btn-edit" title="Editar" href="<?= $u ?>&editar=<?= (int)$a['id'] ?>"><?= ico('editar') ?></a>
              <a class="btn-icon btn-pay" title="Ver kardex" href="<?= BASE_URL ?>/index.php?modulo=kardex&alumno=<?= (int)$a['id'] ?>"><?= ico('kardex') ?></a>
              <form method="post" action="<?= $u ?>&accion=acceso" data-confirm="<?= $a['tiene_acceso'] ? '¿Reiniciar la clave del portal de este alumno?' : '¿Generar el acceso al portal para este alumno?' ?>">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                <button class="btn-icon" title="<?= $a['tiene_acceso'] ? 'Reiniciar clave del portal' : 'Generar acceso al portal' ?>" aria-label="Acceso al portal"><?= ico($a['tiene_acceso'] ? 'refrescar' : 'llave') ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
          <tr id="sinAlumnos" <?= $lista ? 'hidden' : '' ?>><td colspan="6" class="empty">No hay alumnos para mostrar.</td></tr>
        </tbody>
      </table>
    </div>
  </section>
</div>

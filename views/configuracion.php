<?php
/**
 * Configuración institucional (solo ADMIN).
 * @var array  $inst Datos institucionales
 * @var string $csrf Token CSRF
 */
$logo = logo_url($inst);
?>
<section class="card" style="max-width:760px">
  <h2>Datos de la institución</h2>
  <form method="post" action="<?= BASE_URL ?>/index.php?modulo=configuracion&accion=guardar" enctype="multipart/form-data" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <label>Nombre de la institución<input type="text" name="nombre" required minlength="3" maxlength="150" value="<?= e($inst['nombre']) ?>"></label>
    <div class="row2">
      <label>Código modular<input type="text" name="codigo_modular" maxlength="30" value="<?= e($inst['codigo_modular']) ?>"></label>
      <label>Director(a)<input type="text" name="director" maxlength="100" value="<?= e($inst['director']) ?>"></label>
    </div>
    <label>Dirección<input type="text" name="direccion" maxlength="200" value="<?= e($inst['direccion']) ?>"></label>
    <div class="row2">
      <label>Teléfono<input type="text" name="telefono" maxlength="25" value="<?= e($inst['telefono']) ?>"></label>
      <label>Correo<input type="text" name="correo" maxlength="120" value="<?= e($inst['correo']) ?>"></label>
    </div>
    <label>Logo (PNG, JPG, GIF o WEBP · máx. 2 MB)
      <input type="file" name="logo" accept="image/png,image/jpeg,image/gif,image/webp">
    </label>
    <?php if ($logo): ?><p class="hint">Logo actual:</p><img src="<?= e($logo) ?>" alt="Logo actual" style="max-height:80px;margin-bottom:14px"><?php endif; ?>
    <button class="btn btn-primary" type="submit">Guardar configuración</button>
  </form>
</section>

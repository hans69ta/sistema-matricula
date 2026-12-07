<?php
/**
 * Panel de Control (solo administradores).
 * @var string $tab            'cursos' | 'usuarios'
 * @var array  $carreras       Carreras existentes
 * @var string $fCarrera       Filtro de carrera
 * @var string $fSemestre      Filtro de semestre
 * @var array  $cursosLista    Unidades didácticas
 * @var array  $usuariosLista  Usuarios
 * @var array  $usuario        Usuario en sesión
 * @var string $csrf           Token CSRF
 */
$u = BASE_URL . '/index.php?modulo=panel';
?>
<nav class="tabs">
  <a href="<?= $u ?>&tab=cursos" class="<?= $tab === 'cursos' ? 'active' : '' ?>"><?= ico('kardex') ?> Unidades Didácticas</a>
  <a href="<?= $u ?>&tab=usuarios" class="<?= $tab === 'usuarios' ? 'active' : '' ?>"><?= ico('usuario') ?> Usuarios</a>
</nav>

<?php if ($tab === 'cursos'): ?>
<div class="grid2">
  <section class="card">
    <h2>Añadir Unidad Didáctica</h2>
    <form method="post" action="<?= $u ?>&accion=curso_agregar">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <label>Carrera profesional
        <input type="text" name="carrera" list="listaCarreras" required maxlength="100" placeholder="Elija o escriba una carrera nueva" value="<?= e($fCarrera) ?>">
        <datalist id="listaCarreras"><?php foreach ($carreras as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
        <small class="hint">Para crear una carrera nueva, escriba su nombre y agregue su primera unidad.</small>
      </label>
      <label>Semestre
        <select name="semestre" required><?= opciones(SEMESTRES, $fSemestre) ?></select>
      </label>
      <label>Nombre de la unidad didáctica
        <input type="text" name="nombre" required minlength="3" maxlength="150" placeholder="Ej.: Programación Web">
      </label>
      <label>Créditos
        <input type="number" name="creditos" min="1" max="10" value="3" required>
      </label>
      <button class="btn btn-primary btn-block" type="submit">Agregar unidad didáctica</button>
    </form>
  </section>

  <section class="card">
    <div class="card-head"><h2>Catálogo de unidades <span class="badge"><?= count($cursosLista) ?></span></h2></div>
    <form method="get" action="<?= BASE_URL ?>/index.php" class="filtros">
      <input type="hidden" name="modulo" value="panel"><input type="hidden" name="tab" value="cursos">
      <select name="carrera" class="auto-submit">
        <option value="">Todas las carreras</option>
        <?= opciones($carreras, $fCarrera) ?>
      </select>
      <select name="semestre" class="auto-submit">
        <option value="">Todos los semestres</option>
        <?= opciones(SEMESTRES, $fSemestre) ?>
      </select>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Carrera</th><th>Semestre</th><th>Unidad didáctica</th><th>Cr.</th><th>Acción</th></tr></thead>
        <tbody>
        <?php foreach ($cursosLista as $c): ?>
          <tr>
            <td><?= e($c['carrera']) ?></td>
            <td><?= e($c['semestre']) ?></td>
            <td><strong><?= e($c['nombre_curso']) ?></strong></td>
            <td><span class="pill"><?= (int)$c['creditos'] ?></span></td>
            <td class="acc">
              <form method="post" action="<?= $u ?>&accion=curso_eliminar" data-confirm="¿Eliminar «<?= e($c['nombre_curso']) ?>» de <?= e($c['carrera']) ?> (<?= e($c['semestre']) ?>)? Las matrículas ya registradas conservan su detalle.">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <input type="hidden" name="f_carrera" value="<?= e($fCarrera) ?>">
                <input type="hidden" name="f_semestre" value="<?= e($fSemestre) ?>">
                <button class="btn-icon btn-del" title="Eliminar" aria-label="Eliminar"><?= ico('eliminar') ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$cursosLista): ?><tr><td colspan="5" class="empty">No hay unidades didácticas con ese filtro.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php else: ?>
<div class="grid2">
  <section class="card">
    <h2>Nuevo Usuario</h2>
    <form method="post" action="<?= $u ?>&accion=usuario_agregar" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <label>Nombre completo<input type="text" name="nombre" required minlength="3" maxlength="100"></label>
      <label>Usuario<input type="text" name="usuario" required minlength="3" maxlength="50" pattern="[A-Za-z0-9._\-]{3,50}" title="Letras, números, punto y guion"></label>
      <label>Contraseña<input type="password" name="password" required minlength="6" placeholder="Mínimo 6 caracteres"></label>
      <label>Rol
        <select name="rol" required><option value="PERSONAL">PERSONAL (matrículas y pagos)</option><option value="ADMIN">ADMIN (acceso total)</option></select>
      </label>
      <button class="btn btn-primary btn-block" type="submit">Crear usuario</button>
    </form>
  </section>

  <section class="card">
    <div class="card-head"><h2>Usuarios del sistema <span class="badge"><?= count($usuariosLista) ?></span></h2></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Nueva contraseña</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($usuariosLista as $x): ?>
          <tr>
            <td><strong><?= e($x['nombre']) ?></strong></td>
            <td><?= e($x['usuario']) ?></td>
            <td><span class="pill<?= $x['rol'] === 'ADMIN' ? ' pill-all' : '' ?>"><?= e($x['rol']) ?></span></td>
            <td>
              <form method="post" action="<?= $u ?>&accion=usuario_clave" class="inline" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
                <input type="password" name="password" required minlength="6" placeholder="Nueva contraseña">
                <button class="btn btn-outline" type="submit">Cambiar</button>
              </form>
            </td>
            <td class="acc">
              <?php if ((int)$x['id'] !== (int)$usuario['id']): ?>
              <form method="post" action="<?= $u ?>&accion=usuario_eliminar" data-confirm="¿Eliminar al usuario «<?= e($x['usuario']) ?>»?">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
                <button class="btn-icon btn-del" title="Eliminar" aria-label="Eliminar"><?= ico('eliminar') ?></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php endif; ?>

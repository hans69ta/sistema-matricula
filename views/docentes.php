<?php
/**
 * Docentes y asignación de unidades didácticas.
 * @var array $docentes @var array $periodos @var int $periodoSel @var array $asignaciones @var array $carreras @var string $csrf
 */
$u = BASE_URL . '/index.php?modulo=docentes';
$docActivos = array_filter($docentes, fn($d) => (int)$d['activo'] === 1);
?>
<div class="grid2">
  <section class="card">
    <h2>Nuevo docente</h2>
    <form method="post" action="<?= $u ?>&accion=guardar" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <label>DNI<input type="text" name="dni" required inputmode="numeric" maxlength="8" pattern="\d{8}" title="8 dígitos"></label>
      <div class="row2">
        <label>Nombres<input type="text" name="nombre" required maxlength="80"></label>
        <label>Apellidos<input type="text" name="apellido" required maxlength="80"></label>
      </div>
      <div class="row2">
        <label>Correo<input type="text" name="correo" maxlength="120"></label>
        <label>Teléfono<input type="text" name="telefono" maxlength="25"></label>
      </div>
      <h3 class="sub">Acceso al sistema</h3>
      <div class="row2">
        <label>Usuario<input type="text" name="usuario" required maxlength="50" autocomplete="off"></label>
        <label>Contraseña (mín. 8)<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Registrar docente</button>
    </form>
  </section>

  <section class="card">
    <div class="card-head"><h2>Docentes <span class="badge"><?= count($docentes) ?></span></h2></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Docente</th><th>Usuario</th><th>Cursos</th><th>Nueva contraseña</th></tr></thead>
      <tbody>
      <?php foreach ($docentes as $d): ?>
        <tr>
          <td><strong><?= e($d['apellido'] . ', ' . $d['nombre']) ?></strong><br><small class="mut"><?= e($d['dni']) ?></small></td>
          <td><?= e($d['usuario'] ?? '—') ?></td>
          <td><span class="pill"><?= (int)$d['asignaciones'] ?></span></td>
          <td>
            <?php if ($d['usuario_id']): ?>
            <form method="post" action="<?= $u ?>&accion=clave" class="row-inline">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
              <input type="password" name="password" minlength="8" required placeholder="mín. 8" autocomplete="new-password">
              <button class="btn btn-outline btn-sm" type="submit">Cambiar</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$docentes): ?><tr><td colspan="4" class="empty">Aún no hay docentes registrados.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</div>

<section class="card">
  <div class="card-head"><h2>Asignación de unidades didácticas</h2>
    <form method="get" action="<?= BASE_URL ?>/index.php" class="filtro-periodo">
      <input type="hidden" name="modulo" value="docentes">
      <label>Periodo<select name="periodo" class="auto-submit">
        <?php foreach ($periodos as $per): ?><option value="<?= (int)$per['id'] ?>"<?= (int)$per['id'] === (int)$periodoSel ? ' selected' : '' ?>><?= e($per['nombre']) ?><?= $per['activo'] ? ' (activo)' : '' ?><?= $per['cerrado'] ? ' · cerrado' : '' ?></option><?php endforeach; ?>
      </select></label>
    </form>
  </div>
  <form method="post" action="<?= $u ?>&accion=asignar" class="asignar-form" id="formAsignar" data-url="<?= BASE_URL ?>/ajax/get_cursos.php">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="periodo_id" value="<?= (int)$periodoSel ?>">
    <label>Docente<select name="docente_id" required><option value="">Seleccione…</option>
      <?php foreach ($docActivos as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['apellido'] . ', ' . $d['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Carrera<select id="asigCarrera"><option value="">Seleccione…</option><?php foreach ($carreras as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
    <label>Semestre<select id="asigSemestre"><option value="">Seleccione…</option><?php foreach (SEMESTRES as $s): ?><option><?= e($s) ?></option><?php endforeach; ?></select></label>
    <label>Unidad didáctica<select name="curso_id" id="asigCurso" required><option value="">Elija carrera y semestre</option></select></label>
    <button class="btn btn-primary" type="submit">Asignar</button>
  </form>
  <div class="table-wrap mt"><table>
    <thead><tr><th>Carrera</th><th>Semestre</th><th>Unidad didáctica</th><th>Docente</th><th>Acción</th></tr></thead>
    <tbody>
    <?php foreach ($asignaciones as $a): ?>
      <tr>
        <td><?= e($a['carrera']) ?></td><td><?= e($a['semestre']) ?></td><td><?= e($a['nombre_curso']) ?></td>
        <td><?= e($a['doc_apellido'] . ', ' . $a['doc_nombre']) ?></td>
        <td class="acc"><?php if (!(int)$a['cerrado']): ?>
          <form method="post" action="<?= $u ?>&accion=desasignar" data-confirm="¿Retirar esta asignación?">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="periodo_id" value="<?= (int)$periodoSel ?>">
            <button class="btn-icon btn-del" title="Retirar asignación" aria-label="Retirar asignación"><?= ico('eliminar') ?></button>
          </form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$asignaciones): ?><tr><td colspan="5" class="empty">No hay asignaciones en este periodo.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<?php
/**
 * Módulo Matrículas: formulario (nueva / editar), cambio de estado y listado.
 * @var array       $lista       Matrículas
 * @var array       $carreras    Carreras disponibles
 * @var array       $periodos    Periodos académicos
 * @var int|null    $periodoSel  Periodo seleccionado (null = todos)
 * @var string|null $bloqueo     Motivo por el que no se puede matricular (o null)
 * @var array|null  $periodoActivo Periodo activo
 * @var array       $old         Datos previos del formulario
 * @var string      $csrf        Token CSRF
 * @var bool        $esAdmin     ¿Es administrador?
 */
$u = BASE_URL . '/index.php?modulo=matriculas';
$pp = $periodoSel === null ? 'todos' : (string)$periodoSel;
$clasesEstado = ['MATRICULADO' => 'pill-all', 'RESERVA' => 'pill-warn', 'RETIRADO' => 'pill-bad', 'EGRESADO' => 'pill-info'];
require __DIR__ . '/partials/filtro_periodo.php';
?>
<?php if ($bloqueo): ?>
  <div class="alert alert-error"><?= ico('alerta') ?> <?= e($bloqueo) ?> Aún puede editar matrículas existentes.</div>
<?php elseif ($periodoActivo): ?>
  <div class="alert alert-info">Las nuevas matrículas se registran en el periodo <strong><?= e($periodoActivo['nombre']) ?></strong> · cierre de matrícula: <strong><?= e(fecha_es($periodoActivo['fecha_cierre_matricula'])) ?></strong></div>
<?php endif; ?>

<div class="grid2">
  <div class="stack">
    <section class="card">
      <h2 id="formTitulo">Nueva Matrícula</h2>
      <form id="formMatricula" method="post" action="<?= $u ?>&accion=guardar"
            data-url="<?= BASE_URL ?>/ajax/get_cursos.php" data-alumno="<?= BASE_URL ?>/ajax/get_alumno.php"
            data-guardar="<?= $u ?>&accion=guardar" data-editar="<?= $u ?>&accion=actualizar"
            data-bloqueo="<?= e($bloqueo ?? '') ?>">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" id="editId" value="">
        <label>DNI
          <input type="text" id="dni" name="dni" required inputmode="numeric" maxlength="8" pattern="\d{8}"
                 title="8 dígitos numéricos" placeholder="8 dígitos" value="<?= e($old['dni'] ?? '') ?>">
          <small id="dniHint" class="hint"></small>
        </label>
        <div class="row2">
          <label>Nombre<input type="text" name="nombre" id="nombre" required maxlength="80" value="<?= e($old['nombre'] ?? '') ?>"></label>
          <label>Apellido<input type="text" name="apellido" id="apellido" required maxlength="80" value="<?= e($old['apellido'] ?? '') ?>"></label>
        </div>
        <div class="row2">
          <label>Semestre Académico
            <select id="semestre" name="semestre" required>
              <option value="">Seleccione…</option>
              <?= opciones(SEMESTRES, $old['semestre'] ?? '') ?>
            </select>
          </label>
          <label>Carrera Profesional
            <select id="carrera" name="carrera" required>
              <option value="">Seleccione…</option>
              <?= opciones($carreras, $old['carrera'] ?? '') ?>
            </select>
          </label>
        </div>
        <div class="cursos-head">
          <span>Unidades Didácticas</span>
          <label class="check todos"><input type="checkbox" id="todos" disabled> <strong>TODOS</strong></label>
        </div>
        <div id="cursos" class="cursos"><p class="hint">Seleccione carrera y semestre para ver los cursos.</p></div>
        <div class="total">Total de créditos: <strong id="totalCreditos">0</strong></div>
        <button class="btn btn-primary btn-block" type="submit" id="btnGuardar">Registrar matrícula</button>
        <a class="btn btn-outline btn-block mt" id="btnCancelar" href="<?= $u ?>" hidden>Cancelar edición</a>
      </form>
    </section>

    <section class="card" id="panelEstado" hidden>
      <h2>Cambiar estado</h2>
      <p class="hint">Matrícula de <strong id="estadoNombre"></strong></p>
      <form method="post" action="<?= $u ?>&accion=estado">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" id="estadoId" value="">
        <label>Estado
          <select name="estado" id="estadoSel" required>
            <?php foreach (ESTADOS_MATRICULA as $clave => $texto): ?><option value="<?= e($clave) ?>"><?= e($texto) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Fecha<input type="date" name="fecha" required value="<?= date('Y-m-d') ?>"></label>
        <label>Motivo <small class="hint">(obligatorio para retiro o reserva)</small>
          <input type="text" name="motivo" id="estadoMotivo" maxlength="255" placeholder="Ej.: motivos laborales">
        </label>
        <button class="btn btn-primary btn-block" type="submit">Guardar estado</button>
        <button class="btn btn-outline btn-block mt" type="button" id="estadoCancelar">Cancelar</button>
      </form>
    </section>
  </div>

  <section class="card">
    <div class="card-head">
      <h2>Registros de Matrícula <span class="badge" id="contador"><?= count($lista) ?></span></h2>
      <div class="actions">
        <a class="btn btn-pdf" id="btnPdf" href="<?= $u ?>&accion=pdf&periodo=<?= e($pp) ?>" target="_blank">PDF</a>
        <a class="btn btn-xls" id="btnExcel" href="<?= $u ?>&accion=excel&periodo=<?= e($pp) ?>">Excel</a>
      </div>
    </div>
    <div class="search">
      <input type="text" id="buscar" inputmode="numeric" maxlength="8" placeholder="Buscar por DNI…">
      <button type="button" class="btn btn-outline" id="verTodos">Ver Todos</button>
    </div>
    <div class="table-wrap">
      <table id="tabla">
        <thead><tr><th>Estudiante</th><th>DNI</th><th>Carrera</th><th>Semestre</th><th>Periodo</th><th>Estado</th><th>Cursos</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $f):
            $d = json_decode((string)($f['cursos_matriculados'] ?? ''), true);
            $d = (is_array($d) ? $d : []) + ['cursos' => [], 'todos' => false, 'total_creditos' => 0];
            $tooltip = implode(' · ', array_column($d['cursos'], 'nombre'));
            $etiqueta = $d['todos'] ? 'TODOS' : (count($d['cursos']) . ' curso(s)');
            $selJson = json_encode(array_map(fn($c) => ['id' => $c['id'] ?? null, 'nombre' => $c['nombre'] ?? ''], $d['cursos']), JSON_UNESCAPED_UNICODE);
            $estado = $f['estado'] ?? 'MATRICULADO';
            $detalleEstado = ($f['estado_motivo'] ?? '') !== '' ? $f['estado_motivo'] : '';
        ?>
          <tr data-dni="<?= e($f['dni']) ?>">
            <td><strong><?= e($f['nombre'] . ' ' . $f['apellido']) ?></strong></td>
            <td><?= e($f['dni']) ?></td>
            <td><?= e($f['carrera']) ?></td>
            <td><?= e($f['semestre']) ?></td>
            <td><?= e($f['periodo'] ?? '—') ?></td>
            <td><span class="pill <?= e($clasesEstado[$estado] ?? '') ?>" title="<?= e($detalleEstado) ?>"><?= e(ESTADOS_MATRICULA[$estado] ?? $estado) ?></span></td>
            <td><span class="pill<?= $d['todos'] ? ' pill-all' : '' ?>" title="<?= e($tooltip) ?>"><?= $etiqueta ?> · <?= (int)$d['total_creditos'] ?> cr.</span></td>
            <td class="acc">
              <button type="button" class="btn-icon btn-edit" title="Editar cursos" aria-label="Editar"
                      data-id="<?= (int)$f['id'] ?>" data-nombre="<?= e($f['nombre']) ?>" data-apellido="<?= e($f['apellido']) ?>"
                      data-dni="<?= e($f['dni']) ?>" data-semestre="<?= e($f['semestre']) ?>" data-carrera="<?= e($f['carrera']) ?>"
                      data-cursos="<?= e($selJson) ?>"><?= ico('editar') ?></button>
              <button type="button" class="btn-icon btn-estado" title="Cambiar estado" aria-label="Cambiar estado"
                      data-id="<?= (int)$f['id'] ?>" data-nombre="<?= e($f['nombre'] . ' ' . $f['apellido']) ?>"
                      data-estado="<?= e($estado) ?>" data-motivo="<?= e($detalleEstado) ?>"><?= ico('refrescar') ?></button>
              <a class="btn-icon btn-pay" title="Pagos del estudiante" href="<?= BASE_URL ?>/index.php?modulo=pagos&estudiante=<?= (int)$f['id'] ?>"><?= ico('pagos') ?></a>
              <?php if ($esAdmin): ?>
              <form method="post" action="<?= $u ?>&accion=eliminar" data-confirm="¿Eliminar la matrícula de <?= e($f['nombre'] . ' ' . $f['apellido']) ?>? Esta acción no se puede deshacer.">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                <button class="btn-icon btn-del" title="Eliminar" aria-label="Eliminar"><?= ico('eliminar') ?></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
          <tr id="sinResultados"><td colspan="8" class="empty">No hay registros para mostrar.</td></tr>
        </tbody>
      </table>
    </div>
  </section>
</div>

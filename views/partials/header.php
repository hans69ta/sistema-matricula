<?php
/**
 * @var array      $usuario            Usuario en sesión
 * @var string     $titulo             Título de la página
 * @var string     $moduloActual       Módulo activo
 * @var bool       $esAdmin            ¿Es administrador?
 * @var array|null $flash              Mensaje flash ['tipo','msg']
 * @var array      $inst               Datos institucionales (nombre, logo, ...)
 * @var array|null $periodoActivo      Periodo académico activo
 * @var bool       $faltaActualizacion true si aún no se importó actualizacion_v3.sql / v4.sql
 */
$todos = [
    'inicio' => 'Inicio', 'matriculas' => 'Matrículas', 'alumnos' => 'Alumnos', 'pagos' => 'Pagos',
    'morosidad' => 'Morosidad', 'tramites' => 'Trámites', 'kardex' => 'Kardex',
    'notas' => 'Notas', 'asistencia' => 'Asistencia', 'docentes' => 'Docentes',
    'periodos' => 'Periodos académicos', 'panel' => 'Panel de Control', 'configuracion' => 'Configuración',
];
$grupos = [
    'Principal'      => ['inicio'],
    'Gestión'        => ['matriculas', 'alumnos', 'pagos', 'morosidad', 'tramites'],
    'Académico'      => ['kardex', 'notas', 'asistencia', 'docentes', 'periodos'],
    'Administración' => ['panel', 'configuracion'],
];
$permitidos = ROL_MODULOS[$usuario['rol']] ?? [];
$menu = [];
foreach ($grupos as $grupo => $claves) {
    foreach ($claves as $clave) {
        if (in_array('*', $permitidos, true) || in_array($clave, $permitidos, true)) $menu[$grupo][$clave] = $todos[$clave];
    }
}
$inicial = mb_strtoupper(mb_substr($usuario['nombre'], 0, 1));
$logo = logo_url($inst);
$dias = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
$mesesC = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$hoyTxt = $dias[(int)date('w')] . ' ' . date('j') . ' ' . $mesesC[(int)date('n') - 1] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · <?= e($inst['nombre']) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tokens.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
</head>
<body class="app">
<aside class="sidebar" id="sidebar">
  <div class="sb-brand">
    <span class="sb-logo"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="Logo"><?php else: ?><?= ico('birrete') ?><?php endif; ?></span>
    <div class="sb-name"><strong title="<?= e($inst['nombre']) ?>"><?= e($inst['nombre']) ?></strong><small>Gestión académica</small></div>
  </div>
  <nav class="sb-nav">
    <?php foreach ($menu as $grupo => $items): ?>
      <?php if (count($menu) > 1): ?><div class="sb-group"><?= e($grupo) ?></div><?php endif; ?>
      <?php foreach ($items as $clave => $texto): ?>
        <a href="<?= BASE_URL ?>/index.php?modulo=<?= $clave ?>" class="<?= $moduloActual === $clave ? 'active' : '' ?>">
          <span class="ico"><?= ico($clave) ?></span><?= e($texto) ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sb-user">
    <div class="avatar"><?= e($inicial) ?></div>
    <div class="sb-info"><strong><?= e($usuario['nombre']) ?></strong><small><?= e($usuario['rol']) ?></small></div>
    <a class="sb-out" href="<?= BASE_URL ?>/login/logout.php" title="Cerrar sesión" aria-label="Cerrar sesión"><?= ico('salir') ?></a>
  </div>
</aside>
<div class="main">
  <header class="topbar">
    <button type="button" class="burger" id="btnMenu" aria-label="Abrir menú"><?= ico('menu') ?></button>
    <h1><?= e($titulo) ?></h1>
    <span class="per-badge<?= $periodoActivo ? '' : ' sin' ?>"><?= $periodoActivo ? 'Periodo activo: ' . e($periodoActivo['nombre']) : 'Sin periodo activo' ?></span>
    <span class="fecha"><?= e($hoyTxt) ?></span>
  </header>
  <div class="content">
    <?php if ($faltaActualizacion): ?>
      <div class="alert alert-error">Falta actualizar la base de datos: importe en phpMyAdmin <strong>database/actualizaciones/actualizacion_v3.sql</strong> y luego <strong>database/actualizaciones/actualizacion_v4.sql</strong>.</div>
    <?php endif; ?>
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['tipo']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

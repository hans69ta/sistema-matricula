<?php
declare(strict_types=1);
/**
 * Arranque común del portal del estudiante.
 * Sesión propia (SESION_ALUMNO): nunca da acceso al sistema del personal y viceversa.
 */
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../models/dao/ConfiguracionDAO.php';
require_once __DIR__ . '/../models/dao/AlumnoDAO.php';
require_once __DIR__ . '/../models/dao/AlumnoAccesoDAO.php';
require_once __DIR__ . '/../models/dao/EstudianteDAO.php';
require_once __DIR__ . '/../models/dao/PagoDAO.php';
require_once __DIR__ . '/../models/dao/CuotaDAO.php';
require_once __DIR__ . '/../models/dao/NotaDAO.php';
require_once __DIR__ . '/../models/dao/KardexDAO.php';
require_once __DIR__ . '/../models/dao/TramiteDAO.php';
require_once __DIR__ . '/../models/dao/MatriculaCursoDAO.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

/** Exige sesión de alumno. Si debe cambiar su clave temporal, lo manda a clave.php. */
function portal_alumno(bool $permitirCambioClave = false): array
{
    $a = $_SESSION[SESION_ALUMNO] ?? null;
    if (!is_array($a) || empty($a['alumno_id'])) {
        header('Location: ' . BASE_URL . '/portal/index.php');
        exit;
    }
    if (!$permitirCambioClave && !empty($a['debe_cambiar'])) {
        header('Location: ' . BASE_URL . '/portal/clave.php');
        exit;
    }
    return $a;
}

function portal_top(string $titulo, string $activo, array $alumno): void
{
    $inst = (new ConfiguracionDAO())->obtener();
    $menu = ['inicio' => 'Inicio', 'notas' => 'Mis notas', 'kardex' => 'Mi kardex', 'cuenta' => 'Estado de cuenta', 'documentos' => 'Mis documentos', 'clave' => 'Cambiar clave'];
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · <?= e($inst['nombre']) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tokens.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/portal.css">
</head>
<body>
<header class="p-top"><strong><?= ico('birrete') ?> <?= e($inst['nombre']) ?> · Portal del estudiante</strong>
  <span><?= e($alumno['nombre']) ?></span><a href="<?= BASE_URL ?>/portal/logout.php">Salir ⏻</a></header>
<nav class="p-nav">
  <?php foreach ($menu as $k => $t): ?><a href="<?= BASE_URL ?>/portal/<?= $k ?>.php" class="<?= $activo === $k ? 'on' : '' ?>"><?= e($t) ?></a><?php endforeach; ?>
</nav>
<main class="p-wrap">
<?php
}

function portal_bottom(): void
{
    echo "</main>\n</body>\n</html>\n";
}

<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
unset($_SESSION[SESION_ALUMNO]);        // solo cierra la sesión del portal
header('Location: ' . BASE_URL . '/portal/index.php');
exit;

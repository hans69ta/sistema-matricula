<?php
declare(strict_types=1);
/** Script AJAX: busca la ficha de un alumno por DNI para autocompletar la matrícula. */
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../models/dao/AlumnoDAO.php';

header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION[SESION_KEY])) { http_response_code(401); echo '{"existe":false}'; exit; }

if (($_SESSION[SESION_KEY]['rol'] ?? '') === 'DOCENTE') { http_response_code(403); echo '{"existe":false}'; exit; }

$dni = $_GET['dni'] ?? '';
if (!preg_match('/^\d{8}$/', $dni)) { echo '{"existe":false}'; exit; }

try {
    $a = (new AlumnoDAO())->porDni($dni);
    echo json_encode($a ? ['existe' => true, 'nombre' => $a['nombre'], 'apellido' => $a['apellido']] : ['existe' => false], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo '{"existe":false}';
}

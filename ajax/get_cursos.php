<?php
declare(strict_types=1);
/** Script AJAX: devuelve en JSON los cursos de una carrera y semestre. */
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../models/dao/CursoDAO.php';

header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION[SESION_KEY])) { http_response_code(401); echo '[]'; exit; }

$carrera = trim($_GET['carrera'] ?? '');
$semestre = $_GET['semestre'] ?? '';
if ($carrera === '' || mb_strlen($carrera) > 100 || !in_array($semestre, SEMESTRES, true)) { echo '[]'; exit; }

try {
    echo json_encode((new CursoDAO())->listar($carrera, $semestre), JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo '[]';
}

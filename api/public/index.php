<?php
require_once __DIR__ . '/../controllers/AlumnoController.php';

$controller = new AlumnoController();
$metodo = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$datos = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($metodo) {
    case 'GET':
        if ($id !== null) { $controller->buscar($id); } else { $controller->listar(); }
        break;
    case 'POST':
        $controller->crear($datos);
        break;
    case 'PUT':
        if ($id === null) { http_response_code(400); echo json_encode(['mensaje' => 'Debe indicar un ID']); break; }
        $controller->actualizar($id, $datos);
        break;
    case 'DELETE':
        if ($id === null) { http_response_code(400); echo json_encode(['mensaje' => 'Debe indicar un ID']); break; }
        $controller->eliminar($id);
        break;
    default:
        http_response_code(405);
        echo json_encode(['mensaje' => 'Método HTTP no permitido']);
        break;
}
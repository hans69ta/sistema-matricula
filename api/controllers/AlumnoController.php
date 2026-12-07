<?php
require_once __DIR__ . '/../models/AlumnoModel.php';

class AlumnoController
{
    private AlumnoModel $model;

    public function __construct() { $this->model = new AlumnoModel(); }

    public function listar(): void
    {
        $this->responder($this->model->listar(), 200);
    }

    public function buscar(int $id): void
    {
        $alumno = $this->model->buscar($id);
        if ($alumno === null) {
            $this->responder(['mensaje' => 'Alumno no encontrado'], 404);
            return;
        }
        $this->responder($alumno, 200);
    }

    public function crear(array $datos): void
    {
        $id = $this->model->crear($datos);
        $this->responder(['mensaje' => 'Alumno registrado correctamente', 'id' => $id], 201);
    }

    public function actualizar(int $id, array $datos): void
    {
        if ($this->model->buscar($id) === null) {
            $this->responder(['mensaje' => 'Alumno no encontrado'], 404);
            return;
        }
        $this->model->actualizar($id, $datos);
        $this->responder(['mensaje' => 'Alumno actualizado correctamente'], 200);
    }

    public function eliminar(int $id): void
    {
        if ($this->model->buscar($id) === null) {
            $this->responder(['mensaje' => 'Alumno no encontrado'], 404);
            return;
        }
        $this->model->eliminar($id);
        $this->responder(['mensaje' => 'Alumno eliminado correctamente'], 200);
    }

    private function responder(array $datos, int $codigo): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
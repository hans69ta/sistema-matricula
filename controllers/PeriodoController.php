<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/PeriodoDAO.php';
require_once __DIR__ . '/../models/dao/NotaDAO.php';

/** Periodos académicos (solo ADMIN): apertura, edición, activación y cierre. */
class PeriodoController extends BaseController
{
    private PeriodoDAO $periodos;

    public function __construct()
    {
        $this->exigirAdmin('inicio');
        $this->periodos = new PeriodoDAO();
    }

    public function index(): void
    {
        $edit = isset($_GET['editar']) ? $this->periodos->obtener((int)$_GET['editar']) : null;
        $this->render('periodos', ['lista' => $this->periodos->listar(), 'edit' => $edit], 'Periodos académicos');
    }

    public function guardar(): void
    {
        $this->exigirPost('periodos');
        $id = (int)($_POST['id'] ?? 0);
        $d = [];
        foreach (['nombre', 'fecha_inicio', 'fecha_cierre_matricula', 'fecha_fin', 'turno', 'tipo_evaluacion'] as $c) {
            $d[$c] = trim($_POST[$c] ?? '');
        }
        $err = [];
        if (!preg_match('/^[A-Za-z0-9 \-]{3,20}$/', $d['nombre'])) $err[] = 'Nombre del periodo no válido (ej. 2026-I).';
        foreach (['fecha_inicio', 'fecha_cierre_matricula', 'fecha_fin'] as $c) {
            if (!fecha_valida($d[$c])) $err[] = 'Complete las tres fechas.';
        }
        if (!$err && !($d['fecha_inicio'] <= $d['fecha_cierre_matricula'] && $d['fecha_cierre_matricula'] <= $d['fecha_fin'] && $d['fecha_inicio'] < $d['fecha_fin']))
            $err[] = 'Las fechas deben estar en orden ascendente: inicio ≤ cierre de matrícula ≤ fin.';
        if (!in_array($d['turno'], TURNOS, true)) $err[] = 'Turno no válido.';
        if (!in_array($d['tipo_evaluacion'], TIPOS_EVALUACION, true)) $err[] = 'Tipo de evaluación no válido.';
        if (!$err && $this->periodos->existeNombre($d['nombre'], $id ?: null)) $err[] = 'Ya existe un periodo con ese nombre.';
        if ($id && !$this->periodos->obtener($id)) $err[] = 'El periodo no existe.';

        $extra = $id ? '&editar=' . $id : '';
        if ($err) {
            $_SESSION['old'] = $d;
            $this->volver('periodos', 'error', implode(' ', array_unique($err)), $extra);
        }
        try {
            if ($id) $this->periodos->actualizar($id, $d); else $this->periodos->crear($d);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('periodos', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo guardar el periodo.', $extra);
        }
        $this->volver('periodos', 'ok', $id ? 'Periodo actualizado.' : 'Periodo creado. Pulse «Activar» para usarlo en las matrículas.');
    }

    public function activar(): void
    {
        $this->exigirPost('periodos');
        $p = $this->periodos->obtener((int)($_POST['id'] ?? 0));
        if (!$p) $this->volver('periodos', 'error', 'El periodo no existe.');
        if ((int)$p['cerrado'] === 1) $this->volver('periodos', 'error', 'No se puede activar un periodo cerrado.');
        $this->periodos->activar((int)$p['id']);
        $this->volver('periodos', 'ok', "Periodo {$p['nombre']} activado.");
    }

    public function cerrar(): void
    {
        $this->exigirPost('periodos');
        $p = $this->periodos->obtener((int)($_POST['id'] ?? 0));
        if (!$p) $this->volver('periodos', 'error', 'El periodo no existe.');
        try {
            (new NotaDAO())->recalcularPeriodo((int)$p['id']);   // deja fijas las notas finales y los estados de curso
        } catch (PDOException $e) {
            error_log($e->getMessage());
        }
        $this->periodos->cerrar((int)$p['id']);
        $this->volver('periodos', 'ok', "Periodo {$p['nombre']} cerrado. Las notas y la asistencia de ese periodo ya no se pueden modificar.");
    }
}

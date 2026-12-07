<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/EstudianteDAO.php';
require_once __DIR__ . '/../models/dao/PagoDAO.php';
require_once __DIR__ . '/../models/dao/ConfiguracionDAO.php';
require_once __DIR__ . '/../models/dao/CuotaDAO.php';

/** Controlador del módulo de Pagos del estudiante. */
class PagoController extends BaseController
{
    private EstudianteDAO $estudiantes;
    private PagoDAO $pagos;

    public function __construct()
    {
        $this->estudiantes = new EstudianteDAO();
        $this->pagos = new PagoDAO();
    }

    public function index(): void
    {
        $estId = (int)($_GET['estudiante'] ?? 0);
        $sel = $estId ? $this->estudiantes->obtener($estId) : null;
        $ultimoRecibo = $_SESSION['ultimo_recibo'] ?? null;
        unset($_SESSION['ultimo_recibo']);
        $cuotas = new CuotaDAO();
        $finSel = $sel ? ($cuotas->estadoFinanciero(null, $estId)[0] ?? null) : null;
        $this->render('pagos', [
            'estudiantes' => $this->estudiantes->listar(),
            'lista' => $this->pagos->listar(null, $sel ? $estId : null),
            'resumen' => $this->pagos->resumen(),
            'estSel' => $sel,
            'totalSel' => $sel ? $this->pagos->totalEstudiante($estId) : 0,
            'ultimoRecibo' => $ultimoRecibo,
            'finSel' => $finSel,
            'morosos' => $cuotas->mapaMorosos(),
            'anulados' => $this->esAdmin() ? $this->pagos->anulados(30) : [],
        ], 'Pagos');
    }

    public function guardar(): void
    {
        $this->exigirPost('pagos');
        $id = (int)($_POST['estudiante_id'] ?? 0);
        $concepto = $_POST['concepto'] ?? '';
        $metodo = $_POST['metodo'] ?? '';
        $monto = (float)str_replace(',', '.', trim($_POST['monto'] ?? '0'));
        $fecha = $_POST['fecha'] ?? '';
        $obs = mb_substr(trim($_POST['observacion'] ?? ''), 0, 255);

        $err = [];
        if (!$this->estudiantes->obtener($id)) $err[] = 'Seleccione un estudiante.';
        if (!in_array($concepto, CONCEPTOS, true)) $err[] = 'Concepto no válido.';
        if (!in_array($metodo, METODOS, true)) $err[] = 'Método de pago no válido.';
        if ($monto <= 0 || $monto > 100000) $err[] = 'El monto debe ser mayor a 0.';
        $dt = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$dt || $dt->format('Y-m-d') !== $fecha) $err[] = 'Fecha no válida.';
        if ($err) $this->volver('pagos', 'error', implode(' ', $err));

        try {
            $nuevo = $this->pagos->crear($id, $concepto, $monto, $metodo, $fecha, $obs, $_SESSION[SESION_KEY]['nombre']);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('pagos', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo registrar el pago.');
        }
        $_SESSION['ultimo_recibo'] = $nuevo;
        $this->volver('pagos', 'ok', 'Pago registrado. Recibo N° ' . nro_recibo($nuevo) . '.');
    }

    /** Anulación lógica con motivo obligatorio (el pago queda en el historial de auditoría). */
    public function anular(): void
    {
        $this->exigirPost('pagos');
        $this->exigirAdmin('pagos');
        $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 255);
        if (mb_strlen($motivo) < 3) $this->volver('pagos', 'error', 'Indique el motivo de la anulación.');
        $ok = $this->pagos->anular((int)($_POST['id'] ?? 0), $motivo, $_SESSION[SESION_KEY]['nombre']);
        $this->volver('pagos', $ok ? 'ok' : 'error', $ok ? 'Pago anulado. Queda registrado en el historial de anulaciones.' : 'No se pudo anular el pago.');
    }

    /** Recibo imprimible (sin menú lateral). */
    public function recibo(): void
    {
        $pago = $this->pagos->obtener((int)($_GET['id'] ?? 0));
        if (!$pago) { http_response_code(404); exit('Recibo no encontrado.'); }
        $inst = (new ConfiguracionDAO())->obtener();
        require __DIR__ . '/../views/recibo.php';
    }

    public function exportar(): void
    {
        $lista = $this->pagos->listar($_GET['dni'] ?? null);
        $modo = ($_GET['formato'] ?? 'excel') === 'pdf' ? 'pdf' : 'excel';
        if ($modo === 'excel') {
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="pagos_' . date('Ymd_His') . '.xls"');
            echo "\xEF\xBB\xBF";
        }
        require __DIR__ . '/../views/reporte_pagos.php';
    }
}

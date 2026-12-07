<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/CuotaDAO.php';
require_once __DIR__ . '/../models/dao/CursoDAO.php';

/** Control financiero: alertas de morosidad conectadas a las pensiones, tarifas y cronogramas. */
class MorosidadController extends BaseController
{
    private CuotaDAO $cuotas;

    public function __construct()
    {
        $this->exigirRol(['ADMIN', 'PERSONAL'], 'inicio');
        $this->cuotas = new CuotaDAO();
    }

    private function listaFiltrada(?int $periodoId, string $ver): array
    {
        $lista = $this->cuotas->estadoFinanciero($periodoId);
        if ($ver !== 'todos') $lista = array_values(array_filter($lista, fn($f) => $f['moroso']));
        usort($lista, fn($a, $b) => [$b['deuda_vencida'], $b['dias_atraso']] <=> [$a['deuda_vencida'], $a['dias_atraso']]);
        return $lista;
    }

    public function index(): void
    {
        $periodos = new PeriodoDAO();
        $sel = $this->periodoSeleccionado($periodos->activo());
        $ver = ($_GET['ver'] ?? 'morosos') === 'todos' ? 'todos' : 'morosos';
        $this->render('morosidad', [
            'periodos' => $periodos->listar(),
            'periodoSel' => $sel,
            'ver' => $ver,
            'lista' => $this->listaFiltrada($sel, $ver),
            'resumen' => $this->cuotas->resumen($sel),
            'tarifas' => $this->cuotas->tarifas(),
            'carreras' => (new CursoDAO())->carreras(),
        ], 'Morosidad y Pensiones');
    }

    public function tarifaGuardar(): void
    {
        $this->exigirPost('morosidad');
        $this->exigirAdmin('morosidad');
        $carrera = trim($_POST['carrera'] ?? '');
        $mat = (float)str_replace(',', '.', trim($_POST['monto_matricula'] ?? '0'));
        $pen = (float)str_replace(',', '.', trim($_POST['monto_pension'] ?? '0'));
        $n = (int)($_POST['nro_cuotas'] ?? 0);
        $dia = (int)($_POST['dia_vencimiento'] ?? 0);
        $err = [];
        if (!in_array($carrera, (new CursoDAO())->carreras(), true)) $err[] = 'Carrera no válida.';
        if ($mat < 0 || $mat > 100000 || $pen < 0 || $pen > 100000) $err[] = 'Los montos deben estar entre 0 y 100 000.';
        if ($n < 0 || $n > 12) $err[] = 'El número de pensiones debe estar entre 0 y 12.';
        if ($dia < 1 || $dia > 28) $err[] = 'El día de vencimiento debe estar entre 1 y 28.';
        if ($err) $this->volver('morosidad', 'error', implode(' ', $err), '&tab=tarifas');
        $this->cuotas->guardarTarifa($carrera, $mat, $pen, $n, $dia);
        $this->volver('morosidad', 'ok', "Tarifa de «{$carrera}» guardada. Se aplica a los cronogramas que se generen desde ahora.", '&tab=tarifas');
    }

    /** Genera el cronograma de las matrículas del periodo activo que aún no lo tienen. */
    public function generar(): void
    {
        $this->exigirPost('morosidad');
        $this->exigirAdmin('morosidad');
        $activo = (new PeriodoDAO())->activo();
        if (!$activo) $this->volver('morosidad', 'error', 'No hay un periodo activo.', '&tab=tarifas');
        $retro = !empty($_POST['retroactivo']);
        try {
            [$mats, $cuotas] = $this->cuotas->generarPendientes((int)$activo['id'], $retro);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('morosidad', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo generar el cronograma.', '&tab=tarifas');
        }
        $this->volver('morosidad', $mats > 0 ? 'ok' : 'error',
            $mats > 0 ? "Cronograma generado: $cuotas cuotas para $mats matrículas del periodo {$activo['nombre']}."
                      : 'No había matrículas pendientes de cronograma (o su carrera no tiene tarifa configurada).', '&tab=tarifas');
    }

    public function exportar(): void
    {
        $sel = $this->periodoSeleccionado((new PeriodoDAO())->activo());
        $ver = ($_GET['ver'] ?? 'morosos') === 'todos' ? 'todos' : 'morosos';
        $lista = $this->listaFiltrada($sel, $ver);
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="morosidad_' . date('Ymd_His') . '.xls"');
        echo "\xEF\xBB\xBF";
        require __DIR__ . '/../views/reporte_morosidad.php';
    }
}

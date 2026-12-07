<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/EstudianteDAO.php';
require_once __DIR__ . '/../models/dao/CursoDAO.php';
require_once __DIR__ . '/../models/dao/PagoDAO.php';
require_once __DIR__ . '/../models/dao/AlumnoDAO.php';
require_once __DIR__ . '/../models/dao/MatriculaCursoDAO.php';
require_once __DIR__ . '/../models/dao/CuotaDAO.php';
require_once __DIR__ . '/../models/services/CorreoService.php';      // NUEVO (API de correo)
require_once __DIR__ . '/../models/services/CalendarioHelper.php';   // NUEVO (Google Calendar)

/** Controlador de Inicio (dashboard) y del módulo de Matrículas. */
class MatriculaController extends BaseController
{
    private EstudianteDAO $estudiantes;
    private CursoDAO $cursos;
    private PagoDAO $pagos;
    private PeriodoDAO $periodos;
    private AlumnoDAO $alumnos;
    private MatriculaCursoDAO $matCursos;
    private CuotaDAO $cuotas;

    public function __construct()
    {
        $this->estudiantes = new EstudianteDAO();
        $this->cursos = new CursoDAO();
        $this->pagos = new PagoDAO();
        $this->periodos = new PeriodoDAO();
        $this->alumnos = new AlumnoDAO();
        $this->matCursos = new MatriculaCursoDAO();
        $this->cuotas = new CuotaDAO();
    }

    /** Dashboard con estadísticas (filtrable por periodo). */
    public function inicio(): void
    {
        $sel = $this->periodoSeleccionado($this->periodos->activo());
        $stats = $this->estudiantes->contarPorCarrera($this->cursos->carreras(), $sel);
        $this->render('index', [
            'stats' => $stats,
            'totalEst' => array_sum($stats),
            'porSemestre' => $this->estudiantes->contarPorSemestre($sel),
            'resumen' => $this->pagos->resumen(),
            'ingresos' => $this->pagos->ingresosPorMes(6),
            'ultimos' => array_slice($this->estudiantes->listar(null, $sel), 0, 5),
            'ultimosPagos' => $this->pagos->listar(null, null, 5),
            'periodos' => $this->periodos->listar(),
            'periodoSel' => $sel,
            'morosidad' => $this->resumenMorosidad($sel),
        ], 'Inicio');
    }

    /** KPIs de morosidad para el panel de inicio (vacío si la base aún no tiene la v4). */
    private function resumenMorosidad(?int $periodoId): array
    {
        try {
            return $this->cuotas->resumen($periodoId);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return ['morosos' => 0, 'deuda' => 0.0, 'por_cobrar' => 0.0, 'matriculas' => 0];
        }
    }

    /** Módulo Matrículas: formulario + listado. */
    public function listar(): void
    {
        $activo = $this->periodos->activo();
        $sel = $this->periodoSeleccionado($activo);
        $this->render('matriculas', [
            'lista' => $this->estudiantes->listar(null, $sel),
            'carreras' => $this->cursos->carreras(),
            'periodos' => $this->periodos->listar(),
            'periodoSel' => $sel,
            'bloqueo' => $this->mensajeBloqueo($activo),
        ], 'Matrículas');
    }

    /** Mensaje si NO se puede matricular ahora (sin periodo activo o con matrícula cerrada). */
    private function mensajeBloqueo(?array $p): ?string
    {
        if (!$p) return 'No hay un periodo académico activo. El administrador debe activar uno en «Periodos académicos».';
        if (date('Y-m-d') > $p['fecha_cierre_matricula'])
            return 'La matrícula del periodo ' . $p['nombre'] . ' cerró el ' . fecha_es($p['fecha_cierre_matricula']) . '.';
        return null;
    }

    /** Lee y valida el formulario. Devuelve [datos|null, errores]. */
    private function leerFormulario(?int $idActual): array
    {
        $fila = $idActual ? $this->estudiantes->obtener($idActual) : null;
        // Al editar, los datos personales vienen de la ficha guardada (se editan en Alumnos).
        $nombre = $fila['nombre'] ?? trim($_POST['nombre'] ?? '');
        $apellido = $fila['apellido'] ?? trim($_POST['apellido'] ?? '');
        $dni = $fila['dni'] ?? trim($_POST['dni'] ?? '');
        $semestre = $_POST['semestre'] ?? '';
        $carrera = $_POST['carrera'] ?? '';
        $err = [];

        if ($idActual === null) {
            $patron = '/^[\p{L}][\p{L} \'\-]{1,78}$/u';
            if (!preg_match($patron, $nombre)) $err[] = 'Nombre inválido.';
            if (!preg_match($patron, $apellido)) $err[] = 'Apellido inválido.';
            if (!preg_match('/^\d{8}$/', $dni)) $err[] = 'El DNI debe tener exactamente 8 dígitos.';
            $activo = $this->periodos->activo();
            if ($msg = $this->mensajeBloqueo($activo)) $err[] = $msg;
            $periodoId = $activo ? (int)$activo['id'] : 0;
        } else {
            $periodoId = (int)($fila['periodo_id'] ?? 0);
        }
        if (!in_array($semestre, SEMESTRES, true)) $err[] = 'Semestre no válido.';
        if (!in_array($carrera, $this->cursos->carreras(), true)) $err[] = 'Carrera no válida.';

        $seleccion = [];
        if (!$err) {
            $seleccion = $this->cursos->porIds($_POST['cursos'] ?? [], $carrera, $semestre);
            if (!$seleccion) $err[] = 'Seleccione al menos una unidad didáctica.';
            elseif ($this->estudiantes->existeMatricula($dni, $carrera, $periodoId ?: null, $idActual))
                $err[] = 'Ya existe una matrícula de ese DNI en esa carrera dentro del mismo periodo.';
        }
        if ($err) {
            $_SESSION['old'] = compact('nombre', 'apellido', 'dni', 'semestre', 'carrera');
            return [null, $err];
        }

        $todos = count($seleccion) === count($this->cursos->listar($carrera, $semestre));
        $detalle = [
            'todos' => $todos,
            'total_creditos' => array_sum(array_column($seleccion, 'creditos')),
            'cursos' => array_map(fn($c) => ['id' => (int)$c['id'], 'nombre' => $c['nombre'], 'creditos' => (int)$c['creditos']], $seleccion),
        ];
        return [compact('nombre', 'apellido', 'dni', 'semestre', 'carrera', 'detalle', 'periodoId'), []];
    }

    /**
     * NUEVO (API de correo): arma el HTML del correo de confirmación con lo que el alumno quiere saber:
     * sus unidades didácticas, las fechas del periodo, su cronograma de pagos y el enlace al portal (notas y kardex).
     */
    private function correoConfirmacion(array $d, ?array $per, int $matriculaId): string
    {
        $td = 'style="border:1px solid #cbd5e1;padding:6px 10px"';
        $th = 'style="border:1px solid #cbd5e1;padding:6px 10px;background:#e8eef8;text-align:left"';
        $nomPer = $per ? (string)$per['nombre'] : '';
        $h = '<div style="font-family:Arial,sans-serif;color:#1e293b;max-width:560px">'
           . '<p>Hola <strong>' . e($d['nombre'] . ' ' . $d['apellido']) . '</strong>,</p>'
           . '<p>Tu matrícula en <strong>' . e((string)$d['carrera']) . ' · ' . e((string)$d['semestre']) . '</strong>'
           . ($nomPer !== '' ? ' (periodo <strong>' . e($nomPer) . '</strong>)' : '') . ' fue registrada correctamente.</p>';

        if ($per) {   // fechas importantes del periodo
            $h .= '<p><strong>📅 Fechas importantes</strong><br>'
                . '• Inicio de clases: <strong>' . e(fecha_larga((string)$per['fecha_inicio'])) . '</strong><br>'
                . '• Cierre de matrícula: ' . e(fecha_larga((string)$per['fecha_cierre_matricula'])) . '<br>'
                . '• Fin del periodo: ' . e(fecha_larga((string)$per['fecha_fin'])) . '</p>';
        }

        // Unidades didácticas matriculadas (ya vienen en el formulario guardado)
        $h .= '<p><strong>📚 Tus unidades didácticas</strong></p><table style="border-collapse:collapse;font-size:14px;width:100%">'
            . '<tr><th ' . $th . '>Unidad didáctica</th><th ' . $th . '>Créditos</th></tr>';
        foreach ($d['detalle']['cursos'] as $c) {
            $h .= '<tr><td ' . $td . '>' . e($c['nombre']) . '</td><td ' . $td . '>' . (int)$c['creditos'] . '</td></tr>';
        }
        $h .= '<tr><td ' . $td . '><strong>Total</strong></td><td ' . $td . '><strong>' . (int)$d['detalle']['total_creditos'] . '</strong></td></tr></table>';

        // Cronograma de pagos (si ya se generó; si falla la consulta, el correo sale igual sin esta parte)
        try {
            $q = Conexion::get()->prepare('SELECT concepto, numero, monto, fecha_vencimiento FROM cuotas
                                           WHERE matricula_id = :m AND anulada = 0 ORDER BY fecha_vencimiento, numero');
            $q->execute([':m' => $matriculaId]);
            $cuotas = $q->fetchAll();
        } catch (\Throwable $e) { $cuotas = []; }
        if ($cuotas) {
            $h .= '<p><strong>💳 Tu cronograma de pagos</strong></p><table style="border-collapse:collapse;font-size:14px;width:100%">'
                . '<tr><th ' . $th . '>Concepto</th><th ' . $th . '>Vence</th><th ' . $th . '>Monto</th></tr>';
            foreach ($cuotas as $c) {
                $h .= '<tr><td ' . $td . '>' . e($c['concepto'] . ((int)$c['numero'] > 0 ? ' ' . (int)$c['numero'] : '')) . '</td>'
                    . '<td ' . $td . '>' . e(fecha_es($c['fecha_vencimiento'])) . '</td>'
                    . '<td ' . $td . '>S/ ' . number_format((float)$c['monto'], 2) . '</td></tr>';
            }
            $h .= '</table>';
        }

        // Enlace al portal del alumno, donde se ven las notas y el kardex
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $portal = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . '/portal/index.php';
        $h .= '<p>🎓 <strong>Consulta tus notas, asistencia y kardex</strong> en el <a href="' . e($portal) . '">portal del estudiante</a> '
            . '(ingresas con tu DNI).</p><p style="color:#64748b">' . e(INSTITUCION) . '</p></div>';
        return $h;
    }

    public function guardar(): void
    {
        $this->exigirPost('matriculas');
        [$d, $err] = $this->leerFormulario(null);
        if ($err) $this->volver('matriculas', 'error', implode(' ', $err));
        $db = Conexion::get();
        $cuotasCreadas = 0;
        try {
            $db->beginTransaction();
            // Ficha única: si el DNI ya existe se reutiliza; si no, se crea.
            $alumno = $this->alumnos->porDni($d['dni']);
            if ($alumno) {
                $alumnoId = (int)$alumno['id'];
                $d['nombre'] = $alumno['nombre'];
                $d['apellido'] = $alumno['apellido'];
            } else {
                $alumnoId = $this->alumnos->crearBasico($d['dni'], $d['nombre'], $d['apellido']);
            }
            $mid = $this->estudiantes->crear($d['nombre'], $d['apellido'], $d['dni'], $d['semestre'], $d['carrera'], $d['detalle'], $alumnoId, $d['periodoId']);
            $this->matCursos->sincronizar($mid, array_column($d['detalle']['cursos'], 'id'));
            $cuotasCreadas = $this->cuotas->generarParaMatricula($mid);
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log($e->getMessage());
            $this->volver('matriculas', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo registrar la matrícula.');
        }
        // ===== NUEVO (API de correo): confirmación de matrícula por correo, con las fechas del periodo =====
        // Solo se envía si el alumno tiene correo en su ficha y el correo está configurado. Si falla, la matrícula NO se afecta.
        $correoEnviado = false;
        $ficha = $this->alumnos->porDni($d['dni']);
        if (!empty($ficha['correo']) && CorreoService::configurado()) {
            $per = $this->periodos->obtener((int)$d['periodoId']);
            $nomPer = $per ? (string)$per['nombre'] : '';
            $html = $this->correoConfirmacion($d, $per, (int)$mid);
            $correoEnviado = CorreoService::enviar((string)$ficha['correo'], 'Confirmación de matrícula', $html);
        }
        // ===== FIN NUEVO =====
        $aviso = $cuotasCreadas > 0 ? " Se generó su cronograma de cuotas ($cuotasCreadas)." : ' Sin cronograma de cuotas (configure la tarifa de la carrera en Morosidad).';
        $this->volver('matriculas', 'ok', "Matrícula de {$d['nombre']} {$d['apellido']} registrada correctamente." . $aviso . ($correoEnviado ? ' Se envió la confirmación por correo.' : ''));
    }

    public function actualizar(): void
    {
        $this->exigirPost('matriculas');
        $id = (int)($_POST['id'] ?? 0);
        if (!$this->estudiantes->obtener($id)) $this->volver('matriculas', 'error', 'La matrícula no existe.');
        [$d, $err] = $this->leerFormulario($id);
        if ($err) $this->volver('matriculas', 'error', implode(' ', $err));
        try {
            $this->estudiantes->actualizar($id, $d['semestre'], $d['carrera'], $d['detalle']);
            $this->matCursos->sincronizar($id, array_column($d['detalle']['cursos'], 'id'));
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('matriculas', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo actualizar.');
        }
        $this->volver('matriculas', 'ok', 'Matrícula actualizada correctamente.');
    }

    /** Cambia el estado: matriculado, retirado, reserva o egresado. */
    public function estado(): void
    {
        $this->exigirPost('matriculas');
        $id = (int)($_POST['id'] ?? 0);
        $estado = $_POST['estado'] ?? '';
        $fecha = $_POST['fecha'] ?? '';
        $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 255);
        if (!$this->estudiantes->obtener($id)) $this->volver('matriculas', 'error', 'La matrícula no existe.');
        if (!isset(ESTADOS_MATRICULA[$estado])) $this->volver('matriculas', 'error', 'Estado no válido.');
        if (!fecha_valida($fecha)) $this->volver('matriculas', 'error', 'Fecha no válida.');
        if (in_array($estado, ['RETIRADO', 'RESERVA'], true) && mb_strlen($motivo) < 3)
            $this->volver('matriculas', 'error', 'Indique el motivo del retiro o de la reserva de matrícula.');
        $this->estudiantes->cambiarEstado($id, $estado, $fecha, $motivo);
        if (in_array($estado, ['RETIRADO', 'RESERVA'], true)) $this->cuotas->anularFuturas($id, $fecha);
        $this->volver('matriculas', 'ok', 'Estado actualizado a «' . ESTADOS_MATRICULA[$estado] . '».');
    }

    public function eliminar(): void
    {
        $this->exigirPost('matriculas');
        $this->exigirAdmin('matriculas');
        $id = (int)($_POST['id'] ?? 0);
        try {
            if ($this->pagos->contarPorEstudiante($id) > 0) {
                $this->volver('matriculas', 'error', 'No se puede eliminar: la matrícula tiene pagos registrados. Anule sus pagos primero.');
            }
            if ($this->matCursos->tieneRegistros($id)) {
                $this->volver('matriculas', 'error', 'No se puede eliminar: la matrícula ya tiene notas o asistencia registradas. Use «Retirado» para darla de baja.');
            }
            $ok = $this->estudiantes->eliminar($id);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $ok = false;
        }
        $this->volver('matriculas', $ok ? 'ok' : 'error', $ok ? 'Registro eliminado.' : 'No se pudo eliminar el registro.');
    }

    private function listaExportacion(): array
    {
        $sel = $this->periodoSeleccionado($this->periodos->activo());
        return $this->estudiantes->listar($_GET['dni'] ?? null, $sel);
    }

    /** Exporta a Excel (tabla HTML con cabecera .xls, compatible con Excel/LibreOffice). */
    public function exportarExcel(): void
    {
        $lista = $this->listaExportacion();
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="matriculas_' . date('Ymd_His') . '.xls"');
        echo "\xEF\xBB\xBF";
        $modo = 'excel';
        require __DIR__ . '/../views/reporte.php';
    }

    /** Vista de reporte optimizada para imprimir/guardar como PDF desde el navegador. */
    public function exportarPdf(): void
    {
        $lista = $this->listaExportacion();
        $modo = 'pdf';
        require __DIR__ . '/../views/reporte.php';
    }
}

<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../dao/AlumnoDAO.php';
require_once __DIR__ . '/../dao/EstudianteDAO.php';
require_once __DIR__ . '/../dao/CursoDAO.php';
require_once __DIR__ . '/../dao/PeriodoDAO.php';
require_once __DIR__ . '/../dao/PagoDAO.php';
require_once __DIR__ . '/../dao/CuotaDAO.php';
require_once __DIR__ . '/../dao/KardexDAO.php';
require_once __DIR__ . '/../dao/TramiteDAO.php';
require_once __DIR__ . '/../dao/MatriculaCursoDAO.php';

/** Reglas de negocio para emitir constancias y certificados (validaciones + copia fija de los datos). */
class TramiteService
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    /**
     * @param array $in dni, tipo, modulo, carrera, monto, metodo, forzar
     * @return array{0:?int,1:?string} [id del trámite, mensaje de error]
     */
    public function emitir(array $in, string $usuario, bool $esAdmin): array
    {
        $dni = trim((string)($in['dni'] ?? ''));
        $tipo = (string)($in['tipo'] ?? '');
        $monto = (float)str_replace(',', '.', trim((string)($in['monto'] ?? '0')));
        $metodo = (string)($in['metodo'] ?? '');
        $forzar = $esAdmin && !empty($in['forzar']);

        if (!preg_match('/^\d{8}$/', $dni)) return [null, 'El DNI debe tener 8 dígitos.'];
        if (!isset(TIPOS_TRAMITE[$tipo])) return [null, 'Tipo de trámite no válido.'];
        if ($monto < 0 || $monto > 10000) return [null, 'Monto de cobro no válido.'];
        if ($monto > 0 && !in_array($metodo, METODOS, true)) return [null, 'Seleccione el método de pago del cobro.'];

        $alumno = (new AlumnoDAO())->porDni($dni);
        if (!$alumno) return [null, 'No existe un alumno con ese DNI.'];
        $alumnoId = (int)$alumno['id'];

        $mats = (new EstudianteDAO())->listar($dni);            // más reciente primero
        $mats = array_values(array_filter($mats, fn($m) => (int)$m['alumno_id'] === $alumnoId));
        if (!$mats) return [null, 'El alumno no tiene matrículas registradas.'];

        if (BLOQUEAR_TRAMITE_MOROSO && !$forzar) {
            $deuda = (new CuotaDAO())->deudaAlumno($alumnoId);
            if ($deuda > 0) return [null, 'El alumno tiene una deuda vencida de ' . soles($deuda) . '. Regularice sus pensiones para emitir el trámite.'];
        }

        $base = ['alumno' => $alumno['apellido'] . ', ' . $alumno['nombre'], 'dni' => $alumno['dni'], 'sexo' => $alumno['sexo'] ?? null];
        $kardexDao = new KardexDAO();

        switch ($tipo) {
            case 'CONSTANCIA_MATRICULA':
                $m = null;
                foreach ($mats as $x) if ($x['estado'] === 'MATRICULADO') { $m = $x; break; }
                if (!$m) return [null, 'El alumno no tiene una matrícula vigente (estado «Matriculado»).'];
                $j = json_decode((string)$m['cursos_matriculados'], true);
                $cursos = [];
                foreach (($j['cursos'] ?? []) as $c) $cursos[] = ['nombre' => $c['nombre'] ?? '', 'creditos' => (int)($c['creditos'] ?? 0)];
                $per = $m['periodo_id'] ? (new PeriodoDAO())->obtener((int)$m['periodo_id']) : null;
                $datos = $base + ['carrera' => $m['carrera'], 'semestre' => $m['semestre'], 'periodo' => $m['periodo'] ?? '',
                                  'inicio' => $per['fecha_inicio'] ?? null, 'fin' => $per['fecha_fin'] ?? null, 'turno' => $per['turno'] ?? null,
                                  'cursos' => $cursos];
                break;

            case 'CONSTANCIA_ESTUDIOS':
                $k = $kardexDao->kardex($alumnoId);
                $m = $mats[0];
                $historial = [];
                foreach ($k['matriculas'] as $x) {
                    $historial[] = ['periodo' => $x['periodo'], 'semestre' => $x['semestre'], 'carrera' => $x['carrera'], 'estado' => ESTADOS_MATRICULA[$x['estado']] ?? $x['estado']];
                }
                $datos = $base + ['carrera' => $m['carrera'], 'historial' => $historial,
                                  'promedio' => $k['promedio'], 'creditos_aprobados' => $k['creditos_aprobados']];
                break;

            case 'CONSTANCIA_EGRESADO':
                $m = null;
                foreach ($mats as $x) if ($x['estado'] === 'EGRESADO') { $m = $x; break; }
                if (!$m) return [null, 'El alumno no figura como «Egresado». Cambie el estado de su matrícula en Matrículas.'];
                $datos = $base + ['carrera' => $m['carrera'], 'periodo' => $m['periodo'] ?? '', 'fecha_egreso' => $m['estado_fecha'] ?? null];
                break;

            case 'CERTIFICADO_ESTUDIOS':
                $k = $kardexDao->kardex($alumnoId);
                $filas = [];
                foreach ($k['matriculas'] as $x) {
                    foreach ($x['cursos'] as $c) {
                        if ($c['estado_curso'] !== 'APROBADO') continue;
                        $filas[] = ['semestre' => $x['semestre'], 'periodo' => $x['periodo'], 'curso' => $c['nombre'], 'creditos' => $c['creditos'], 'nota' => (float)$c['nota_final']];
                    }
                }
                if (!$filas) return [null, 'El alumno aún no tiene unidades didácticas aprobadas.'];
                $pond = 0.0; $cred = 0;
                foreach ($filas as $f) { $pond += $f['nota'] * $f['creditos']; $cred += $f['creditos']; }
                $datos = $base + ['carrera' => $mats[0]['carrera'], 'cursos' => $filas, 'promedio' => $cred ? $pond / $cred : null, 'creditos' => $cred];
                break;

            case 'CERTIFICADO_MODULAR':
                $modulo = (string)($in['modulo'] ?? '');
                if (!isset(MODULOS_SEMESTRES[$modulo])) return [null, 'Seleccione el módulo.'];
                $carrera = trim((string)($in['carrera'] ?? ''));
                if ($carrera === '') $carrera = (string)$mats[0]['carrera'];
                if (!in_array($carrera, array_column($mats, 'carrera'), true)) return [null, 'El alumno no tiene matrículas en esa carrera.'];
                [$d, $h] = MODULOS_SEMESTRES[$modulo];
                $cursoDao = new CursoDAO();
                $catalogo = [];
                foreach (array_slice(SEMESTRES, $d - 1, $h - $d + 1) as $sem) {
                    foreach ($cursoDao->listar($carrera, $sem) as $c) $catalogo[] = $c + ['semestre' => $sem];
                }
                if (!$catalogo) return [null, 'No hay unidades didácticas registradas para ese módulo en ' . $carrera . '.'];
                $aprob = $kardexDao->aprobadasPorCarrera($alumnoId, $carrera);
                $faltan = []; $filas = []; $pond = 0.0; $cred = 0;
                foreach ($catalogo as $c) {
                    if (!isset($aprob[(int)$c['id']])) { $faltan[] = $c['nombre']; continue; }
                    $filas[] = ['semestre' => $c['semestre'], 'curso' => $c['nombre'], 'creditos' => (int)$c['creditos'], 'nota' => $aprob[(int)$c['id']]];
                    $pond += $aprob[(int)$c['id']] * (int)$c['creditos']; $cred += (int)$c['creditos'];
                }
                if ($faltan) return [null, 'El alumno no aprobó todas las unidades del ' . $modulo . '. Faltan: ' . implode(', ', array_slice($faltan, 0, 6)) . (count($faltan) > 6 ? '…' : '') . '.'];
                $datos = $base + ['carrera' => $carrera, 'modulo' => $modulo, 'semestres' => array_slice(SEMESTRES, $d - 1, $h - $d + 1),
                                  'cursos' => $filas, 'promedio' => $pond / $cred, 'creditos' => $cred];
                break;

            default:
                return [null, 'Tipo de trámite no válido.'];
        }

        $datos['emitido_fecha'] = date('Y-m-d');
        $matriculaId = (int)($tipo === 'CERTIFICADO_MODULAR' ? $this->matriculaDeCarrera($mats, (string)$datos['carrera']) : ($m['id'] ?? $mats[0]['id']));

        $this->db->beginTransaction();
        try {
            $pagoId = null;
            if ($monto > 0) {
                $pagoId = (new PagoDAO())->crear($matriculaId, 'Constancia / Certificado', $monto, $metodo, date('Y-m-d'),
                                                  TIPOS_TRAMITE[$tipo], $usuario);
            }
            $id = (new TramiteDAO())->crear($tipo, $alumnoId, $matriculaId, $datos, $pagoId, $usuario);
            $this->db->commit();
            return [$id, null];
        } catch (Throwable $t) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log($t->getMessage());
            return [null, DEBUG ? 'Error de BD: ' . $t->getMessage() : 'No se pudo emitir el trámite.'];
        }
    }

    private function matriculaDeCarrera(array $mats, string $carrera): int
    {
        foreach ($mats as $m) if ($m['carrera'] === $carrera) return (int)$m['id'];
        return (int)$mats[0]['id'];
    }
}

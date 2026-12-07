<?php
declare(strict_types=1);
/**
 * Configuración global + Conexión PDO (Singleton) + utilidades.
 * BASE_URL se calcula sola según la carpeta donde esté instalado el proyecto.
 */
$__raiz = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
$__doc = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', ($__doc !== '' && stripos($__raiz, $__doc) === 0) ? rtrim(substr($__raiz, strlen($__doc)), '/') : '');
unset($__raiz, $__doc);

const SESION_KEY = 'matricula_usuario';
// Muestra el detalle técnico de los errores de BD SOLO cuando el sistema corre en localhost (en un servidor real queda en false).
define('DEBUG', in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1', '::1'], true));
const DB_HOST = 'localhost';
const DB_NAME = 'sistema_matricula';
const DB_USER = 'root';
const DB_PASS = '';

const INSTITUCION = 'Instituto de Educación Superior Tecnológico';
// Carreras iniciales; el Panel de Control puede agregar más (aparecen al crear su primera unidad didáctica).
const CARRERAS_BASE = ['Computación e Informática', 'Enfermería Técnica', 'Administración de Empresas',
                       'Asistencia Administrativa', 'Contabilidad', 'Gastronomía'];
const SEMESTRES = ['I Semestre', 'II Semestre', 'III Semestre', 'IV Semestre', 'V Semestre', 'VI Semestre'];
const CONCEPTOS = ['Matrícula', 'Pensión mensual', 'Derecho de examen', 'Constancia / Certificado', 'Otro'];
const METODOS = ['Efectivo', 'Transferencia', 'Yape', 'Plin', 'Tarjeta'];
const ESTADOS_MATRICULA = ['MATRICULADO' => 'Matriculado', 'RETIRADO' => 'Retirado', 'RESERVA' => 'Reserva de matrícula', 'EGRESADO' => 'Egresado'];
const TURNOS = ['Mañana', 'Tarde', 'Noche'];
const TIPOS_EVALUACION = ['Semestral', 'Por módulos'];

// =====================  FASE 2: académico · finanzas · trámites · portal  =====================
const SESION_ALUMNO = 'matricula_alumno';          // sesión del portal del estudiante (separada de la del personal)
const ROLES = ['ADMIN' => 'Administrador', 'PERSONAL' => 'Personal administrativo', 'DOCENTE' => 'Docente'];
// Módulos a los que puede entrar cada rol ('*' = todos). Se valida en index.php, no solo en el menú.
const ROL_MODULOS = [
    'ADMIN'    => ['*'],
    'PERSONAL' => ['inicio', 'matriculas', 'alumnos', 'pagos', 'morosidad', 'tramites', 'kardex'],
    'DOCENTE'  => ['notas', 'asistencia'],
];
// =====================  >>> NUEVO: API DE CONSULTA DE DNI (RENIEC)  <<<  =====================
// Esta sección se AGREGÓ para integrar una API externa. La usa el archivo ajax/consulta_dni.php.
//  - API_DNI_URL:   dirección del servicio (cambie solo si usa otro proveedor).
//  - API_DNI_TOKEN: clave personal que da el proveedor al registrarse. PÉGUELA ENTRE LAS COMILLAS.
//  Si el token queda vacío, el sistema funciona igual y el DNI se escribe a mano.
const API_DNI_URL   = 'https://api.apis.net.pe/v2/reniec/dni';
const API_DNI_TOKEN = 'sk_21570.bePAQdJdL5OVKPgeQUi2gAH1qB5kW0w6';   // <-- pegue aquí su token
// =====================  >>> FIN API DE DNI  <<<  =====================
// =====================  >>> NUEVO: API DE CORREO (Gmail SMTP, gratuita)  <<<  =====================
const MAIL_HOST   = 'sandbox.smtp.mailtrap.io';
const MAIL_PORT   = 2525;
const MAIL_USER   = '1dce921d695f40';
const MAIL_PASS   = '749fe2edc551a8';
const MAIL_NOMBRE = 'Sistema de Matrícula';
// =====================  >>> FIN API DE CORREO  <<<  =====================S
// Reglas académicas (ajústelas al reglamento institucional)
const NOTA_MAX = 20;
const NOTA_MINIMA = 13;               // nota mínima aprobatoria
const ASISTENCIA_MINIMA = 70;         // % mínimo de asistencia; por debajo el alumno queda INHABILITADO
const REDONDEAR_NOTA_FINAL = true;    // true: el promedio final se redondea al entero (0.5 sube)
const ESTADOS_ASISTENCIA = ['P' => 'Presente', 'F' => 'Falta', 'T' => 'Tardanza', 'J' => 'Justificada'];
const ESTADOS_CURSO = ['CURSANDO' => 'Cursando', 'APROBADO' => 'Aprobado', 'DESAPROBADO' => 'Desaprobado', 'INHABILITADO' => 'Inhabilitado'];
// Cada módulo agrupa semestres (1 = I Semestre ... 6 = VI Semestre)
const MODULOS_SEMESTRES = ['Módulo I' => [1, 2], 'Módulo II' => [3, 4], 'Módulo III' => [5, 6]];
// Conceptos de pago que se concilian contra el cronograma de cuotas (morosidad)
const CONCEPTOS_CUOTA = ['Matrícula', 'Pensión mensual'];
const TIPOS_TRAMITE = [
    'CONSTANCIA_MATRICULA' => 'Constancia de matrícula',
    'CONSTANCIA_ESTUDIOS'  => 'Constancia de estudios',
    'CONSTANCIA_EGRESADO'  => 'Constancia de egresado',
    'CERTIFICADO_ESTUDIOS' => 'Certificado de estudios',
    'CERTIFICADO_MODULAR'  => 'Certificado modular',
];
const BLOQUEAR_TRAMITE_MOROSO = true; // no emite trámites a alumnos con deuda vencida (ADMIN puede forzar)
const LOGIN_MAX_INTENTOS = 5;         // intentos fallidos permitidos por DNI en la ventana
const LOGIN_VENTANA_MIN = 15;         // minutos de bloqueo/ventana de intentos


if (session_status() === PHP_SESSION_NONE) {
    // Nombre y ruta propios: evitan chocar con la sesión de otros proyectos en localhost
    session_name('MATRICULA_SESSID');
    session_set_cookie_params(['path' => (BASE_URL ?: '') . '/', 'httponly' => true, 'samesite' => 'Lax',
                               'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}

final class Conexion
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                    DB_USER, DB_PASS,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                     PDO::ATTR_EMULATE_PREPARES => false]
                );
            } catch (PDOException $e) {
                error_log('Conexión fallida: ' . $e->getMessage());
                http_response_code(500);
                exit('No se pudo conectar a la base de datos. Verifique que MySQL esté activo y que haya importado el script SQL.');
            }
        }
        return self::$pdo;
    }
}

require_once __DIR__ . '/iconos.php';   // íconos SVG: ico('nombre')

/** Escapa texto para HTML (previene XSS). */
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_valido(?string $t): bool { return is_string($t) && hash_equals($_SESSION['csrf'] ?? '', $t); }

/** Genera las etiquetas <option> de un <select>, marcando la opción seleccionada. */
function opciones(array $items, string $seleccionado = ''): string
{
    $html = '';
    foreach ($items as $it) {
        $sel = ($it === $seleccionado) ? ' selected' : '';
        $html .= '<option value="' . e($it) . '"' . $sel . '>' . e($it) . '</option>';
    }
    return $html;
}

function soles(mixed $n): string { return 'S/ ' . number_format((float)$n, 2, '.', ','); }
function fecha_es(?string $f): string { return $f ? date('d/m/Y', strtotime($f)) : '—'; }
function nro_recibo(int $id): string { return 'R-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT); }

function fecha_valida(string $f): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d !== false && $d->format('Y-m-d') === $f;
}

/** URL del logo institucional (cadena vacía si no hay logo). */
function logo_url(array $inst): string
{
    $f = $inst['logo'] ?? '';
    $ruta = __DIR__ . '/../assets/uploads/' . $f;
    return ($f !== '' && is_file($ruta)) ? BASE_URL . '/assets/uploads/' . rawurlencode($f) . '?v=' . filemtime($ruta) : '';
}

/** Posición (1..n) de un semestre dentro de SEMESTRES; 0 si no existe. */
function indice_semestre(string $s): int { $i = array_search($s, SEMESTRES, true); return $i === false ? 0 : $i + 1; }
function nota_fmt(mixed $n): string { return ($n === null || $n === '') ? '—' : number_format((float)$n, REDONDEAR_NOTA_FINAL ? 0 : 2, '.', ''); }
function nota_eval_fmt(mixed $n): string { return ($n === null || $n === '') ? '' : rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.'); }
function dni_oculto(string $d): string { return strlen($d) === 8 ? '****' . substr($d, 4) : '********'; }
function fecha_larga(?string $f = null): string
{
    $m = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = $f ? strtotime($f) : time();
    return date('j', $t) . ' de ' . $m[(int)date('n', $t) - 1] . ' de ' . date('Y', $t);
}
function nro_tramite(int $anio, int $numero): string { return 'T-' . $anio . '-' . str_pad((string)$numero, 5, '0', STR_PAD_LEFT); }
function url_verificacion(string $codigo): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . '/verificar.php?codigo=' . rawurlencode($codigo);
}
function ip_cliente(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }


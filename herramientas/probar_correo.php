<?php
declare(strict_types=1);
/**
 * PRUEBA TEMPORAL DEL CORREO: envía un mensaje de prueba a su propio Gmail y muestra el resultado o el error exacto.
 * Uso: abrir  localhost/MATRICULA5/sistema_matricula/herramientas/probar_correo.php   (con la sesión iniciada)
 * IMPORTANTE: BORRE este archivo cuando termine de probar.
 */
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../libs/PHPMailer/Exception.php';
require_once __DIR__ . '/../libs/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/SMTP.php';
use PHPMailer\PHPMailer\PHPMailer;

header('Content-Type: text/plain; charset=utf-8');
if (empty($_SESSION[SESION_KEY])) exit("Inicie sesión en el sistema y vuelva a abrir esta página.\n");
if (!DEBUG) exit("Solo funciona en localhost.\n");

echo "1) MAIL_USER configurado: " . (MAIL_USER !== '' ? 'SÍ (' . MAIL_USER . ')' : "NO -> falta pegar su correo en config/conexion.php") . "\n";
echo "2) MAIL_PASS configurado: " . (MAIL_PASS !== '' ? 'SÍ (' . strlen(MAIL_PASS) . ' caracteres; debe ser 16)' : "NO -> falta la contraseña de aplicación") . "\n";
echo "3) Extensión cURL/OpenSSL: " . (extension_loaded('openssl') ? 'openssl OK' : 'FALTA openssl en php.ini (extension=openssl)') . "\n\n";
if (MAIL_USER === '' || MAIL_PASS === '') exit("Complete los datos y recargue.\n");

$m = new PHPMailer(true);
try {
    $m->isSMTP(); $m->Host = MAIL_HOST; $m->Port = MAIL_PORT; $m->SMTPAuth = true;
    $m->Username = MAIL_USER; $m->Password = str_replace(' ', '', MAIL_PASS);
    $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; $m->Timeout = 15; $m->CharSet = 'UTF-8';
    $m->setFrom(filter_var(MAIL_USER, FILTER_VALIDATE_EMAIL) ? MAIL_USER : 'sistema@matricula.local', MAIL_NOMBRE);
    $m->addAddress(filter_var(MAIL_USER, FILTER_VALIDATE_EMAIL) ? MAIL_USER : 'alumno@ejemplo.com');   // Gmail: a usted mismo; Mailtrap: a una dirección de ejemplo
    $m->isHTML(true); $m->Subject = 'Prueba del sistema de matrícula';
    $m->Body = '<p>Si lee esto, el <strong>correo del sistema funciona</strong>. ✅</p>';
    $m->send();
    echo "RESULTADO: ENVIADO. Revise su bandeja de Gmail (y Spam), o el panel de Mailtrap si usa Mailtrap.\n";
} catch (\Throwable $e) {
    echo "RESULTADO: ERROR\n" . $e->getMessage() . "\n";
}

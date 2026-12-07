<?php
declare(strict_types=1);
/**
 * =====================  NUEVO: API DE CORREO (SMTP de Gmail con PHPMailer)  =====================
 * Servicio que envía correos HTML. Es gratuito (Gmail permite unos 500 envíos al día).
 * Configuración en config/conexion.php (MAIL_HOST, MAIL_PORT, MAIL_USER, MAIL_PASS).
 * Un fallo al enviar NUNCA debe romper el sistema: enviar() devuelve true/false y registra el error.
 * ===============================================================================================
 */
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../libs/PHPMailer/Exception.php';
require_once __DIR__ . '/../../libs/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../../libs/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

class CorreoService
{
    /** Motivo del último fallo de envío (para mostrarlo en pantalla cuando se trabaja en localhost). */
    public static string $ultimoError = '';

    /** ¿Está configurado el envío? (hay usuario y clave) */
    public static function configurado(): bool { return MAIL_USER !== '' && MAIL_PASS !== ''; }

    /** Envía un correo HTML. Devuelve true si salió bien. */
    public static function enviar(string $para, string $asunto, string $html): bool
    {
        self::$ultimoError = '';
        if (!self::configurado()) { self::$ultimoError = 'faltan MAIL_USER o MAIL_PASS en config/conexion.php'; return false; }
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) { self::$ultimoError = 'el correo del alumno no es válido: ' . $para; return false; }
        try {
            $m = new PHPMailer(true);              // true = lanza excepciones
            $m->isSMTP();                          // enviar por SMTP (servidor de Gmail)
            $m->Host       = MAIL_HOST;
            $m->Port       = MAIL_PORT;
            $m->SMTPAuth   = true;
            $m->Username   = MAIL_USER;            // credenciales de la API
            $m->Password   = str_replace(' ', '', MAIL_PASS);   // quita espacios por si se copió con ellos
            $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $m->Timeout    = 10;                   // no esperar más de 10 s
            $m->CharSet    = 'UTF-8';
            // Remitente: con Gmail es el mismo correo; con servicios como Mailtrap el usuario no es un correo, y se usa uno genérico.
            $m->setFrom(filter_var(MAIL_USER, FILTER_VALIDATE_EMAIL) ? MAIL_USER : 'sistema@matricula.local', MAIL_NOMBRE);
            $m->addAddress($para);
            $m->isHTML(true);
            $m->Subject = $asunto;
            $m->Body    = $html;
            $m->AltBody = trim(strip_tags(str_replace(['<br>', '</p>'], "\n", $html)));
            $m->send();
            return true;
        } catch (\Throwable $e) {
            self::$ultimoError = $e->getMessage();      // motivo del fallo, para mostrarlo en localhost
            error_log('CorreoService: ' . $e->getMessage());   // queda en el log de PHP, no se muestra al usuario
            return false;
        }
    }
}

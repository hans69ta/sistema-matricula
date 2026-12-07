<?php
declare(strict_types=1);
/**
 * =====================  NUEVO: INTEGRACIÓN CON GOOGLE CALENDAR (gratuita, sin clave)  =====================
 * Se hace de dos maneras que no requieren registrarse ni pagar:
 *  1) Enlace "Agregar a Google Calendar": una URL oficial de Google que abre el evento ya escrito.
 *  2) Archivo .ics: formato estándar que importan Google Calendar, Outlook y el calendario del celular.
 * ==========================================================================================================
 */
class CalendarioHelper
{
    /** Enlace que abre Google Calendar con el evento (todo el día) listo para guardar. $fecha = 'YYYY-MM-DD'. */
    public static function urlGoogle(string $titulo, string $fecha, string $detalle = ''): string
    {
        $ini = date('Ymd', strtotime($fecha));
        $fin = date('Ymd', strtotime($fecha . ' +1 day'));       // en eventos de todo el día, el fin es el día siguiente
        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE', 'text' => $titulo, 'dates' => $ini . '/' . $fin, 'details' => $detalle,
        ]);
    }

    /** Escapa texto para un archivo .ics */
    private static function esc(string $t): string
    {
        return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\;", "\\,", "\\n", "\\n"], $t);
    }

    /** Arma un archivo .ics con varios eventos de todo el día: cada uno ['titulo'=>, 'fecha'=>'YYYY-MM-DD', 'detalle'=>]. */
    public static function ics(array $eventos): string
    {
        $l = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Sistema de Matricula//ES', 'CALSCALE:GREGORIAN'];
        foreach ($eventos as $i => $ev) {
            $ini = date('Ymd', strtotime($ev['fecha']));
            $fin = date('Ymd', strtotime($ev['fecha'] . ' +1 day'));
            $l[] = 'BEGIN:VEVENT';
            $l[] = 'UID:' . md5($ev['titulo'] . $ev['fecha'] . $i) . '@sistema-matricula';
            $l[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            $l[] = 'DTSTART;VALUE=DATE:' . $ini;
            $l[] = 'DTEND;VALUE=DATE:' . $fin;
            $l[] = 'SUMMARY:' . self::esc($ev['titulo']);
            $l[] = 'DESCRIPTION:' . self::esc($ev['detalle'] ?? '');
            $l[] = 'END:VEVENT';
        }
        $l[] = 'END:VCALENDAR';
        return implode("\r\n", $l) . "\r\n";
    }

    /** Los 3 eventos de un periodo académico (inicio de clases, cierre de matrícula, fin del periodo). */
    public static function eventosPeriodo(array $p): array
    {
        $n = (string)$p['nombre'];
        return [
            ['titulo' => "Inicio de clases $n",     'fecha' => $p['fecha_inicio'],           'detalle' => "Inicio del periodo académico $n."],
            ['titulo' => "Cierre de matrícula $n",  'fecha' => $p['fecha_cierre_matricula'], 'detalle' => "Último día para matricularse en el periodo $n."],
            ['titulo' => "Fin del periodo $n",      'fecha' => $p['fecha_fin'],              'detalle' => "Fin del periodo académico $n."],
        ];
    }
}

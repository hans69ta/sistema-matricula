<?php
declare(strict_types=1);
/**
 * Descarga las fechas de un periodo académico como archivo .ics
 * (se abre en Google Calendar, Outlook o el calendario del celular).
 * Uso: ajax/calendario.php?periodo=<id>   (requiere sesión de ADMIN o PERSONAL)
 */
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../models/dao/PeriodoDAO.php';
require_once __DIR__ . '/../models/services/CalendarioHelper.php';

if (empty($_SESSION[SESION_KEY])) { http_response_code(401); exit('Sesión requerida.'); }
if (($_SESSION[SESION_KEY]['rol'] ?? '') === 'DOCENTE') { http_response_code(403); exit('Sin permiso.'); }

$p = (new PeriodoDAO())->obtener((int)($_GET['periodo'] ?? 0));
if (!$p) { http_response_code(404); exit('Periodo no encontrado.'); }

$archivo = 'periodo-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$p['nombre']) . '.ics';
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $archivo . '"');
echo CalendarioHelper::ics(CalendarioHelper::eventosPeriodo($p));

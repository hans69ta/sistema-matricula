<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
$al = portal_alumno();
$pago = (new PagoDAO())->obtener((int)($_GET['id'] ?? 0));
// Solo el recibo propio y no anulado
if (!$pago || $pago['dni'] !== $al['dni'] || !empty($pago['anulado'])) { http_response_code(404); exit('Recibo no encontrado.'); }
$inst = (new ConfiguracionDAO())->obtener();
require __DIR__ . '/../views/recibo.php';

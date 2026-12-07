<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
$al = portal_alumno();
$tramite = (new TramiteDAO())->obtener((int)($_GET['id'] ?? 0));
// Solo documentos propios y vigentes
if (!$tramite || (int)$tramite['alumno_id'] !== (int)$al['alumno_id'] || $tramite['anulado']) { http_response_code(404); exit('Documento no encontrado.'); }
$datos = json_decode((string)$tramite['datos'], true) ?: [];
$inst = (new ConfiguracionDAO())->obtener();
require __DIR__ . '/../views/tramite_documento.php';

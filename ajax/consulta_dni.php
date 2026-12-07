<?php
declare(strict_types=1);
/**
 * =====================  NUEVO: INTEGRACIÓN CON LA API DE DNI (lado del servidor)  =====================
 * Archivo AGREGADO al sistema. Recibe un DNI desde el navegador (api_dni.js), lo consulta en una API
 * externa de RENIEC usando el token guardado en config/conexion.php, y devuelve nombres y apellidos en JSON.
 * Flujo:  navegador -> ajax/consulta_dni.php -> API externa -> ajax/consulta_dni.php -> navegador
 * El token se queda en el servidor, nunca viaja al navegador.
 * =====================================================================================================
 */
require_once __DIR__ . '/../config/conexion.php';

header('Content-Type: application/json; charset=utf-8');

// Seguridad 1: solo usuarios con sesión iniciada pueden usar esta consulta.
if (empty($_SESSION[SESION_KEY])) { http_response_code(401); echo '{"error":"Sesión requerida"}'; exit; }

// Seguridad 2: el DNI debe tener exactamente 8 dígitos.
$dni = trim($_GET['dni'] ?? '');
if (!preg_match('/^\d{8}$/', $dni)) { http_response_code(422); echo '{"error":"DNI inválido"}'; exit; }

// Si aún no se configuró el token (config/conexion.php), avisar sin romper el sistema.
if (API_DNI_TOKEN === '') { http_response_code(503); echo '{"error":"API de DNI sin configurar (falta el token en config/conexion.php)"}'; exit; }
// La llamada a la API usa cURL: debe estar activada en php.ini (extension=curl).
if (!function_exists('curl_init')) { http_response_code(500); echo '{"error":"Active extension=curl en php.ini"}'; exit; }

// ---- LLAMADA A LA API EXTERNA ----
$ch = curl_init(API_DNI_URL . '?numero=' . $dni);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,                    // devolver la respuesta como texto
    CURLOPT_TIMEOUT        => 8,                       // no esperar más de 8 segundos
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . API_DNI_TOKEN, 'Accept: application/json'],  // envío del token
]);
$resp = curl_exec($ch);
$http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// ---- PROCESAR LA RESPUESTA (JSON) ----
$j = $resp !== false ? json_decode($resp, true) : null;
if ($http !== 200 || !is_array($j)) { http_response_code(404); echo '{"error":"No se encontró el DNI o el servicio no responde"}'; exit; }

// Los nombres de los campos dependen del proveedor (apis.net.pe: nombres, apellidoPaterno, apellidoMaterno).
// Si usa otro proveedor, ajuste solo estas tres claves.
echo json_encode([
    'nombre'   => (string)($j['nombres'] ?? ''),
    'apellido' => trim(($j['apellidoPaterno'] ?? '') . ' ' . ($j['apellidoMaterno'] ?? '')),
], JSON_UNESCAPED_UNICODE);

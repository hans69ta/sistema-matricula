<?php
declare(strict_types=1);
/**
 * =====================  NUEVO: API DE CÓDIGOS QR (api.qrserver.com, gratuita y sin clave)  =====================
 * Servicio que consume una API REST pública: se le envía un texto (aquí, el enlace de verificación de una constancia)
 * por HTTP GET y devuelve la imagen PNG del código QR. No requiere token ni registro.
 *   Petición:  GET https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=<texto>
 *   Respuesta: imagen PNG
 * La llamada se hace desde el SERVIDOR con cURL (igual que la consulta de DNI) y la imagen se incrusta en el documento.
 * Si la API no responde, devuelve null y el documento se imprime igual, solo que sin QR (nunca se rompe).
 * ================================================================================================================
 */
class QrService
{
    /** Dirección de la API (se puede cambiar si algún día se usa otro proveedor). */
    public static string $url = 'https://api.qrserver.com/v1/create-qr-code/';

    /** Devuelve el QR como "data URI" (data:image/png;base64,...) listo para <img src="...">, o null si falla. */
    public static function imagen(string $texto, int $lado = 140): ?string
    {
        if ($texto === '' || strlen($texto) > 1000 || !function_exists('curl_init')) return null;

        // Caché en disco: el mismo texto no se vuelve a pedir a la API (rápido y respetuoso con el servicio).
        $cache = sys_get_temp_dir() . '/qr_' . md5($lado . '|' . $texto) . '.png';
        if (is_file($cache) && filesize($cache) > 0) return 'data:image/png;base64,' . base64_encode((string)file_get_contents($cache));

        // ---- LLAMADA A LA API ----
        $ch = curl_init(self::$url . '?' . http_build_query(['size' => $lado . 'x' . $lado, 'margin' => 4, 'data' => $texto]));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_FOLLOWLOCATION => false]);
        $png  = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $tipo = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        // ---- VALIDAR LA RESPUESTA: debe ser 200, de tipo imagen PNG ----
        if ($png === false || $http !== 200 || stripos($tipo, 'image/png') === false || strncmp($png, "\x89PNG", 4) !== 0) {
            error_log('QrService: la API de QR no respondió correctamente (HTTP ' . $http . ')');
            return null;
        }
        @file_put_contents($cache, $png);
        return 'data:image/png;base64,' . base64_encode($png);
    }
}

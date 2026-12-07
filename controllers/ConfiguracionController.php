<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/ConfiguracionDAO.php';

/** Configuración institucional (solo ADMIN): datos del instituto y logo. */
class ConfiguracionController extends BaseController
{
    private ConfiguracionDAO $config;

    public function __construct()
    {
        $this->exigirAdmin('inicio');
        $this->config = new ConfiguracionDAO();
    }

    public function index(): void
    {
        $this->render('configuracion', [], 'Configuración institucional');
    }

    public function guardar(): void
    {
        $this->exigirPost('configuracion');
        $d = [];
        foreach (['nombre', 'codigo_modular', 'direccion', 'telefono', 'correo', 'director'] as $c) {
            $d[$c] = trim($_POST[$c] ?? '');
        }
        $err = [];
        if (mb_strlen($d['nombre']) < 3 || mb_strlen($d['nombre']) > 150) $err[] = 'El nombre debe tener entre 3 y 150 caracteres.';
        if (mb_strlen($d['codigo_modular']) > 30) $err[] = 'Código modular demasiado largo.';
        if (mb_strlen($d['direccion']) > 200 || mb_strlen($d['director']) > 100) $err[] = 'Dirección o nombre del director demasiado largos.';
        if ($d['telefono'] !== '' && !preg_match('/^[0-9+\-() ]{6,25}$/', $d['telefono'])) $err[] = 'Teléfono no válido.';
        if ($d['correo'] !== '' && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) $err[] = 'Correo no válido.';

        $logo = null;
        if (!$err && !empty($_FILES['logo']['name'])) {
            [$logo, $errLogo] = $this->procesarLogo($_FILES['logo']);
            if ($errLogo) $err[] = $errLogo;
        }
        if ($err) $this->volver('configuracion', 'error', implode(' ', $err));

        try {
            $anterior = $this->config->obtener()['logo'];
            $this->config->guardar($d);
            if ($logo) {
                $this->config->guardarLogo($logo);
                if (preg_match('/^logo_\d+\.(png|jpg|gif|webp)$/', $anterior)) @unlink(__DIR__ . '/../assets/uploads/' . $anterior);
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('configuracion', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo guardar la configuración.');
        }
        $this->volver('configuracion', 'ok', 'Configuración guardada.');
    }

    /** Valida y guarda el logo. Devuelve [nombreArchivo|null, error|null]. */
    private function procesarLogo(array $f): array
    {
        if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'No se pudo subir el logo (código ' . $f['error'] . ').'];
        if ($f['size'] > 2 * 1024 * 1024) return [null, 'El logo no debe superar 2 MB.'];
        $info = @getimagesize($f['tmp_name']);
        $tipos = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        $ext = $tipos[$info[2] ?? 0] ?? null;
        if (!$ext) return [null, 'El logo debe ser una imagen PNG, JPG, GIF o WEBP.'];
        $dir = __DIR__ . '/../assets/uploads';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) return [null, 'No se pudo crear la carpeta de logos.'];
        $nombre = 'logo_' . time() . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nombre)) return [null, 'No se pudo guardar el logo.'];
        return [$nombre, null];
    }
}

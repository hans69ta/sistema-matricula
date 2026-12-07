<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/services/TramiteService.php';
require_once __DIR__ . '/../models/dao/CursoDAO.php';

/** Secretaría: emisión instantánea de constancias y certificados (con código de verificación). */
class TramiteController extends BaseController
{
    private TramiteDAO $tramites;

    public function __construct()
    {
        $this->exigirRol(['ADMIN', 'PERSONAL'], 'inicio');
        $this->tramites = new TramiteDAO();
    }

    public function index(): void
    {
        $dni = preg_replace('/\D/', '', (string)($_GET['dni'] ?? ''));
        $ultimo = $_SESSION['ultimo_tramite'] ?? null;
        unset($_SESSION['ultimo_tramite']);
        $this->render('tramites', [
            'lista' => $this->tramites->listar($dni ?: null),
            'dniFiltro' => $dni,
            'carreras' => (new CursoDAO())->carreras(),
            'ultimoTramite' => $ultimo,
        ], 'Trámites y Documentos');
    }

    public function emitir(): void
    {
        $this->exigirPost('tramites');
        [$id, $error] = (new TramiteService())->emitir($_POST, $_SESSION[SESION_KEY]['nombre'], $this->esAdmin());
        if ($error !== null || $id === null) {
            $_SESSION['old'] = ['dni' => $_POST['dni'] ?? '', 'tipo' => $_POST['tipo'] ?? ''];
            $this->volver('tramites', 'error', $error ?? 'No se pudo emitir el trámite.');
        }
        $_SESSION['ultimo_tramite'] = $id;
        $this->volver('tramites', 'ok', 'Trámite emitido correctamente.');
    }

    /** Documento imprimible (sin menú lateral). */
    public function ver(): void
    {
        $tramite = $this->tramites->obtener((int)($_GET['id'] ?? 0));
        if (!$tramite) { http_response_code(404); exit('Documento no encontrado.'); }
        $datos = json_decode((string)$tramite['datos'], true) ?: [];
        $inst = (new ConfiguracionDAO())->obtener();
        require __DIR__ . '/../views/tramite_documento.php';
    }

    public function anular(): void
    {
        $this->exigirPost('tramites');
        $this->exigirAdmin('tramites');
        $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 255);
        if (mb_strlen($motivo) < 3) $this->volver('tramites', 'error', 'Indique el motivo de la anulación.');
        $ok = $this->tramites->anular((int)($_POST['id'] ?? 0), $motivo, $_SESSION[SESION_KEY]['nombre']);
        $this->volver('tramites', $ok ? 'ok' : 'error', $ok ? 'Documento anulado: dejará de ser válido en la verificación pública.' : 'No se pudo anular.');
    }
}

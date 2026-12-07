<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/KardexDAO.php';
require_once __DIR__ . '/../models/dao/AlumnoDAO.php';
require_once __DIR__ . '/../models/dao/CuotaDAO.php';

/** Kardex: historial académico completo del alumno, para la secretaría. */
class KardexController extends BaseController
{
    public function __construct() { $this->exigirRol(['ADMIN', 'PERSONAL'], 'inicio'); }

    public function index(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $dao = new KardexDAO();
        $alumno = isset($_GET['alumno']) ? (new AlumnoDAO())->obtener((int)$_GET['alumno']) : null;
        $this->render('kardex', [
            'q' => $q,
            'resultados' => (!$alumno && $q !== '') ? $dao->buscar($q) : [],
            'alumno' => $alumno,
            'kardex' => $alumno ? $dao->kardex((int)$alumno['id']) : null,
            'deuda' => $alumno ? (new CuotaDAO())->deudaAlumno((int)$alumno['id']) : 0.0,
        ], 'Kardex del Alumno');
    }
}

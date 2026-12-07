<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/dao/AlumnoDAO.php';
require_once __DIR__ . '/../models/dao/AlumnoAccesoDAO.php';

/** Módulo Alumnos: ficha única de cada persona. */
class AlumnoController extends BaseController
{
    private AlumnoDAO $alumnos;
    public function __construct() { $this->alumnos = new AlumnoDAO(); }

    public function index(): void
    {
        $edit = isset($_GET['editar']) ? $this->alumnos->obtener((int)$_GET['editar']) : null;
        $acceso = $_SESSION['acceso_temp'] ?? null;      // clave temporal: se muestra una sola vez
        unset($_SESSION['acceso_temp']);
        $this->render('alumnos', ['lista' => $this->alumnos->listar(), 'edit' => $edit, 'acceso' => $acceso], 'Alumnos');
    }

    /** Genera (o reinicia) el acceso al portal del estudiante: usuario = DNI + clave temporal. */
    public function acceso(): void
    {
        $this->exigirPost('alumnos');
        $a = $this->alumnos->obtener((int)($_POST['id'] ?? 0));
        if (!$a) $this->volver('alumnos', 'error', 'El alumno no existe.');
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';       // sin caracteres confundibles (0/O, 1/I/L)
        $clave = '';
        for ($i = 0; $i < 8; $i++) $clave .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        try {
            (new AlumnoAccesoDAO())->generar((int)$a['id'], $clave);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('alumnos', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo generar el acceso.');
        }
        $_SESSION['acceso_temp'] = ['nombre' => $a['apellido'] . ', ' . $a['nombre'], 'dni' => $a['dni'], 'clave' => $clave];
        $this->volver('alumnos', 'ok', 'Acceso al portal generado.');
    }

    public function guardar(): void
    {
        $this->exigirPost('alumnos');
        $id = (int)($_POST['id'] ?? 0);
        $d = [];
        foreach (['dni', 'nombre', 'apellido', 'fecha_nacimiento', 'sexo', 'telefono', 'correo', 'direccion', 'apoderado_nombre', 'apoderado_telefono'] as $c) {
            $d[$c] = trim($_POST[$c] ?? '');
        }
        $patron = '/^[\p{L}][\p{L} \'\-]{1,78}$/u';
        $tel = '/^[0-9+\-() ]{6,25}$/';
        $err = [];
        if (!preg_match('/^\d{8}$/', $d['dni'])) $err[] = 'El DNI debe tener exactamente 8 dígitos.';
        if (!preg_match($patron, $d['nombre'])) $err[] = 'Nombre inválido.';
        if (!preg_match($patron, $d['apellido'])) $err[] = 'Apellido inválido.';
        if ($d['fecha_nacimiento'] !== '' && (!fecha_valida($d['fecha_nacimiento']) || $d['fecha_nacimiento'] > date('Y-m-d'))) $err[] = 'Fecha de nacimiento no válida.';
        if (!in_array($d['sexo'], ['', 'M', 'F'], true)) $err[] = 'Sexo no válido.';
        if ($d['telefono'] !== '' && !preg_match($tel, $d['telefono'])) $err[] = 'Teléfono no válido.';
        if ($d['apoderado_telefono'] !== '' && !preg_match($tel, $d['apoderado_telefono'])) $err[] = 'Teléfono del apoderado no válido.';
        if ($d['correo'] !== '' && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) $err[] = 'Correo no válido.';
        if (mb_strlen($d['direccion']) > 255 || mb_strlen($d['apoderado_nombre']) > 120) $err[] = 'Dirección o nombre del apoderado demasiado largos.';
        if (!$err && $this->alumnos->existeDni($d['dni'], $id ?: null)) $err[] = 'Ya existe un alumno con ese DNI.';
        if ($id && !$this->alumnos->obtener($id)) $err[] = 'El alumno no existe.';

        $extra = $id ? '&editar=' . $id : '';
        if ($err) {
            $_SESSION['old'] = $d;
            $this->volver('alumnos', 'error', implode(' ', $err), $extra);
        }
        try {
            if ($id) $this->alumnos->actualizar($id, $d); else $this->alumnos->crear($d);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->volver('alumnos', 'error', DEBUG ? 'Error de BD: ' . $e->getMessage() : 'No se pudo guardar el alumno.', $extra);
        }
        $this->volver('alumnos', 'ok', $id ? 'Ficha del alumno actualizada.' : 'Alumno registrado correctamente.');
    }
}

<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';

if (!empty($_SESSION[SESION_ALUMNO]['alumno_id'])) { header('Location: ' . BASE_URL . '/portal/inicio.php'); exit; }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dni = preg_replace('/\D/', '', (string)($_POST['dni'] ?? ''));
    $clave = (string)($_POST['password'] ?? '');
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $error = 'La sesión expiró. Recargue la página e intente de nuevo.';
    } elseif (!preg_match('/^\d{8}$/', $dni) || $clave === '') {
        $error = 'Ingrese su DNI (8 dígitos) y su contraseña.';
    } else {
        try {
            $dao = new AlumnoAccesoDAO();
            $ip = ip_cliente();
            if ($dao->bloqueado($dni, $ip)) {
                $error = 'Demasiados intentos fallidos. Espere ' . LOGIN_VENTANA_MIN . ' minutos para volver a intentar.';
            } else {
                $a = $dao->porDni($dni);
                $valido = $a && !empty($a['password_hash']) && (int)($a['activo'] ?? 0) === 1;
                $falso = password_hash('sin-acceso', PASSWORD_DEFAULT);       // mismo costo de cálculo exista o no el DNI
                $ok = password_verify($clave, $valido ? (string)$a['password_hash'] : $falso) && $valido;
                $dao->registrarIntento($dni, $ip, $ok);
                if ($ok) {
                    session_regenerate_id(true);
                    $_SESSION[SESION_ALUMNO] = ['alumno_id' => (int)$a['alumno_id'], 'dni' => $a['dni'],
                                                'nombre' => $a['nombre'] . ' ' . $a['apellido'], 'debe_cambiar' => (int)$a['debe_cambiar']];
                    $dao->registrarLogin((int)$a['alumno_id']);
                    header('Location: ' . BASE_URL . '/portal/' . ($a['debe_cambiar'] ? 'clave.php' : 'inicio.php'));
                    exit;
                }
                $error = 'DNI o contraseña incorrectos. Si es su primer ingreso, pida su clave en secretaría.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'El portal no está disponible por el momento.';
        }
    }
}
$inst = ConfiguracionDAO::porDefecto();
try { $inst = (new ConfiguracionDAO())->obtener(); } catch (PDOException $e) { /* usa valores por defecto */ }
$arteH1  = 'Tus notas y tus pagos, <em>sin hacer cola.</em>';
$arteTxt = 'Consulte su kardex, su estado de cuenta y descargue sus documentos desde cualquier lugar.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal del estudiante · <?= e($inst['nombre']) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tokens.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css">
</head>
<body class="auth">
  <?php require __DIR__ . '/../views/partials/auth_arte.php'; ?>

  <main class="auth-panel">
    <div class="panel-in">
      <p class="tag"><i></i> Portal del estudiante</p>
      <h2>Mi cuenta</h2>
      <p class="lead">Ingrese con su DNI y su contraseña.</p>

      <?php if ($error): ?><div class="auth-msg" role="alert"><?= ico('alerta') ?><span><?= e($error) ?></span></div><?php endif; ?>

      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label class="fld"><span>DNI</span>
          <input type="text" name="dni" required inputmode="numeric" maxlength="8" pattern="\d{8}" autofocus placeholder="8 dígitos">
        </label>
        <label class="fld"><span>Contraseña</span>
          <div class="pw">
            <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            <button type="button" class="eye" aria-label="Mostrar contraseña" aria-pressed="false"><span class="on"><?= ico('ojo') ?></span><span class="off"><?= ico('ojo_off') ?></span></button>
          </div>
        </label>
        <button class="go" type="submit"><span>Ingresar</span><span class="arr"><?= ico('flecha') ?></span></button>
      </form>

      <div class="alt">
        <span>¿Primer ingreso? Pida su clave en secretaría.</span>
        <a href="<?= BASE_URL ?>/login/index.php">Acceso del personal <?= ico('flecha') ?></a>
      </div>
      <p class="fine">Consulte sus notas, su estado de cuenta y sus documentos.</p>
    </div>
  </main>
  <script src="<?= BASE_URL ?>/assets/js/auth.js"></script>
</body>
</html>

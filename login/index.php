<?php
declare(strict_types=1);
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../models/dao/ConfiguracionDAO.php';

if (AuthController::autenticado()) { header('Location: ' . BASE_URL . '/index.php'); exit; }
$error = AuthController::login();
$csrf = csrf_token();

// Datos de la institución (nombre y logo). Si la BD no responde, usa los valores por defecto.
$inst = ConfiguracionDAO::porDefecto();
try { $inst = (new ConfiguracionDAO())->obtener(); } catch (PDOException $e) { /* valores por defecto */ }

$arteH1  = 'Cada semana de clases, <em>en orden.</em>';
$arteTxt = 'Matrículas, notas, asistencia y pagos del instituto reunidos en un solo registro.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Acceso · <?= e($inst['nombre']) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tokens.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css">
</head>
<body class="auth">
  <?php require __DIR__ . '/../views/partials/auth_arte.php'; ?>

  <main class="auth-panel">
    <div class="panel-in">
      <p class="tag"><i></i> Acceso del personal</p>
      <h2>Ingresar</h2>
      <p class="lead">Escriba su usuario y contraseña del sistema.</p>

      <?php if ($error): ?><div class="auth-msg" role="alert"><?= ico('alerta') ?><span><?= e($error) ?></span></div><?php endif; ?>

      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label class="fld"><span>Usuario</span>
          <input type="text" name="usuario" required <?= $error ? '' : 'autofocus' ?> maxlength="50" placeholder="p. ej. admin" autocapitalize="none" spellcheck="false" value="<?= e($_POST['usuario'] ?? '') ?>">
        </label>
        <label class="fld"><span>Contraseña</span>
          <div class="pw">
            <input type="password" name="password" required <?= $error ? 'autofocus' : '' ?> placeholder="••••••••">
            <button type="button" class="eye" aria-label="Mostrar contraseña" aria-pressed="false"><span class="on"><?= ico('ojo') ?></span><span class="off"><?= ico('ojo_off') ?></span></button>
          </div>
        </label>
        <button class="go" type="submit"><span>Entrar al sistema</span><span class="arr"><?= ico('flecha') ?></span></button>
      </form>

      <div class="alt">
        <span>¿Eres estudiante?</span>
        <a href="<?= BASE_URL ?>/portal/index.php">Ir al portal del estudiante <?= ico('flecha') ?></a>
      </div>
      <p class="fine">Acceso restringido a personal autorizado.</p>
    </div>
  </main>
  <script src="<?= BASE_URL ?>/assets/js/auth.js"></script>
</body>
</html>

<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
$al = portal_alumno(true);
$dao = new AlumnoAccesoDAO();
$forzado = !empty($al['debe_cambiar']);
$msg = null; $ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actual = (string)($_POST['actual'] ?? '');
    $nueva = (string)($_POST['nueva'] ?? '');
    $conf = (string)($_POST['confirmar'] ?? '');
    try {
        $hash = $dao->hashActual((int)$al['alumno_id']);
        if (!csrf_valido($_POST['csrf'] ?? null)) $msg = 'La sesión expiró. Recargue la página.';
        elseif (!$hash || !password_verify($actual, $hash)) $msg = 'La contraseña actual no es correcta.';
        elseif (strlen($nueva) < 8) $msg = 'La nueva contraseña debe tener al menos 8 caracteres.';
        elseif (!preg_match('/[A-Za-z]/', $nueva) || !preg_match('/\d/', $nueva)) $msg = 'Use letras y números en la nueva contraseña.';
        elseif ($nueva === $al['dni'] || $nueva === $actual) $msg = 'Elija una contraseña distinta a su DNI y a la actual.';
        elseif ($nueva !== $conf) $msg = 'La confirmación no coincide.';
        else {
            $dao->cambiarClave((int)$al['alumno_id'], $nueva);
            session_regenerate_id(true);
            $_SESSION[SESION_ALUMNO]['debe_cambiar'] = 0;
            $ok = true; $forzado = false;
            $msg = 'Contraseña actualizada correctamente.';
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $msg = 'No se pudo actualizar la contraseña.';
    }
}
portal_top('Cambiar contraseña', 'clave', $al);
?>
<div class="p-card" style="max-width:480px">
  <h2>Cambiar contraseña</h2>
  <?php if ($forzado): ?><div class="alert info">Por seguridad debe cambiar su contraseña temporal antes de continuar.</div><?php endif; ?>
  <?php if ($msg): ?><div class="alert <?= $ok ? 'ok' : 'err' ?>"><?= e($msg) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Contraseña actual<input type="password" name="actual" required autocomplete="current-password"></label>
    <label>Nueva contraseña (mín. 8, con letras y números)<input type="password" name="nueva" required minlength="8" autocomplete="new-password"></label>
    <label>Repita la nueva contraseña<input type="password" name="confirmar" required minlength="8" autocomplete="new-password"></label>
    <button class="btn" type="submit">Guardar contraseña</button>
    <?php if ($ok): ?> <a class="btn out" href="<?= BASE_URL ?>/portal/inicio.php">Ir al inicio</a><?php endif; ?>
  </form>
</div>
<?php portal_bottom();

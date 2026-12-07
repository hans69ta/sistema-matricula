<?php
declare(strict_types=1);
/** Verificación pública de autenticidad de documentos (no requiere sesión). */
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/models/dao/ConfiguracionDAO.php';
require_once __DIR__ . '/models/dao/TramiteDAO.php';
header('Cache-Control: no-store');

$codigo = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string)($_GET['codigo'] ?? $_POST['codigo'] ?? '')));
$doc = null; $consultado = false; $error = null;
if ($codigo !== '') {
    $consultado = true;
    try {
        if (strlen($codigo) === 12) $doc = (new TramiteDAO())->porCodigo($codigo);
    } catch (PDOException $e) { error_log($e->getMessage()); $error = 'Servicio no disponible.'; }
}
$inst = ConfiguracionDAO::porDefecto();
try { $inst = (new ConfiguracionDAO())->obtener(); } catch (PDOException $e) { /* valores por defecto */ }

// ===== NUEVO (QR): "Ver documento completo" =====
// El QR impreso lleva a esta página. Si el documento es auténtico y vigente, con ver=1 se muestra el documento completo
// (solo lectura, tomado de la copia fija guardada al emitirlo). Las NOTAS personales no se publican aquí: se ven en el
// portal del alumno, que pide DNI y clave.
if ($doc && !$doc['anulado'] && ($_GET['ver'] ?? '') === '1') {
    $tramite = $doc;
    $datos = json_decode((string)$tramite['datos'], true) ?: [];
    require __DIR__ . '/views/tramite_documento.php';
    exit;
}
// ===== FIN NUEVO =====
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verificar documento · <?= e($inst['nombre']) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tokens.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css">
</head>
<body class="solo">
  <main class="solo-card">
    <p class="tag"><i></i> <?= e($inst['nombre']) ?></p>
    <h1>Verificación de documentos</h1>
    <p class="lead">Escriba el código de 12 caracteres impreso junto al QR.</p>
    <form method="get">
      <label class="fld"><span>Código de verificación</span>
        <input type="text" name="codigo" maxlength="14" value="<?= e($codigo) ?>" placeholder="Ej.: 3FA91C0B7D22" required autocomplete="off" spellcheck="false">
      </label>
      <button class="go" type="submit"><span>Verificar</span><span class="arr"><?= ico('flecha') ?></span></button>
    </form>
    <?php if ($error): ?><div class="auth-msg" role="alert"><?= ico('alerta') ?><span><?= e($error) ?></span></div>
    <?php elseif ($consultado && $doc && !$doc['anulado']): ?>
      <div class="auth-msg ok"><?= ico('ok') ?><span><strong>Documento auténtico y vigente</strong><br>
        <?= e(TIPOS_TRAMITE[$doc['tipo']] ?? $doc['tipo']) ?> N.° <?= e(nro_tramite((int)$doc['anio'], (int)$doc['numero'])) ?><br>
        Emitido a: <?= e($doc['apellido'] . ', ' . $doc['nombre']) ?> (DNI <?= e(dni_oculto((string)$doc['dni'])) ?>)<br>
        Fecha de emisión: <?= e(fecha_es($doc['emitido_en'])) ?></span></div>
      <?php /* NUEVO (QR): accesos desde el celular después de escanear */ ?>
      <a class="go" style="margin-top:18px" href="?codigo=<?= e(rawurlencode($codigo)) ?>&ver=1"><span>Ver documento completo</span><span class="arr"><?= ico('tramites') ?></span></a>
      <a class="go sec" href="<?= BASE_URL ?>/portal/index.php"><span>Ver mis notas (portal del alumno)</span><span class="arr"><?= ico('birrete') ?></span></a>
    <?php elseif ($consultado && $doc): ?>
      <div class="auth-msg"><?= ico('alerta') ?><span><strong>Documento ANULADO</strong><br>Este código corresponde a un documento que fue anulado y ya no es válido.</span></div>
    <?php elseif ($consultado): ?>
      <div class="auth-msg"><?= ico('alerta') ?><span><strong>No se encontró el documento</strong><br>Revise el código o consulte en secretaría.</span></div>
    <?php endif; ?>
  </main>
</body>
</html>

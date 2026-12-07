<?php
/**
 * Documento oficial imprimible (constancias y certificados). Se genera desde la copia fija guardada al emitirlo.
 * @var array $tramite Fila de `tramites` + datos del alumno
 * @var array $datos   Copia fija de los datos (JSON decodificado)
 * @var array $inst    Datos institucionales
 */
$tipo = $tramite['tipo'];
$sexo = $datos['sexo'] ?? null;
$el = $sexo === 'F' ? 'la estudiante' : ($sexo === 'M' ? 'el estudiante' : 'el/la estudiante');
$nombre = e($datos['alumno'] ?? ($tramite['apellido'] . ', ' . $tramite['nombre']));
$dni = e($datos['dni'] ?? $tramite['dni']);
$carrera = e($datos['carrera'] ?? '');
$nro = nro_tramite((int)$tramite['anio'], (int)$tramite['numero']);
$url = url_verificacion((string)$tramite['codigo']);
// ===== NUEVO (API de QR): imagen del código QR con el enlace de verificación (null si la API no responde) =====
require_once __DIR__ . '/../models/services/QrService.php';
$qr = QrService::imagen($url, 120);
$titulos = ['CONSTANCIA_MATRICULA' => 'CONSTANCIA DE MATRÍCULA', 'CONSTANCIA_ESTUDIOS' => 'CONSTANCIA DE ESTUDIOS', 'CONSTANCIA_EGRESADO' => 'CONSTANCIA DE EGRESADO',
            'CERTIFICADO_ESTUDIOS' => 'CERTIFICADO DE ESTUDIOS', 'CERTIFICADO_MODULAR' => 'CERTIFICADO MODULAR'];
$prom = fn($v) => $v === null ? '—' : number_format((float)$v, 2);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title><?= e($titulos[$tipo] ?? 'Documento') ?> <?= e($nro) ?></title>
<style>
  body{font-family:Georgia,'Times New Roman',serif;color:#1e293b;background:#f1f5f9;margin:0;padding:24px}
  .hoja{max-width:800px;margin:0 auto;background:#fff;padding:48px 56px;border:1px solid #cbd5e1;position:relative}
  .cab{text-align:center;border-bottom:3px double #0f3460;padding-bottom:14px;margin-bottom:26px}
  .cab img{height:64px}.cab h1{margin:6px 0 2px;font-size:20px;color:#0f3460;font-family:Arial,sans-serif}
  .cab small{color:#64748b;font-family:Arial,sans-serif}
  h2{text-align:center;letter-spacing:2px;font-size:22px;margin:10px 0 4px;color:#0f3460}
  .nro{text-align:center;color:#b91c1c;font-family:Arial,sans-serif;font-weight:700;margin-bottom:24px}
  p{line-height:1.8;font-size:16px;text-align:justify}
  table{width:100%;border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;margin:14px 0}
  th,td{border:1px solid #94a3b8;padding:6px 8px}th{background:#e8eef8;text-align:left}.n{text-align:right}
  .pie{display:flex;justify-content:space-around;margin-top:70px;font-family:Arial,sans-serif;font-size:12px;color:#475569}
  .pie div{border-top:1px solid #64748b;padding-top:6px;width:40%;text-align:center}
  .verif{margin-top:34px;padding-top:10px;border-top:1px dashed #94a3b8;font-family:Arial,sans-serif;font-size:11px;color:#64748b;text-align:center}
  .verif strong{color:#0f3460;letter-spacing:1px}
  .verif .qr{display:block;margin:8px auto 4px;width:110px;height:110px}  /* NUEVO: QR de verificación */
  .anulado{position:absolute;inset:0;display:grid;place-items:center;font-size:110px;font-weight:700;color:rgba(185,28,28,.22);transform:rotate(-25deg);pointer-events:none;font-family:Arial,sans-serif}
  .acciones{text-align:center;margin-top:18px}
  button{background:#1d6fd8;color:#fff;border:0;border-radius:8px;padding:10px 22px;font-size:14px;cursor:pointer}
  @media print{body{background:#fff;padding:0}.hoja{border:0;padding:20px 30px}.acciones{display:none}}
</style>
</head>
<body>
<div class="hoja">
  <?php if ($tramite['anulado']): ?><div class="anulado">ANULADO</div><?php endif; ?>
  <div class="cab">
    <?php if (logo_url($inst)): ?><img src="<?= e(logo_url($inst)) ?>" alt=""><?php endif; ?>
    <h1><?= e($inst['nombre']) ?></h1>
    <small><?= $inst['codigo_modular'] !== '' ? 'Código modular ' . e($inst['codigo_modular']) . ' · ' : '' ?><?= e($inst['direccion']) ?></small>
  </div>
  <h2><?= e($titulos[$tipo] ?? 'DOCUMENTO') ?></h2>
  <div class="nro">N.º <?= e($nro) ?></div>

  <?php if ($tipo === 'CONSTANCIA_MATRICULA'): ?>
    <p>La Dirección de <strong><?= e($inst['nombre']) ?></strong> deja constancia de que <?= e($el) ?> <strong><?= $nombre ?></strong>, identificado(a) con DNI N.° <strong><?= $dni ?></strong>,
       se encuentra <strong>matriculado(a)</strong> en el <strong><?= e($datos['semestre'] ?? '') ?></strong> de la carrera profesional de <strong><?= $carrera ?></strong>,
       durante el periodo académico <strong><?= e($datos['periodo'] ?? '') ?></strong><?= !empty($datos['inicio']) ? ' (' . e(fecha_es($datos['inicio'])) . ' al ' . e(fecha_es($datos['fin'] ?? null)) . ')' : '' ?>, con las siguientes unidades didácticas:</p>
    <table><thead><tr><th>Unidad didáctica</th><th class="n">Créditos</th></tr></thead><tbody>
      <?php $tc = 0; foreach (($datos['cursos'] ?? []) as $c): $tc += (int)$c['creditos']; ?><tr><td><?= e($c['nombre']) ?></td><td class="n"><?= (int)$c['creditos'] ?></td></tr><?php endforeach; ?>
      <tr><th>Total de créditos</th><th class="n"><?= $tc ?></th></tr></tbody></table>

  <?php elseif ($tipo === 'CONSTANCIA_ESTUDIOS'): ?>
    <p>La Dirección de <strong><?= e($inst['nombre']) ?></strong> deja constancia de que <?= e($el) ?> <strong><?= $nombre ?></strong>, identificado(a) con DNI N.° <strong><?= $dni ?></strong>,
       ha cursado estudios en la carrera profesional de <strong><?= $carrera ?></strong>, con el siguiente historial de matrículas:</p>
    <table><thead><tr><th>Periodo</th><th>Semestre</th><th>Carrera</th><th>Situación</th></tr></thead><tbody>
      <?php foreach (($datos['historial'] ?? []) as $h): ?><tr><td><?= e($h['periodo']) ?></td><td><?= e($h['semestre']) ?></td><td><?= e($h['carrera']) ?></td><td><?= e($h['estado']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <p>Promedio ponderado general: <strong><?= $prom($datos['promedio'] ?? null) ?></strong> · Créditos aprobados: <strong><?= (int)($datos['creditos_aprobados'] ?? 0) ?></strong>.</p>

  <?php elseif ($tipo === 'CONSTANCIA_EGRESADO'): ?>
    <p>La Dirección de <strong><?= e($inst['nombre']) ?></strong> deja constancia de que <?= e($el) ?> <strong><?= $nombre ?></strong>, identificado(a) con DNI N.° <strong><?= $dni ?></strong>,
       ha culminado satisfactoriamente el plan de estudios de la carrera profesional de <strong><?= $carrera ?></strong>
       y figura como <strong>EGRESADO(A)</strong><?= !empty($datos['fecha_egreso']) ? ' desde el ' . e(fecha_larga($datos['fecha_egreso'])) : '' ?><?= !empty($datos['periodo']) ? ' (periodo ' . e($datos['periodo']) . ')' : '' ?>.</p>

  <?php elseif ($tipo === 'CERTIFICADO_ESTUDIOS'): ?>
    <p>La Dirección de <strong><?= e($inst['nombre']) ?></strong> certifica que <?= e($el) ?> <strong><?= $nombre ?></strong>, identificado(a) con DNI N.° <strong><?= $dni ?></strong>,
       de la carrera profesional de <strong><?= $carrera ?></strong>, ha aprobado las siguientes unidades didácticas:</p>
    <table><thead><tr><th>Semestre</th><th>Periodo</th><th>Unidad didáctica</th><th class="n">Créd.</th><th class="n">Nota</th></tr></thead><tbody>
      <?php foreach (($datos['cursos'] ?? []) as $c): ?><tr><td><?= e($c['semestre']) ?></td><td><?= e($c['periodo']) ?></td><td><?= e($c['curso']) ?></td><td class="n"><?= (int)$c['creditos'] ?></td><td class="n"><?= e(nota_fmt($c['nota'])) ?></td></tr><?php endforeach; ?>
      <tr><th colspan="3">Total · Promedio ponderado <?= $prom($datos['promedio'] ?? null) ?></th><th class="n"><?= (int)($datos['creditos'] ?? 0) ?></th><th></th></tr></tbody></table>

  <?php elseif ($tipo === 'CERTIFICADO_MODULAR'): ?>
    <p>La Dirección de <strong><?= e($inst['nombre']) ?></strong> certifica que <?= e($el) ?> <strong><?= $nombre ?></strong>, identificado(a) con DNI N.° <strong><?= $dni ?></strong>,
       ha aprobado satisfactoriamente el <strong><?= e($datos['modulo'] ?? '') ?></strong> (<?= e(implode(' y ', $datos['semestres'] ?? [])) ?>)
       de la carrera profesional de <strong><?= $carrera ?></strong>, con un promedio ponderado de <strong><?= $prom($datos['promedio'] ?? null) ?></strong>, según el detalle:</p>
    <table><thead><tr><th>Semestre</th><th>Unidad didáctica</th><th class="n">Créd.</th><th class="n">Nota</th></tr></thead><tbody>
      <?php foreach (($datos['cursos'] ?? []) as $c): ?><tr><td><?= e($c['semestre']) ?></td><td><?= e($c['curso']) ?></td><td class="n"><?= (int)$c['creditos'] ?></td><td class="n"><?= e(nota_fmt($c['nota'])) ?></td></tr><?php endforeach; ?>
      <tr><th colspan="2">Total de créditos</th><th class="n"><?= (int)($datos['creditos'] ?? 0) ?></th><th></th></tr></tbody></table>
  <?php endif; ?>

  <p>Se expide el presente documento a solicitud del interesado(a), para los fines que estime conveniente.</p>
  <p style="text-align:right">Emitido el <?= e(fecha_larga($datos['emitido_fecha'] ?? $tramite['emitido_en'])) ?>.</p>

  <div class="pie"><div>Secretaría Académica</div><div><?= $inst['director'] !== '' ? e($inst['director']) . '<br>' : '' ?>Director(a)</div></div>
  <div class="verif">
    <?php /* NUEVO (API de QR): al escanearlo se abre verificar.php con el código de este documento */ ?>
    <?php if ($qr): ?><img class="qr" src="<?= e($qr) ?>" alt="Código QR de verificación"><?php endif; ?>
    Código de verificación: <strong><?= e($tramite['codigo']) ?></strong><br>Compruebe la autenticidad en <?= e($url) ?></div>
</div>
<div class="acciones"><button onclick="window.print()"><?= ico('imprimir') ?> Imprimir / guardar como PDF</button></div>
</body>
</html>

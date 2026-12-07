<?php
/**
 * Recibo de pago imprimible.
 * @var array $pago Pago con datos del estudiante
 * @var array $inst Datos institucionales
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Recibo <?= e(nro_recibo((int)$pago['id'])) ?></title>
<style>
  body{font-family:Arial,Helvetica,sans-serif;color:#1e293b;background:#f1f5f9;margin:0;padding:24px}
  .rec{max-width:640px;margin:0 auto;background:#fff;border:2px solid #0f3460;border-radius:10px;padding:28px}
  .head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #0f3460;padding-bottom:14px;margin-bottom:18px}
  h1{margin:0;font-size:18px;color:#0f3460}.head small{color:#64748b}
  .nro{text-align:right}.nro strong{display:block;font-size:20px;color:#b91c1c}
  table{width:100%;border-collapse:collapse;font-size:14px}td{padding:8px 4px;border-bottom:1px solid #e2e8f0}
  td:first-child{color:#64748b;width:34%}
  .monto{margin:20px 0;padding:14px;background:#eaf2ff;border-radius:8px;text-align:center;font-size:26px;font-weight:700;color:#0f3460}
  .firmas{display:flex;justify-content:space-around;margin-top:54px;font-size:12px;color:#64748b}
  .firmas div{border-top:1px solid #94a3b8;padding-top:6px;width:40%;text-align:center}
  .acciones{text-align:center;margin-top:18px}
  button{background:#1d6fd8;color:#fff;border:0;border-radius:8px;padding:10px 22px;font-size:14px;cursor:pointer}
  @media print{body{background:#fff;padding:0}.acciones{display:none}.rec{border-radius:0}}
</style>
</head>
<body>
<div class="rec">
  <?php if (!empty($pago['anulado'])): ?><div style="background:#fee2e2;color:#b91c1c;border:2px solid #b91c1c;text-align:center;font-weight:700;padding:8px;margin-bottom:12px;border-radius:6px">RECIBO ANULADO<?= $pago['anulado_motivo'] ? ' — ' . e($pago['anulado_motivo']) : '' ?></div><?php endif; ?>
  <div class="head">
    <div style="display:flex;gap:12px;align-items:center"><?php if (logo_url($inst)): ?><img src="<?= e(logo_url($inst)) ?>" alt="" style="height:54px"><?php endif; ?><div><h1><?= e($inst['nombre']) ?></h1><small>Recibo de pago · Oficina de Tesorería<?= $inst['codigo_modular'] !== '' ? ' · Cód. modular ' . e($inst['codigo_modular']) : '' ?></small></div></div>
    <div class="nro"><small>N° de recibo</small><strong><?= e(nro_recibo((int)$pago['id'])) ?></strong></div>
  </div>
  <table>
    <tr><td>Fecha de pago</td><td><?= e(fecha_es($pago['fecha_pago'])) ?></td></tr>
    <tr><td>Estudiante</td><td><strong><?= e($pago['apellido'] . ', ' . $pago['nombre']) ?></strong></td></tr>
    <tr><td>DNI</td><td><?= e($pago['dni']) ?></td></tr>
    <tr><td>Carrera / Semestre</td><td><?= e($pago['carrera'] . ' · ' . $pago['semestre']) ?></td></tr>
    <tr><td>Concepto</td><td><?= e($pago['concepto']) ?></td></tr>
    <tr><td>Método de pago</td><td><?= e($pago['metodo']) ?></td></tr>
    <?php if ($pago['observacion']): ?><tr><td>Observación</td><td><?= e($pago['observacion']) ?></td></tr><?php endif; ?>
    <tr><td>Registrado por</td><td><?= e($pago['registrado_por']) ?></td></tr>
  </table>
  <div class="monto"><?= soles($pago['monto']) ?></div>
  <div class="firmas"><div>Firma del estudiante</div><div>Sello y firma de Tesorería</div></div>
  <div class="acciones"><button onclick="window.print()"><?= ico('imprimir') ?> Imprimir recibo</button></div>
</div>
</body>
</html>

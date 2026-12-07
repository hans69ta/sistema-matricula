<?php
/**
 * Reporte de pagos (modo 'excel' o 'pdf').
 * @var array  $lista Pagos
 * @var string $modo  'excel' | 'pdf'
 */
$total = array_sum(array_map(fn($p) => (float)$p['monto'], $lista));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte de Pagos</title>
<style>
  body{font-family:Arial,Helvetica,sans-serif;color:#1e293b;margin:24px}
  h1{font-size:20px;margin:0 0 4px;color:#0f3460} p{margin:0 0 16px;color:#64748b;font-size:12px}
  table{border-collapse:collapse;width:100%;font-size:12px}
  th{background:#0f3460;color:#fff;text-align:left}
  th,td{border:1px solid #cbd5e1;padding:6px 8px;vertical-align:top}
  tr:nth-child(even) td{background:#f1f5f9}.num{text-align:right}
  @media print{.no-print{display:none}}
</style>
</head>
<body>
<h1>Reporte de Pagos de Estudiantes</h1>
<p>Generado el <?= date('d/m/Y H:i') ?> · Pagos: <?= count($lista) ?> · Total: <?= soles($total) ?></p>
<?php if ($modo === 'pdf'): ?><p class="no-print">Seleccione «Guardar como PDF» en el diálogo de impresión.</p><?php endif; ?>
<table>
  <thead><tr><th>Recibo</th><th>Fecha</th><th>Estudiante</th><th>DNI</th><th>Carrera</th><th>Concepto</th><th>Método</th><th class="num">Monto (S/)</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $p): ?>
    <tr>
      <td><?= e(nro_recibo((int)$p['id'])) ?></td>
      <td><?= e(fecha_es($p['fecha_pago'])) ?></td>
      <td><?= e($p['apellido'] . ', ' . $p['nombre']) ?></td>
      <td style="mso-number-format:'\@'"><?= e($p['dni']) ?></td>
      <td><?= e($p['carrera'] . ' · ' . $p['semestre']) ?></td>
      <td><?= e($p['concepto']) ?></td>
      <td><?= e($p['metodo']) ?></td>
      <td class="num"><?= number_format((float)$p['monto'], 2, '.', '') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><td colspan="7" class="num"><strong>TOTAL</strong></td><td class="num"><strong><?= number_format($total, 2, '.', '') ?></strong></td></tr></tfoot>
</table>
<?php if ($modo === 'pdf'): ?><script>window.print();</script><?php endif; ?>
</body>
</html>

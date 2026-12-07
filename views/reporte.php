<?php
/**
 * Reporte de matrículas.
 * @var array  $lista Matrículas
 * @var string $modo  'excel' | 'pdf'
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte de Matrículas</title>
<style>
  body{font-family:Arial,Helvetica,sans-serif;color:#1e293b;margin:24px}
  h1{font-size:20px;margin:0 0 4px;color:#0f3460} p{margin:0 0 16px;color:#64748b;font-size:12px}
  table{border-collapse:collapse;width:100%;font-size:12px}
  th{background:#0f3460;color:#fff;text-align:left}
  th,td{border:1px solid #cbd5e1;padding:6px 8px;vertical-align:top}
  tr:nth-child(even) td{background:#f1f5f9}
  @media print{.no-print{display:none}}
</style>
</head>
<body>
<h1>Reporte de Matrículas Académicas</h1>
<p>Generado el <?= date('d/m/Y H:i') ?> · Total de registros: <?= count($lista) ?></p>
<?php if ($modo === 'pdf'): ?><p class="no-print">Seleccione «Guardar como PDF» en el diálogo de impresión.</p><?php endif; ?>
<table>
  <thead><tr><th>N°</th><th>Apellidos y Nombres</th><th>DNI</th><th>Carrera</th><th>Semestre</th><th>Unidades Didácticas</th><th>Créditos</th><th>Periodo</th><th>Estado</th><th>Fecha</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $i => $f):
      $d = json_decode((string)($f['cursos_matriculados'] ?? ''), true);
      $d = (is_array($d) ? $d : []) + ['cursos' => [], 'todos' => false, 'total_creditos' => 0];
      $fecha = !empty($f['fecha_registro']) ? date('d/m/Y', strtotime($f['fecha_registro'])) : '—'; ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><?= e($f['apellido'] . ', ' . $f['nombre']) ?></td>
      <td style="mso-number-format:'\@'"><?= e($f['dni']) ?></td>
      <td><?= e($f['carrera']) ?></td>
      <td><?= e($f['semestre']) ?></td>
      <td><?= $d['todos'] ? '<strong>TODOS:</strong> ' : '' ?><?= e(implode('; ', array_column($d['cursos'], 'nombre'))) ?></td>
      <td><?= (int)$d['total_creditos'] ?></td>
      <td><?= e($f['periodo'] ?? '—') ?></td>
      <td><?= e(ESTADOS_MATRICULA[$f['estado'] ?? 'MATRICULADO'] ?? '') ?></td>
      <td><?= e($fecha) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if ($modo === 'pdf'): ?><script>window.print();</script><?php endif; ?>
</body>
</html>

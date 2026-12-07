<?php
/** Reporte de morosidad para Excel (HTML con extensión .xls). @var array $lista */
?>
<table border="1">
  <tr><th>DNI</th><th>Alumno</th><th>Carrera</th><th>Semestre</th><th>Estado</th><th>Teléfono</th><th>Teléfono apoderado</th><th>Total cronograma</th><th>Pagado</th><th>Deuda vencida</th><th>Días de atraso</th></tr>
<?php foreach ($lista as $f): ?>
  <tr>
    <td style="mso-number-format:'\@'"><?= e($f['dni']) ?></td><td><?= e($f['apellido'] . ', ' . $f['nombre']) ?></td><td><?= e($f['carrera']) ?></td><td><?= e($f['semestre']) ?></td>
    <td><?= e(ESTADOS_MATRICULA[$f['estado']] ?? $f['estado']) ?></td><td><?= e($f['telefono'] ?? '') ?></td><td><?= e($f['apoderado_telefono'] ?? '') ?></td>
    <td><?= number_format($f['total'], 2, '.', '') ?></td><td><?= number_format($f['pagado'], 2, '.', '') ?></td>
    <td><?= number_format($f['deuda_vencida'], 2, '.', '') ?></td><td><?= (int)$f['dias_atraso'] ?></td>
  </tr>
<?php endforeach; ?>
</table>

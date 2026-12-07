<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
$al = portal_alumno();
$error = null; $lista = [];
try { $lista = (new TramiteDAO())->listar(null, (int)$al['alumno_id'], false); }
catch (PDOException $e) { error_log($e->getMessage()); $error = 'No se pudieron cargar sus documentos.'; }
portal_top('Mis documentos', 'documentos', $al);
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<div class="p-card">
  <h2>Documentos emitidos a su nombre</h2>
  <p class="mut">Ábralos e imprímalos o guárdelos como PDF desde su navegador. Cada uno lleva un código para verificar su autenticidad. Para solicitar uno nuevo, acérquese a secretaría.</p>
  <div class="tw"><table>
    <thead><tr><th>N.º</th><th>Documento</th><th>Fecha</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $t): ?>
      <tr><td><?= e(nro_tramite((int)$t['anio'], (int)$t['numero'])) ?></td><td><?= e(TIPOS_TRAMITE[$t['tipo']] ?? $t['tipo']) ?></td><td><?= e(fecha_es($t['emitido_en'])) ?></td>
        <td><a class="btn out" target="_blank" href="<?= BASE_URL ?>/portal/documento.php?id=<?= (int)$t['id'] ?>"><?= ico('tramites') ?> Ver / descargar</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="4" class="empty">Todavía no tiene documentos emitidos.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php portal_bottom();

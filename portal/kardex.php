<?php
declare(strict_types=1);
require_once __DIR__ . '/_boot.php';
$al = portal_alumno();
$error = null; $kardex = ['promedio' => null, 'creditos_aprobados' => 0, 'creditos_cursados' => 0, 'matriculas' => []];
try { $kardex = (new KardexDAO())->kardex((int)$al['alumno_id']); }
catch (PDOException $e) { error_log($e->getMessage()); $error = 'No se pudo cargar su kardex.'; }
portal_top('Mi kardex', 'kardex', $al);
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<div class="p-card">
  <h2>Mi trayectoria académica</h2>
  <?php require __DIR__ . '/../views/partials/kardex_tabla.php'; ?>
  <p class="no-print"><button class="btn out" onclick="window.print()"><?= ico('imprimir') ?> Imprimir</button></p>
</div>
<?php portal_bottom();

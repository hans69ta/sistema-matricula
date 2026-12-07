<?php
// SOLO PRUEBA: código VULNERABLE (concatena lo que escribe el usuario en la consulta).
$pdo = new PDO('mysql:host=localhost;dbname=sqli_demo;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$usuario = $_POST['usuario'] ?? '';
$clave   = $_POST['clave'] ?? '';
$sql = ''; $res = null; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // MAL: el texto del usuario se pega directo dentro del SQL
    $sql = "SELECT * FROM usuarios_demo WHERE usuario = '$usuario' AND clave = '$clave'";
    try { $res = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC); }
    catch (PDOException $e) { $error = $e->getMessage(); }
}
?>
<!doctype html><meta charset="utf-8"><title>Login VULNERABLE</title>
<body style="font-family:Arial;max-width:640px;margin:30px auto">
<h2 style="color:#c0392b">Login VULNERABLE (sin protección)</h2>
<form method="post">
  Usuario: <input name="usuario" value="<?= htmlspecialchars($usuario) ?>" size="30"><br><br>
  Clave: <input name="clave" value="<?= htmlspecialchars($clave) ?>" size="30"><br><br>
  <button>Ingresar</button>
</form>
<?php if ($sql): ?>
  <p><b>Consulta ejecutada:</b><br><code><?= htmlspecialchars($sql) ?></code></p>
  <?php if ($error): ?><p style="color:#c0392b"><b>Error SQL:</b> <?= htmlspecialchars($error) ?></p>
  <?php elseif ($res): ?>
    <p style="color:green"><b>ACCESO CONCEDIDO</b> – filas devueltas: <?= count($res) ?></p>
    <table border="1" cellpadding="6"><tr><th>id</th><th>usuario</th><th>clave</th><th>rol</th></tr>
    <?php foreach ($res as $f): ?><tr><td><?= $f['id'] ?></td><td><?= htmlspecialchars($f['usuario']) ?></td><td><?= htmlspecialchars($f['clave']) ?></td><td><?= $f['rol'] ?></td></tr><?php endforeach; ?></table>
  <?php else: ?><p style="color:#c0392b"><b>Acceso denegado</b></p><?php endif; ?>
<?php endif; ?>
</body>

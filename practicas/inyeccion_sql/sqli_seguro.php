<?php
// SOLO PRUEBA: código SEGURO (PDO con consultas preparadas).
$pdo = new PDO('mysql:host=localhost;dbname=sqli_demo;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$usuario = $_POST['usuario'] ?? '';
$clave   = $_POST['clave'] ?? '';
$sql = ''; $res = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // BIEN: la consulta y los datos viajan separados
    $sql = "SELECT * FROM usuarios_demo WHERE usuario = :u AND clave = :c";
    $st = $pdo->prepare($sql);
    $st->execute([':u' => $usuario, ':c' => $clave]);
    $res = $st->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html><meta charset="utf-8"><title>Login SEGURO</title>
<body style="font-family:Arial;max-width:640px;margin:30px auto">
<h2 style="color:#27ae60">Login SEGURO (PDO + consultas preparadas)</h2>
<form method="post">
  Usuario: <input name="usuario" value="<?= htmlspecialchars($usuario) ?>" size="30"><br><br>
  Clave: <input name="clave" value="<?= htmlspecialchars($clave) ?>" size="30"><br><br>
  <button>Ingresar</button>
</form>
<?php if ($sql): ?>
  <p><b>Consulta ejecutada:</b><br><code><?= htmlspecialchars($sql) ?></code></p>
  <p><b>Datos enviados aparte:</b> usuario = <code><?= htmlspecialchars($usuario) ?></code>, clave = <code><?= htmlspecialchars($clave) ?></code></p>
  <?php if ($res): ?>
    <p style="color:green"><b>ACCESO CONCEDIDO</b> – <?= htmlspecialchars($res[0]['usuario']) ?> (<?= $res[0]['rol'] ?>)</p>
  <?php else: ?><p style="color:#c0392b"><b>Acceso denegado</b></p><?php endif; ?>
<?php endif; ?>
</body>

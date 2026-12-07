<?php
$password = "isto1234";

$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Contraseña original: " . $password . "<br>";
echo "Hash resultante: " . $hash;
?>
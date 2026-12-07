<?php

class Database
{
    public static function conectar(): PDO
    {
        $host = 'localhost';
        $bd = 'sistema_matricula';
        $usuario = 'root';
        $contrasena = '';

        $dsn = "mysql:host=$host;dbname=$bd;charset=utf8mb4";

        $pdo = new PDO($dsn, $usuario, $contrasena);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return $pdo;
    }
}   
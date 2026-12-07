<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';

/** DAO de la configuración institucional (una sola fila, id = 1). */
class ConfiguracionDAO
{
    private PDO $db;
    public function __construct() { $this->db = Conexion::get(); }

    public static function porDefecto(): array
    {
        return ['nombre' => INSTITUCION, 'codigo_modular' => '', 'direccion' => '', 'telefono' => '',
                'correo' => '', 'director' => '', 'logo' => ''];
    }

    public function obtener(): array
    {
        $f = $this->db->query('SELECT nombre, codigo_modular, direccion, telefono, correo, director, logo
                               FROM configuracion WHERE id = 1')->fetch();
        if (!$f) return self::porDefecto();
        foreach ($f as $k => $v) $f[$k] = (string)($v ?? '');
        return $f;
    }

    public function guardar(array $d): void
    {
        $st = $this->db->prepare('INSERT INTO configuracion (id, nombre, codigo_modular, direccion, telefono, correo, director)
            VALUES (1, :n, :c, :d, :t, :e, :di)
            ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), codigo_modular = VALUES(codigo_modular),
              direccion = VALUES(direccion), telefono = VALUES(telefono), correo = VALUES(correo), director = VALUES(director)');
        $st->execute([':n' => $d['nombre'], ':c' => $d['codigo_modular'], ':d' => $d['direccion'],
                      ':t' => $d['telefono'], ':e' => $d['correo'], ':di' => $d['director']]);
    }

    public function guardarLogo(string $archivo): void
    {
        $st = $this->db->prepare('UPDATE configuracion SET logo = :l WHERE id = 1');
        $st->execute([':l' => $archivo]);
    }
}

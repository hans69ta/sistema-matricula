<?php
declare(strict_types=1);
/**
 * Íconos de línea del sistema (SVG en línea, sin librerías externas).
 * Uso en cualquier vista:  <?= ico('editar') ?>
 * El color lo toma del texto que lo rodea (currentColor).
 */
const ICONOS = [
    'inicio'        => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
    'matriculas'    => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3h6v1"/><path d="M9 11h6M9 15h4"/>',
    'alumnos'       => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20v-1a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v1"/><circle cx="17" cy="9" r="2.4"/><path d="M17 14a4 4 0 0 1 4 4v2"/>',
    'pagos'         => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
    'morosidad'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'tramites'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
    'kardex'        => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M5 17a3 3 0 0 1 3-3h11"/>',
    'notas'         => '<path d="M4 20V4"/><path d="M4 20h16"/><rect x="8" y="12" width="3" height="5"/><rect x="13.5" y="8" width="3" height="9"/>',
    'asistencia'    => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16 9.5"/>',
    'docentes'      => '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20l4-4 4 4"/>',
    'periodos'      => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
    'panel'         => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'configuracion' => '<path d="M4 20V9l8-5 8 5v11"/><path d="M2.5 20h19"/><path d="M9 20v-6h6v6"/>',
    'salir'         => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4"/><path d="m15 8 4 4-4 4M9 12h10"/>',
    'buscar'        => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
    'editar'        => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
    'eliminar'      => '<path d="M4 7h16M10 7V4h4v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
    'refrescar'     => '<path d="M20 11a8 8 0 0 0-14-4L4 9"/><path d="M4 4v5h5"/><path d="M4 13a8 8 0 0 0 14 4l2-2"/><path d="M20 20v-5h-5"/>',
    'llave'         => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3M14 9l2 2"/>',
    'imprimir'      => '<path d="M7 9V3h10v6"/><rect x="4" y="9" width="16" height="8" rx="2"/><rect x="7" y="14" width="10" height="7"/>',
    'recibo'        => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
    'descargar'     => '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
    'candado'       => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    'alerta'        => '<path d="M12 4 2.8 19.5h18.4z"/><path d="M12 10v4.5M12 17.2v.1"/>',
    'ok'            => '<path d="m5 12.5 4.5 4.5L19 7"/>',
    'guardar'       => '<path d="M5 4h11l3 3v13H5z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/>',
    'usuario'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'estrella'      => '<path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.1 5.9-.8z"/>',
    'birrete'       => '<path d="M2.5 9 12 4.5 21.5 9 12 13.5z"/><path d="M6.5 11.3V16c0 1.4 2.5 3 5.5 3s5.5-1.6 5.5-3v-4.7"/><path d="M21.5 9v6"/>',
    'flecha'        => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'ojo'           => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
    'ojo_off'       => '<path d="M3 3l18 18"/><path d="M10.6 6a9.5 9.5 0 0 1 1.4-.1C18 5.9 21.5 12 21.5 12a17 17 0 0 1-3.2 4M6.7 7.6A16 16 0 0 0 2.5 12S6 18.5 12 18.5c1.4 0 2.7-.3 3.8-.8"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
    'menu'          => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    'dinero'        => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.8"/><path d="M6 9.5v.1M18 14.5v.1"/>',
    'banco'         => '<path d="M3 10 12 4l9 6"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 20h18"/>',
    'calendario'    => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
];

/** Devuelve el SVG del ícono $nombre (vacío si no existe). */
function ico(string $nombre, string $clase = ''): string
{
    if (!isset(ICONOS[$nombre])) return '';
    return '<svg class="ic' . ($clase !== '' ? ' ' . e($clase) : '') . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ICONOS[$nombre] . '</svg>';
}

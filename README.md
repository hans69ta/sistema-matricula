# Sistema de Matrícula

Aplicación web en PHP 8 + MySQL (patrón MVC, PDO con consultas preparadas).
URL local en XAMPP: `http://localhost/MATRICULA5/sistema_matricula/`

## Estructura de carpetas

```
sistema_matricula/
├── index.php              Punto de entrada del sistema (front controller)
├── verificar.php          Verificación pública de documentos (la abre el QR impreso)
│
├── login/                 Acceso del personal (login y cierre de sesión)
├── portal/                Portal del estudiante (notas, kardex, pagos, documentos)
│
├── controllers/           Controladores: reciben la petición y deciden qué mostrar
├── models/
│   ├── dao/               Acceso a la base de datos (un DAO por tabla)
│   └── services/          Lógica de apoyo: correo, QR, trámites, calendario
├── views/                 Pantallas del sistema
│   └── partials/          Piezas reutilizables (menú lateral, filtros, fondo del login)
│
├── api/                   API REST de alumnos (la de Postman). Sin cambios.
├── ajax/                  Consultas rápidas que usa el navegador
│                          (get_alumno, get_cursos, consulta_dni, calendario)
│
├── config/
│   ├── conexion.php       Configuración, conexión PDO y funciones comunes
│   └── iconos.php         Íconos SVG del sistema: <?= ico('editar') ?>
│
├── assets/
│   ├── css/               tokens.css (colores y fuentes) · app.css · portal.css · login.css
│   ├── js/                app.js · fase2.js · api_dni.js · auth.js
│   ├── fonts/             Fuentes locales (funcionan sin internet)
│   └── uploads/           Logo institucional subido desde Configuración
│
├── database/
│   ├── instalacion/       sistema_matricula.sql  ← el único que se importa
│   └── actualizaciones/   Scripts históricos (ya incluidos en el de instalación)
│
├── libs/                  PHPMailer
├── herramientas/          probar_correo.php (borrar al terminar de probar)
└── practicas/             Material de las tareas del curso
    ├── hash/              Ejemplo de password_hash()
    └── inyeccion_sql/     Demo de inyección SQL (vulnerable a propósito)
```

## Instalación

1. Copiar la carpeta a `C:\xampp\htdocs\MATRICULA5\sistema_matricula\`.
2. Encender Apache y MySQL en XAMPP.
3. En phpMyAdmin, pestaña **Importar**, elegir `database/instalacion/sistema_matricula.sql`.
4. Entrar a `http://localhost/MATRICULA5/sistema_matricula/login/index.php`.

## Cambiar el aspecto

- Colores y tipografías: `assets/css/tokens.css` (bloque `:root`).
- Fondo del login (horario semanal): `views/partials/auth_arte.php`.
- Textos del titular del login: `login/index.php` y `portal/index.php` (variables `$arteH1` y `$arteTxt`).

## Antes de publicar en un servidor real

- Borrar `herramientas/` y `practicas/inyeccion_sql/`.
- Generar de nuevo el token de la API de DNI y las credenciales de correo guardadas en `config/conexion.php`.

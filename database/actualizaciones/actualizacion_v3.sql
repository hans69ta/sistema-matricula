-- ACTUALIZACIÓN v3 · FASE 1 (conserva todos sus datos)
-- Agrega: configuración institucional, periodos académicos, ficha única del alumno
-- y estados de matrícula. NO borra nada. Requiere MariaDB (XAMPP).
-- Importar UNA sola vez (si se repite, no duplica nada).
USE sistema_matricula;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS configuracion (
  id TINYINT NOT NULL PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  codigo_modular VARCHAR(30) NULL,
  direccion VARCHAR(200) NULL,
  telefono VARCHAR(25) NULL,
  correo VARCHAR(120) NULL,
  director VARCHAR(100) NULL,
  logo VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS periodos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(20) NOT NULL UNIQUE,
  fecha_inicio DATE NOT NULL,
  fecha_cierre_matricula DATE NOT NULL,
  fecha_fin DATE NOT NULL,
  turno VARCHAR(20) NOT NULL DEFAULT 'Mañana',
  tipo_evaluacion VARCHAR(20) NOT NULL DEFAULT 'Semestral',
  activo TINYINT(1) NOT NULL DEFAULT 0,
  cerrado TINYINT(1) NOT NULL DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alumnos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dni CHAR(8) NOT NULL UNIQUE,
  nombre VARCHAR(80) NOT NULL,
  apellido VARCHAR(80) NOT NULL,
  fecha_nacimiento DATE NULL,
  sexo CHAR(1) NULL,
  telefono VARCHAR(25) NULL,
  correo VARCHAR(120) NULL,
  direccion VARCHAR(255) NULL,
  apoderado_nombre VARCHAR(120) NULL,
  apoderado_telefono VARCHAR(25) NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE estudiantes
  ADD COLUMN IF NOT EXISTS alumno_id INT NULL,
  ADD COLUMN IF NOT EXISTS periodo_id INT NULL,
  ADD COLUMN IF NOT EXISTS estado VARCHAR(20) NOT NULL DEFAULT 'MATRICULADO',
  ADD COLUMN IF NOT EXISTS estado_fecha DATE NULL,
  ADD COLUMN IF NOT EXISTS estado_motivo VARCHAR(255) NULL,
  ADD INDEX IF NOT EXISTS idx_est_alumno (alumno_id),
  ADD INDEX IF NOT EXISTS idx_est_periodo (periodo_id);

-- Datos iniciales
INSERT IGNORE INTO configuracion (id, nombre) VALUES (1, 'Instituto de Educación Superior Tecnológico');

-- Periodo inicial (activo) para asignar las matrículas que ya existen.
-- Cierre de matrícula a 60 días desde hoy; ajústelo luego en «Periodos académicos».
INSERT INTO periodos (nombre, fecha_inicio, fecha_cierre_matricula, fecha_fin, turno, tipo_evaluacion, activo)
SELECT CONCAT(YEAR(CURDATE()), '-I'), DATE_FORMAT(CURDATE(), '%Y-01-01'),
       DATE_ADD(CURDATE(), INTERVAL 60 DAY), DATE_ADD(CURDATE(), INTERVAL 150 DAY), 'Mañana', 'Semestral', 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM periodos);

-- Una ficha de alumno por cada DNI válido ya matriculado
INSERT INTO alumnos (dni, nombre, apellido)
SELECT x.dni, x.nombre, x.apellido FROM (
  SELECT e.dni AS dni, MAX(e.nombre) AS nombre, MAX(e.apellido) AS apellido
  FROM estudiantes e WHERE e.dni REGEXP '^[0-9]{8}$' GROUP BY e.dni
) x
WHERE NOT EXISTS (
  SELECT 1 FROM alumnos a
  WHERE CONVERT(a.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(x.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci
);

UPDATE estudiantes e
JOIN alumnos a ON CONVERT(a.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(e.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci
SET e.alumno_id = a.id
WHERE e.alumno_id IS NULL;

UPDATE estudiantes
SET periodo_id = (SELECT id FROM periodos WHERE activo = 1 ORDER BY id LIMIT 1)
WHERE periodo_id IS NULL;

UPDATE estudiantes SET estado_fecha = DATE(fecha_registro) WHERE estado_fecha IS NULL AND fecha_registro IS NOT NULL;

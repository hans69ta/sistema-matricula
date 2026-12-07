-- ACTUALIZACIÓN v4 · FASE 2 (conserva todos sus datos)
-- Agrega: docentes, notas, asistencia, cronograma de cuotas y morosidad, trámites/documentos,
-- kardex (se calcula con las tablas anteriores) y acceso al portal del estudiante.
-- NO borra nada. Requiere MariaDB (XAMPP). Importar DESPUÉS de actualizacion_v3.sql. Se puede repetir sin duplicar.
USE sistema_matricula;
SET NAMES utf8mb4;

-- Las claves foráneas necesitan InnoDB (no cambia nada si ya lo es).
ALTER TABLE usuarios ENGINE=InnoDB;
ALTER TABLE cursos ENGINE=InnoDB;
ALTER TABLE estudiantes ENGINE=InnoDB;
ALTER TABLE pagos ENGINE=InnoDB;

-- Nuevo rol DOCENTE
ALTER TABLE usuarios MODIFY rol ENUM('ADMIN','PERSONAL','DOCENTE') NOT NULL DEFAULT 'PERSONAL';

-- Anulación lógica de pagos (ya no se borran: queda el rastro de auditoría)
ALTER TABLE pagos
  ADD COLUMN IF NOT EXISTS anulado TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS anulado_motivo VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS anulado_por VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS anulado_en DATETIME NULL;

-- ---------------------------------------------------------------- Docentes y asignación de cursos
CREATE TABLE IF NOT EXISTS docentes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dni CHAR(8) NOT NULL UNIQUE,
  nombre VARCHAR(80) NOT NULL,
  apellido VARCHAR(80) NOT NULL,
  correo VARCHAR(120) NULL,
  telefono VARCHAR(25) NULL,
  usuario_id INT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_doc_usuario (usuario_id),
  CONSTRAINT fk_doc_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asignaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  docente_id INT NOT NULL,
  curso_id INT NOT NULL,
  periodo_id INT NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_asig (curso_id, periodo_id),
  KEY idx_asig_docente (docente_id),
  CONSTRAINT fk_asig_docente FOREIGN KEY (docente_id) REFERENCES docentes(id),
  CONSTRAINT fk_asig_curso FOREIGN KEY (curso_id) REFERENCES cursos(id),
  CONSTRAINT fk_asig_periodo FOREIGN KEY (periodo_id) REFERENCES periodos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Cursos de cada matrícula (reemplaza al JSON para notas/asistencia)
CREATE TABLE IF NOT EXISTS matricula_cursos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  matricula_id INT NOT NULL,
  curso_id INT NOT NULL,
  nota_final DECIMAL(4,2) NULL,
  asistencia_pct DECIMAL(5,2) NULL,
  estado_curso VARCHAR(15) NOT NULL DEFAULT 'CURSANDO',
  UNIQUE KEY uq_mc (matricula_id, curso_id),
  KEY idx_mc_curso (curso_id),
  CONSTRAINT fk_mc_matricula FOREIGN KEY (matricula_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
  CONSTRAINT fk_mc_curso FOREIGN KEY (curso_id) REFERENCES cursos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Notas
CREATE TABLE IF NOT EXISTS evaluaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  asignacion_id INT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  peso DECIMAL(5,2) NOT NULL,
  orden INT NOT NULL DEFAULT 0,
  KEY idx_ev_asig (asignacion_id),
  CONSTRAINT fk_ev_asig FOREIGN KEY (asignacion_id) REFERENCES asignaciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  evaluacion_id INT NOT NULL,
  matricula_curso_id INT NOT NULL,
  valor DECIMAL(4,2) NOT NULL,
  registrado_por VARCHAR(100) NULL,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_nota (evaluacion_id, matricula_curso_id),
  KEY idx_nota_mc (matricula_curso_id),
  CONSTRAINT fk_nota_ev FOREIGN KEY (evaluacion_id) REFERENCES evaluaciones(id) ON DELETE CASCADE,
  CONSTRAINT fk_nota_mc FOREIGN KEY (matricula_curso_id) REFERENCES matricula_cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Asistencia
CREATE TABLE IF NOT EXISTS sesiones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  asignacion_id INT NOT NULL,
  fecha DATE NOT NULL,
  tema VARCHAR(150) NULL,
  registrado_por VARCHAR(100) NULL,
  UNIQUE KEY uq_sesion (asignacion_id, fecha),
  CONSTRAINT fk_ses_asig FOREIGN KEY (asignacion_id) REFERENCES asignaciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asistencias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sesion_id INT NOT NULL,
  matricula_curso_id INT NOT NULL,
  estado CHAR(1) NOT NULL DEFAULT 'P',
  UNIQUE KEY uq_asis (sesion_id, matricula_curso_id),
  KEY idx_asis_mc (matricula_curso_id),
  CONSTRAINT fk_asis_ses FOREIGN KEY (sesion_id) REFERENCES sesiones(id) ON DELETE CASCADE,
  CONSTRAINT fk_asis_mc FOREIGN KEY (matricula_curso_id) REFERENCES matricula_cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Finanzas: tarifas y cronograma de cuotas
CREATE TABLE IF NOT EXISTS tarifas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  carrera VARCHAR(100) NOT NULL UNIQUE,
  monto_matricula DECIMAL(10,2) NOT NULL DEFAULT 0,
  monto_pension DECIMAL(10,2) NOT NULL DEFAULT 0,
  nro_cuotas TINYINT NOT NULL DEFAULT 5,
  dia_vencimiento TINYINT NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cuotas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  matricula_id INT NOT NULL,
  concepto VARCHAR(60) NOT NULL,
  numero TINYINT NOT NULL DEFAULT 0,
  monto DECIMAL(10,2) NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  anulada TINYINT(1) NOT NULL DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cuota_mat (matricula_id),
  KEY idx_cuota_venc (fecha_vencimiento),
  CONSTRAINT fk_cuota_mat FOREIGN KEY (matricula_id) REFERENCES estudiantes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Trámites y documentos oficiales
CREATE TABLE IF NOT EXISTS tramites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  anio SMALLINT NOT NULL,
  numero INT NOT NULL,
  tipo VARCHAR(30) NOT NULL,
  alumno_id INT NOT NULL,
  matricula_id INT NULL,
  codigo CHAR(12) NOT NULL UNIQUE,
  datos LONGTEXT NOT NULL,
  pago_id INT NULL,
  emitido_por VARCHAR(100) NULL,
  emitido_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  anulado TINYINT(1) NOT NULL DEFAULT 0,
  anulado_motivo VARCHAR(255) NULL,
  anulado_por VARCHAR(100) NULL,
  anulado_en DATETIME NULL,
  UNIQUE KEY uq_tramite_nro (anio, numero),
  KEY idx_tramite_alumno (alumno_id),
  CONSTRAINT fk_tramite_alumno FOREIGN KEY (alumno_id) REFERENCES alumnos(id),
  CONSTRAINT fk_tramite_mat FOREIGN KEY (matricula_id) REFERENCES estudiantes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Portal del estudiante
CREATE TABLE IF NOT EXISTS alumno_acceso (
  alumno_id INT NOT NULL PRIMARY KEY,
  password_hash VARCHAR(255) NOT NULL,
  debe_cambiar TINYINT(1) NOT NULL DEFAULT 1,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_login DATETIME NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_acceso_alumno FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_intentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dni VARCHAR(8) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  exito TINYINT(1) NOT NULL DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_li_dni (dni, creado_en),
  KEY idx_li_ip (ip, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Los cursos de las matrículas ya existentes (guardados en JSON) se copian solos a matricula_cursos
-- la primera vez que se abre Notas, Asistencia o Kardex. No hace falta ningún paso manual.

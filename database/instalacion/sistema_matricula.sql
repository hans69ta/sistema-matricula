-- Sistema de Matrícula Académica · Esquema + datos iniciales
CREATE DATABASE IF NOT EXISTS sistema_matricula CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_matricula;
SET NAMES utf8mb4;

-- Reinicia las tablas del sistema para garantizar una instalación limpia
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_intentos;
DROP TABLE IF EXISTS alumno_acceso;
DROP TABLE IF EXISTS tramites;
DROP TABLE IF EXISTS cuotas;
DROP TABLE IF EXISTS tarifas;
DROP TABLE IF EXISTS asistencias;
DROP TABLE IF EXISTS sesiones;
DROP TABLE IF EXISTS notas;
DROP TABLE IF EXISTS evaluaciones;
DROP TABLE IF EXISTS matricula_cursos;
DROP TABLE IF EXISTS asignaciones;
DROP TABLE IF EXISTS docentes;
-- (elimina versiones anteriores incompletas o de otro proyecto con el mismo nombre).
DROP TABLE IF EXISTS pagos;
DROP TABLE IF EXISTS estudiantes;
DROP TABLE IF EXISTS cursos;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS alumnos;
DROP TABLE IF EXISTS periodos;
DROP TABLE IF EXISTS configuracion;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol ENUM('ADMIN','PERSONAL','DOCENTE') NOT NULL DEFAULT 'PERSONAL',
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cursos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  carrera VARCHAR(100) NOT NULL,
  semestre VARCHAR(20) NOT NULL,
  nombre_curso VARCHAR(150) NOT NULL,
  creditos INT NOT NULL DEFAULT 3,
  INDEX idx_carrera_semestre (carrera, semestre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS estudiantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  apellido VARCHAR(80) NOT NULL,
  dni CHAR(8) NOT NULL,
  semestre VARCHAR(20) NOT NULL,
  carrera VARCHAR(100) NOT NULL,
  cursos_matriculados JSON NOT NULL,
  fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  alumno_id INT NULL,
  periodo_id INT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'MATRICULADO',
  estado_fecha DATE NULL,
  estado_motivo VARCHAR(255) NULL,
  INDEX idx_est_alumno (alumno_id),
  INDEX idx_est_periodo (periodo_id),
  INDEX idx_dni (dni),
  INDEX idx_carrera (carrera)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT NOT NULL,
  concepto VARCHAR(60) NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  metodo VARCHAR(20) NOT NULL,
  fecha_pago DATE NOT NULL,
  observacion VARCHAR(255) NULL,
  registrado_por VARCHAR(100) NULL,
  anulado TINYINT(1) NOT NULL DEFAULT 0,
  anulado_motivo VARCHAR(255) NULL,
  anulado_por VARCHAR(100) NULL,
  anulado_en DATETIME NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pago_estudiante (estudiante_id),
  INDEX idx_pago_fecha (fecha_pago)
) ENGINE=InnoDB;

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

-- ===== Fase 2 =====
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

INSERT IGNORE INTO configuracion (id, nombre) VALUES (1, 'Instituto de Educación Superior Tecnológico');

INSERT INTO periodos (nombre, fecha_inicio, fecha_cierre_matricula, fecha_fin, turno, tipo_evaluacion, activo)
VALUES (CONCAT(YEAR(CURDATE()), '-I'), DATE_FORMAT(CURDATE(), '%Y-01-01'), DATE_ADD(CURDATE(), INTERVAL 60 DAY),
        DATE_ADD(CURDATE(), INTERVAL 150 DAY), 'Mañana', 'Semestral', 1);

-- Usuarios iniciales:  admin / Admin2026!   |   personal / Personal2026!
INSERT INTO usuarios (nombre, usuario, password, rol) VALUES
('Administrador General','admin','$2y$10$maYTC8OBBKnLdBFva911uune/BSaen.vNyugh8QZy8ankbcdbhRna','ADMIN'),
('Personal Académico','personal','$2y$10$ApfPvujRA4R2D7dXw0CEgu/P.tt0sj.g7d.IVR1QbEbcpaxwxuYSK','PERSONAL');

INSERT INTO cursos (carrera, semestre, nombre_curso, creditos) VALUES
('Computación e Informática','I Semestre','Ofimática',3),
('Computación e Informática','I Semestre','Algoritmos y Lógica',4),
('Computación e Informática','I Semestre','Matemática Básica',3),
('Computación e Informática','I Semestre','Comunicación',2),
('Computación e Informática','II Semestre','Programación I',3),
('Computación e Informática','II Semestre','Arquitectura de PC',4),
('Computación e Informática','II Semestre','Base de Datos I',3),
('Computación e Informática','II Semestre','Inglés Técnico',2),
('Computación e Informática','III Semestre','Programación II',3),
('Computación e Informática','III Semestre','Redes I',4),
('Computación e Informática','III Semestre','Base de Datos II',3),
('Computación e Informática','III Semestre','Diseño Web',2),
('Computación e Informática','IV Semestre','Programación Web',3),
('Computación e Informática','IV Semestre','Redes II',4),
('Computación e Informática','IV Semestre','Análisis de Sistemas',3),
('Computación e Informática','IV Semestre','Ética Profesional',2),
('Computación e Informática','V Semestre','Desarrollo Móvil',3),
('Computación e Informática','V Semestre','Seguridad Informática',4),
('Computación e Informática','V Semestre','Ingeniería de Software',3),
('Computación e Informática','V Semestre','Emprendimiento',2),
('Computación e Informática','VI Semestre','Proyecto de Software',3),
('Computación e Informática','VI Semestre','Gestión de TI',4),
('Computación e Informática','VI Semestre','Prácticas Pre-Profesionales',3),
('Computación e Informática','VI Semestre','Computación en la Nube',2),
('Enfermería Técnica','I Semestre','Anatomía Humana',3),
('Enfermería Técnica','I Semestre','Fisiología',4),
('Enfermería Técnica','I Semestre','Fundamentos de Enfermería',3),
('Enfermería Técnica','I Semestre','Comunicación',2),
('Enfermería Técnica','II Semestre','Microbiología',3),
('Enfermería Técnica','II Semestre','Farmacología',4),
('Enfermería Técnica','II Semestre','Enfermería Básica',3),
('Enfermería Técnica','II Semestre','Bioseguridad',2),
('Enfermería Técnica','III Semestre','Enfermería del Adulto',3),
('Enfermería Técnica','III Semestre','Nutrición y Dietética',4),
('Enfermería Técnica','III Semestre','Primeros Auxilios',3),
('Enfermería Técnica','III Semestre','Salud Pública',2),
('Enfermería Técnica','IV Semestre','Enfermería Materno Infantil',3),
('Enfermería Técnica','IV Semestre','Enfermería Quirúrgica',4),
('Enfermería Técnica','IV Semestre','Epidemiología',3),
('Enfermería Técnica','IV Semestre','Ética y Deontología',2),
('Enfermería Técnica','V Semestre','Enfermería Pediátrica',3),
('Enfermería Técnica','V Semestre','Salud Mental',4),
('Enfermería Técnica','V Semestre','Urgencias y Emergencias',3),
('Enfermería Técnica','V Semestre','Administración en Salud',2),
('Enfermería Técnica','VI Semestre','Enfermería Comunitaria',3),
('Enfermería Técnica','VI Semestre','Cuidados Intensivos',4),
('Enfermería Técnica','VI Semestre','Prácticas Clínicas',3),
('Enfermería Técnica','VI Semestre','Proyecto de Investigación',2),
('Administración de Empresas','I Semestre','Fundamentos de Administración',3),
('Administración de Empresas','I Semestre','Matemática Financiera',4),
('Administración de Empresas','I Semestre','Economía General',3),
('Administración de Empresas','I Semestre','Comunicación',2),
('Administración de Empresas','II Semestre','Contabilidad General',3),
('Administración de Empresas','II Semestre','Marketing I',4),
('Administración de Empresas','II Semestre','Derecho Empresarial',3),
('Administración de Empresas','II Semestre','Ofimática Empresarial',2),
('Administración de Empresas','III Semestre','Gestión del Talento Humano',3),
('Administración de Empresas','III Semestre','Marketing II',4),
('Administración de Empresas','III Semestre','Costos y Presupuestos',3),
('Administración de Empresas','III Semestre','Estadística',2),
('Administración de Empresas','IV Semestre','Gestión Logística',3),
('Administración de Empresas','IV Semestre','Finanzas Corporativas',4),
('Administración de Empresas','IV Semestre','Comercio Exterior',3),
('Administración de Empresas','IV Semestre','Ética Empresarial',2),
('Administración de Empresas','V Semestre','Planeamiento Estratégico',3),
('Administración de Empresas','V Semestre','Gestión de Calidad',4),
('Administración de Empresas','V Semestre','Investigación de Mercados',3),
('Administración de Empresas','V Semestre','Emprendimiento',2),
('Administración de Empresas','VI Semestre','Gestión de Proyectos',3),
('Administración de Empresas','VI Semestre','Negocios Digitales',4),
('Administración de Empresas','VI Semestre','Prácticas Pre-Profesionales',3),
('Administración de Empresas','VI Semestre','Plan de Negocios',2),
('Asistencia Administrativa','I Semestre','Redacción Administrativa',3),
('Asistencia Administrativa','I Semestre','Mecanografía Computarizada',4),
('Asistencia Administrativa','I Semestre','Matemática Básica',3),
('Asistencia Administrativa','I Semestre','Comunicación',2),
('Asistencia Administrativa','II Semestre','Archivística',3),
('Asistencia Administrativa','II Semestre','Ofimática Avanzada',4),
('Asistencia Administrativa','II Semestre','Contabilidad Básica',3),
('Asistencia Administrativa','II Semestre','Atención al Cliente',2),
('Asistencia Administrativa','III Semestre','Gestión Documentaria',3),
('Asistencia Administrativa','III Semestre','Secretariado Ejecutivo',4),
('Asistencia Administrativa','III Semestre','Legislación Laboral',3),
('Asistencia Administrativa','III Semestre','Inglés Básico',2),
('Asistencia Administrativa','IV Semestre','Protocolo y Etiqueta',3),
('Asistencia Administrativa','IV Semestre','Organización de Eventos',4),
('Asistencia Administrativa','IV Semestre','Gestión Pública',3),
('Asistencia Administrativa','IV Semestre','Ética Profesional',2),
('Asistencia Administrativa','V Semestre','Asistencia Gerencial',3),
('Asistencia Administrativa','V Semestre','Gestión del Tiempo',4),
('Asistencia Administrativa','V Semestre','Herramientas Digitales',3),
('Asistencia Administrativa','V Semestre','Emprendimiento',2),
('Asistencia Administrativa','VI Semestre','Administración de Oficinas',3),
('Asistencia Administrativa','VI Semestre','Relaciones Públicas',4),
('Asistencia Administrativa','VI Semestre','Prácticas Pre-Profesionales',3),
('Asistencia Administrativa','VI Semestre','Proyecto Administrativo',2),
('Contabilidad','I Semestre','Contabilidad Básica',3),
('Contabilidad','I Semestre','Matemática Financiera',4),
('Contabilidad','I Semestre','Economía General',3),
('Contabilidad','I Semestre','Comunicación',2),
('Contabilidad','II Semestre','Contabilidad Intermedia',3),
('Contabilidad','II Semestre','Derecho Comercial',4),
('Contabilidad','II Semestre','Ofimática Contable',3),
('Contabilidad','II Semestre','Estadística',2),
('Contabilidad','III Semestre','Contabilidad de Costos',3),
('Contabilidad','III Semestre','Tributación I',4),
('Contabilidad','III Semestre','Laboral y Planillas',3),
('Contabilidad','III Semestre','Software Contable',2),
('Contabilidad','IV Semestre','Contabilidad Gubernamental',3),
('Contabilidad','IV Semestre','Tributación II',4),
('Contabilidad','IV Semestre','Análisis Financiero',3),
('Contabilidad','IV Semestre','Ética Profesional',2),
('Contabilidad','V Semestre','Auditoría',3),
('Contabilidad','V Semestre','Presupuestos',4),
('Contabilidad','V Semestre','Contabilidad Bancaria',3),
('Contabilidad','V Semestre','Emprendimiento',2),
('Contabilidad','VI Semestre','Auditoría Tributaria',3),
('Contabilidad','VI Semestre','Formulación de EEFF',4),
('Contabilidad','VI Semestre','Prácticas Pre-Profesionales',3),
('Contabilidad','VI Semestre','Proyecto Contable',2),
('Gastronomía','I Semestre','Higiene y Manipulación de Alimentos',3),
('Gastronomía','I Semestre','Técnicas Básicas de Cocina',4),
('Gastronomía','I Semestre','Matemática Básica',3),
('Gastronomía','I Semestre','Comunicación',2),
('Gastronomía','II Semestre','Cocina Peruana I',3),
('Gastronomía','II Semestre','Panadería Básica',4),
('Gastronomía','II Semestre','Nutrición',3),
('Gastronomía','II Semestre','Costos Gastronómicos',2),
('Gastronomía','III Semestre','Cocina Peruana II',3),
('Gastronomía','III Semestre','Pastelería',4),
('Gastronomía','III Semestre','Cocina Internacional I',3),
('Gastronomía','III Semestre','Seguridad Alimentaria',2),
('Gastronomía','IV Semestre','Cocina Criolla',3),
('Gastronomía','IV Semestre','Repostería Avanzada',4),
('Gastronomía','IV Semestre','Cocina Internacional II',3),
('Gastronomía','IV Semestre','Ética Profesional',2),
('Gastronomía','V Semestre','Cocina Novoandina',3),
('Gastronomía','V Semestre','Bar y Coctelería',4),
('Gastronomía','V Semestre','Gestión de Restaurantes',3),
('Gastronomía','V Semestre','Emprendimiento',2),
('Gastronomía','VI Semestre','Alta Cocina',3),
('Gastronomía','VI Semestre','Banquetes y Eventos',4),
('Gastronomía','VI Semestre','Prácticas Pre-Profesionales',3),
('Gastronomía','VI Semestre','Proyecto Gastronómico',2);

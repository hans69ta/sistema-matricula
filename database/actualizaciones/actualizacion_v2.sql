-- ACTUALIZACIÓN v2 (conserva sus datos actuales)
-- Úsela si YA tiene la base `sistema_matricula` con sus estudiantes y cursos.
-- Solo agrega lo necesario para el módulo de Pagos. No borra nada.
USE sistema_matricula;

ALTER TABLE estudiantes
  ADD COLUMN IF NOT EXISTS cursos_matriculados LONGTEXT NULL,
  ADD COLUMN IF NOT EXISTS fecha_registro TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT NOT NULL,
  concepto VARCHAR(60) NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  metodo VARCHAR(20) NOT NULL,
  fecha_pago DATE NOT NULL,
  observacion VARCHAR(255) NULL,
  registrado_por VARCHAR(100) NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pago_estudiante (estudiante_id),
  INDEX idx_pago_fecha (fecha_pago)
) ENGINE=InnoDB;

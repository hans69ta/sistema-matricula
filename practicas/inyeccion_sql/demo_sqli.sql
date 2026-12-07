CREATE DATABASE IF NOT EXISTS sqli_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE sqli_demo;
DROP TABLE IF EXISTS usuarios_demo;
CREATE TABLE usuarios_demo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(50) NOT NULL,
  clave VARCHAR(50) NOT NULL,
  rol VARCHAR(20) NOT NULL
);
INSERT INTO usuarios_demo (usuario, clave, rol) VALUES
('admin', 'Admin2026', 'ADMIN'),
('maria', 'maria123', 'PERSONAL'),
('juan',  'juan456',  'DOCENTE');

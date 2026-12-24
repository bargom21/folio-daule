-- =====================================================================
-- Folio · Biblioteca virtual de la Unidad Educativa Daule
-- Script de la base de datos folio_db (MySQL / MariaDB)
-- Uso: crear la base folio_db (utf8mb4_unicode_ci) en phpMyAdmin,
--      seleccionarla e importar este archivo desde la pestaña «Importar».
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Cursos
-- ---------------------------------------------------------------------
CREATE TABLE cursos (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  nivel  ENUM('EGB','Bachillerato') NOT NULL,
  orden  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Asignaturas (cada una con el color de sus tarjetas)
-- ---------------------------------------------------------------------
CREATE TABLE asignaturas (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  color  CHAR(7) NOT NULL DEFAULT '#1E3A5F'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Usuarios
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nombre    VARCHAR(100) NOT NULL,
  correo    VARCHAR(120) NOT NULL UNIQUE,
  clave     VARCHAR(255) NOT NULL,          -- hash de password_hash()
  rol       ENUM('estudiante','docente','admin') NOT NULL DEFAULT 'estudiante',
  curso_id  INT NULL,                       -- solo para estudiantes
  activo    TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (curso_id) REFERENCES cursos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Recursos
-- ---------------------------------------------------------------------
CREATE TABLE recursos (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  titulo         VARCHAR(150) NOT NULL,
  autor          VARCHAR(120) NOT NULL,
  descripcion    TEXT,
  tipo           ENUM('libro','guia','taller','presentacion') NOT NULL,
  curso_id       INT NOT NULL,
  asignatura_id  INT NOT NULL,
  docente_id     INT NOT NULL,
  archivo        VARCHAR(40) NOT NULL,   -- nombre aleatorio del PDF
  tamano         INT NOT NULL,           -- en bytes
  estado         ENUM('pendiente','aprobado','rechazado') DEFAULT 'pendiente',
  motivo_rechazo VARCHAR(255) NULL,
  revisado_por   INT NULL,
  revisado_en    DATETIME NULL,
  lecturas       INT DEFAULT 0,
  creado_en      DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (curso_id)      REFERENCES cursos(id),
  FOREIGN KEY (asignatura_id) REFERENCES asignaturas(id),
  FOREIGN KEY (docente_id)    REFERENCES usuarios(id),
  FOREIGN KEY (revisado_por)  REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Estante (favoritos de cada estudiante)
-- ---------------------------------------------------------------------
CREATE TABLE estante (
  usuario_id  INT NOT NULL,
  recurso_id  INT NOT NULL,
  guardado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (usuario_id, recurso_id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (recurso_id) REFERENCES recursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Carga inicial: 6 cursos y 12 asignaturas
-- ---------------------------------------------------------------------
INSERT INTO cursos (nombre, nivel, orden) VALUES
  ('8.º EGB', 'EGB', 1),
  ('9.º EGB', 'EGB', 2),
  ('10.º EGB', 'EGB', 3),
  ('1.º Bachillerato', 'Bachillerato', 4),
  ('2.º Bachillerato', 'Bachillerato', 5),
  ('3.º Bachillerato', 'Bachillerato', 6);

INSERT INTO asignaturas (nombre, color) VALUES
  ('Matemática',              '#2563EB'),
  ('Lengua y Literatura',     '#B91C1C'),
  ('Ciencias Naturales',      '#15803D'),
  ('Estudios Sociales',       '#B45309'),
  ('Inglés',                  '#7C3AED'),
  ('Física',                  '#0E7490'),
  ('Química',                 '#BE185D'),
  ('Biología',                '#4D7C0F'),
  ('Historia',                '#92400E'),
  ('Filosofía',               '#475569'),
  ('Emprendimiento y Gestión','#C2410C'),
  ('Informática',             '#1E3A5F');

-- ---------------------------------------------------------------------
-- Primera cuenta de administrador
-- La contraseña inicial es Admin2026* (cámbiela en Usuarios > Nueva contraseña).
-- El hash se generó en el Shell de XAMPP con:
--   php -r "echo password_hash('Admin2026*', PASSWORD_DEFAULT);"
-- ---------------------------------------------------------------------
INSERT INTO usuarios (nombre, correo, clave, rol) VALUES
  ('Administrador de Folio', 'admin@folio.local',
   '$2y$10$9vKlfASOa3a6vuW.F1dDL.dH72Pa6Uek0JCFTp9pi2NwuAvMqPz.y', 'admin');

-- ---------------------------------------------------------------------
-- Usuario de MySQL exclusivo para la plataforma (sin usar root)
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'folio_app'@'localhost'
  IDENTIFIED BY 'una_clave_segura';
GRANT SELECT, INSERT, UPDATE, DELETE ON folio_db.* TO 'folio_app'@'localhost';

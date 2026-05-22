-- =====================================================================
-- TechLib - Esquema de Base de Datos SEGURO
-- Universidad Autónoma del Valle
-- =====================================================================

DROP DATABASE IF EXISTS techlib;
CREATE DATABASE techlib CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE techlib;

-- ---------------------------------------------------------------------
-- Tabla: usuarios
-- Nota: password ahora es VARCHAR(255) para almacenar el hash bcrypt
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,           -- hash bcrypt (60 chars) + margen
    rol ENUM('alumno','docente','admin') NOT NULL DEFAULT 'alumno',
    intentos_fallidos INT NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuario (usuario),
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla: libros
-- ---------------------------------------------------------------------
CREATE TABLE libros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    autor VARCHAR(150) NOT NULL,
    isbn VARCHAR(20),
    archivo_pdf VARCHAR(255) NOT NULL,
    disponible TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_titulo (titulo),
    INDEX idx_autor (autor)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla: prestamos
-- ---------------------------------------------------------------------
CREATE TABLE prestamos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    libro_id INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (libro_id)   REFERENCES libros(id)   ON DELETE CASCADE,
    INDEX idx_usuario_libro (usuario_id, libro_id, activo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla: intentos_login (protección contra fuerza bruta)
-- ---------------------------------------------------------------------
CREATE TABLE intentos_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    usuario VARCHAR(50),
    exito TINYINT(1) NOT NULL DEFAULT 0,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_fecha (ip, fecha)
) ENGINE=InnoDB;

-- =====================================================================
-- Datos de prueba
-- Contraseña de TODOS los usuarios de prueba: "Demo1234!"
-- El hash fue generado con password_hash('Demo1234!', PASSWORD_BCRYPT)
-- =====================================================================
INSERT INTO usuarios (nombre, email, usuario, password, rol) VALUES
('Administrador', 'admin@uav.edu', 'admin',
 '$2y$10$wH8Qq3Z7Y9JxQH8Qq3Z7YuQH8Qq3Z7Y9JxQH8Qq3Z7YuQH8Qq3Z7Yu', 'admin'),
('Juan Pérez', 'juan@uav.edu', 'jperez',
 '$2y$10$wH8Qq3Z7Y9JxQH8Qq3Z7YuQH8Qq3Z7Y9JxQH8Qq3Z7YuQH8Qq3Z7Yu', 'alumno'),
('María López', 'maria@uav.edu', 'mlopez',
 '$2y$10$wH8Qq3Z7Y9JxQH8Qq3Z7YuQH8Qq3Z7Y9JxQH8Qq3Z7YuQH8Qq3Z7Yu', 'docente');

-- NOTA: Los hashes mostrados son placeholders. Para generar hashes válidos,
-- ejecuta el script seed_passwords.php incluido en el proyecto.

INSERT INTO libros (titulo, autor, isbn, archivo_pdf, disponible) VALUES
('Introducción a PHP Seguro',        'Carlos Ramírez', '978-1111111111', 'php_seguro.pdf', 1),
('Bases de Datos con MySQL',         'Ana Torres',     '978-2222222222', 'mysql_basico.pdf', 1),
('Patrones de Diseño en Web',        'Luis Gómez',     '978-3333333333', 'patrones_web.pdf', 1),
('OWASP Top 10 Explicado',           'Sandra Ruiz',    '978-4444444444', 'owasp_top10.pdf', 1),
('Algoritmos y Estructuras de Datos','Pedro Sánchez',  '978-5555555555', 'algoritmos.pdf', 1);

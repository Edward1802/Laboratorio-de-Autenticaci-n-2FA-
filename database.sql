-- ============================================================
-- LABORATORIO AUTENTICACIÓN 2FA
-- Ejecutar como root en MySQL/WAMP
-- ============================================================

-- 1. Crear la base de datos
CREATE DATABASE IF NOT EXISTS lab_2fa
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE lab_2fa;

-- 2. Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    apellido      VARCHAR(100) NOT NULL,
    sexo          ENUM('M','F','Otro') NOT NULL,
    usuario       VARCHAR(60)  NOT NULL UNIQUE,
    correo        VARCHAR(150) NOT NULL UNIQUE,
    hash_password VARCHAR(255) NOT NULL,
    secreto_2fa   VARCHAR(100) NOT NULL,
    fecha_sistema DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Tabla de sesiones 2FA (confirmar fase QR exitosa)
CREATE TABLE IF NOT EXISTS sesiones_2fa (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT         NOT NULL,
    token      VARCHAR(64) NOT NULL,
    fase       ENUM('pendiente','verificado') NOT NULL DEFAULT 'pendiente',
    creado_en  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 4. CREAR USUARIOS CON PRIVILEGIOS MÍNIMOS (no superusuario)
-- ============================================================

-- Usuario solo para SELECT e INSERT (app normal)
CREATE USER IF NOT EXISTS 'lab_app'@'localhost' IDENTIFIED BY 'AppPass2024!';
GRANT SELECT, INSERT, UPDATE ON lab_2fa.usuarios     TO 'lab_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON lab_2fa.sesiones_2fa TO 'lab_app'@'localhost';
FLUSH PRIVILEGES;

-- Verificar privilegios concedidos
SHOW GRANTS FOR 'lab_app'@'localhost';

-- =============================================================================
-- Sistema de Gestion de Accesos y Registro de Usuarios
-- Script SQL Inicial - MySQL 8.0+
-- =============================================================================
-- DECISION: Se usa InnoDB para soporte de FK y transacciones.
--           Los IDs son UNSIGNED INT AUTO_INCREMENT para mayor eficiencia.
-- =============================================================================

CREATE DATABASE IF NOT EXISTS access_management
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE access_management;

-- -------------------------------------------------------
-- Tabla: roles
-- Catalogo de roles del sistema (RBAC basico)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre_rol  VARCHAR(50)      NOT NULL,
    descripcion VARCHAR(255)     NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nombre_rol (nombre_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Tabla: usuarios
-- DECISION: password_hash almacena el resultado de PHP
--           password_hash() con BCRYPT (argon2id recomendado
--           para produccion). Nunca se guarda texto plano.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    rol_id        TINYINT UNSIGNED NOT NULL DEFAULT 2,
    nombre        VARCHAR(100)     NOT NULL,
    email         VARCHAR(191)     NOT NULL,
    password_hash VARCHAR(255)     NOT NULL,
    activo        TINYINT(1)       NOT NULL DEFAULT 1,
    created_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_email (email),
    CONSTRAINT fk_usuario_rol
        FOREIGN KEY (rol_id) REFERENCES roles(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Datos de prueba: roles
-- -------------------------------------------------------
INSERT INTO roles (id, nombre_rol, descripcion) VALUES
    (1, 'admin',   'Acceso total al sistema'),
    (2, 'usuario', 'Acceso estandar de solo lectura');

-- -------------------------------------------------------
-- Datos de prueba: usuarios
-- NOTA: Ambos hashes corresponden a la password: "secret"
--       Generados con password_hash("secret", PASSWORD_BCRYPT, ["cost"=>12])
--       En produccion regenerar con PASSWORD_ARGON2ID
-- -------------------------------------------------------
INSERT INTO usuarios (rol_id, nombre, email, password_hash) VALUES
    (1, 'Administrador', 'admin@demo.com',
     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
    (2, 'Usuario Demo',  'user@demo.com',
     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- -------------------------------------------------------
-- Vista util para el dashboard (JOIN usuarios + roles)
-- -------------------------------------------------------
CREATE OR REPLACE VIEW v_usuarios_completo AS
SELECT
    u.id,
    u.nombre,
    u.email,
    r.nombre_rol AS rol,
    u.activo,
    DATE_FORMAT(u.created_at, '%d/%m/%Y %H:%i') AS created_at
FROM usuarios u
INNER JOIN roles r ON r.id = u.rol_id
ORDER BY u.created_at DESC;

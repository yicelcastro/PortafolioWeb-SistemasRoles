CREATE DATABASE IF NOT EXISTS roles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE roles;

DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    descripcion VARCHAR(50) NOT NULL,
    estatus INT NOT NULL            -- 1 = Administrador, 2 = Usuario
);

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (id_rol) REFERENCES roles(id)
);

INSERT INTO roles (id, descripcion, estatus) VALUES
(1, 'Administrador', 1),
(2, 'Usuario', 2);

INSERT INTO usuarios (nombre, usuario, password, id_rol, activo) VALUES
('Idalmis Yicel Castro Llanes', 'yicel', 'yicel123', 1, 1),
('Usuario de Prueba', 'prueba', '1234', 2, 1);

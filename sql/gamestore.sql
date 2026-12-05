-- ============================================================
-- GameStore · Base de datos para localhost (XAMPP / MySQL)
-- Importar desde phpMyAdmin o con: mysql -u root -p < gamestore.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS gamestore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gamestore;

-- USUARIOS
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    inicios_sesion INT DEFAULT 0,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CATEGORIAS
CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- JUEGOS
CREATE TABLE IF NOT EXISTS juegos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    categoria VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL,
    imagen VARCHAR(255) NOT NULL,
    KEY idx_juegos_categoria (categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CARRITO
CREATE TABLE IF NOT EXISTS carrito (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_juego INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    KEY idx_carrito_juego (id_juego),
    CONSTRAINT fk_carrito_juego FOREIGN KEY (id_juego) REFERENCES juegos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PEDIDOS
CREATE TABLE IF NOT EXISTS pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    total DECIMAL(10,2) NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pedidos_usuario (usuario_id),
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DETALLE DE VENTAS
CREATE TABLE IF NOT EXISTS detalle_ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    juego_id INT NULL,
    nombre_juego VARCHAR(150) NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    KEY idx_detalle_venta (venta_id),
    CONSTRAINT fk_detalle_pedido FOREIGN KEY (venta_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_juego FOREIGN KEY (juego_id) REFERENCES juegos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DATOS DE EJEMPLO
INSERT INTO categorias (nombre) VALUES
    ('Accion'),
    ('Aventura'),
    ('Deportes');

INSERT INTO juegos (nombre, categoria, precio, stock, imagen) VALUES
    ('Minecraft', 'Aventura', 599, 100, 'mai.PNG'),
    ('Grand Theft Auto V', 'Accion', 499, 75, 'gtas.PNG'),
    ('Cyberpunk 2077', 'Accion', 899, 50, 'fff.PNG'),
    ('The Last Of Us', 'Aventura', 999, 40, 'telaf.PNG'),
    ('Red Dead Redemption 2', 'Aventura', 799, 60, 'red.PNG'),
    ('EA FC 25', 'Deportes', 899, 150, 'fc25.PNG');

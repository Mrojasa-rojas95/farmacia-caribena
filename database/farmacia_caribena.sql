-- Base de datos: farmacia_caribena
-- Proyecto Ambiente Web Cliente/Servidor - Avance final
-- Importar en phpMyAdmin (XAMPP) desde la pestaña Importar.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS farmacia_caribena;
CREATE DATABASE farmacia_caribena CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE farmacia_caribena;

-- --------------------------------------------------------
-- Tabla roles
-- --------------------------------------------------------
CREATE TABLE roles (
  id_rol INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL UNIQUE,
  descripcion VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabla usuarios
-- --------------------------------------------------------
CREATE TABLE usuarios (
  id_usuario INT AUTO_INCREMENT PRIMARY KEY,
  id_rol INT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  apellido VARCHAR(60) NOT NULL,
  correo VARCHAR(100) NOT NULL UNIQUE,
  telefono VARCHAR(15),
  contrasena VARCHAR(255) NOT NULL,
  idioma CHAR(2) NOT NULL DEFAULT 'es',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabla categorias
-- --------------------------------------------------------
CREATE TABLE categorias (
  id_categoria INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre_es VARCHAR(60) NOT NULL,
  nombre_en VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabla productos
-- --------------------------------------------------------
CREATE TABLE productos (
  id_producto INT AUTO_INCREMENT PRIMARY KEY,
  id_categoria INT NOT NULL,
  nombre_es VARCHAR(100) NOT NULL,
  nombre_en VARCHAR(100) NOT NULL,
  descripcion_es VARCHAR(255),
  descripcion_en VARCHAR(255),
  precio DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  requiere_receta TINYINT(1) NOT NULL DEFAULT 0,
  imagen VARCHAR(150) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria),
  INDEX idx_productos_activo (activo)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabla promociones
-- --------------------------------------------------------
CREATE TABLE promociones (
  id_promocion INT AUTO_INCREMENT PRIMARY KEY,
  id_producto INT NOT NULL,
  precio_promocion DECIMAL(10,2) NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabla servicios
-- --------------------------------------------------------
CREATE TABLE servicios (
  id_servicio INT AUTO_INCREMENT PRIMARY KEY,
  nombre_es VARCHAR(60) NOT NULL,
  nombre_en VARCHAR(60) NOT NULL,
  descripcion_es VARCHAR(200) NOT NULL,
  descripcion_en VARCHAR(200) NOT NULL,
  icono VARCHAR(10) NOT NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabla consultas (formulario de contacto)
-- --------------------------------------------------------
CREATE TABLE consultas (
  id_consulta INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NULL,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(100) NOT NULL,
  telefono VARCHAR(15) NOT NULL,
  mensaje TEXT NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabla pedidos (transacciones: reservas de productos)
-- --------------------------------------------------------
CREATE TABLE pedidos (
  id_pedido INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  metodo_pago VARCHAR(20) NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
  INDEX idx_pedidos_estado (estado),
  INDEX idx_pedidos_fecha (fecha)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabla detalle_pedido
-- --------------------------------------------------------
CREATE TABLE detalle_pedido (
  id_detalle INT AUTO_INCREMENT PRIMARY KEY,
  id_pedido INT NOT NULL,
  id_producto INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
  FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- Datos iniciales
-- --------------------------------------------------------
INSERT INTO roles (nombre, descripcion) VALUES
('administrador', 'Administra productos, promociones, pedidos y consultas'),
('empleado', 'Atiende pedidos y consultas de los clientes'),
('cliente', 'Reserva productos y consulta sus pedidos');

-- Contraseñas: Admin2026! / Empleado2026! / Cliente2026!
INSERT INTO usuarios (id_rol, nombre, apellido, correo, telefono, contrasena) VALUES
(1, 'Fu Cheng', 'Liu', 'admin@farmaciacaribena.com', '2758-1991', '$2y$10$nd/F2SuFiNg5hBS6GI4kT.gD33jayrb3JFBwaLGDMpw6uC61YlUIC'),
(2, 'Andrea', 'Mora', 'empleado@farmaciacaribena.com', '6180-9890', '$2y$10$qrpDZbA0EcSqEgT6lawWOuKcPfCwK7SzhNY.aCpm/X55MsILQ61ju'),
(3, 'María', 'Hernández', 'cliente@correo.com', '8888-8888', '$2y$10$76j7u5PlHGxHgkpFUXMJZe8/ZthZu2UIEAaz3K480ZsoaizCDpJIu');

INSERT INTO categorias (codigo, nombre_es, nombre_en) VALUES
('medicamentos', 'Medicamentos con receta', 'Prescription drugs'),
('venta-libre', 'Venta libre', 'Over the counter'),
('cuidado-personal', 'Cuidado personal', 'Personal care'),
('bebes', 'Bebés', 'Baby'),
('vitaminas', 'Vitaminas', 'Vitamins'),
('equipo-medico', 'Equipo médico', 'Medical equipment');

INSERT INTO productos (id_categoria, nombre_es, nombre_en, descripcion_es, descripcion_en, precio, stock, requiere_receta) VALUES
(2, 'Acetaminofén 500mg', 'Acetaminophen 500mg', 'Caja de 10 tabletas', 'Box of 10 tablets', 1500, 40, 0),
(5, 'Vitamina C 1000mg', 'Vitamin C 1000mg', '30 tabletas efervescentes', '30 effervescent tablets', 4200, 25, 0),
(3, 'Protector solar FPS50', 'Sunscreen SPF50', 'Loción de 120 ml', '120 ml lotion', 8900, 15, 0),
(4, 'Pañales etapa 3', 'Diapers stage 3', 'Paquete de 40 unidades', 'Pack of 40', 7500, 20, 0),
(6, 'Termómetro digital', 'Digital thermometer', 'Lectura en 10 segundos', 'Reading in 10 seconds', 5200, 10, 0),
(3, 'Alcohol en gel 250ml', 'Hand sanitizer 250ml', 'Antibacterial al 70%', '70% antibacterial', 2100, 35, 0),
(1, 'Amoxicilina 500mg', 'Amoxicillin 500mg', 'Caja de 21 cápsulas', 'Box of 21 capsules', 3800, 18, 1),
(1, 'Losartán 50mg', 'Losartan 50mg', 'Caja de 30 tabletas', 'Box of 30 tablets', 4500, 22, 1),
(2, 'Ibuprofeno 400mg', 'Ibuprofen 400mg', 'Caja de 10 tabletas', 'Box of 10 tablets', 1800, 30, 0),
(4, 'Toallitas húmedas', 'Baby wipes', 'Paquete de 80 unidades', 'Pack of 80', 2300, 25, 0),
(5, 'Omega 3', 'Omega 3', 'Frasco de 60 cápsulas', 'Bottle of 60 capsules', 6900, 12, 0),
(6, 'Tensiómetro digital', 'Blood pressure monitor', 'De brazo, con memoria', 'Upper arm, with memory', 24500, 5, 0);

INSERT INTO promociones (id_producto, precio_promocion, fecha_inicio, fecha_fin) VALUES
(2, 3570, '2026-12-01', '2026-12-31'),
(3, 7120, '2026-12-01', '2026-12-31'),
(4, 6750, '2026-12-01', '2026-12-31');

INSERT INTO servicios (nombre_es, nombre_en, descripcion_es, descripcion_en, icono) VALUES
('Inyectables', 'Injections', 'Aplicación de inyectables con receta médica.', 'Injections applied with a medical prescription.', '💉'),
('Toma de presión y glucosa', 'Blood pressure and glucose', 'Control rápido sin necesidad de cita.', 'Quick check, no appointment needed.', '❤️'),
('Consulta farmacéutica', 'Pharmacist consultation', 'Orientación sobre el uso de sus medicamentos.', 'Guidance on how to use your medicines.', '👩‍⚕️'),
('Entrega a domicilio', 'Home delivery', 'Pida por WhatsApp y se lo llevamos en Limón centro.', 'Order by WhatsApp and we deliver in downtown Limón.', '🛵');

-- Reservas de prueba para que los reportes muestren datos (no son ventas reales)
INSERT INTO pedidos (id_usuario, fecha, metodo_pago, estado) VALUES
(3, '2026-10-20 10:15:00', 'efectivo', 'entregado'),
(3, '2026-11-05 16:40:00', 'sinpe', 'entregado'),
(3, '2026-11-22 09:05:00', 'tarjeta', 'entregado'),
(3, '2026-12-03 11:30:00', 'sinpe', 'cancelado'),
(3, '2026-12-10 15:20:00', 'efectivo', 'pendiente');

INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario) VALUES
(1, 1, 2, 1500), (1, 6, 1, 2100),
(2, 2, 1, 4200), (2, 9, 2, 1800), (2, 1, 1, 1500),
(3, 4, 2, 7500), (3, 10, 1, 2300),
(4, 12, 1, 24500),
(5, 2, 2, 3570), (5, 3, 1, 7120);

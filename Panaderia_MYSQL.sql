drop database if exists Panaderia;
CREATE DATABASE Panaderia;
USE Panaderia;

CREATE TABLE Producto (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    precio DOUBLE NOT NULL,
    cantidad_producto INT NOT NULL
);

CREATE TABLE Cliente (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    direccion VARCHAR(150)
);

CREATE TABLE Empleado (
    id_empleado INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    cargo VARCHAR(50),
    telefono VARCHAR(20)
);

CREATE TABLE Venta (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    total_venta DOUBLE,
    id_cliente INT,
    id_empleado INT,

    FOREIGN KEY (id_cliente) REFERENCES Cliente(id_cliente),
    FOREIGN KEY (id_empleado) REFERENCES Empleado(id_empleado)
);

CREATE TABLE DetalleVenta (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT,
    id_producto INT,
    cantidad INT NOT NULL,
    subtotal DOUBLE,

    FOREIGN KEY (id_venta) REFERENCES Venta(id_venta),
    FOREIGN KEY (id_producto) REFERENCES Producto(id_producto)
);

INSERT INTO Producto (nombre, precio, cantidad_producto) VALUES
('Pan Frances', 0.15, 200),
('Semita', 0.75, 50),
('Pan Dulce', 0.50, 80),
('Quesadilla', 1.00, 40),
('Budin', 1.25, 30);

INSERT INTO Cliente (nombre, telefono, direccion) VALUES
('Carlos Perez', '7123-4567', 'Soyapango'),
('Maria Lopez', '7234-5678', 'Ilopango'),
('Jose Martinez', '7345-6789', 'San Salvador'),
('Ana Hernandez', '7456-7890', 'Mejicanos');

INSERT INTO Empleado (nombre, cargo, telefono) VALUES
('Luis Ramirez', 'Cajero', '7011-2233'),
('Sofia Castro', 'Vendedora', '7022-3344'),
('Pedro Gomez', 'Administrador', '7033-4455');

INSERT INTO Venta (fecha, total_venta, id_cliente, id_empleado) VALUES
('2026-03-10', 2.25, 1, 1),
('2026-03-10', 3.00, 2, 2),
('2026-03-10', 1.50, 3, 1);

INSERT INTO DetalleVenta (id_venta, id_producto, cantidad, subtotal) VALUES
(1, 1, 5, 0.75),
(1, 2, 2, 1.50),
(2, 3, 4, 2.00),
(2, 4, 1, 1.00),
(3, 5, 1, 1.25);

SELECT * FROM Producto;
SELECT * FROM Cliente;
SELECT * FROM Venta;
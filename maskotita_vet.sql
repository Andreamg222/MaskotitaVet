-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 24, 2025 at 02:41 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `maskotita_vet`
--

-- --------------------------------------------------------

--
-- Table structure for table `cargos`
--

CREATE TABLE `cargos` (
  `id_cargo` int(11) NOT NULL,
  `nombre_cargo` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cargos`
--

INSERT INTO `cargos` (`id_cargo`, `nombre_cargo`, `descripcion`, `activo`, `fecha_creacion`) VALUES
(1, 'Administrador', 'Acceso completo al sistema', 1, '2025-11-21 07:41:28'),
(2, 'Veterinario', 'Atención médica y historial clínico', 1, '2025-11-21 07:41:28'),
(3, 'Recepcionista', 'Registro de clientes, citas y pagos', 1, '2025-11-21 07:41:28'),
(4, 'Estética', 'Servicios de estética y belleza', 1, '2025-11-21 07:41:28');

-- --------------------------------------------------------

--
-- Table structure for table `citas`
--

CREATE TABLE `citas` (
  `id_cita` int(11) NOT NULL,
  `id_mascota` int(11) NOT NULL,
  `id_servicio` int(11) NOT NULL,
  `id_veterinario` int(11) DEFAULT NULL,
  `fecha_cita` datetime NOT NULL,
  `sintomas` text DEFAULT NULL,
  `estado` enum('Programada','Confirmada','En Proceso','Completada','Cancelada') DEFAULT 'Programada',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `citas`
--

INSERT INTO `citas` (`id_cita`, `id_mascota`, `id_servicio`, `id_veterinario`, `fecha_cita`, `sintomas`, `estado`, `fecha_creacion`) VALUES
(5, 4, 3, 15, '2025-11-26 10:00:00', '', 'Confirmada', '2025-11-23 04:54:46'),
(6, 5, 5, 15, '2025-11-26 12:00:00', '', 'Programada', '2025-11-23 05:41:38'),
(7, 4, 10, 13, '2025-12-01 10:00:00', '', 'Cancelada', '2025-11-24 00:23:38');

-- --------------------------------------------------------

--
-- Table structure for table `clientes`
--

CREATE TABLE `clientes` (
  `id_cliente` int(11) NOT NULL,
  `codigo_cliente` varchar(20) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido_paterno` varchar(100) NOT NULL,
  `apellido_materno` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telefono` varchar(15) NOT NULL,
  `direccion` text DEFAULT NULL,
  `colonia` varchar(100) DEFAULT NULL,
  `ciudad` varchar(100) DEFAULT 'Ciudad Nezahualcóyotl',
  `estado` varchar(100) DEFAULT 'Estado de México',
  `codigo_postal` varchar(10) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clientes`
--

INSERT INTO `clientes` (`id_cliente`, `codigo_cliente`, `nombre`, `apellido_paterno`, `apellido_materno`, `email`, `telefono`, `direccion`, `colonia`, `ciudad`, `estado`, `codigo_postal`, `activo`, `fecha_registro`) VALUES
(1, 'CLI001', 'Ana', 'García', NULL, 'ana.garcia@email.com', '5512345678', NULL, NULL, 'Ciudad Nezahualcóyotl', 'Estado de México', NULL, 1, '2025-11-21 07:41:28'),
(2, 'CLI002', 'Carlos', 'López', '', 'carlos.lopez@email.com', '5523456789', '', '', 'Ciudad Nezahualcóyotl', 'Estado de México', '', 1, '2025-11-21 07:41:28'),
(3, 'CLI003', 'María', 'Rodríguez', NULL, 'maria.rodriguez@email.com', '5534567890', NULL, NULL, 'Ciudad Nezahualcóyotl', 'Estado de México', NULL, 1, '2025-11-21 07:41:28'),
(4, 'CLI004', 'PRUEBA_MANUAL', 'lopez', 'obrador', '', '444553212', '', '', 'Ciudad Nezahualcóyotl', 'Estado de México', '', 0, '2025-11-21 09:38:22'),
(7, 'CLI008', 'Andres Manuel', 'lopez', 'obrador', '', '3344223355', 'dsad', '', 'Ciudad Nezahualcóyotl', 'Estado de México', '', 0, '2025-11-21 10:50:40'),
(9, 'CLI009', 'amellali', 'barrera', 'cruz', 'hayita@gmail.com', '5577889956', 'poniente 21', '', 'Ciudad Nezahualcóyotl', 'Estado de México', '56340', 0, '2025-11-21 12:07:48'),
(10, 'CLI010', 'amellali', 'barrera', 'cruz', 'hayita@gmail.com', '5577889956', '', '', 'Ciudad Nezahualcóyotl', 'Estado de México', '56340', 1, '2025-11-21 12:07:59'),
(11, 'CLI011', 'Regina', 'Meza', 'Guido', 'regis1010@gmail.com', '5539394646', '', '', 'Ciudad Nezahualcóyotl', 'Estado de México', '56567', 1, '2025-11-23 04:09:26'),
(12, 'CLI012', 'Pedro', 'Gomez', 'Gomez', 'pedoggg56@gmail.com', '5546897210', '', '', 'Ciudad Nezahualcóyotl', 'Estado de México', '', 1, '2025-11-23 04:51:43'),
(13, 'CLI013', 'Tatiana', 'Hernandez', '', 'tatihernandez@gmail.com', '5548976230', '', '', 'Ciudad Nezahualcóyotl', 'Estado de México', '', 1, '2025-11-23 04:52:33');

-- --------------------------------------------------------

--
-- Table structure for table `detalle_pagos`
--

CREATE TABLE `detalle_pagos` (
  `id_detalle` int(11) NOT NULL,
  `id_pago` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detalle_pagos`
--

INSERT INTO `detalle_pagos` (`id_detalle`, `id_pago`, `id_producto`, `cantidad`, `precio_unitario`, `subtotal`, `fecha_creacion`) VALUES
(1, 1, 6, 1, 45.00, 45.00, '2025-11-21 13:21:21'),
(2, 1, 18, 1, 22.00, 22.00, '2025-11-21 13:21:21'),
(3, 1, 10, 1, 45.00, 45.00, '2025-11-21 13:21:21'),
(4, 1, 16, 1, 32.00, 32.00, '2025-11-21 13:21:21'),
(5, 1, 15, 1, 10.00, 10.00, '2025-11-21 13:21:21'),
(6, 1, 19, 1, 28.00, 28.00, '2025-11-21 13:21:21'),
(7, 1, 17, 1, 40.00, 40.00, '2025-11-21 13:21:21'),
(8, 1, 7, 1, 220.00, 220.00, '2025-11-21 13:21:21'),
(9, 1, 8, 1, 200.00, 200.00, '2025-11-21 13:21:21'),
(10, 1, 12, 1, 25.00, 25.00, '2025-11-21 13:21:21'),
(11, 1, 14, 1, 12.00, 12.00, '2025-11-21 13:21:21'),
(12, 1, 11, 1, 15.00, 15.00, '2025-11-21 13:21:21'),
(13, 1, 13, 1, 65.00, 65.00, '2025-11-21 13:21:21'),
(14, 1, 2, 1, 15.00, 15.00, '2025-11-21 13:21:21'),
(15, 1, 3, 1, 22.00, 22.00, '2025-11-21 13:21:21'),
(16, 1, 4, 1, 28.00, 28.00, '2025-11-21 13:21:21'),
(17, 1, 5, 1, 35.00, 35.00, '2025-11-21 13:21:21'),
(18, 2, 9, 1, 28.00, 28.00, '2025-11-21 14:42:19'),
(19, 3, 3, 1, 22.00, 22.00, '2025-11-23 06:23:49'),
(20, 3, 5, 1, 35.00, 35.00, '2025-11-23 06:23:49'),
(21, 3, 12, 1, 25.00, 25.00, '2025-11-23 06:23:49'),
(25, 5, 4, 1, 28.00, 28.00, '2025-11-23 16:05:36'),
(26, 5, 13, 1, 65.00, 65.00, '2025-11-23 16:05:36'),
(27, 6, 3, 1, 22.00, 22.00, '2025-11-23 16:35:52'),
(28, 6, 2, 1, 15.00, 15.00, '2025-11-23 16:35:52'),
(29, 6, 8, 1, 200.00, 200.00, '2025-11-23 16:35:52');

-- --------------------------------------------------------

--
-- Table structure for table `detalle_servicios_adicionales`
--

CREATE TABLE `detalle_servicios_adicionales` (
  `id_detalle_servicio` int(11) NOT NULL,
  `id_pago` int(11) NOT NULL,
  `id_servicio` int(11) NOT NULL,
  `nombre_servicio` varchar(255) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detalle_servicios_adicionales`
--

INSERT INTO `detalle_servicios_adicionales` (`id_detalle_servicio`, `id_pago`, `id_servicio`, `nombre_servicio`, `monto`, `descripcion`, `fecha_creacion`) VALUES
(1, 3, 11, 'chequeo de rutina', 200.00, 'shs', '2025-11-23 06:23:49'),
(2, 3, 10, 'Corte de uñas', 100.00, 'corte de uñas', '2025-11-23 06:23:49'),
(3, 3, 8, 'Urgencia', 500.00, 'Atención de emergencia las 24 horas', '2025-11-23 06:23:49'),
(7, 5, 7, 'Cirugía Mayor', 1500.00, 'Procedimiento quirúrgico complejo', '2025-11-23 16:05:36'),
(8, 5, 11, 'chequeo de rutina', 200.00, 'shs', '2025-11-23 16:05:36'),
(9, 6, 6, 'Limpieza Dental', 400.00, 'Limpieza profunda de dientes y encías', '2025-11-23 16:35:52'),
(10, 6, 2, 'Vacunación', 150.00, 'Aplicación de vacunas según esquema', '2025-11-23 16:35:52');

-- --------------------------------------------------------

--
-- Table structure for table `empleados`
--

CREATE TABLE `empleados` (
  `id_empleado` int(11) NOT NULL,
  `id_usuario` varchar(20) NOT NULL,
  `id_cargo` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido_paterno` varchar(100) NOT NULL,
  `apellido_materno` varchar(100) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `fecha_contratacion` date DEFAULT NULL,
  `salario` decimal(10,2) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `empleados`
--

INSERT INTO `empleados` (`id_empleado`, `id_usuario`, `id_cargo`, `nombre`, `apellido_paterno`, `apellido_materno`, `email`, `telefono`, `password_hash`, `fecha_contratacion`, `salario`, `activo`, `fecha_creacion`) VALUES
(1, 'ADM001', 1, 'Admin', 'Principal', NULL, 'admin@maskotitavet.com', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2025-11-20', NULL, 0, '2025-11-21 07:41:28'),
(2, 'VET001', 2, 'Juan', 'Veterinario', NULL, 'vet@maskotitavet.com', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2025-11-20', NULL, 0, '2025-11-21 07:41:28'),
(3, 'REC001', 3, 'Maria', 'Recepcion', NULL, 'recepcion@maskotitavet.com', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2025-11-20', NULL, 0, '2025-11-21 07:41:28'),
(4, 'EST001', 4, 'Laura', 'Estetica', NULL, 'estetica@maskotitavet.com', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2025-11-20', NULL, 0, '2025-11-21 07:41:28'),
(7, 'Menz', 1, 'Jose', 'Mendez', 'Marquez', 'mendez@maskotitavet.com', '5525354548', '$2y$10$yprHnJQH6RzrqM1DDvxkqewmiVrE2O3.xxLLEt9F3o9W3VpGQIZTa', '2025-11-21', 0.01, 1, '2025-11-21 08:40:40'),
(8, 'MEZ123', 1, 'Andrea', 'Meza', 'Guido', 'meza@maskotitavet.com', '1234567891', '$2y$10$I8bV1p58RgRebgLDwEsqN.P2N/j3aZKILDBB8LMpWmFrsuRa5Aje2', '2025-11-21', 3000.00, 1, '2025-11-21 09:17:20'),
(9, 'JBL123', 2, 'Juan', 'lopez', 'Doriga', 'lopez@gmail.com', '1234567898', '$2y$10$YKxxgOcyk67BuZGFTafXQe2lJemmjz/3ZGwrjYsNXUylRwlkhLyCm', '2025-11-21', 100.00, 0, '2025-11-21 21:23:37'),
(10, 'REC002', 3, 'Laura', 'perez', 'hernandez1', 'laura2@gmail.com', '1215485445', '$2y$10$sGs7Kdqi7Zf/ao.yynd4.eHQ1RggjIEpXCUT.h71pFgH1xgJQ23EC', '2025-11-21', 51454.00, 0, '2025-11-21 21:30:39'),
(12, 'REC003', 3, 'erik gregorio', 'alonso', 'Rodriguez', 'misita@gmail.com', '1234567898', '$2y$10$ggaXVXvm.Is7JtGM76qQ0edE3YE/BS1frb00H78EXb4UvuvdeAzS.', '2025-11-21', 454.00, 1, '2025-11-21 21:34:13'),
(13, 'REC006', 3, 'Maria', 'Flores', 'Hernandez', 'mary100@gmail.com', '5548942364', '$2y$10$pSIvpcwtRS4B00c1qX60ruvqpj1CrAsxiy6eN1fhuqz3mvhShN9fS', '2025-11-20', 8000.00, 1, '2025-11-23 04:29:56'),
(14, 'EST000', 4, 'Gabriela', 'Vazquez', 'Dominguez', 'vazquezdom45@gmail.com', '5548791320', '$2y$10$V2cqxxdRAB/6YBopKgH2y.nDp6hEYnenHOIiz1n8rzOHqG4rOXp6a', '2025-11-13', 5000.00, 1, '2025-11-23 04:34:52'),
(15, 'VET000', 2, 'Karen', 'Diaz', '', 'karendiaz125@gmail.com', '5546927836', '$2y$10$.CJ974KSuaJS2d2oFjvmAuLwBTVnMyc9KZPXXWjd0YM3zQZtdrbWG', '2025-11-23', 9000.00, 1, '2025-11-23 04:38:53'),
(16, 'EST003', 4, 'Diana', 'Fernandez', '', 'dianafer12@gmail.com', '5548697213', '$2y$10$XpjT9hb5VnxmfHIlIY0h/OAxw8Ty1YEnueXT3vP3O8uVHRZExgEyy', '2025-11-17', 8000.00, 1, '2025-11-23 04:43:42');

-- --------------------------------------------------------

--
-- Table structure for table `especies`
--

CREATE TABLE `especies` (
  `id_especie` int(11) NOT NULL,
  `nombre_especie` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `especies`
--

INSERT INTO `especies` (`id_especie`, `nombre_especie`, `descripcion`) VALUES
(1, 'Perro', NULL),
(2, 'Gato', NULL),
(3, 'Ave', NULL),
(4, 'Roedor', NULL),
(5, 'Reptil', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `historial_medico`
--

CREATE TABLE `historial_medico` (
  `id_historial` int(11) NOT NULL,
  `id_mascota` int(11) NOT NULL,
  `id_veterinario` int(11) NOT NULL,
  `peso_actual` decimal(5,2) DEFAULT NULL,
  `temperatura` decimal(4,2) DEFAULT NULL,
  `sintomas` text DEFAULT NULL,
  `diagnostico` text DEFAULT NULL,
  `tratamiento` text DEFAULT NULL,
  `medicamentos_recetados` text DEFAULT NULL,
  `proxima_cita` date DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `fecha_consulta` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `historial_medico`
--

INSERT INTO `historial_medico` (`id_historial`, `id_mascota`, `id_veterinario`, `peso_actual`, `temperatura`, `sintomas`, `diagnostico`, `tratamiento`, `medicamentos_recetados`, `proxima_cita`, `observaciones`, `fecha_consulta`) VALUES
(1, 1, 8, 8.00, 30.00, 'vomito', 'desparasitación', 'vacuna', 'ibuprofeno', '2025-11-26', 'N/A', '2025-11-21 12:34:38'),
(3, 3, 8, 3.00, 36.00, 'xfgvhjk', 'fghjk', 'rdtfgyuhj', 'tfyuhijo', '2026-02-05', 'tyguhijo', '2025-11-23 06:48:57'),
(4, 4, 15, 6.00, 37.00, 'tfghjkml', 'fcgvhbjnk', 'tfyguhi', 'tfyguhijokp', NULL, 'ghjiok', '2025-11-23 06:52:40'),
(5, 5, 15, 6.00, 36.00, 'ghjk', 'gghuji', 'fyghjk', 'tfyguhij', NULL, '', '2025-11-23 07:01:46');

-- --------------------------------------------------------

--
-- Table structure for table `inventario`
--

CREATE TABLE `inventario` (
  `id_producto` int(11) NOT NULL,
  `nombre_producto` varchar(100) NOT NULL,
  `categoria` enum('Medicamento','Alimento','Accesorio','Limpieza') NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio_compra` decimal(10,2) DEFAULT NULL,
  `precio_venta` decimal(10,2) DEFAULT NULL,
  `stock_actual` int(11) DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 5,
  `proveedor` varchar(100) DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventario`
--

INSERT INTO `inventario` (`id_producto`, `nombre_producto`, `categoria`, `descripcion`, `precio_compra`, `precio_venta`, `stock_actual`, `stock_minimo`, `proveedor`, `fecha_vencimiento`, `activo`, `fecha_creacion`) VALUES
(1, 'lalalla', 'Alimento', 'coca', 30.00, 100.00, 22, 5, 'lala', '2025-11-05', 0, '2025-11-21 12:21:55'),
(2, 'Antiparasitario Interno', 'Medicamento', 'Tabletas para desparasitación interna en perros y gatos', 8.50, 15.00, 23, 10, 'VetSupply', '2025-12-31', 1, '2025-11-21 12:30:56'),
(3, 'Antiparasitario Externo', 'Medicamento', 'Pipetas para control de pulgas y garrapatas', 12.00, 22.00, 26, 15, 'PetCare', '2025-10-15', 1, '2025-11-21 12:30:56'),
(4, 'Antiinflamatorio', 'Medicamento', 'Tabletas antiinflamatorias para perros', 15.00, 28.00, 18, 8, 'VetPharma', '2026-08-20', 1, '2025-11-21 12:30:56'),
(5, 'Antibiótico', 'Medicamento', 'Antibiótico de amplio espectro para mascotas', 18.50, 35.00, 12, 5, 'AnimalHealth', '2028-09-20', 1, '2025-11-21 12:30:56'),
(6, 'Vacuna Triple Felina', 'Medicamento', 'Vacuna para gatos contra rinotraqueitis, calicivirus y panleucopenia', 25.00, 45.00, 11, 6, 'BioVet', '2025-07-15', 1, '2025-11-21 12:30:56'),
(7, 'Croquetas Premium Perro Adulto', 'Alimento', 'Alimento balanceado para perros adultos raza pequeña', 120.00, 220.00, 39, 20, 'Royal Canin', '2025-11-30', 1, '2025-11-21 12:30:56'),
(8, 'Croquetas Premium Gato Adulto', 'Alimento', 'Alimento para gatos adultos esterilizados', 110.00, 200.00, 33, 15, 'Purina Pro Plan', '2028-06-20', 1, '2025-11-21 12:30:56'),
(9, 'Alimento Húmedo Puppy', 'Alimento', 'Alimento húmedo para cachorros', 15.00, 28.00, 49, 25, 'Hill\'s Science Diet', '2025-09-20', 1, '2025-11-21 12:30:56'),
(10, 'Snacks Dentales', 'Alimento', 'Premios para limpieza dental de perros', 25.00, 45.00, 59, 30, 'Pedigree', '2025-12-15', 1, '2025-11-21 12:30:56'),
(11, 'Collar Ajustable', 'Accesorio', 'Collar de nylon ajustable para perros', 8.00, 15.00, 44, 20, 'PetStyle', NULL, 1, '2025-11-21 12:30:56'),
(12, 'Correa Retráctil', 'Accesorio', 'Correa retráctil 5 metros', 12.00, 25.00, 27, 15, 'Flexi', NULL, 1, '2025-11-21 12:30:56'),
(13, 'Cama Ovalada', 'Accesorio', 'Cama suave ovalada para mascotas', 35.00, 65.00, 13, 8, 'FurryHome', NULL, 1, '2025-11-21 12:30:56'),
(14, 'Comedero Acero', 'Accesorio', 'Comedero de acero inoxidable', 6.00, 12.00, 39, 20, 'PetFeeder', NULL, 1, '2025-11-21 12:30:56'),
(15, 'Juguete de Goma', 'Accesorio', 'Juguete de goma resistente para perros', 5.00, 10.00, 54, 25, 'Kong', NULL, 1, '2025-11-21 12:30:56'),
(16, 'Shampoo Antipulgas', 'Limpieza', 'Shampoo para control de pulgas y garrapatas', 18.00, 32.00, 24, 12, 'PetClean', '2026-01-31', 1, '2025-11-21 12:30:56'),
(17, 'Desinfectante Ambiental', 'Limpieza', 'Desinfectante para áreas de mascotas', 22.00, 40.00, 19, 10, 'CleanPet', '2025-12-20', 1, '2025-11-21 12:30:56'),
(18, 'Toallas Húmedas', 'Limpieza', 'Toallas húmedas para limpieza rápida', 12.00, 22.00, 79, 40, 'FreshPaws', '2026-03-15', 1, '2025-11-21 12:30:56'),
(19, 'Eliminador de Olores', 'Limpieza', 'Eliminador de olores para alfombras', 15.00, 28.00, 29, 15, 'OdorGone', '2025-11-30', 1, '2025-11-21 12:30:56'),
(20, 'Carnaza', 'Alimento', 'carnaza limpiadora de dientes para perros', 50.00, 55.00, 100, 20, 'pedigree', '2026-01-12', 1, '2025-11-23 04:57:03'),
(21, 'lata de comida', 'Alimento', '', 80.00, 95.00, 10, 5, 'alimentos espe', '2028-01-05', 1, '2025-11-23 05:08:50');

-- --------------------------------------------------------

--
-- Table structure for table `mascotas`
--

CREATE TABLE `mascotas` (
  `id_mascota` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_especie` int(11) NOT NULL,
  `id_raza` int(11) DEFAULT NULL,
  `nombre_mascota` varchar(100) NOT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `sexo` enum('Macho','Hembra') NOT NULL,
  `color` varchar(50) DEFAULT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `alergias` text DEFAULT NULL,
  `condiciones_medicas` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mascotas`
--

INSERT INTO `mascotas` (`id_mascota`, `id_cliente`, `id_especie`, `id_raza`, `nombre_mascota`, `fecha_nacimiento`, `sexo`, `color`, `peso`, `alergias`, `condiciones_medicas`, `activo`, `fecha_registro`) VALUES
(1, 2, 1, 7, 'pinky', '2025-11-19', 'Macho', 'Blanco', 32.00, '', '', 1, '2025-11-21 10:55:39'),
(2, 1, 3, 77, 'julia', '2025-10-29', 'Macho', 'Otro', 2.00, 'N/A', 'N/A', 0, '2025-11-21 11:29:55'),
(3, 10, 4, 86, 'bonnie', '2024-02-20', 'Hembra', 'Negro', 6.00, 'N/A', 'N/A', 1, '2025-11-21 12:10:03'),
(4, 12, 1, 26, 'Capi', '2023-10-11', 'Macho', 'Blanco', 35.00, 'N/A', 'N/A', 1, '2025-11-23 04:54:08'),
(5, 11, 2, 66, 'bombon', '2020-09-04', 'Macho', 'Marrón', 6.00, '', '', 1, '2025-11-23 05:06:00'),
(6, 11, 2, 66, 'bombon', '2020-09-04', 'Macho', 'Marrón', 6.00, '', '', 0, '2025-11-23 05:06:26');

-- --------------------------------------------------------

--
-- Table structure for table `pagos`
--

CREATE TABLE `pagos` (
  `id_pago` int(11) NOT NULL,
  `id_cita` int(11) DEFAULT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_empleado` int(11) DEFAULT NULL,
  `monto_total` decimal(10,2) NOT NULL,
  `metodo_pago` enum('Efectivo','Tarjeta Débito','Tarjeta Crédito','Transferencia') NOT NULL,
  `estado_pago` enum('Pagado','Pendiente','Reembolsado') DEFAULT 'Pagado',
  `folio_pago` varchar(50) NOT NULL,
  `fecha_pago` datetime DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pagos`
--

INSERT INTO `pagos` (`id_pago`, `id_cita`, `id_cliente`, `id_empleado`, `monto_total`, `metodo_pago`, `estado_pago`, `folio_pago`, `fecha_pago`, `fecha_creacion`) VALUES
(1, 2, 2, 8, 2359.00, 'Efectivo', 'Pagado', 'PAG20251121082121353', '2025-11-21 01:21:21', '2025-11-21 13:21:21'),
(2, NULL, 2, 7, 28.00, 'Efectivo', 'Pagado', 'PAG20251121094219919', '2025-11-21 02:42:19', '2025-11-21 14:42:19'),
(3, NULL, 10, 8, 882.00, 'Transferencia', 'Pagado', 'PAG20251123072349720', '2025-11-23 00:23:49', '2025-11-23 06:23:49'),
(5, NULL, 3, 13, 1793.00, 'Tarjeta Crédito', 'Pendiente', 'PAG20251123170536642', '2025-11-23 10:05:36', '2025-11-23 16:05:36'),
(6, NULL, 1, 13, 787.00, 'Tarjeta Crédito', 'Pagado', 'PAG20251123173552965', '2025-11-23 10:35:52', '2025-11-23 16:35:52');

-- --------------------------------------------------------

--
-- Table structure for table `razas`
--

CREATE TABLE `razas` (
  `id_raza` int(11) NOT NULL,
  `id_especie` int(11) NOT NULL,
  `nombre_raza` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `razas`
--

INSERT INTO `razas` (`id_raza`, `id_especie`, `nombre_raza`, `descripcion`) VALUES
(1, 1, 'Labrador Retriever', NULL),
(2, 1, 'Pastor Alemán', NULL),
(3, 1, 'Bulldog Francés', NULL),
(4, 1, 'Chihuahua', NULL),
(5, 1, 'Poodle', NULL),
(6, 2, 'Siamés', NULL),
(7, 2, 'Persa', NULL),
(8, 2, 'Maine Coon', NULL),
(9, 2, 'Bengalí', NULL),
(24, 1, 'Golden Retriever', NULL),
(25, 1, 'Bulldog Inglés', NULL),
(26, 1, 'Boxer', NULL),
(27, 1, 'Beagle', NULL),
(28, 1, 'Dálmata', NULL),
(29, 1, 'Rottweiler', NULL),
(30, 1, 'Yorkshire Terrier', NULL),
(31, 1, 'Shih Tzu', NULL),
(32, 1, 'Husky Siberiano', NULL),
(33, 1, 'Pug', NULL),
(34, 1, 'Doberman', NULL),
(35, 1, 'Gran Danés', NULL),
(36, 1, 'Border Collie', NULL),
(37, 1, 'Cocker Spaniel', NULL),
(38, 1, 'Pitbull', NULL),
(39, 1, 'Schnauzer', NULL),
(40, 1, 'Dachshund', NULL),
(41, 1, 'Basset Hound', NULL),
(42, 1, 'Maltés', NULL),
(43, 1, 'Pomerania', NULL),
(44, 1, 'San Bernardo', NULL),
(45, 1, 'Bull Terrier', NULL),
(46, 1, 'Akita', NULL),
(47, 1, 'Shar Pei', NULL),
(48, 1, 'Mestizo', NULL),
(49, 1, 'Otro', NULL),
(50, 2, 'Esfinge', NULL),
(51, 2, 'Angora Turco', NULL),
(52, 2, 'British Shorthair', NULL),
(53, 2, 'Ragdoll', NULL),
(54, 2, 'Scottish Fold', NULL),
(55, 2, 'Siberiano', NULL),
(56, 2, 'Birmano', NULL),
(57, 2, 'Abisinio', NULL),
(58, 2, 'Bombay', NULL),
(59, 2, 'Burmés', NULL),
(60, 2, 'Cornish Rex', NULL),
(61, 2, 'Devon Rex', NULL),
(62, 2, 'Himalayo', NULL),
(63, 2, 'Manx', NULL),
(64, 2, 'Oriental', NULL),
(65, 2, 'Mestizo', NULL),
(66, 2, 'Otro', NULL),
(67, 3, 'Perico', NULL),
(68, 3, 'Loro', NULL),
(69, 3, 'Canario', NULL),
(70, 3, 'Cacatúa', NULL),
(71, 3, 'Guacamaya', NULL),
(72, 3, 'Agapornis', NULL),
(73, 3, 'Periquito Australiano', NULL),
(74, 3, 'Ninfa', NULL),
(75, 3, 'Diamante Mandarín', NULL),
(76, 3, 'Jilguero', NULL),
(77, 3, 'Cotorra', NULL),
(78, 3, 'Papagayo', NULL),
(79, 3, 'Tucán', NULL),
(80, 3, 'Mestizo', NULL),
(81, 3, 'Otro', NULL),
(82, 4, 'Hámster', NULL),
(83, 4, 'Cobaya', NULL),
(84, 4, 'Ratón', NULL),
(85, 4, 'Rata', NULL),
(86, 4, 'Conejo', NULL),
(87, 4, 'Chinchilla', NULL),
(88, 4, 'Gerbo', NULL),
(89, 4, 'Hámster Sirio', NULL),
(90, 4, 'Hámster Enano', NULL),
(91, 4, 'Cobaya Americana', NULL),
(92, 4, 'Cobaya Abisinia', NULL),
(93, 4, 'Conejo Enano', NULL),
(94, 4, 'Mestizo', NULL),
(95, 4, 'Otro', NULL),
(96, 5, 'Tortuga', NULL),
(97, 5, 'Iguana', NULL),
(98, 5, 'Gecko', NULL),
(99, 5, 'Serpiente', NULL),
(100, 5, 'Camaleón', NULL),
(101, 5, 'Dragón Barbudo', NULL),
(102, 5, 'Tortuga de Agua', NULL),
(103, 5, 'Tortuga de Tierra', NULL),
(104, 5, 'Pitón', NULL),
(105, 5, 'Boa', NULL),
(106, 5, 'Anolis', NULL),
(107, 5, 'Mestizo', NULL),
(108, 5, 'Otro', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `servicios`
--

CREATE TABLE `servicios` (
  `id_servicio` int(11) NOT NULL,
  `nombre_servicio` varchar(100) NOT NULL,
  `tipo_servicio` enum('Médico','Estético','Consulta','Urgencia') NOT NULL,
  `descripcion` text DEFAULT NULL,
  `duracion_estimada` int(11) DEFAULT NULL,
  `costo` decimal(10,2) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `precio_variable` tinyint(1) DEFAULT 0,
  `id_empleado_responsable` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `servicios`
--

INSERT INTO `servicios` (`id_servicio`, `nombre_servicio`, `tipo_servicio`, `descripcion`, `duracion_estimada`, `costo`, `activo`, `fecha_creacion`, `precio_variable`, `id_empleado_responsable`) VALUES
(1, 'Consulta General', 'Consulta', 'Revisión médica general de la mascota', 30, 250.00, 1, '2025-11-21 07:41:28', 0, NULL),
(2, 'Vacunación', 'Médico', 'Aplicación de vacunas según esquema', 20, 0.00, 1, '2025-11-21 07:41:28', 1, 15),
(3, 'Desparasitación', 'Médico', 'Tratamiento antiparasitario interno y externo', 15, 100.00, 1, '2025-11-21 07:41:28', 0, 15),
(4, 'Baño y Secado', 'Estético', 'Baño completo con shampoo especializado y secado', 60, 120.00, 1, '2025-11-21 07:41:28', 0, 16),
(5, 'Corte de Pelo', 'Estético', 'Corte de pelo según raza o preferencia del cliente', 90, 180.00, 1, '2025-11-21 07:41:28', 0, 16),
(6, 'Limpieza Dental', 'Médico', 'Limpieza profunda de dientes y encías', 45, 400.00, 1, '2025-11-21 07:41:28', 0, 14),
(7, 'Cirugía Mayor', 'Médico', 'Procedimiento quirúrgico complejo', 130, 0.00, 1, '2025-11-21 07:41:28', 1, 15),
(8, 'Urgencia', 'Urgencia', 'Atención de emergencia las 24 horas', 60, 500.00, 1, '2025-11-21 07:41:28', 0, NULL),
(9, 'la eutanasia', 'Médico', 'la muerte asistida de la mascota', 80, 100000.00, 0, '2025-11-21 12:20:57', 0, NULL),
(10, 'Corte de uñas', 'Estético', 'corte de uñas', 30, 100.00, 1, '2025-11-23 04:55:35', 0, 14),
(11, 'chequeo de rutina', 'Médico', 'shs', 60, 0.00, 0, '2025-11-23 05:52:00', 1, 15);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cargos`
--
ALTER TABLE `cargos`
  ADD PRIMARY KEY (`id_cargo`);

--
-- Indexes for table `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id_cita`),
  ADD KEY `id_mascota` (`id_mascota`),
  ADD KEY `id_servicio` (`id_servicio`),
  ADD KEY `id_veterinario` (`id_veterinario`);

--
-- Indexes for table `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `codigo_cliente` (`codigo_cliente`);

--
-- Indexes for table `detalle_pagos`
--
ALTER TABLE `detalle_pagos`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_pago` (`id_pago`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indexes for table `detalle_servicios_adicionales`
--
ALTER TABLE `detalle_servicios_adicionales`
  ADD PRIMARY KEY (`id_detalle_servicio`),
  ADD KEY `id_pago` (`id_pago`),
  ADD KEY `id_servicio` (`id_servicio`);

--
-- Indexes for table `empleados`
--
ALTER TABLE `empleados`
  ADD PRIMARY KEY (`id_empleado`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `id_cargo` (`id_cargo`);

--
-- Indexes for table `especies`
--
ALTER TABLE `especies`
  ADD PRIMARY KEY (`id_especie`);

--
-- Indexes for table `historial_medico`
--
ALTER TABLE `historial_medico`
  ADD PRIMARY KEY (`id_historial`),
  ADD KEY `id_mascota` (`id_mascota`),
  ADD KEY `id_veterinario` (`id_veterinario`);

--
-- Indexes for table `inventario`
--
ALTER TABLE `inventario`
  ADD PRIMARY KEY (`id_producto`);

--
-- Indexes for table `mascotas`
--
ALTER TABLE `mascotas`
  ADD PRIMARY KEY (`id_mascota`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_especie` (`id_especie`),
  ADD KEY `id_raza` (`id_raza`);

--
-- Indexes for table `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id_pago`),
  ADD UNIQUE KEY `folio_pago` (`folio_pago`),
  ADD KEY `id_cita` (`id_cita`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_empleado` (`id_empleado`);

--
-- Indexes for table `razas`
--
ALTER TABLE `razas`
  ADD PRIMARY KEY (`id_raza`),
  ADD KEY `id_especie` (`id_especie`);

--
-- Indexes for table `servicios`
--
ALTER TABLE `servicios`
  ADD PRIMARY KEY (`id_servicio`),
  ADD KEY `id_empleado_responsable` (`id_empleado_responsable`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cargos`
--
ALTER TABLE `cargos`
  MODIFY `id_cargo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `citas`
--
ALTER TABLE `citas`
  MODIFY `id_cita` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `detalle_pagos`
--
ALTER TABLE `detalle_pagos`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `detalle_servicios_adicionales`
--
ALTER TABLE `detalle_servicios_adicionales`
  MODIFY `id_detalle_servicio` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `empleados`
--
ALTER TABLE `empleados`
  MODIFY `id_empleado` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `especies`
--
ALTER TABLE `especies`
  MODIFY `id_especie` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `historial_medico`
--
ALTER TABLE `historial_medico`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `inventario`
--
ALTER TABLE `inventario`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `mascotas`
--
ALTER TABLE `mascotas`
  MODIFY `id_mascota` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id_pago` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `razas`
--
ALTER TABLE `razas`
  MODIFY `id_raza` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=109;

--
-- AUTO_INCREMENT for table `servicios`
--
ALTER TABLE `servicios`
  MODIFY `id_servicio` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`id_mascota`) REFERENCES `mascotas` (`id_mascota`),
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`id_servicio`),
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`id_veterinario`) REFERENCES `empleados` (`id_empleado`);

--
-- Constraints for table `detalle_pagos`
--
ALTER TABLE `detalle_pagos`
  ADD CONSTRAINT `detalle_pagos_ibfk_1` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_pagos_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `inventario` (`id_producto`);

--
-- Constraints for table `detalle_servicios_adicionales`
--
ALTER TABLE `detalle_servicios_adicionales`
  ADD CONSTRAINT `detalle_servicios_adicionales_ibfk_1` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_servicios_adicionales_ibfk_2` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`id_servicio`);

--
-- Constraints for table `empleados`
--
ALTER TABLE `empleados`
  ADD CONSTRAINT `empleados_ibfk_1` FOREIGN KEY (`id_cargo`) REFERENCES `cargos` (`id_cargo`);

--
-- Constraints for table `historial_medico`
--
ALTER TABLE `historial_medico`
  ADD CONSTRAINT `historial_medico_ibfk_1` FOREIGN KEY (`id_mascota`) REFERENCES `mascotas` (`id_mascota`),
  ADD CONSTRAINT `historial_medico_ibfk_2` FOREIGN KEY (`id_veterinario`) REFERENCES `empleados` (`id_empleado`);

--
-- Constraints for table `servicios`
--
ALTER TABLE `servicios`
  ADD CONSTRAINT `servicios_ibfk_1` FOREIGN KEY (`id_empleado_responsable`) REFERENCES `empleados` (`id_empleado`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

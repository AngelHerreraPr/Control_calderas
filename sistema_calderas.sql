-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Apr 20, 2026 at 04:47 PM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sistema_calderas`
--

-- --------------------------------------------------------

--
-- Table structure for table `ejecucion_mantenimiento`
--

DROP TABLE IF EXISTS `ejecucion_mantenimiento`;
CREATE TABLE IF NOT EXISTS `ejecucion_mantenimiento` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_tarea` int DEFAULT NULL,
  `caldera` varchar(100) DEFAULT NULL,
  `fecha_ejecucion` datetime DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `resultado` varchar(50) DEFAULT NULL,
  `responsable_nomina` varchar(50) DEFAULT NULL,
  `observaciones` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal`
--

DROP TABLE IF EXISTS `personal`;
CREATE TABLE IF NOT EXISTS `personal` (
  `nomina` varchar(50) NOT NULL,
  `nombre` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`nomina`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `personal`
--

INSERT INTO `personal` (`nomina`, `nombre`) VALUES
('3346', 'Juan Carlos Barron Ramirez'),
('3460', 'Eduardo Roberto Oropeza Juarez'),
('3609', 'Joel Luna Ruiz'),
('3732', 'Reyna Diana Carolina Aguilera Tafoya'),
('3767', 'Angel Axel Herrera Sanchez');

-- --------------------------------------------------------

--
-- Table structure for table `registros`
--

DROP TABLE IF EXISTS `registros`;
CREATE TABLE IF NOT EXISTS `registros` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nomina` varchar(50) DEFAULT NULL,
  `caldera` varchar(100) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `hora` time DEFAULT NULL,
  `presion` float DEFAULT NULL,
  `nivel_caldera` float DEFAULT NULL,
  `nivel_condensados` float DEFAULT NULL,
  `temp_agua` float DEFAULT NULL,
  `sdd` float DEFAULT NULL,
  `ph` float DEFAULT NULL,
  `dureza` float DEFAULT NULL,
  `conductividad` float DEFAULT NULL,
  `oxigeno` float DEFAULT NULL,
  `verif_flama` varchar(50) DEFAULT NULL,
  `verif_fugas` varchar(50) DEFAULT NULL,
  `verif_alarmas` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=83 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `registros`
--

INSERT INTO `registros` (`id`, `nomina`, `caldera`, `fecha`, `hora`, `presion`, `nivel_caldera`, `nivel_condensados`, `temp_agua`, `sdd`, `ph`, `dureza`, `conductividad`, `oxigeno`, `verif_flama`, `verif_fugas`, `verif_alarmas`) VALUES
(1, '3609', 'Caldera Cleaver Brooks', '2026-04-15', '14:26:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(2, '3609', 'Caldera Myrggo', '2026-04-15', '14:39:00', 3, 60, 100, 50, 2000, 11.19, 5, 2114, 0, 'OK', 'Con Fugas', 'Activas'),
(3, '3609', 'Caldera Myrggo', '2026-04-16', '11:32:00', 0, 0, 0, 0, 0, 0, 0, 0, 0, '', '', ''),
(4, '3609', 'Caldera Cleaver Brooks', '2026-04-16', '11:34:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(5, '3609', 'Caldera Cleaver Brooks', '2026-04-16', '13:45:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(6, '3609', 'Caldera Myrggo', '2026-04-16', '13:49:00', 6, 60, 100, 50, 127.2, 11.3, 5, 195.5, 0, 'OK', 'Sin Fugas', 'Ninguna'),
(7, '3609', 'Caldera Myrggo', '2026-04-16', '15:07:00', 6, 60, 100, 50, 198.9, 11.11, 0, 300.8, 0, 'OK', 'Sin Fugas', 'Ninguna'),
(8, '3609', 'Caldera Cleaver Brooks', '2026-04-16', '15:07:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(9, '3609', 'Caldera Myrggo', '2026-04-16', '18:01:00', 6, 60, 100, 55, 1669, 11.1, 0, 251.9, 0, 'OK', 'Sin Fugas', 'Ninguna'),
(10, '3609', 'Caldera Cleaver Brooks', '2026-04-16', '18:02:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(11, '3609', 'Caldera Myrggo', '2026-04-17', '08:10:00', 6, 60, 100, 58, 1549, 11.11, 0, 230.1, 0, '', '', ''),
(12, '3609', 'Caldera Cleaver Brooks', '2026-04-17', '08:10:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(13, '3609', 'Caldera Myrggo', '2026-04-17', '10:05:00', 6, 60, 100, 57, 1679, 11.18, 0, 250.9, 0, '', '', ''),
(14, '3609', 'Caldera Cleaver Brooks', '2026-04-17', '10:05:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(15, '3609', 'Caldera Myrggo', '2026-04-17', '12:01:00', 6, 60, 100, 60, 1876, 11.16, 0, 283.4, 0, '', '', ''),
(16, '3609', 'Caldera Cleaver Brooks', '2026-04-17', '12:01:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(17, '3609', 'Caldera Cleaver Brooks', '2026-04-17', '14:05:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(18, '3609', 'Caldera Myrggo', '2026-04-17', '14:07:00', 6, 60, 100, 60, 1411, 11.11, 0, 193.4, 0, 'OK', 'Sin Fugas', 'Ninguna'),
(19, '3609', 'Caldera Myrggo', '2026-04-17', '16:03:00', 6, 60, 100, 60, 2499, 11.15, 0, 420.1, 0, '', '', ''),
(20, '3609', 'Caldera Cleaver Brooks', '2026-04-17', '16:03:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(21, '3346', 'Caldera Myrggo', '2026-04-17', '18:00:00', 6.1, 60, 60, 58, 2000, 11.2, 0, 1120, 0, '', '', ''),
(22, '3346', 'Caldera Cleaver Brooks', '2026-04-17', '18:01:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(23, '3346', 'Caldera Myrggo', '2026-04-17', '20:02:00', 6.1, 60, 90, 58, 1239, 7.63, 0, 1686, 0, '', '', ''),
(24, '3346', 'Caldera Cleaver Brooks', '2026-04-17', '20:02:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(25, '3346', 'Caldera Myrggo', '2026-04-17', '22:03:00', 6.1, 60, 95, 60, 1452, 11.22, 0, 1310, 0, '', '', ''),
(26, '3346', 'Caldera Cleaver Brooks', '2026-04-17', '22:03:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(27, '3346', 'Caldera Myrggo', '2026-04-18', '00:00:00', 6.1, 60, 95, 60, 1843, 11.13, 0, 1320, 0, '', '', ''),
(28, '3346', 'Caldera Cleaver Brooks', '2026-04-18', '00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(29, '3346', 'Caldera Myrggo', '2026-04-18', '02:03:00', 6.1, 60, 100, 60, 1430, 11.36, 0, 1346, 0, 'OK', 'Sin Fugas', 'Ninguna'),
(30, '3346', 'Caldera Cleaver Brooks', '2026-04-18', '02:03:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(31, '3346', 'Caldera Myrggo', '2026-04-18', '04:04:00', 6.1, 60, 95, 58, 2100, 11.06, 0, 1423, 0, '', '', ''),
(32, '3346', 'Caldera Cleaver Brooks', '2026-04-18', '04:04:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(33, '3346', 'Caldera Myrggo', '2026-04-18', '06:03:00', 6.1, 60, 95, 58, 1419, 11.56, 0, 1422, 0, '', '', ''),
(34, '3346', 'Caldera Cleaver Brooks', '2026-04-18', '06:03:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(35, '3609', 'Caldera Myrggo', '2026-04-18', '08:01:00', 6, 60, 100, 60, 335.1, 11.16, 0, 479.7, 0, '', '', ''),
(36, '3609', 'Caldera Cleaver Brooks', '2026-04-18', '08:01:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(37, '3609', 'Caldera Myrggo', '2026-04-18', '10:03:00', 6, 60, 100, 60, 1119, 11.17, 0, 169, 0, '', '', ''),
(38, '3609', 'Caldera Cleaver Brooks', '2026-04-18', '10:04:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(39, '3609', 'Caldera Cleaver Brooks', '2026-04-18', '12:02:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(40, '3609', 'Caldera Myrggo', '2026-04-18', '12:04:00', 6, 60, 100, 58, 1909, 11.21, 0, 286.3, 0, '', '', ''),
(41, '3609', 'Caldera Myrggo', '2026-04-18', '14:02:00', 6, 60, 100, 60, 1930, 11.13, 0, 287.5, 0, '', '', ''),
(42, '3609', 'Caldera Cleaver Brooks', '2026-04-18', '14:03:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(43, '3609', 'Caldera Myrggo', '2026-04-18', '16:01:00', 6, 60, 100, 60, 2090, 11.19, 0, 310.9, 0, 'OK', 'Sin Fugas', 'Ninguna'),
(44, '3609', 'Caldera Cleaver Brooks', '2026-04-18', '16:02:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(45, '3609', 'Caldera Myrggo', '2026-04-18', '18:01:00', 6, 60, 100, 60, 2339, 11.08, 0, 342.4, 0, '', '', ''),
(46, '3609', 'Caldera Cleaver Brooks', '2026-04-18', '18:01:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(47, '3460', 'Caldera Myrggo', '2026-04-18', '20:16:00', 7, 60, 100, 63, 442, 11, 0, 649, 0, '', '', ''),
(48, '3460', 'Caldera Cleaver Brooks', '2026-04-18', '20:16:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(49, '3460', 'Caldera Cleaver Brooks', '2026-04-18', '22:05:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(50, '3460', 'Caldera Myrggo', '2026-04-18', '22:07:00', 6, 60, 100, 62, 2000, 9, 0, 431.9, 0, '', '', ''),
(51, '3460', 'Caldera Myrggo', '2026-04-19', '00:08:00', 6, 60, 100, 59, 166.9, 6.89, 0, 548.8, 0, '', '', ''),
(52, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '00:08:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(53, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '02:02:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(54, '3460', 'Caldera Myrggo', '2026-04-19', '02:03:00', 6, 60, 100, 61, 163, 7.19, 0, 243, 0, '', '', ''),
(55, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '04:09:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(56, '3460', 'Caldera Myrggo', '2026-04-19', '04:10:00', 6, 60, 100, 61, 137, 6.96, 0, 204, 0, 'OK', '', 'Activas'),
(57, '3460', 'Caldera Myrggo', '2026-04-19', '08:05:00', 6, 60, 95, 58, 1760, 11.2, 0, 493, 0, '', '', ''),
(58, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '08:05:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(59, '3460', 'Caldera Myrggo', '2026-04-19', '10:07:00', 6, 60, 95, 60, 1530, 10.92, 0, 1230, 0, '', '', ''),
(60, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '10:07:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(61, '3460', 'Caldera Myrggo', '2026-04-19', '12:05:00', 6, 60, 95, 60, 1532, 11.3, 0, 1135, 0, '', '', ''),
(62, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '12:05:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(63, '3460', 'Caldera Myrggo', '2026-04-19', '14:10:00', 6, 60, 98, 60, 11623, 11.3, 0, 623, 0, '', '', ''),
(64, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '14:11:00', 0, 0, 0, 0, 0, 0, 0, 0, 0, '', '', ''),
(65, '3460', 'Caldera Myrggo', '2026-04-19', '16:05:00', 6, 60, 95, 55, 0, 10.6, 0, 632, 0, 'OK', 'Sin Fugas', 'Ninguna'),
(66, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '16:05:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(67, '3460', 'Caldera Myrggo', '2026-04-19', '18:10:00', 6, 60, 100, 58, 1420, 11.5, 0, 456, 0, '', '', ''),
(68, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '18:10:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(69, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '20:15:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(70, '3460', 'Caldera Myrggo', '2026-04-19', '20:17:00', 6, 60, 100, 55, 1676, 11.3, 0, 1000, 0, '', '', ''),
(71, '3460', 'Caldera Cleaver Brooks', '2026-04-19', '22:05:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(72, '3460', 'Caldera Myrggo', '2026-04-19', '22:07:00', 6, 60, 100, 59, 418, 11.15, 0, 682, 0, '', '', ''),
(73, '3460', 'Caldera Cleaver Brooks', '2026-04-20', '00:07:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(74, '3460', 'Caldera Myrggo', '2026-04-20', '00:08:00', 6, 60, 100, 62, 754.8, 11.37, 0, 635.3, 0, '', '', ''),
(75, '3460', 'Caldera Cleaver Brooks', '2026-04-20', '02:08:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(76, '3460', 'Caldera Myrggo', '2026-04-20', '02:09:00', 6, 60, 100, 63, 658.5, 11.8, 0, 840.3, 0, 'OK', '', 'Ninguna'),
(77, '3460', 'Caldera Myrggo', '2026-04-20', '05:12:00', 6, 60, 100, 59, 563.2, 11.87, 0, 643.8, 0, '', '', ''),
(78, '3460', 'Caldera Cleaver Brooks', '2026-04-20', '05:12:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(79, '3346', 'Caldera Myrggo', '2026-04-20', '08:02:00', 6, 60, 95, 58, 1230, 10.95, 0, 653, 0, '', '', ''),
(80, '3346', 'Caldera Cleaver Brooks', '2026-04-20', '08:02:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.'),
(81, '3346', 'Caldera Myrggo', '2026-04-20', '10:11:00', 6, 60, 100, 60, 1280, 11.3, 0, 1310, 0, '', '', ''),
(82, '3346', 'Caldera Cleaver Brooks', '2026-04-20', '10:11:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'F.O.', 'F.O.', 'F.O.');

-- --------------------------------------------------------

--
-- Table structure for table `tareas_catalogo`
--

DROP TABLE IF EXISTS `tareas_catalogo`;
CREATE TABLE IF NOT EXISTS `tareas_catalogo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `equipo` varchar(100) DEFAULT NULL,
  `actividad` varchar(255) DEFAULT NULL,
  `frecuencia_nombre` varchar(50) DEFAULT NULL,
  `dias_intervalo` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tareas_catalogo`
--

INSERT INTO `tareas_catalogo` (`id`, `equipo`, `actividad`, `frecuencia_nombre`, `dias_intervalo`) VALUES
(1, 'CALDERA MYRGGO', 'Limpieza ligera de quemador', 'Semanal', 7),
(2, 'CALDERA MYRGGO', 'Revisión de electrodos', 'Semanal', 7),
(3, 'CALDERA MYRGGO', 'Verificar válvulas de operación', 'Semanal', 7),
(4, 'CALDERA MYRGGO', 'Revisar bombas de alimentación', 'Semanal', 7),
(5, 'CALDERA MYRGGO', 'Verificar filtros de agua', 'Semanal', 7),
(6, 'CALDERA MYRGGO', 'Prueba de controles de nivel', 'Semanal', 7),
(7, 'CALDERA MYRGGO', 'Revisar suavizador / tratamiento de agua', 'Semanal', 7),
(8, 'CALDERA MYRGGO', 'Análisis de combustión (O2 / CO)', 'Mensual', 30),
(9, 'CALDERA MYRGGO', 'Calibración básica de sensores', 'Mensual', 30),
(10, 'CALDERA MYRGGO', 'Revisión de presostatos', 'Mensual', 30),
(11, 'CALDERA MYRGGO', 'Inspección de tuberías y fugas', 'Mensual', 30),
(12, 'CALDERA MYRGGO', 'Revisión de tablero eléctrico', 'Mensual', 30),
(13, 'CALDERA MYRGGO', 'Verificar desaireador', 'Mensual', 30),
(14, 'CALDERA MYRGGO', 'Validar dosificación química', 'Mensual', 30),
(15, 'CALDERA MYRGGO', 'Limpieza interna parcial', 'Trimestral', 90),
(16, 'CALDERA MYRGGO', 'Inspección de incrustaciones', 'Trimestral', 90),
(17, 'CALDERA MYRGGO', 'Verificación de aislamiento térmico', 'Trimestral', 90),
(18, 'CALDERA MYRGGO', 'Revisión de válvulas de seguridad', 'Trimestral', 90),
(19, 'CALDERA MYRGGO', 'Prueba funcional de paros y alarmas', 'Trimestral', 90),
(20, 'CALDERA MYRGGO', 'Revisión de tren de gas', 'Trimestral', 90),
(21, 'CALDERA MYRGGO', 'Prueba y calibración de válvulas de seguridad', 'Semestral', 180),
(22, 'CALDERA MYRGGO', 'Revisión completa de quemador', 'Semestral', 180),
(23, 'CALDERA MYRGGO', 'Inspección eléctrica profunda', 'Semestral', 180),
(24, 'CALDERA MYRGGO', 'Verificación de sistema de control', 'Semestral', 180),
(25, 'CALDERA MYRGGO', 'Revisión de detectores de gas', 'Semestral', 180),
(26, 'CALDERA MYRGGO', 'Inspección de bombas y sellos', 'Semestral', 180),
(27, 'CALDERA MYRGGO', 'Limpieza interna total', 'Anual', 365),
(28, 'CALDERA MYRGGO', 'Desincrustación química / mecánica', 'Anual', 365),
(29, 'CALDERA MYRGGO', 'Medición de espesores por ultrasonido', 'Anual', 365),
(30, 'CALDERA MYRGGO', 'Overhaul de quemador', 'Anual', 365),
(31, 'CALDERA MYRGGO', 'Inspección estructural completa', 'Anual', 365),
(32, 'CALDERA MYRGGO', 'Revisión mayor de tren de gas y accesorios', 'Anual', 365),
(33, 'CALDERA CLEAVER BROOKS', 'Limpieza ligera de quemador', 'Semanal', 7),
(34, 'CALDERA CLEAVER BROOKS', 'Revisión de electrodos', 'Semanal', 7),
(35, 'CALDERA CLEAVER BROOKS', 'Verificar válvulas de operación', 'Semanal', 7),
(36, 'CALDERA CLEAVER BROOKS', 'Revisar bombas de alimentación', 'Semanal', 7),
(37, 'CALDERA CLEAVER BROOKS', 'Verificar filtros de agua', 'Semanal', 7),
(38, 'CALDERA CLEAVER BROOKS', 'Prueba de controles de nivel', 'Semanal', 7),
(39, 'CALDERA CLEAVER BROOKS', 'Revisar suavizador / tratamiento de agua', 'Semanal', 7),
(40, 'CALDERA CLEAVER BROOKS', 'Análisis de combustión (O2 / CO)', 'Mensual', 30),
(41, 'CALDERA CLEAVER BROOKS', 'Calibración básica de sensores', 'Mensual', 30),
(42, 'CALDERA CLEAVER BROOKS', 'Revisión de presostatos', 'Mensual', 30),
(43, 'CALDERA CLEAVER BROOKS', 'Inspección de tuberías y fugas', 'Mensual', 30),
(44, 'CALDERA CLEAVER BROOKS', 'Revisión de tablero eléctrico', 'Mensual', 30),
(45, 'CALDERA CLEAVER BROOKS', 'Verificar desaireador', 'Mensual', 30),
(46, 'CALDERA CLEAVER BROOKS', 'Validar dosificación química', 'Mensual', 30),
(47, 'CALDERA CLEAVER BROOKS', 'Limpieza interna parcial', 'Trimestral', 90),
(48, 'CALDERA CLEAVER BROOKS', 'Inspección de incrustaciones', 'Trimestral', 90),
(49, 'CALDERA CLEAVER BROOKS', 'Verificación de aislamiento térmico', 'Trimestral', 90),
(50, 'CALDERA CLEAVER BROOKS', 'Revisión de válvulas de seguridad', 'Trimestral', 90),
(51, 'CALDERA CLEAVER BROOKS', 'Prueba funcional de paros y alarmas', 'Trimestral', 90),
(52, 'CALDERA CLEAVER BROOKS', 'Revisión de tren de gas', 'Trimestral', 90),
(53, 'CALDERA CLEAVER BROOKS', 'Prueba y calibración de válvulas de seguridad', 'Semestral', 180),
(54, 'CALDERA CLEAVER BROOKS', 'Revisión completa de quemador', 'Semestral', 180),
(55, 'CALDERA CLEAVER BROOKS', 'Inspección eléctrica profunda', 'Semestral', 180),
(56, 'CALDERA CLEAVER BROOKS', 'Verificación de sistema de control', 'Semestral', 180),
(57, 'CALDERA CLEAVER BROOKS', 'Revisión de detectores de gas', 'Semestral', 180),
(58, 'CALDERA CLEAVER BROOKS', 'Inspección de bombas y sellos', 'Semestral', 180),
(59, 'CALDERA CLEAVER BROOKS', 'Limpieza interna total', 'Anual', 365),
(60, 'CALDERA CLEAVER BROOKS', 'Desincrustación química / mecánica', 'Anual', 365),
(61, 'CALDERA CLEAVER BROOKS', 'Medición de espesores por ultrasonido', 'Anual', 365),
(62, 'CALDERA CLEAVER BROOKS', 'Overhaul de quemador', 'Anual', 365),
(63, 'CALDERA CLEAVER BROOKS', 'Inspección estructural completa', 'Anual', 365),
(64, 'CALDERA CLEAVER BROOKS', 'Revisión mayor de tren de gas y accesorios', 'Anual', 365);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

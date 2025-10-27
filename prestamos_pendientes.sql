-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 26-10-2025 a las 10:03:24
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `inemsport`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `prestamos_pendientes`
--

CREATE TABLE `prestamos_pendientes` (
  `prestamoID` int(6) UNSIGNED ZEROFILL NOT NULL,
  `usuarioID` int(6) NOT NULL,
  `fechaSolicitud` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `prestamos_pendientes`
--
ALTER TABLE `prestamos_pendientes`
  ADD PRIMARY KEY (`prestamoID`),
  ADD KEY `usuarioID` (`usuarioID`);

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `prestamos_pendientes`
--
ALTER TABLE `prestamos_pendientes`
  ADD CONSTRAINT `prestamos_pendientes_ibfk_1` FOREIGN KEY (`usuarioID`) REFERENCES `usuarios` (`ID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 26-10-2025 a las 10:03:40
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
-- Estructura de tabla para la tabla `prestamo_detalles`
--

CREATE TABLE `prestamo_detalles` (
  `detalleID` int(11) NOT NULL,
  `prestamoID` int(6) UNSIGNED ZEROFILL NOT NULL,
  `implementoID` int(4) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `tipoPrestamo` enum('pendiente','activo') NOT NULL DEFAULT 'activo',
  `prestamoRefID` int(6) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `prestamo_detalles`
--
ALTER TABLE `prestamo_detalles`
  ADD PRIMARY KEY (`detalleID`),
  ADD KEY `idx_prestamoRefID` (`prestamoRefID`),
  ADD KEY `implementoID` (`implementoID`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `prestamo_detalles`
--
ALTER TABLE `prestamo_detalles`
  MODIFY `detalleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `prestamo_detalles`
--
ALTER TABLE `prestamo_detalles`
  ADD CONSTRAINT `fk_implementoID` FOREIGN KEY (`implementoID`) REFERENCES `implementos` (`implementoID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

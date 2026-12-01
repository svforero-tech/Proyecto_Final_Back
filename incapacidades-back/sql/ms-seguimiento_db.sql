-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-12-2026 a las 01:21:18
-- Versión del servidor: 10.11.16-MariaDB
-- Versión de PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `ms-seguimiento_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `seguimientos`
--

CREATE TABLE `seguimientos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `incapacidad_id` bigint(20) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `comentario` text NOT NULL,
  `estado` enum('registrada','en_revision','aprobada','rechazada','finalizada') NOT NULL,
  `usuario_responsable` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `seguimientos`
--

INSERT INTO `seguimientos` (`id`, `incapacidad_id`, `fecha`, `comentario`, `estado`, `usuario_responsable`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-06-01', 'Incapacidad registrada correctamente', 'registrada', 'gestionhumana', '2026-11-19 23:21:04', '2026-11-19 23:21:04'),
(2, 1, '2026-06-02', 'Incapacidad aprobada por gestion humana', 'aprobada', 'admin', '2026-11-19 23:21:04', '2026-11-19 23:21:04'),
(3, 2, '2026-06-08', 'Pendiente validacion de soportes medicos', 'en_revision', 'gestionhumana', '2026-11-19 23:21:04', '2026-11-19 23:21:04');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `seguimientos`
--
ALTER TABLE `seguimientos`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `seguimientos`
--
ALTER TABLE `seguimientos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

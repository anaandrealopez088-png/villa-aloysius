-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 14-12-2026 a las 21:32:22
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
-- Base de datos: `villa_aloysius`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `administradores`
--

CREATE TABLE `administradores` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `idioma` varchar(10) DEFAULT 'es',
  `tema` varchar(20) DEFAULT 'pastel',
  `notificaciones_sonido` tinyint(1) DEFAULT 1,
  `password` varchar(255) NOT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `administradores`
--

INSERT INTO `administradores` (`id`, `nombre`, `correo`, `idioma`, `tema`, `notificaciones_sonido`, `password`, `creado_en`) VALUES
(6, 'Andrea', 'admin2@villaaloysius.com', 'es', 'pastel', 1, '$2y$10$TRSXb8wbZTI6vb0Z12j.Lu3O65l4mAidnmdlNsFZg.Jvh8m4/cKL2', '2026-10-15 15:20:50');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bitacora`
--

CREATE TABLE `bitacora` (
  `id` int(11) NOT NULL,
  `usuario_tipo` enum('admin','usuario') NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `tabla_afectada` varchar(50) DEFAULT NULL,
  `registro_id` int(11) DEFAULT NULL,
  `detalles` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cotizaciones`
--

CREATE TABLE `cotizaciones` (
  `id` int(11) NOT NULL,
  `grupo_id` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estado_pago` enum('pendiente','parcial','pagado','cancelado') DEFAULT 'pendiente',
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `espacios`
--

CREATE TABLE `espacios` (
  `id` int(11) NOT NULL,
  `tipo` enum('dormitorio','auditorio','capilla','cafeteria','comedor') NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text NOT NULL,
  `capacidad` int(11) NOT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `espacios`
--

INSERT INTO `espacios` (`id`, `tipo`, `nombre`, `descripcion`, `capacidad`, `imagen`, `activo`, `creado_en`) VALUES
(1, 'dormitorio', 'Dormitorio 1', 'Espacio cómodo para recibir visitantes de Villa Aloysius.', 1, 'dormitorio-1795711825.jpg', 1, '2026-10-05 20:33:31'),
(2, 'dormitorio', 'Dormitorio 2', 'Dormitorio destinado para grupos y estancias.', 3, 'dormitorio-1795712083.jpg', 1, '2026-10-05 20:33:31'),
(3, 'dormitorio', 'Dormitorio 3', 'Espacio amplio para grupos de visitantes.', 20, NULL, 1, '2026-10-05 20:33:31'),
(4, 'auditorio', 'Auditorio principal', 'Espacio para eventos, conferencias y reuniones grandes.', 150, 'auditorio-1795800565.jpg', 1, '2026-11-03 16:48:45'),
(5, 'capilla', 'Capilla', 'Espacio para ceremonias religiosas y celebraciones.', 80, 'capilla-1796072437.jpg', 1, '2026-11-03 16:48:45'),
(6, 'cafeteria', 'Cafetería', 'Espacio para servicio de café, snacks y bebidas.', 15, 'cafeteria-1795711868.jpg', 1, '2026-11-03 16:48:45'),
(7, 'comedor', 'Comedor', 'Espacio para comidas de grupos y eventos.', 100, 'comedor-1795711887.jpg', 1, '2026-11-03 16:48:45');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `grupos_reservacion`
--

CREATE TABLE `grupos_reservacion` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `folio` varchar(30) DEFAULT NULL,
  `tipo_visitante` varchar(30) NOT NULL,
  `cantidad_personas` int(11) NOT NULL,
  `estado` enum('pendiente','aprobada','rechazada','cancelada') DEFAULT 'pendiente',
  `motivo_rechazo` text DEFAULT NULL,
  `aprobado_por` int(11) DEFAULT NULL,
  `fecha_aprobacion` datetime DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `fecha_opcion_2` date DEFAULT NULL,
  `fecha_opcion_3` date DEFAULT NULL,
  `fecha_elegida` date DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `grupos_reservacion`
--

INSERT INTO `grupos_reservacion` (`id`, `usuario_id`, `folio`, `tipo_visitante`, `cantidad_personas`, `estado`, `motivo_rechazo`, `aprobado_por`, `fecha_aprobacion`, `notas`, `fecha`, `fecha_opcion_2`, `fecha_opcion_3`, `fecha_elegida`, `creado_en`, `actualizado_en`) VALUES
(34, 48, 'VA-20261109-1891', 'visitante', 4, 'pendiente', NULL, NULL, NULL, '', NULL, NULL, NULL, NULL, '2026-11-09 22:24:55', '2026-11-09 22:24:55'),
(35, 49, 'VA-20261110-4010', 'visitante', 10, 'pendiente', NULL, NULL, NULL, '', NULL, NULL, NULL, NULL, '2026-11-10 15:06:30', '2026-11-10 15:06:30'),
(36, 49, 'VA-20261110-3884', 'visitante', 10, 'aprobada', NULL, 6, '2026-11-20 11:34:36', '', NULL, NULL, NULL, NULL, '2026-11-10 15:08:10', '2026-11-20 17:34:36'),
(37, 52, 'VA-20261112-1285', 'egresado', 6, 'aprobada', NULL, 6, '2026-11-12 09:46:44', '', NULL, NULL, NULL, NULL, '2026-11-12 15:35:55', '2026-11-12 15:46:44'),
(46, 54, 'VA-20261124-8754', 'visitante', 17, 'aprobada', NULL, 6, '2026-11-24 09:51:25', '', '2038-11-25', '2038-11-26', '2038-11-27', NULL, '2026-11-24 15:14:43', '2026-11-24 15:51:25'),
(47, 54, 'VA-20261124-4119', 'visitante', 17, 'aprobada', NULL, 6, '2026-11-24 09:26:40', '', '2030-11-25', '2030-11-26', '2030-11-27', NULL, '2026-11-24 15:14:52', '2026-11-24 15:26:40'),
(58, 54, 'VA-20261204-9915', 'egresado', 7, 'aprobada', NULL, 6, '2026-12-07 13:25:41', '', '2030-09-01', '2030-09-02', '2030-09-03', NULL, '2026-12-04 16:33:32', '2026-12-07 19:25:41'),
(60, 54, 'VA-20261210-3600', 'visitante', 4, 'pendiente', NULL, NULL, NULL, '', '2029-12-12', '2026-12-11', '2026-12-12', NULL, '2026-12-10 15:12:44', '2026-12-10 15:12:44'),
(62, 54, 'VA-20261211-5705', 'egresado', 10, 'pendiente', NULL, NULL, NULL, '', '2029-12-25', '2029-12-26', '2029-12-27', NULL, '2026-12-11 15:11:56', '2026-12-11 15:11:56'),
(63, 54, 'VA-20261211-2197', 'egresado', 1, 'pendiente', NULL, NULL, NULL, '', '2030-05-12', '2030-05-11', '2030-05-05', NULL, '2026-12-11 15:14:49', '2026-12-11 15:14:49'),
(64, 54, 'VA-20261211-7589', 'visitante', 3, 'pendiente', NULL, NULL, NULL, '', '2030-12-11', '2030-12-12', '2030-12-13', NULL, '2026-12-11 15:17:07', '2026-12-11 15:17:07'),
(65, 54, 'VA-20261211-3067', 'visitante', 3, 'pendiente', NULL, NULL, NULL, '', '2030-12-11', '2030-12-12', '2030-12-13', NULL, '2026-12-11 15:17:57', '2026-12-11 15:17:57');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `integrantes_grupo`
--

CREATE TABLE `integrantes_grupo` (
  `id` int(11) NOT NULL,
  `grupo_id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `edad` int(11) DEFAULT NULL,
  `genero` enum('M','F','Otro') DEFAULT NULL,
  `observaciones` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `menus`
--

CREATE TABLE `menus` (
  `id` int(11) NOT NULL,
  `espacio_id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT 'default-menu.jpg',
  `precio` decimal(10,2) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `menus`
--

INSERT INTO `menus` (`id`, `espacio_id`, `nombre`, `descripcion`, `imagen`, `precio`, `activo`, `creado_en`) VALUES
(1, 7, 'Menú del día', 'Comida corrida completa (sopa, plato fuerte, postre, agua)', 'menú-del-día-1796678630.jpg', 85.00, 1, '2026-11-03 16:48:46'),
(2, 7, 'Desayuno', 'Desayuno completo (fruta, huevos, café)', 'desayuno-1796678280.jpg', 65.00, 1, '2026-11-03 16:48:46'),
(3, 6, 'Café americano', 'Café negro 8oz', 'café-americano-1796676601.jpg', 25.00, 1, '2026-11-03 16:48:46'),
(4, 6, 'Capuchino', 'Café con leche espumada 8oz', 'capuchino-1796676034.png', 35.00, 1, '2026-11-03 16:48:46'),
(5, 6, 'Sándwich', 'Sándwich de jamón y queso', 'sándwich-1796675800.png', 45.00, 1, '2026-11-03 16:48:46'),
(7, 7, 'poyo rostizado', 'poyo rostizado acompañado de papas fritas y arroz blanco', 'poyo-rostizado-1796679753.png', 0.95, 1, '2026-12-07 21:42:33'),
(8, 6, 'Berlinesa artesanal', 'Berlinesa artesanal: Esponjoso bollo dorado tipo dona, espolvoreado con un toque fino de azúcar glas y relleno cremoso por dentro. Decorada con fruta fresca para un contraste dulce y ligero en cada bocado.', 'berlinesa-artesanal-1796679987.png', 25.00, 1, '2026-12-07 21:46:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id` int(11) NOT NULL,
  `cotizacion_id` int(11) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `metodo_pago` enum('efectivo','transferencia','tarjeta','otro') NOT NULL,
  `referencia` varchar(100) DEFAULT NULL,
  `fecha_pago` datetime NOT NULL DEFAULT current_timestamp(),
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservaciones`
--

CREATE TABLE `reservaciones` (
  `id` int(11) NOT NULL,
  `grupo_id` int(11) NOT NULL,
  `espacio_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `duracion` int(11) NOT NULL,
  `unidad_duracion` enum('horas','dias','semanas','meses') DEFAULT 'horas',
  `fecha_fin` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reservaciones`
--

INSERT INTO `reservaciones` (`id`, `grupo_id`, `espacio_id`, `fecha`, `hora`, `duracion`, `unidad_duracion`, `fecha_fin`) VALUES
(34, 34, 1, '2026-11-11', '16:25:00', 5, 'semanas', '2026-12-16 16:25:00'),
(35, 34, 4, '2026-11-11', '16:25:00', 5, 'semanas', '2026-12-16 16:25:00'),
(36, 34, 5, '2026-11-11', '16:25:00', 5, 'semanas', '2026-12-16 16:25:00'),
(37, 34, 6, '2026-11-11', '16:25:00', 5, 'semanas', '2026-12-16 16:25:00'),
(38, 34, 7, '2026-11-11', '16:25:00', 5, 'semanas', '2026-12-16 16:25:00'),
(39, 35, 1, '2026-11-19', '10:10:00', 10, 'dias', '2026-11-29 10:10:00'),
(40, 35, 6, '2026-11-19', '10:10:00', 10, 'dias', '2026-11-29 10:10:00'),
(41, 35, 7, '2026-11-19', '10:10:00', 10, 'dias', '2026-11-29 10:10:00'),
(42, 36, 1, '2026-11-19', '10:10:00', 10, 'dias', '2026-11-29 10:10:00'),
(43, 36, 5, '2026-11-19', '10:10:00', 10, 'dias', '2026-11-29 10:10:00'),
(44, 36, 6, '2026-11-19', '10:10:00', 10, 'dias', '2026-11-29 10:10:00'),
(45, 36, 7, '2026-11-19', '10:10:00', 10, 'dias', '2026-11-29 10:10:00'),
(46, 37, 1, '2026-11-20', '11:30:00', 6, 'dias', '2026-11-26 11:30:00'),
(47, 37, 6, '2026-11-20', '11:30:00', 6, 'dias', '2026-11-26 11:30:00'),
(48, 37, 7, '2026-11-20', '11:30:00', 6, 'dias', '2026-11-26 11:30:00'),
(90, 46, 3, '2038-11-25', '09:10:00', 8, 'dias', '2038-12-03 09:10:00'),
(91, 46, 6, '2038-11-25', '09:10:00', 8, 'dias', '2038-12-03 09:10:00'),
(92, 46, 7, '2038-11-25', '09:10:00', 8, 'dias', '2038-12-03 09:10:00'),
(93, 47, 3, '2030-11-25', '09:10:00', 8, 'dias', '2030-12-03 09:10:00'),
(94, 47, 6, '2030-11-25', '09:10:00', 8, 'dias', '2030-12-03 09:10:00'),
(95, 47, 7, '2030-11-25', '09:10:00', 8, 'dias', '2030-12-03 09:10:00'),
(130, 58, 3, '2030-09-01', '10:33:00', 5, 'dias', '2030-09-06 10:33:00'),
(131, 58, 5, '2030-09-01', '10:33:00', 5, 'dias', '2030-09-06 10:33:00'),
(132, 58, 6, '2030-09-01', '10:33:00', 5, 'dias', '2030-09-06 10:33:00'),
(133, 58, 7, '2030-09-01', '10:33:00', 5, 'dias', '2030-09-06 10:33:00'),
(138, 60, 3, '2029-12-12', '10:15:00', 4, 'dias', '2029-12-16 10:15:00'),
(139, 60, 4, '2029-12-12', '10:15:00', 4, 'dias', '2029-12-16 10:15:00'),
(140, 60, 6, '2029-12-12', '10:15:00', 4, 'dias', '2029-12-16 10:15:00'),
(141, 60, 7, '2029-12-12', '10:15:00', 4, 'dias', '2029-12-16 10:15:00'),
(149, 62, 3, '2029-12-25', '09:30:00', 6, 'dias', '2029-12-31 09:30:00'),
(150, 62, 6, '2029-12-25', '09:30:00', 6, 'dias', '2029-12-31 09:30:00'),
(151, 62, 7, '2029-12-25', '09:30:00', 6, 'dias', '2029-12-31 09:30:00'),
(152, 63, 1, '2030-05-12', '09:40:00', 2, 'dias', '2030-05-14 09:40:00'),
(153, 63, 6, '2030-05-12', '09:40:00', 2, 'dias', '2030-05-14 09:40:00'),
(154, 63, 7, '2030-05-12', '09:40:00', 2, 'dias', '2030-05-14 09:40:00'),
(155, 64, 6, '2030-12-11', '09:20:00', 3, 'dias', '2030-12-14 09:20:00'),
(156, 64, 7, '2030-12-11', '09:20:00', 3, 'dias', '2030-12-14 09:20:00'),
(157, 65, 6, '2030-12-11', '09:20:00', 3, 'dias', '2030-12-14 09:20:00'),
(158, 65, 7, '2030-12-11', '09:20:00', 3, 'dias', '2030-12-14 09:20:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservacion_menus`
--

CREATE TABLE `reservacion_menus` (
  `id` int(11) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `menu_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reservacion_menus`
--

INSERT INTO `reservacion_menus` (`id`, `grupo_id`, `menu_id`, `cantidad`) VALUES
(41, 46, 5, 1),
(42, 47, 5, 1),
(52, 58, 4, 1),
(53, 58, 2, 1),
(54, 58, 5, 1),
(62, 60, 4, 1),
(63, 60, 1, 1),
(64, 60, 5, 1),
(72, 62, 8, 1),
(73, 62, 3, 1),
(74, 63, 3, 1),
(75, 63, 4, 1),
(76, 63, 1, 1),
(77, 63, 7, 1),
(78, 64, 3, 1),
(79, 64, 4, 1),
(80, 64, 1, 1),
(81, 64, 7, 1),
(82, 65, 8, 1),
(83, 65, 3, 1),
(84, 65, 2, 1),
(85, 65, 7, 1),
(86, 65, 5, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_visitante`
--

CREATE TABLE `tipos_visitante` (
  `id` int(11) NOT NULL,
  `clave` varchar(30) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipos_visitante`
--

INSERT INTO `tipos_visitante` (`id`, `clave`, `nombre`, `descripcion`, `activo`, `orden`) VALUES
(1, 'egresado', 'Egresado', 'Persona que creció en Villa de los Niños', 1, 1),
(2, 'visitante', 'Visitante', 'Público general', 1, 2),
(3, 'benefactor', 'Benefactor', 'Donante o patrocinador de la villa', 1, 3);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido_paterno` varchar(100) DEFAULT NULL,
  `apellido_materno` varchar(100) DEFAULT NULL,
  `apellidos` varchar(150) NOT NULL,
  `telefono` varchar(30) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `password` varchar(255) DEFAULT NULL,
  `facebook` varchar(255) DEFAULT NULL,
  `instagram` varchar(255) DEFAULT NULL,
  `tiktok` varchar(255) DEFAULT NULL,
  `religion` varchar(50) DEFAULT NULL,
  `nacionalidad` varchar(50) DEFAULT NULL,
  `idioma` varchar(10) DEFAULT 'es',
  `tema` varchar(20) DEFAULT 'pastel',
  `notificaciones_sonido` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellido_paterno`, `apellido_materno`, `apellidos`, `telefono`, `correo`, `creado_en`, `password`, `facebook`, `instagram`, `tiktok`, `religion`, `nacionalidad`, `idioma`, `tema`, `notificaciones_sonido`) VALUES
(42, 'Andrea', NULL, NULL, 'Perez', '2723225860', 'anaandrealopez088@gmail.com', '2026-10-26 21:44:03', NULL, NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(43, 'Andrea', NULL, NULL, 'Perez', '2723225860', 'ana088@gmail.com', '2026-10-26 22:17:23', '$2y$10$TNy4u.6jxBdTjhDiCUxbVeBnz/HRAaf0manVGdqy46WN1w4NKp7bG', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(44, 'Andrea', NULL, NULL, 'Pérez López', '5551234567', 'andrea.prueba@example.com', '2026-10-26 22:25:15', '$2y$10$aXPGvS73gCoCX6EauwSThO1AdBsd6iHq1gQCCdL.TvvZb1kICThba', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(46, 'Andrea', NULL, NULL, 'Perez', '2723225860', 'anaandrealopez@gmail.com', '2026-11-03 16:57:14', '$2y$10$s0n1aOIK2w37bonj3hqTxeD4zZwE1ryVvj.J35PwJq9gwu0IpKUbK', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(47, 'Usuario Prueba', NULL, NULL, 'Perez', '2723225860', 'lopez088@gmail.com', '2026-11-05 16:40:17', '$2y$10$o9zGQkNXm8zREnLRqhqoHOwhNUMWBkigDLYKIxK1813pWNamg2Mqy', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(48, 'Juan', NULL, NULL, 'Pérez', '5551234567', 'juan@prueba.com', '2026-11-09 20:35:36', '$2y$10$kq/GRD2MLupVtvgzO4tG3uN2FbdnSbaS8nHW0xGR8bjAeVKySIPQW', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(49, 'Daira', NULL, NULL, 'Perez', '0000000000', 'admin2@villaaloysius.com', '2026-11-10 14:10:59', '$2y$10$C4FJux187HbbID62OGPn.ecmFiE4.FMY7/RKETBBf8fsxtM.Ga.iK', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(50, 'karen', NULL, NULL, 'Zepahua Zepactle', '2723225860', 'villa@aloysius.com', '2026-11-10 16:09:17', '$2y$10$WXj1NPw9nh9hnN0wRp4El.YwPV/sgCqa/aLccVjW7SjAjm..7Eq1m', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(51, 'Andrea', NULL, NULL, 'LOPEZ', '2723225860', 'admin2villaaloysius@gmail.com', '2026-11-12 15:16:22', '$2y$10$KE/R.Yrt03gnnurU/7oy/ucw0flkAEVCifzLZTPbkrOFGW56I11.2', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(52, 'Usuario', NULL, NULL, 'LOPEZ', '2723225860', 'Usuario1@gmail.com', '2026-11-12 15:19:03', '$2y$10$SE7485tyKKdK81mJxS496uiWOJZwC3Niz/xfCZomLwBdrpu2c1j0O', NULL, NULL, NULL, NULL, NULL, 'en', 'pastel', 1),
(53, 'Andrea', 'uso', 'Perez', '', '2723225860', '088@gmail.com', '2026-11-12 17:44:13', '$2y$10$NBQoMsZCOn9zAbiFIfgkaeznJcyFPNL9XBEmepoO7kFgv8eLy46PK', '', '', NULL, 'catolica', 'Estadounidense', 'en', 'pastel', 1),
(54, 'Isaac', 'Escalante', 'Tellez', '', '1234567891', 'Isaacvill@gmail.com', '2026-11-23 19:19:41', '$2y$10$f/bD/o.KaJjHpgQanzE2F.X9pxU.Uot8cPQaxnW9Od5LCzWqAf9ym', 'facebook.com', 'instagram.com', NULL, 'catolica', 'Estadounidense', 'es', 'pastel', 1),
(55, 'Adriana', 'Juarez', 'Jacinto', '', '2723225860', 'anaandrealopez088@hotmail.com', '2026-12-04 15:06:39', '$2y$10$m2ldFSMtPSKmdZYAOVHNjuHAz0m9/ED5lxT3tZrAW2ZdLr9OrCfdi', 'AdrianaJacinto', 'AdrianaJacinto', NULL, 'catolica', 'Brasileña', 'en', 'pastel', 1),
(56, 'karen', 'Zepahua', 'Zepactle', '', '2723225860', 'lizeth@gmail.com', '2026-12-07 22:08:35', '$2y$10$ZI4a3xWkgrRvag28N7BQEupIALXM.s2p/I.uJYwG9AN9L.BprTRjO', '', 'Isaacvill@gmail.com', NULL, 'catolica', 'Mexicana', 'es', 'pastel', 1),
(57, 'karen', 'Lizeth', 'Zepactle', '', '2723225860', 'Karen@gmail.com', '2026-12-08 16:21:22', '$2y$10$tGQKvLTL4fXxHpJWZrZEMetPNOsG.Q.X180/jo6lyMQ/Zu9KKz.1m', '', 'Isaacvill@gmail.com', NULL, 'catolica', 'Coreana', 'en', 'pastel', 1),
(58, 'karen', 'Lizeth', 'Zepactle', '', '2723225860', 'liz@gmail.com', '2026-12-08 16:27:17', '$2y$10$9BUnLChKj/n/NTceK2m1zeNpT9AAXeWYynUTYE15gynR1Z63goMRe', '', 'Isaacvill@gmail.com', NULL, 'catolica', 'Coreana', 'en', 'pastel', 1),
(59, 'Usuarios', 'Lizeth', 'zepahua', '', '1234567899', 'zepahu@gmail.com', '2026-12-08 16:54:07', '$2y$10$VRhrg3P/Ff2I7DPyld2xs.mBhaxzdMf0ceuDXVy3gml19NOyCjy4K', '', '', NULL, '', 'Coreana', 'en', 'pastel', 1),
(60, 'Juan', 'Perez', 'Ramirez', '', '5659674045', 'juan@villa.com', '2026-12-10 15:37:57', '$2y$10$.xXvmHX2ZWwrJ4c.m8Z50eVYIOugQ18RmbGUla4qTEAkZvKCIACXq', 'juan2587_78', 'juena12345', NULL, 'Musulmana', 'Francesa', 'en', 'pastel', 1),
(61, 'ghfg', 'gdfg', 'dgfgd', '', '2723225860', 'usuario@s.com', '2026-12-10 15:52:50', '$2y$10$c6A3a8hiEOrMwiaI6B5LceexwrLB7cdhqCLj.RuKUweqfBVovyZhy', 'sdfs', 'dfg', NULL, 'catolica', 'Brasileña', 'en', 'pastel', 1),
(62, 'Jimena', 'Morales', 'Hernandez', '', '2723225860', 'Jimena@her.com', '2026-12-11 15:31:06', '$2y$10$yz5gowKXld6M5Il5nqYy/.RDXvF3OJs8hyHpTPESrPREFYbsmoF/.', '', '', NULL, 'catolica', 'Cubana', 'es', 'pastel', 1),
(63, 'Hayde', 'Reyes', 'Neri', '', '2723225860', 'Reyes@gmail.com', '2026-12-11 15:33:40', '$2y$10$qZSYFog4C/rod7uCqIOk..9Blkzle/g3IGxzTbfwkpZPND7sIM6Be', '', 'Isaacvill@gmail.com', NULL, 'catolica', 'Coreana', 'en', 'pastel', 1),
(64, 'karen', 'Rivera', 'Paez', '', '2723225860', 'paez@gmail.com', '2026-12-11 15:41:48', '$2y$10$kVefBIJIorDCsh0WViOAm.zCUMDyR8tQCL5iwDWtI3dciA.sMwpsi', '', 'Isaacvill@gmail.com', NULL, 'catolica', 'Colombiana', 'es', 'pastel', 1),
(65, 'Andrea', 'bgyguyg', 'ftfygygygdft', '', '2723225860', 'tyafdfd@f.com', '2026-12-11 17:09:32', '$2y$10$1L2SS1WF5I5rugW8yDpd1uu4uGf/6PvMBZBCvcFNayT4bPEo3tX5.', '', '', NULL, 'catolica', 'China', 'en', 'pastel', 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `administradores`
--
ALTER TABLE `administradores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- Indices de la tabla `bitacora`
--
ALTER TABLE `bitacora`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bitacora_usuario` (`usuario_tipo`,`usuario_id`),
  ADD KEY `idx_bitacora_fecha` (`creado_en`);

--
-- Indices de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cotizaciones_grupo` (`grupo_id`);

--
-- Indices de la tabla `espacios`
--
ALTER TABLE `espacios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_espacios_tipo` (`tipo`),
  ADD KEY `idx_espacios_activo` (`activo`);

--
-- Indices de la tabla `grupos_reservacion`
--
ALTER TABLE `grupos_reservacion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `folio` (`folio`),
  ADD KEY `tipo_visitante` (`tipo_visitante`),
  ADD KEY `idx_grupos_estado` (`estado`),
  ADD KEY `idx_grupos_usuario` (`usuario_id`);

--
-- Indices de la tabla `integrantes_grupo`
--
ALTER TABLE `integrantes_grupo`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_integrantes_grupo` (`grupo_id`);

--
-- Indices de la tabla `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_menus_espacio` (`espacio_id`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pagos_cotizacion` (`cotizacion_id`);

--
-- Indices de la tabla `reservaciones`
--
ALTER TABLE `reservaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reservaciones_rango` (`espacio_id`,`fecha`,`fecha_fin`),
  ADD KEY `idx_reservaciones_grupo` (`grupo_id`);

--
-- Indices de la tabla `reservacion_menus`
--
ALTER TABLE `reservacion_menus`
  ADD PRIMARY KEY (`id`),
  ADD KEY `menu_id` (`menu_id`),
  ADD KEY `idx_resmenus_reservacion` (`grupo_id`);

--
-- Indices de la tabla `tipos_visitante`
--
ALTER TABLE `tipos_visitante`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `clave` (`clave`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo_unico` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `administradores`
--
ALTER TABLE `administradores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `bitacora`
--
ALTER TABLE `bitacora`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `espacios`
--
ALTER TABLE `espacios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `grupos_reservacion`
--
ALTER TABLE `grupos_reservacion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT de la tabla `integrantes_grupo`
--
ALTER TABLE `integrantes_grupo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `menus`
--
ALTER TABLE `menus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reservaciones`
--
ALTER TABLE `reservaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=159;

--
-- AUTO_INCREMENT de la tabla `reservacion_menus`
--
ALTER TABLE `reservacion_menus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT de la tabla `tipos_visitante`
--
ALTER TABLE `tipos_visitante`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD CONSTRAINT `cotizaciones_ibfk_1` FOREIGN KEY (`grupo_id`) REFERENCES `grupos_reservacion` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `grupos_reservacion`
--
ALTER TABLE `grupos_reservacion`
  ADD CONSTRAINT `grupos_reservacion_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `grupos_reservacion_ibfk_2` FOREIGN KEY (`tipo_visitante`) REFERENCES `tipos_visitante` (`clave`);

--
-- Filtros para la tabla `integrantes_grupo`
--
ALTER TABLE `integrantes_grupo`
  ADD CONSTRAINT `integrantes_ibfk_1` FOREIGN KEY (`grupo_id`) REFERENCES `grupos_reservacion` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `menus`
--
ALTER TABLE `menus`
  ADD CONSTRAINT `menus_ibfk_1` FOREIGN KEY (`espacio_id`) REFERENCES `espacios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `pagos_ibfk_1` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reservaciones`
--
ALTER TABLE `reservaciones`
  ADD CONSTRAINT `reservaciones_ibfk_1` FOREIGN KEY (`grupo_id`) REFERENCES `grupos_reservacion` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservaciones_ibfk_2` FOREIGN KEY (`espacio_id`) REFERENCES `espacios` (`id`);

--
-- Filtros para la tabla `reservacion_menus`
--
ALTER TABLE `reservacion_menus`
  ADD CONSTRAINT `fk_grupo_menu` FOREIGN KEY (`grupo_id`) REFERENCES `grupos_reservacion` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservacion_menus_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

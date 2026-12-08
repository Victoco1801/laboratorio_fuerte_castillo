-- phpMyAdmin SQL Dump
-- version 4.8.5
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 19-05-2026 a las 17:10:48
-- Versión del servidor: 10.1.38-MariaDB
-- Versión de PHP: 7.3.2

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `laboratorio_fuerte_castillo`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria`
--

CREATE TABLE `auditoria` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_id` int(11) DEFAULT NULL,
  `nombre` varchar(120) NOT NULL DEFAULT 'Sistema',
  `modulo` varchar(80) NOT NULL,
  `accion` varchar(80) NOT NULL,
  `entidad` varchar(80) NOT NULL,
  `entidad_id` bigint(20) DEFAULT NULL,
  `descripcion` text NOT NULL,
  `cantidad` decimal(14,2) NOT NULL DEFAULT '0.00',
  `estado` enum('ok','fallo') NOT NULL DEFAULT 'ok',
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `auditoria`
--

INSERT INTO `auditoria` (`id`, `fecha`, `usuario_id`, `nombre`, `modulo`, `accion`, `entidad`, `entidad_id`, `descripcion`, `cantidad`, `estado`, `ip_address`) VALUES
(1, '2026-03-29 16:38:52', 1, 'Deisys Castillos', 'pacientes', 'crear', 'paciente', 37, 'Paciente creado - Gema Perez | Cédula: 145767011', '0.00', '', '127.0.0.1'),
(2, '2026-03-29 16:40:02', 1, 'Deisys Castillos', 'pacientes', 'actualizar', 'paciente', 37, 'Paciente actualizado - Gemaa Perez | ID: 37', '0.00', '', '127.0.0.1'),
(3, '2026-03-29 16:41:17', 1, 'Deisys Castillos', 'usuarios', 'actualizar', 'usuario', 2, 'Usuario actualizado - German Silva Aular (german) | ID: 2', '0.00', '', '127.0.0.1'),
(4, '2026-03-29 16:48:18', 1, 'Deisys Castillos', 'usuarios', 'crear', 'usuario', 4, 'Usuario creado - Abraham Mendez (abraham)', '0.00', '', '127.0.0.1'),
(5, '2026-03-29 16:48:47', 1, 'Deisys Castillos', 'pacientes', 'actualizar', 'paciente', 24, 'Paciente actualizado - Noraa Poveda | ID: 24', '0.00', '', '127.0.0.1'),
(6, '2026-03-29 16:49:04', 1, 'Deisys Castillos', 'pacientes', 'actualizar', 'paciente', 24, 'Paciente actualizado - Nora Poveda | ID: 24', '0.00', '', '127.0.0.1'),
(7, '2026-03-29 16:57:55', 1, 'Deisys Castillos', 'analisis', 'crear_categoria', 'categoria_analisis', 9, 'Categoría creada - German', '0.00', '', '127.0.0.1'),
(8, '2026-03-29 16:58:33', 1, 'Deisys Castillos', 'analisis', 'crear_examen', 'examen', 157, 'Examen creado - GermanAS', '0.00', '', '127.0.0.1'),
(9, '2026-03-29 16:59:55', 1, 'Deisys Castillos', 'analisis', 'eliminar_examen', 'examen', 157, 'Examen eliminado - GermanAS', '0.00', '', '127.0.0.1'),
(10, '2026-03-29 17:00:05', 1, 'Deisys Castillos', 'analisis', 'eliminar_categoria', 'categoria_analisis', 9, 'Categoría eliminada - German', '0.00', '', '127.0.0.1'),
(11, '2026-03-29 17:01:16', 1, 'Deisys Castillos', 'citas', 'crear', 'cita', 21, 'Cita creada - Paciente: German Silva | Fecha: 2026-03-30 08:00am', '0.00', '', '127.0.0.1'),
(12, '2026-03-29 17:02:03', 1, 'Deisys Castillos', 'citas', 'actualizar', 'cita', 21, 'Cita editada - Paciente: German Silva | Fecha: 2026-03-30 09:00am | Estado: pendiente', '0.00', '', '127.0.0.1'),
(13, '2026-03-29 17:05:38', 1, 'Deisys Castillos', 'pacientes', 'crear', 'paciente', 38, 'Paciente creado - Zaret Aular | Cédula: 257087551', '0.00', '', '192.168.1.101'),
(14, '2026-03-29 17:06:20', 1, 'Deisys Castillos', 'pacientes', 'actualizar', 'paciente', 37, 'Paciente actualizado - Gema Perez | ID: 37', '0.00', '', '192.168.1.101'),
(15, '2026-03-29 17:47:34', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 4, 'Cambio de estado de usuario ID 4 a inactivo', '0.00', '', '127.0.0.1'),
(16, '2026-03-29 17:47:38', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 4, 'Cambio de estado de usuario ID 4 a activo', '0.00', '', '127.0.0.1'),
(17, '2026-03-31 15:24:20', 1, 'Deisys Castillos', 'inventario', 'actualizar_proveedor', 'proveedor', 1, 'Proveedor actualizado - E B Fuerte Castillo | ID: 1', '0.00', '', '127.0.0.1'),
(18, '2026-03-31 15:36:05', 1, 'Deisys Castillos', 'inventario', 'crear_categoria', 'categoria', 11, 'Categoria creada - German (GER)', '0.00', '', '127.0.0.1'),
(19, '2026-03-31 15:39:02', 1, 'Deisys Castillos', 'inventario', 'crear_insumo', 'insumo', 67, 'Insumo creado - Gigi (GER0001)', '7.00', '', '127.0.0.1'),
(20, '2026-03-31 15:39:18', 1, 'Deisys Castillos', 'inventario', 'eliminar_insumo', 'insumo', 67, 'Insumo eliminado - Gigi', '0.00', '', '127.0.0.1'),
(21, '2026-03-31 15:39:56', 1, 'Deisys Castillos', 'inventario', 'crear_insumo', 'insumo', 68, 'Insumo creado - gaga (GER0001)', '7.00', '', '127.0.0.1'),
(22, '2026-03-31 15:40:05', 1, 'Deisys Castillos', 'inventario', 'eliminar_insumo', 'insumo', 68, 'Insumo eliminado - gaga', '0.00', '', '127.0.0.1'),
(23, '2026-03-31 15:43:27', 1, 'Deisys Castillos', 'inventario', 'cambiar_estado_categoria', 'categoria', 11, 'Cambio de estado de categoria ID 11 a INACTIVA', '0.00', '', '127.0.0.1'),
(24, '2026-03-31 15:49:53', 1, 'Deisys Castillos', 'inventario', 'cambiar_estado_categoria', 'categoria', 11, 'Cambio de estado de categoria ID 11 a ACTIVA', '0.00', '', '127.0.0.1'),
(25, '2026-03-31 15:50:09', 1, 'Deisys Castillos', 'inventario', 'cambiar_estado_categoria', 'categoria', 11, 'Cambio de estado de categoria ID 11 a INACTIVA', '0.00', '', '127.0.0.1'),
(26, '2026-03-31 15:50:32', 1, 'Deisys Castillos', 'inventario', 'cambiar_estado_categoria', 'categoria', 11, 'Cambio de estado de categoria ID 11 a ACTIVA', '0.00', '', '127.0.0.1'),
(27, '2026-03-31 15:50:43', 1, 'Deisys Castillos', 'inventario', 'eliminar_categoria', 'categoria', 11, 'Categoria eliminada - German', '0.00', '', '127.0.0.1'),
(28, '2026-03-31 18:03:29', 1, 'Deisys Castillos', 'inventario', 'cambiar_estado_insumo', 'insumo', 2, 'Cambio de estado de insumo ID 2 a Inactivo', '0.00', '', '127.0.0.1'),
(29, '2026-03-31 18:03:33', 1, 'Deisys Castillos', 'inventario', 'cambiar_estado_insumo', 'insumo', 2, 'Cambio de estado de insumo ID 2 a Activo', '0.00', '', '127.0.0.1'),
(30, '2026-04-02 14:08:32', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 10, 'Muestra eliminada - Paciente: Abraham Mendez | Muestra ID: 10 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(31, '2026-04-02 22:08:36', 1, 'Deisys Castillos', 'usuarios', 'actualizar', 'usuario', 4, 'Usuario actualizado - Abraham Mendez (abraham) | ID: 4', '0.00', '', '127.0.0.1'),
(32, '2026-04-02 23:40:18', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 8, 'Parámetro creado - Cantidad | Examen ID: 147 | Sección: Macroscópico', '0.00', '', '127.0.0.1'),
(33, '2026-04-02 23:41:42', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 9, 'Parámetro creado - Color | Examen ID: 147 | Sección: Macroscópico', '0.00', '', '127.0.0.1'),
(34, '2026-04-02 23:42:07', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 10, 'Parámetro creado - Aspecto | Examen ID: 147 | Sección: Macroscópico', '0.00', '', '127.0.0.1'),
(35, '2026-04-02 23:42:41', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 11, 'Parámetro creado - Olor | Examen ID: 147 | Sección: Macroscópico', '0.00', '', '127.0.0.1'),
(36, '2026-04-02 23:43:13', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 12, 'Parámetro creado - Reaccion | Examen ID: 147 | Sección: Macroscópico', '0.00', '', '127.0.0.1'),
(37, '2026-04-02 23:43:53', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 12, 'Parámetro actualizado - Reacción | Examen ID: 147 | Sección: Macroscópico', '0.00', '', '127.0.0.1'),
(38, '2026-04-02 23:44:37', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 13, 'Parámetro creado - Densidad | Examen ID: 147 | Sección: Macroscópico', '0.00', '', '127.0.0.1'),
(39, '2026-04-02 23:45:44', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 14, 'Parámetro creado - Proteínas | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(40, '2026-04-02 23:46:28', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 15, 'Parámetro creado - Hemoglobina | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(41, '2026-04-02 23:46:59', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 16, 'Parámetro creado - Glucosa | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(42, '2026-04-02 23:47:31', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 17, 'Parámetro creado - Pig. Biliares | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(43, '2026-04-02 23:48:06', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 18, 'Parámetro creado - Acetonas | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(44, '2026-04-02 23:48:41', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 19, 'Parámetro creado - Nitritos | Examen ID: 147 | Sección: General', '0.00', '', '127.0.0.1'),
(45, '2026-04-02 23:49:25', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 14, 'Parámetro actualizado - Proteínas | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(46, '2026-04-02 23:49:54', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 15, 'Parámetro actualizado - Hemoglobina | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(47, '2026-04-02 23:50:09', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 16, 'Parámetro actualizado - Glucosa | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(48, '2026-04-02 23:50:27', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 17, 'Parámetro actualizado - Pig. Biliares | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(49, '2026-04-02 23:50:54', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 18, 'Parámetro actualizado - Acetonas | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(50, '2026-04-02 23:52:40', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 20, 'Parámetro creado - Células Epiteliales | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(51, '2026-04-02 23:53:32', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 21, 'Parámetro creado - Bacterias | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(52, '2026-04-02 23:54:19', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 22, 'Parámetro creado - Leucocitos | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(53, '2026-04-02 23:54:48', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 23, 'Parámetro creado - Hematies | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(54, '2026-04-02 23:56:12', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 24, 'Parámetro creado - Acumulos Leucocitarios | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(55, '2026-04-02 23:56:58', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 25, 'Parámetro creado - Mucina | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(56, '2026-04-02 23:57:44', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 26, 'Parámetro creado - Blastoconidias | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(57, '2026-04-02 23:58:14', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 27, 'Parámetro creado - Hifas | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(58, '2026-04-02 23:59:36', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 28, 'Parámetro creado - Células Redondas | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(59, '2026-04-03 00:00:12', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 29, 'Parámetro creado - Cristales | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(60, '2026-04-03 00:00:44', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 30, 'Parámetro creado - Cilindros | Examen ID: 147 | Sección: Microscópico', '0.00', '', '127.0.0.1'),
(61, '2026-04-03 00:01:03', 1, 'Deisys Castillos', 'muestras', 'crear', 'muestra', 34, 'Muestra creada - Paciente: German Silva | Código: FC20260403-0001', '0.00', '', '127.0.0.1'),
(62, '2026-04-03 00:05:49', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 19, 'Parámetro actualizado - Nitritos | Examen ID: 147 | Sección: Químico', '0.00', '', '127.0.0.1'),
(63, '2026-04-03 00:11:04', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 31, 'Parámetro creado - German | Examen ID: 147 | Sección: General', '0.00', '', '127.0.0.1'),
(64, '2026-04-03 00:11:55', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 31, 'Parámetro actualizado - German | Examen ID: 147 | Sección: General', '0.00', '', '127.0.0.1'),
(65, '2026-04-03 00:21:44', 1, 'Deisys Castillos', 'analisis', 'eliminar_estudio', 'estudio', 31, 'Parámetro eliminado - German', '0.00', '', '127.0.0.1'),
(66, '2026-04-03 00:24:52', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 21, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(67, '2026-04-03 00:29:10', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 21, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(68, '2026-04-03 00:29:25', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 21, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(69, '2026-04-03 00:29:29', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 21, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(70, '2026-04-03 00:32:10', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 21, 'Resultado validado', '0.00', '', '127.0.0.1'),
(71, '2026-04-03 01:54:31', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 34, 'Muestra editada - Paciente: German Silva | Muestra ID: 34', '0.00', '', '127.0.0.1'),
(72, '2026-04-03 02:00:25', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 22, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(73, '2026-04-03 02:00:30', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 22, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(74, '2026-04-03 02:00:39', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 22, 'Resultado validado', '0.00', '', '127.0.0.1'),
(75, '2026-04-03 02:08:24', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 34, 'Muestra editada - Paciente: German Silva | Muestra ID: 34', '0.00', '', '127.0.0.1'),
(76, '2026-04-03 02:14:07', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 34, 'Muestra editada - Paciente: German Silva | Muestra ID: 34', '0.00', '', '127.0.0.1'),
(77, '2026-04-03 02:15:17', 1, 'Deisys Castillos', 'muestras', 'crear', 'muestra', 35, 'Muestra creada - Paciente: Abraham Mendez | Código: FC20260403-0002', '0.00', '', '127.0.0.1'),
(78, '2026-04-03 02:15:42', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 23, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(79, '2026-04-03 02:15:45', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 23, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(80, '2026-04-03 02:15:52', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 23, 'Resultado validado', '0.00', '', '127.0.0.1'),
(81, '2026-04-03 02:16:16', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 35, 'Muestra editada - Paciente: Abraham Mendez | Muestra ID: 35', '0.00', '', '127.0.0.1'),
(82, '2026-04-03 02:17:48', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 24, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(83, '2026-04-03 02:17:52', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 24, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(84, '2026-04-03 02:18:18', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 24, 'Resultado validado', '0.00', '', '127.0.0.1'),
(85, '2026-04-03 02:18:45', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 35, 'Muestra editada - Paciente: Abraham Mendez | Muestra ID: 35', '0.00', '', '127.0.0.1'),
(86, '2026-04-03 02:19:02', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 35, 'Muestra editada - Paciente: Abraham Mendez | Muestra ID: 35', '0.00', '', '127.0.0.1'),
(87, '2026-04-03 02:33:57', 1, 'Deisys Castillos', 'resultados', '0', 'muestra', 34, 'Resultados marcados como entregados para el código FC20260403-0001', '0.00', '', '127.0.0.1'),
(88, '2026-04-03 02:53:35', 1, 'Deisys Castillos', 'resultados', '0', 'muestra', 35, 'Resultados marcados como entregados para el código FC20260403-0002', '0.00', '', '127.0.0.1'),
(89, '2026-04-03 04:38:51', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 35, 'Resultados enviados por correo a abrahammendezrisquez@gmail.com', '1.00', '', '127.0.0.1'),
(90, '2026-04-03 04:40:58', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '127.0.0.1'),
(91, '2026-04-03 04:45:35', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 21, 'Resultados enviados por correo a victorgutierrez005@gmail.com', '1.00', '', '127.0.0.1'),
(92, '2026-04-03 04:45:48', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '127.0.0.1'),
(93, '2026-04-03 04:50:19', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '127.0.0.1'),
(94, '2026-04-03 05:03:33', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '192.168.1.105'),
(95, '2026-04-03 05:05:37', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 35, 'Resultados enviados por correo a abrahammendezrisquez@gmail.com', '1.00', '', '192.168.1.105'),
(96, '2026-04-03 05:07:16', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '192.168.1.105'),
(97, '2026-04-03 05:09:40', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '192.168.1.105'),
(98, '2026-04-03 05:17:18', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '127.0.0.1'),
(99, '2026-04-03 05:20:19', 1, 'Deisys Castillos', 'pacientes', 'crear', 'paciente', 39, 'Paciente creado - Marlon Ramos | Cédula: 34182707', '0.00', '', '127.0.0.1'),
(100, '2026-04-03 05:20:36', 1, 'Deisys Castillos', 'pacientes', 'actualizar', 'paciente', 39, 'Paciente actualizado - Marlon Ramos | ID: 39', '0.00', '', '127.0.0.1'),
(101, '2026-04-03 05:21:11', 1, 'Deisys Castillos', 'muestras', 'crear', 'muestra', 36, 'Muestra creada - Paciente: Marlon Ramos | Código: FC20260403-0003', '0.00', '', '127.0.0.1'),
(102, '2026-04-03 05:21:32', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 36, 'Muestra editada - Paciente: Marlon Ramos | Muestra ID: 36', '0.00', '', '127.0.0.1'),
(103, '2026-04-03 05:22:08', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 25, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(104, '2026-04-03 05:22:15', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 25, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(105, '2026-04-03 05:23:12', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 26, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(106, '2026-04-03 05:23:46', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 27, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(107, '2026-04-03 05:23:49', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 27, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(108, '2026-04-03 05:23:53', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 26, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(109, '2026-04-03 05:23:55', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 25, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(110, '2026-04-03 05:24:05', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 25, 'Resultado validado', '0.00', '', '127.0.0.1'),
(111, '2026-04-03 05:24:10', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 26, 'Resultado validado', '0.00', '', '127.0.0.1'),
(112, '2026-04-03 05:24:16', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 27, 'Resultado validado', '0.00', '', '127.0.0.1'),
(113, '2026-04-03 05:24:38', 1, 'Deisys Castillos', 'pacientes', 'actualizar', 'paciente', 39, 'Paciente actualizado - Marlon Ramos | ID: 39', '0.00', '', '127.0.0.1'),
(114, '2026-04-03 05:24:56', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 36, 'Resultados enviados por correo a execanelitafncs@gmail.com', '1.00', '', '127.0.0.1'),
(115, '2026-04-03 05:48:43', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '127.0.0.1'),
(116, '2026-04-03 05:49:17', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 36, 'Resultados enviados por correo a execanelitafncs@gmail.com', '1.00', '', '127.0.0.1'),
(117, '2026-04-03 05:49:42', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 36, 'Resultados enviados por correo a execanelitafncs@gmail.com', '1.00', '', '127.0.0.1'),
(118, '2026-04-03 05:51:03', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 20, 'Resultados enviados por correo a victorgutierrez005@gmail.com', '1.00', '', '127.0.0.1'),
(119, '2026-04-03 05:55:36', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a galesaular@gmail.com', '1.00', '', '127.0.0.1'),
(120, '2026-04-03 05:56:12', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 36, 'Resultados enviados por correo a execanelitafncs@gmail.com', '1.00', '', '127.0.0.1'),
(121, '2026-04-03 05:57:19', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 36, 'Resultados enviados por correo a execanelitafncs@gmail.com', '1.00', '', '127.0.0.1'),
(122, '2026-04-03 05:57:57', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 35, 'Resultados enviados por correo a abrahammendezrisquez@gmail.com', '1.00', '', '127.0.0.1'),
(123, '2026-04-03 05:58:46', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 20, 'Resultados enviados por correo a victorgutierrez005@gmail.com', '1.00', '', '127.0.0.1'),
(124, '2026-04-03 06:52:03', 1, 'Deisys Castillos', 'usuarios', 'actualizar', 'usuario', 4, 'Usuario actualizado - Abraham Mendez (abraham) | ID: 4', '0.00', '', '127.0.0.1'),
(125, '2026-04-03 06:52:39', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 4, 'Cambio de estado de usuario ID 4 a activo', '0.00', '', '127.0.0.1'),
(126, '2026-04-03 06:55:05', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 4, 'Cambio de estado de usuario ID 4 a inactivo', '0.00', '', '127.0.0.1'),
(127, '2026-04-03 06:55:12', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 4, 'Cambio de estado de usuario ID 4 a activo', '0.00', '', '127.0.0.1'),
(128, '2026-04-03 06:55:18', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 4, 'Cambio de estado de usuario ID 4 a inactivo', '0.00', '', '127.0.0.1'),
(129, '2026-04-03 06:56:18', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 4, 'Cambio de estado de usuario ID 4 a activo', '0.00', '', '127.0.0.1'),
(130, '2026-04-03 07:04:59', 1, 'Deisys Castillos', 'pacientes', 'actualizar', 'paciente', 1, 'Paciente actualizado - German Silva | ID: 1', '0.00', '', '127.0.0.1'),
(131, '2026-04-03 07:05:30', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 34, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(132, '2026-04-13 18:04:30', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 2, 'Cambio de estado de usuario ID 2 a inactivo', '0.00', '', '127.0.0.1'),
(133, '2026-04-13 18:04:35', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 2, 'Cambio de estado de usuario ID 2 a activo', '0.00', '', '127.0.0.1'),
(134, '2026-04-14 19:04:52', 1, 'Deisys Castillos', 'inventario', 'actualizar_categoria', 'categoria', 8, 'Categoria actualizada - Miselanio (MIS)', '0.00', '', '127.0.0.1'),
(135, '2026-04-14 19:12:18', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 32, 'Parámetro creado - Neutrofilos | Examen ID: 1 | Sección: Diferencial', '0.00', '', '127.0.0.1'),
(136, '2026-04-14 19:13:16', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 33, 'Parámetro creado - Linfocitos | Examen ID: 1 | Sección: Diferencial', '0.00', '', '127.0.0.1'),
(137, '2026-04-14 19:14:11', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 34, 'Parámetro creado - Eosinofilos | Examen ID: 1 | Sección: Diferencial', '0.00', '', '127.0.0.1'),
(138, '2026-04-14 19:14:51', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 35, 'Parámetro creado - Monocitos | Examen ID: 1 | Sección: Diferencial', '0.00', '', '127.0.0.1'),
(139, '2026-04-14 19:17:08', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 32, 'Parámetro actualizado - Neutrofilos | Examen ID: 1 | Sección: Diferencial', '0.00', '', '127.0.0.1'),
(140, '2026-04-14 19:17:50', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 33, 'Parámetro actualizado - Linfocitos | Examen ID: 1 | Sección: Diferencial', '0.00', '', '127.0.0.1'),
(141, '2026-04-14 19:18:08', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 34, 'Parámetro actualizado - Eosinofilos | Examen ID: 1 | Sección: Diferencial', '0.00', '', '127.0.0.1'),
(142, '2026-04-14 19:18:25', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 35, 'Parámetro actualizado - Monocitos | Examen ID: 1 | Sección: Diferencial', '0.00', '', '127.0.0.1'),
(143, '2026-04-14 19:26:15', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 28, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(144, '2026-04-14 19:27:33', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 28, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(145, '2026-04-14 19:27:37', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 28, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(146, '2026-04-14 19:27:53', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 28, 'Resultado validado', '0.00', '', '127.0.0.1'),
(147, '2026-04-14 19:32:48', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(148, '2026-04-14 19:44:28', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 10, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(149, '2026-04-14 19:44:39', 1, 'Deisys Castillos', 'resultados', 'rechazar', 'resultado', 10, 'Resultado rechazado', '0.00', '', '127.0.0.1'),
(150, '2026-04-14 19:52:56', 1, 'Deisys Castillos', 'resultados', '0', 'muestra', 36, 'Resultados marcados como entregados para el código FC20260403-0003', '0.00', '', '127.0.0.1'),
(151, '2026-04-14 20:01:29', 1, 'Deisys Castillos', 'muestras', 'crear', 'muestra', 37, 'Muestra creada - Paciente: Jose Caceres | Código: FC20260414-0001', '0.00', '', '127.0.0.1'),
(152, '2026-04-14 20:14:50', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 29, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(153, '2026-04-14 20:16:47', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 37, 'Muestra editada - Paciente: Jose Caceres | Muestra ID: 37', '0.00', '', '127.0.0.1'),
(154, '2026-04-14 20:17:01', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 29, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(155, '2026-04-14 20:18:56', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 29, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(156, '2026-04-14 20:19:00', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 29, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(157, '2026-04-14 20:23:09', 1, 'Deisys Castillos', 'resultados', 'rechazar', 'resultado', 29, 'Resultado rechazado', '0.00', '', '127.0.0.1'),
(158, '2026-04-14 20:23:37', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 29, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(159, '2026-04-14 20:23:40', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 29, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(160, '2026-04-14 20:23:54', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 29, 'Resultado validado', '0.00', '', '127.0.0.1'),
(161, '2026-04-14 20:24:46', 1, 'Deisys Castillos', 'resultados', '0', 'muestra', 37, 'Resultados marcados como entregados para el código FC20260414-0001', '0.00', '', '127.0.0.1'),
(162, '2026-04-14 20:25:34', 1, 'Deisys Castillos', 'muestras', 'crear', 'muestra', 38, 'Muestra creada - Paciente: Jose Caceres | Código: FC20260414-0002', '0.00', '', '127.0.0.1'),
(163, '2026-04-14 20:26:17', 1, 'Deisys Castillos', 'muestras', 'crear', 'muestra', 39, 'Muestra creada - Paciente: German Silva | Código: FC20260414-0003', '0.00', '', '127.0.0.1'),
(164, '2026-04-14 20:29:36', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 30, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(165, '2026-04-14 20:30:28', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 31, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(166, '2026-04-14 20:38:58', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 32, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(167, '2026-04-14 20:39:38', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 30, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(168, '2026-04-14 20:41:42', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 30, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(169, '2026-04-14 20:42:18', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 32, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(170, '2026-04-14 20:42:52', 1, 'Deisys Castillos', 'resultados', 'rechazar', 'resultado', 32, 'Resultado rechazado', '0.00', '', '127.0.0.1'),
(171, '2026-04-14 20:43:38', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 32, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(172, '2026-04-14 20:43:44', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 32, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(173, '2026-04-14 20:43:49', 1, 'Deisys Castillos', 'resultados', '0', 'resultado', 31, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(174, '2026-04-14 20:44:02', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 31, 'Resultado validado', '0.00', '', '127.0.0.1'),
(175, '2026-04-14 20:44:08', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 32, 'Resultado validado', '0.00', '', '127.0.0.1'),
(176, '2026-04-14 20:44:50', 1, 'Deisys Castillos', 'resultados', '0', 'muestra', 38, 'Resultados marcados como entregados para el código FC20260414-0002', '0.00', '', '127.0.0.1'),
(177, '2026-04-14 21:10:58', 1, 'Deisys Castillos', 'resultados', '0', 'muestra', 33, 'Resultados marcados como entregados para el código FC20260329-0001', '0.00', '', '127.0.0.1'),
(178, '2026-04-14 21:18:18', 1, 'Deisys Castillos', 'usuarios', 'actualizar', 'usuario', 3, 'Usuario actualizado - Victor Gutierrez (victor) | ID: 3', '0.00', '', '127.0.0.1'),
(179, '2026-04-14 21:20:17', 3, 'Victor Gutierrez', 'resultados', '0', 'resultado', 30, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(180, '2026-04-25 13:08:16', 1, 'Deisys Castillos', 'usuarios', 'eliminar', 'usuario', 4, 'Usuario eliminado - Abraham Mendez (abraham) | ID: 4', '0.00', '', '127.0.0.1'),
(181, '2026-04-25 13:11:56', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 39, 'Muestra editada - Paciente: German Silva | Código: FC20260414-0003', '0.00', '', '127.0.0.1'),
(182, '2026-04-25 13:20:58', 1, 'Deisys Castillos', 'inventario', 'cambiar_estado_categoria', 'categoria', 3, 'Cambio de estado de categoria Serología a INACTIVA', '0.00', '', '127.0.0.1'),
(183, '2026-04-25 13:21:37', 1, 'Deisys Castillos', 'inventario', 'cambiar_estado_categoria', 'categoria', 3, 'Cambio de estado de categoria Serología a ACTIVA', '0.00', '', '127.0.0.1'),
(184, '2026-04-25 14:00:38', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(185, '2026-04-26 22:36:25', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 3, 'Cambio de estado de usuario Victor Gutierrez (victor) | Correo: victorgutierrez005@gmail.com a inactivo', '0.00', '', '127.0.0.1'),
(186, '2026-04-26 22:36:31', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 3, 'Cambio de estado de usuario Victor Gutierrez (victor) | Correo: victorgutierrez005@gmail.com a activo', '0.00', '', '127.0.0.1'),
(187, '2026-04-26 22:36:58', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 2, 'Cambio de estado de usuario German Silva Aular (german) | Correo: germanasilvaaular@gmail.com a inactivo', '0.00', '', '127.0.0.1'),
(188, '2026-04-26 22:37:05', 1, 'Deisys Castillos', 'usuarios', 'cambiar_estado', 'usuario', 2, 'Cambio de estado de usuario German Silva Aular (german) | Correo: germanasilvaaular@gmail.com a activo', '0.00', '', '127.0.0.1'),
(189, '2026-05-18 01:18:01', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(190, '2026-05-18 01:19:41', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(191, '2026-05-18 01:27:53', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 38, 'Resultados enviados por correo a jose@gmail.com', '1.00', '', '127.0.0.1'),
(192, '2026-05-18 01:30:48', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(193, '2026-05-18 01:42:41', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(194, '2026-05-19 19:31:32', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(195, '2026-05-19 19:34:21', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(196, '2026-05-19 21:55:43', 1, 'Deisys Castillos', 'resultados', 'enviar_correo', 'muestra', 33, 'Resultados enviados por correo a germanasilvaaular@gmail.com', '1.00', '', '127.0.0.1'),
(197, '2026-05-19 22:23:27', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 39, 'Muestra editada - Paciente: German Silva | Código: FC20260414-0003', '0.00', '', '127.0.0.1'),
(198, '2026-05-19 22:48:31', 1, 'Deisys Castillos', 'usuarios', 'actualizar', 'usuario', 2, 'Usuario actualizado - German Silva Aular (german) | Correo: germanasilvaaular@gmail.com', '0.00', '', '127.0.0.1'),
(199, '2026-05-19 22:51:06', 1, 'Deisys Castillos', 'usuarios', 'actualizar', 'usuario', 3, 'Usuario actualizado - Victor Gutierrez (victor) | Correo: victorgutierrez005@gmail.com', '0.00', '', '127.0.0.1'),
(200, '2026-05-19 22:55:36', 1, 'Deisys Castillos', 'usuarios', 'actualizar', 'usuario', 2, 'Usuario actualizado - German Silva Aular (recepcionista) | Correo: germanasilvaaular@gmail.com', '0.00', '', '127.0.0.1'),
(201, '2026-05-19 22:55:45', 1, 'Deisys Castillos', 'usuarios', 'actualizar', 'usuario', 3, 'Usuario actualizado - Victor Gutierrez (tecnico) | Correo: victorgutierrez005@gmail.com', '0.00', '', '127.0.0.1'),
(202, '2026-05-19 23:04:03', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 19, 'Muestra eliminada - Paciente: Victor Gutierrez | Código: FC20260219-0001 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(203, '2026-05-19 23:04:08', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 18, 'Muestra eliminada - Paciente: Arianny Gonzalez | Código: FC20260212-0004 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(204, '2026-05-19 23:04:13', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 17, 'Muestra eliminada - Paciente: Nora Poveda | Código: FC20260212-0003 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(205, '2026-05-19 23:04:18', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 16, 'Muestra eliminada - Paciente: German Silva | Código: FC20260212-0002 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(206, '2026-05-19 23:04:22', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 15, 'Muestra eliminada - Paciente: German Silva | Código: FC20260212-0001 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(207, '2026-05-19 23:04:25', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 12, 'Muestra eliminada - Paciente: German Silva | Código: FC20260211-0005 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(208, '2026-05-19 23:04:29', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 20, 'Muestra eliminada - Paciente: Victor Gutierrez | Código: FC20260220-0001 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(209, '2026-05-19 23:04:33', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 21, 'Muestra eliminada - Paciente: Victor Gutierrez | Código: FC20260220-0002 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(210, '2026-05-19 23:04:36', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 33, 'Muestra eliminada - Paciente: German Silva | Código: FC20260329-0001 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(211, '2026-05-19 23:04:40', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 34, 'Muestra eliminada - Paciente: German Silva | Código: FC20260403-0001 | Resultados eliminados: 2', '0.00', '', '127.0.0.1'),
(212, '2026-05-19 23:04:46', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 37, 'Muestra eliminada - Paciente: Jose Caceres | Código: FC20260414-0001 | Resultados eliminados: 1', '0.00', '', '127.0.0.1'),
(213, '2026-05-19 23:04:49', 1, 'Deisys Castillos', 'muestras', 'eliminar', 'muestra', 36, 'Muestra eliminada - Paciente: Marlon Ramos | Código: FC20260403-0003 | Resultados eliminados: 3', '0.00', '', '127.0.0.1'),
(214, '2026-05-19 23:05:04', 1, 'Deisys Castillos', 'resultados', 'rechazar', 'resultado', 30, 'Resultado rechazado', '0.00', '', '127.0.0.1'),
(215, '2026-05-19 23:05:14', 1, 'Deisys Castillos', 'resultados', 'editar', 'resultado', 30, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(216, '2026-05-19 23:05:17', 1, 'Deisys Castillos', 'resultados', 'enviar_validacion', 'resultado', 30, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(217, '2026-05-19 23:05:33', 1, 'Deisys Castillos', 'resultados', 'rechazar', 'resultado', 30, 'Resultado rechazado', '0.00', '', '127.0.0.1'),
(218, '2026-05-19 23:05:44', 1, 'Deisys Castillos', 'resultados', 'editar', 'resultado', 30, 'Se actualizo el resultado. Sin ajustes adicionales de inventario.', '0.00', '', '127.0.0.1'),
(219, '2026-05-19 23:05:48', 1, 'Deisys Castillos', 'resultados', 'enviar_validacion', 'resultado', 30, 'Resultado enviado a validación', '0.00', '', '127.0.0.1'),
(220, '2026-05-19 23:05:58', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 30, 'Resultado validado', '0.00', '', '127.0.0.1'),
(221, '2026-05-19 23:06:17', 1, 'Deisys Castillos', 'citas', 'eliminar', 'cita', 15, 'Cita eliminada - Paciente: Victor Gutierrez | Fecha: 2026-02-20 10:00am', '0.00', '', '127.0.0.1'),
(222, '2026-05-19 23:07:55', 1, 'Deisys Castillos', 'citas', 'eliminar', 'cita', 15, 'Cita eliminada ID: 15', '0.00', '', '127.0.0.1'),
(223, '2026-05-19 23:07:59', 1, 'Deisys Castillos', 'citas', 'eliminar', 'cita', 16, 'Cita eliminada - Paciente: Victor Gutierrez | Fecha: 2026-02-21 10:00am', '0.00', '', '127.0.0.1'),
(224, '2026-05-19 23:08:41', 1, 'Deisys Castillos', 'citas', 'eliminar', 'cita', 13, 'Cita eliminada - Paciente: Dayana Suarez | Fecha: 2026-03-18 10:00am', '0.00', '', '127.0.0.1'),
(225, '2026-05-19 23:09:08', 1, 'Deisys Castillos', 'citas', 'eliminar', 'cita', 20, 'Cita eliminada - Paciente: German Silva | Fecha: 2026-03-26 08:00am', '0.00', '', '127.0.0.1'),
(226, '2026-05-19 23:09:22', 1, 'Deisys Castillos', 'citas', 'eliminar', 'cita', 17, 'Cita eliminada - Paciente: Dilia Perez Aular | Fecha: 2026-03-27 08:00am', '0.00', '', '127.0.0.1'),
(227, '2026-05-19 23:09:25', 1, 'Deisys Castillos', 'citas', 'eliminar', 'cita', 18, 'Cita eliminada - Paciente: Gema Perez | Fecha: 2026-03-27 08:30am', '0.00', '', '127.0.0.1'),
(228, '2026-05-19 23:09:58', 1, 'Deisys Castillos', 'citas', 'crear', 'cita', 22, 'Cita creada - Paciente: Victor Gutierrez | Fecha: 2026-05-20 07:15am', '0.00', '', '127.0.0.1'),
(229, '2026-05-19 23:10:11', 1, 'Deisys Castillos', 'citas', 'actualizar', 'cita', 22, 'Cita editada - Paciente: Victor Gutierrez | Fecha: 2026-05-20 07:15am | Estado: pendiente', '0.00', '', '127.0.0.1'),
(230, '2026-05-19 23:10:19', 1, 'Deisys Castillos', 'citas', 'actualizar', 'cita', 22, 'Cita editada - Paciente: Victor Gutierrez | Fecha: 2026-05-20 07:15am | Estado: pendiente', '0.00', '', '127.0.0.1'),
(231, '2026-05-19 15:06:07', 1, 'Deisys Castillos', 'pacientes', 'crear', 'paciente', 40, 'Paciente creado - junior aular | Cédula: 305429254', '0.00', '', '::1'),
(232, '2026-05-19 15:08:28', 1, 'Deisys Castillos', 'pacientes', 'crear', 'paciente', 41, 'Paciente creado - deisys castillo | Cédula: 13517816', '0.00', '', '::1'),
(233, '2026-05-19 15:11:15', 1, 'Deisys Castillos', 'muestras', 'crear', 'muestra', 40, 'Muestra creada - Paciente: deisys castillo | Código: FC20260519-0001', '0.00', '', '::1'),
(234, '2026-05-19 15:15:04', 1, 'Deisys Castillos', 'analisis', 'cambiar_estado_estudio', 'estudio', 4, 'Cambio de estado de parámetro ID 4 a INACTIVO', '0.00', '', '::1'),
(235, '2026-05-19 15:15:26', 1, 'Deisys Castillos', 'analisis', 'cambiar_estado_estudio', 'estudio', 5, 'Cambio de estado de parámetro ID 5 a INACTIVO', '0.00', '', '::1'),
(236, '2026-05-19 15:18:10', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 36, 'Parámetro creado - Plaquetas | Examen: HEMATOLOGIA COMPLETA | Sección: General', '0.00', '', '::1'),
(237, '2026-05-19 15:20:42', 1, 'Deisys Castillos', 'resultados', 'crear', 'resultado', 33, 'Se creo un resultado. Ajustes de inventario: Jeringa (+1.00 Unidad).', '0.00', '', '::1'),
(238, '2026-05-19 15:20:42', 1, 'Deisys Castillos', 'inventario', 'consumo_ajuste', 'insumo', 63, 'Ajuste por resultado ID 33: Jeringa +1.00 Unidad', '1.00', '', '::1'),
(239, '2026-05-19 15:21:08', 1, 'Deisys Castillos', 'resultados', 'enviar_validacion', 'resultado', 33, 'Resultado enviado a validación', '0.00', '', '::1'),
(240, '2026-05-19 15:22:18', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 33, 'Resultado validado - Nota: sde observaron presencia de microplaquetas.', '0.00', '', '::1'),
(241, '2026-05-19 15:29:27', 1, 'Deisys Castillos', 'resultados', 'entregar', 'muestra', 40, 'Resultados marcados como entregados para el código FC20260519-0001', '0.00', '', '::1'),
(242, '2026-05-19 15:41:41', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 29, 'Parámetro actualizado - Cristales Fosfato Triple | Examen: ORINA PARCIAL | Sección: Microscópico', '0.00', '', '::1'),
(243, '2026-05-19 15:42:36', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 37, 'Parámetro creado - Celulas Clave | Examen: ORINA PARCIAL | Sección: Microscópico', '0.00', '', '::1'),
(244, '2026-05-19 15:44:06', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 38, 'Parámetro creado - Cristales de Ácido Urico | Examen: ORINA PARCIAL | Sección: Microscópico', '0.00', '', '::1'),
(245, '2026-05-19 15:44:46', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 30, 'Parámetro actualizado - Cilindros Granulosos Finos | Examen: ORINA PARCIAL | Sección: Microscópico', '0.00', '', '::1'),
(246, '2026-05-19 15:45:51', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 39, 'Parámetro creado - Cilindros Leucocitarios | Examen: ORINA PARCIAL | Sección: Microscópico', '0.00', '', '::1'),
(247, '2026-05-19 15:55:04', 1, 'Deisys Castillos', 'analisis', 'crear_examen', 'examen', 158, 'Examen creado - Química P20 (QUIM031)', '0.00', '', '::1'),
(248, '2026-05-19 15:57:01', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 40, 'Parámetro creado - Glicemia | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(249, '2026-05-19 15:59:18', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 41, 'Parámetro creado - Colesterol | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(250, '2026-05-19 16:00:36', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 42, 'Parámetro creado - Trigliceridos | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(251, '2026-05-19 16:01:20', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 43, 'Parámetro creado - HDL | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(252, '2026-05-19 16:02:14', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 44, 'Parámetro creado - LDL | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(253, '2026-05-19 16:07:17', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 45, 'Parámetro creado - VLDL | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(254, '2026-05-19 16:21:41', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 46, 'Parámetro creado - Creatinina | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(255, '2026-05-19 16:22:20', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 47, 'Parámetro creado - Urea | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(256, '2026-05-19 16:23:10', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 48, 'Parámetro creado - Ácido Urico | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(257, '2026-05-19 16:23:26', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 48, 'Parámetro actualizado - Ácido Urico | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(258, '2026-05-19 16:24:34', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 49, 'Parámetro creado - Bilirrubina Total | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(259, '2026-05-19 16:25:40', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 50, 'Parámetro creado - Bilirrubina Directa | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(260, '2026-05-19 16:26:36', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 51, 'Parámetro creado - Bilirrubina Indirecta | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(261, '2026-05-19 16:27:28', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 52, 'Parámetro creado - Proteínas | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(262, '2026-05-19 16:28:48', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 53, 'Parámetro creado - ALBUMINA | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(263, '2026-05-19 16:29:26', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 54, 'Parámetro creado - GLOBULINA | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(264, '2026-05-19 16:30:27', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 55, 'Parámetro creado - R. ALB/GLO. | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(265, '2026-05-19 16:31:09', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 56, 'Parámetro creado - GTP | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(266, '2026-05-19 16:31:43', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 57, 'Parámetro creado - GTO | Examen: Química P20 | Sección: General', '0.00', '', '::1'),
(267, '2026-05-19 16:39:54', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 58, 'Parámetro creado - Color | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(268, '2026-05-19 16:40:22', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 59, 'Parámetro creado - Olor | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(269, '2026-05-19 16:40:52', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 60, 'Parámetro creado - Aspecto | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(270, '2026-05-19 16:41:22', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 61, 'Parámetro creado - Consistencia | Examen: EXAMEN DE HECES | Sección: General', '0.00', '', '::1'),
(271, '2026-05-19 16:41:52', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 62, 'Parámetro creado - Reacción | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(272, '2026-05-19 16:42:40', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 63, 'Parámetro creado - Moco | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(273, '2026-05-19 16:43:03', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 64, 'Parámetro creado - Sangre | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(274, '2026-05-19 16:43:36', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 65, 'Parámetro creado - Restos Alimenticios | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(275, '2026-05-19 16:43:49', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 65, 'Parámetro actualizado - Restos Alimenticios | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(276, '2026-05-19 16:44:25', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 66, 'Parámetro creado - Microbiota Intestinal | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1');
INSERT INTO `auditoria` (`id`, `fecha`, `usuario_id`, `nombre`, `modulo`, `accion`, `entidad`, `entidad_id`, `descripcion`, `cantidad`, `estado`, `ip_address`) VALUES
(277, '2026-05-19 16:44:51', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 67, 'Parámetro creado - Gránulos de almidón | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1'),
(278, '2026-05-19 16:45:20', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 68, 'Parámetro creado - Fibras Musculares Digeridas | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1'),
(279, '2026-05-19 16:45:49', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 69, 'Parámetro creado - Fibras Musculares No Digeridas | Examen: EXAMEN DE HECES | Sección: General', '0.00', '', '::1'),
(280, '2026-05-19 16:46:24', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 70, 'Parámetro creado - Glóbulos de Grasas | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1'),
(281, '2026-05-19 16:47:17', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 71, 'Parámetro creado - Blastoconidias y Conidias | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1'),
(282, '2026-05-19 16:47:42', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 72, 'Parámetro creado - Cristales de Charcot Leyden | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1'),
(283, '2026-05-19 16:48:29', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 73, 'Parámetro creado - Leucocitos | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1'),
(284, '2026-05-19 16:49:03', 1, 'Deisys Castillos', 'analisis', 'crear_estudio', 'estudio', 74, 'Parámetro creado - Hematíes | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1'),
(285, '2026-05-19 16:50:38', 1, 'Deisys Castillos', 'muestras', 'crear', 'muestra', 41, 'Muestra creada - Paciente: German Silva | Código: FC20260519-0002', '0.00', '', '::1'),
(286, '2026-05-19 16:53:18', 1, 'Deisys Castillos', 'resultados', 'crear', 'resultado', 34, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '::1'),
(287, '2026-05-19 16:55:07', 1, 'Deisys Castillos', 'resultados', 'crear', 'resultado', 35, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '::1'),
(288, '2026-05-19 17:00:06', 1, 'Deisys Castillos', 'resultados', 'crear', 'resultado', 36, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '::1'),
(289, '2026-05-19 17:00:37', 1, 'Deisys Castillos', 'muestras', 'actualizar', 'muestra', 41, 'Muestra editada - Paciente: German Silva | Código: FC20260519-0002', '0.00', '', '::1'),
(290, '2026-05-19 17:02:07', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 61, 'Parámetro actualizado - Consistencia | Examen: EXAMEN DE HECES | Sección: Macroscópico', '0.00', '', '::1'),
(291, '2026-05-19 17:02:23', 1, 'Deisys Castillos', 'analisis', 'actualizar_estudio', 'estudio', 69, 'Parámetro actualizado - Fibras Musculares No Digeridas | Examen: EXAMEN DE HECES | Sección: Microscópico', '0.00', '', '::1'),
(292, '2026-05-19 17:05:11', 1, 'Deisys Castillos', 'resultados', 'crear', 'resultado', 37, 'Se creo un resultado. Sin ajustes adicionales de inventario.', '0.00', '', '::1'),
(293, '2026-05-19 17:05:16', 1, 'Deisys Castillos', 'resultados', 'enviar_validacion', 'resultado', 34, 'Resultado enviado a validación', '0.00', '', '::1'),
(294, '2026-05-19 17:05:20', 1, 'Deisys Castillos', 'resultados', 'enviar_validacion', 'resultado', 35, 'Resultado enviado a validación', '0.00', '', '::1'),
(295, '2026-05-19 17:05:23', 1, 'Deisys Castillos', 'resultados', 'enviar_validacion', 'resultado', 36, 'Resultado enviado a validación', '0.00', '', '::1'),
(296, '2026-05-19 17:05:44', 1, 'Deisys Castillos', 'resultados', 'rechazar', 'resultado', 36, 'Resultado rechazado', '0.00', '', '::1'),
(297, '2026-05-19 17:05:56', 1, 'Deisys Castillos', 'resultados', 'enviar_validacion', 'resultado', 36, 'Resultado enviado a validación', '0.00', '', '::1'),
(298, '2026-05-19 17:06:00', 1, 'Deisys Castillos', 'resultados', 'enviar_validacion', 'resultado', 37, 'Resultado enviado a validación', '0.00', '', '::1'),
(299, '2026-05-19 17:06:06', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 34, 'Resultado validado', '0.00', '', '::1'),
(300, '2026-05-19 17:06:09', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 35, 'Resultado validado', '0.00', '', '::1'),
(301, '2026-05-19 17:06:13', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 36, 'Resultado validado', '0.00', '', '::1'),
(302, '2026-05-19 17:06:17', 1, 'Deisys Castillos', 'resultados', 'validar', 'resultado', 37, 'Resultado validado', '0.00', '', '::1'),
(303, '2026-05-19 17:06:29', 1, 'Deisys Castillos', 'resultados', 'entregar', 'muestra', 39, 'Resultados marcados como entregados para el código FC20260414-0003', '0.00', '', '::1');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias_analisis`
--

CREATE TABLE `categorias_analisis` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text,
  `activo` tinyint(4) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `categorias_analisis`
--

INSERT INTO `categorias_analisis` (`id`, `nombre`, `descripcion`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Hematología', 'Estudios de la sangre, incluyendo células, coagulación, y factores relacionados con la anemia', 1, '2025-11-23 20:14:55', '2026-03-27 23:16:46'),
(2, 'Química Sanguínea / Bioquímica', 'Mide sustancias químicas y metabólicas en la sangre para evaluar función de órganos', 1, '2025-11-23 20:14:55', '2026-03-27 23:16:51'),
(3, 'Uroanálisis / Heces', 'Estudios de la orina y las heces', 1, '2025-11-23 20:14:55', '2026-03-27 23:16:43'),
(4, 'Serología / Inmunología / Microbiología', 'Detección de anticuerpos o antígenos para diagnosticar infecciones', 1, '2025-11-23 20:14:55', '2026-03-27 23:16:56'),
(5, 'Hormonas / Endocrinología', 'Mide los niveles de hormonas en el cuerpo para evaluar la función endocrina', 1, '2025-11-23 20:14:55', '2025-11-23 20:14:55'),
(6, 'Marcadores Tumorales', 'Sustancias producidas por el cáncer utilizadas para detectar o monitorear tumores', 1, '2025-11-23 20:14:55', '2025-11-23 20:14:55'),
(7, 'Cultivos Varios', 'Detección de microorganismos en diferentes muestras', 1, '2025-11-23 20:14:55', '2026-02-11 20:36:53'),
(8, 'Neurofármacos / Monitoreo de Drogas', 'Mide los niveles de medicamentos o sustancias de abuso en la sangre', 1, '2025-11-23 20:14:55', '2025-11-23 20:14:55');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias_inventario`
--

CREATE TABLE `categorias_inventario` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('ACTIVA','INACTIVA') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVA',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias_inventario`
--

INSERT INTO `categorias_inventario` (`id`, `codigo`, `nombre`, `descripcion`, `estado`, `fecha_creacion`, `fecha_actualizacion`) VALUES
(1, 'ORI', 'Orina', 'Pruebas y análisis de orina', 'ACTIVA', '2026-03-27 19:29:26', '2026-03-28 03:22:41'),
(2, 'HEC', 'Heces', 'Pruebas coproparasitoscópicas y relacionadas', 'ACTIVA', '2026-03-27 19:29:26', '2026-03-28 03:22:41'),
(3, 'SGT', 'Serología', 'Pruebas serológicas e inmunológicas', 'ACTIVA', '2026-03-27 19:29:26', '2026-04-25 13:21:37'),
(4, 'HMT', 'Hematología', 'Biometría hemática y estudios hematológicos', 'ACTIVA', '2026-03-27 19:29:26', '2026-03-28 03:22:42'),
(5, 'COG', 'Coagulación', 'Pruebas de tiempos y factores de coagulación', 'ACTIVA', '2026-03-27 19:29:26', '2026-03-28 03:22:42'),
(6, 'QSA', 'Química Sanguínea', 'Análisis químicos en sangre', 'ACTIVA', '2026-03-27 19:29:26', '2026-03-28 03:22:42'),
(7, 'ESP', 'Pruebas especiales', 'Estudios no rutinarios o específicos', 'ACTIVA', '2026-03-27 19:29:26', '2026-03-28 03:22:42'),
(8, 'MIS', 'Miselanio', 'Categoría general para insumos de uso múltiple', 'ACTIVA', '2026-03-27 19:29:26', '2026-04-14 19:04:52');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `examen_id` int(11) NOT NULL,
  `modalidad` enum('presencial','domicilio') NOT NULL DEFAULT 'presencial',
  `estado` enum('pendiente','asistio','no_asistio','reprogramada') NOT NULL DEFAULT 'pendiente',
  `observaciones` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `citas`
--

INSERT INTO `citas` (`id`, `paciente_id`, `usuario_id`, `fecha`, `hora`, `examen_id`, `modalidad`, `estado`, `observaciones`, `created_at`, `updated_at`) VALUES
(19, 34, 1, '2026-03-29', '08:00:00', 17, 'presencial', 'pendiente', '', '2026-03-26 01:54:27', '2026-03-26 02:20:29'),
(21, 1, 1, '2026-03-30', '09:00:00', 1, 'presencial', 'pendiente', '', '2026-03-29 17:01:16', '2026-03-29 17:02:03'),
(22, 23, 1, '2026-05-20', '07:15:00', 1, 'presencial', 'pendiente', '', '2026-05-19 23:09:58', '2026-05-19 23:10:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas_examenes`
--

CREATE TABLE `citas_examenes` (
  `id` int(11) NOT NULL,
  `cita_id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `citas_examenes`
--

INSERT INTO `citas_examenes` (`id`, `cita_id`, `examen_id`) VALUES
(119, 19, 17),
(120, 19, 127),
(121, 19, 1),
(123, 21, 1),
(127, 22, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estudios_examenes`
--

CREATE TABLE `estudios_examenes` (
  `id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL,
  `seccion` enum('General','Diferencial','Macroscópico','Microscópico','Químico') NOT NULL DEFAULT 'General',
  `nombre` varchar(255) NOT NULL,
  `unidad` varchar(100) DEFAULT NULL,
  `tipo` enum('numérico','texto','fecha','boolean') DEFAULT 'numérico',
  `rango_referencia` varchar(255) DEFAULT NULL,
  `orden` int(11) DEFAULT '0',
  `activo` tinyint(4) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `estudios_examenes`
--

INSERT INTO `estudios_examenes` (`id`, `examen_id`, `seccion`, `nombre`, `unidad`, `tipo`, `rango_referencia`, `orden`, `activo`, `created_at`, `updated_at`) VALUES
(1, 1, 'General', 'Hemoglobia', 'g/dL', 'numérico', '13.5 - 17.5 (M) / 12.0 - 16.0 (F)', 1, 1, '2026-01-31 19:54:20', '2026-02-12 00:20:49'),
(2, 1, 'General', 'Hematocrito', '%', 'numérico', '41 - 53 (M) / 36 - 46 (F)', 2, 1, '2026-01-31 20:41:23', '2026-02-11 19:47:35'),
(4, 1, 'General', 'VCM', 'fL', 'numérico', '41 - 53 (M) / 36 - 46 (F)', 3, 0, '2026-02-10 10:28:25', '2026-05-19 13:15:04'),
(5, 1, 'General', 'HCM', 'pg', 'numérico', '27 - 32', 4, 0, '2026-02-10 10:31:31', '2026-05-19 13:15:26'),
(6, 1, 'General', 'CHCM', 'g/dL', 'numérico', '32 - 36', 5, 1, '2026-02-10 10:32:33', '2026-02-11 19:49:03'),
(7, 71, 'General', 'Anticuerpos HIV 1/2.', '', 'texto', 'No Reactivo / Reactivo', 1, 1, '2026-02-12 11:49:12', '2026-04-03 09:48:08'),
(8, 46, 'Macroscópico', 'Cantidad', '', 'texto', '', 1, 1, '2026-04-03 03:40:18', '2026-05-19 13:33:04'),
(9, 46, 'Macroscópico', 'Color', '', 'texto', '', 2, 1, '2026-04-03 03:41:42', '2026-05-19 13:33:25'),
(10, 46, 'Macroscópico', 'Aspecto', '', 'texto', '', 3, 1, '2026-04-03 03:42:07', '2026-05-19 13:33:41'),
(11, 46, 'Macroscópico', 'Olor', '', 'texto', '', 4, 1, '2026-04-03 03:42:41', '2026-05-19 13:34:00'),
(12, 46, 'Macroscópico', 'Reacción', '', 'texto', '', 5, 1, '2026-04-03 03:43:13', '2026-05-19 13:34:15'),
(13, 46, 'Macroscópico', 'Densidad', '', 'texto', '', 6, 1, '2026-04-03 03:44:37', '2026-05-19 13:34:29'),
(14, 46, 'Químico', 'Proteínas', '', 'boolean', '', 1, 1, '2026-04-03 03:45:44', '2026-05-19 13:34:43'),
(15, 46, 'Químico', 'Hemoglobina', '', 'boolean', '', 2, 1, '2026-04-03 03:46:28', '2026-05-19 13:35:03'),
(16, 46, 'Químico', 'Glucosa', '', 'boolean', '', 3, 1, '2026-04-03 03:46:59', '2026-05-19 13:35:18'),
(17, 46, 'Químico', 'Pig. Biliares', '', 'boolean', '', 4, 1, '2026-04-03 03:47:31', '2026-05-19 13:35:36'),
(18, 46, 'Químico', 'Acetonas', '', 'boolean', '', 5, 1, '2026-04-03 03:48:06', '2026-05-19 13:35:52'),
(19, 46, 'Químico', 'Nitritos', '', 'numérico', '', 6, 1, '2026-04-03 03:48:41', '2026-05-19 13:36:06'),
(20, 46, 'Microscópico', 'Células Epiteliales', '', 'texto', '', 1, 1, '2026-04-03 03:52:40', '2026-05-19 13:36:19'),
(21, 46, 'Microscópico', 'Bacterias', '', 'texto', '', 2, 1, '2026-04-03 03:53:32', '2026-05-19 13:36:34'),
(22, 46, 'Microscópico', 'Leucocitos', '', 'numérico', '', 3, 1, '2026-04-03 03:54:19', '2026-05-19 13:36:46'),
(23, 46, 'Microscópico', 'Hematies', '', 'numérico', '', 4, 1, '2026-04-03 03:54:48', '2026-05-19 13:36:58'),
(24, 46, 'Microscópico', 'Acumulos Leucocitarios', '', 'texto', '', 5, 1, '2026-04-03 03:56:12', '2026-05-19 13:37:11'),
(25, 46, 'Microscópico', 'Mucina', '', 'texto', '', 6, 1, '2026-04-03 03:56:58', '2026-05-19 13:37:24'),
(26, 46, 'Microscópico', 'Blastoconidias', '', 'texto', '', 7, 1, '2026-04-03 03:57:44', '2026-05-19 13:37:40'),
(27, 46, 'Microscópico', 'Hifas', '', 'texto', '', 8, 1, '2026-04-03 03:58:14', '2026-05-19 13:37:57'),
(28, 46, 'Microscópico', 'Células Redondas', '', 'texto', '', 9, 1, '2026-04-03 03:59:36', '2026-05-19 13:38:09'),
(29, 46, 'Microscópico', 'Cristales Fosfato Triple', '', 'texto', '', 10, 1, '2026-04-03 04:00:12', '2026-05-19 13:41:41'),
(30, 46, 'Microscópico', 'Cilindros Granulosos Finos', '', 'texto', '', 13, 1, '2026-04-03 04:00:44', '2026-05-19 13:44:46'),
(32, 1, 'Diferencial', 'Neutrofilos', '%', 'numérico', '55 - 65%', 1, 1, '2026-04-14 23:12:18', '2026-04-14 23:17:08'),
(33, 1, 'Diferencial', 'Linfocitos', '%', 'numérico', '26 - 30%', 2, 1, '2026-04-14 23:13:16', '2026-04-14 23:17:50'),
(34, 1, 'Diferencial', 'Eosinofilos', '%', 'numérico', '2 - 4%', 3, 1, '2026-04-14 23:14:11', '2026-04-14 23:18:08'),
(35, 1, 'Diferencial', 'Monocitos', '%', 'numérico', '4 - 8%', 4, 1, '2026-04-14 23:14:51', '2026-04-14 23:18:25'),
(36, 1, 'General', 'Plaquetas', 'cel/mm3', 'numérico', '150.000-450.000 cel/mm3', 5, 1, '2026-05-19 13:18:10', '2026-05-19 13:18:10'),
(37, 46, 'Microscópico', 'Celulas Clave', '', 'texto', '', 11, 1, '2026-05-19 13:42:36', '2026-05-19 13:42:36'),
(38, 46, 'Microscópico', 'Cristales de Ácido Urico', '', 'texto', '', 12, 1, '2026-05-19 13:44:06', '2026-05-19 13:44:06'),
(39, 46, 'Microscópico', 'Cilindros Leucocitarios', '', 'texto', '', 14, 1, '2026-05-19 13:45:51', '2026-05-19 13:45:51'),
(40, 158, 'General', 'GLICEMIA', 'mg/dl', 'numérico', '70 – 110mg/dl', 1, 1, '2026-05-19 13:57:01', '2026-05-19 14:32:13'),
(41, 158, 'General', 'COLESTEROL', 'mg/dl', 'numérico', 'Hasta 200mg/dl', 2, 1, '2026-05-19 13:59:18', '2026-05-19 14:32:25'),
(42, 158, 'General', 'TRIGLICERIDOS', 'mg/dl', 'numérico', '30-150mg/dl', 3, 1, '2026-05-19 14:00:35', '2026-05-19 14:32:42'),
(43, 158, 'General', 'HDL', 'mg/dl', 'numérico', '30 – 70mg/dl', 4, 1, '2026-05-19 14:01:20', '2026-05-19 14:01:20'),
(44, 158, 'General', 'LDL', 'mg/dl', 'numérico', 'Hasta 150mg/dl', 5, 1, '2026-05-19 14:02:14', '2026-05-19 14:02:14'),
(45, 158, 'General', 'VLDL', 'mg/dl', 'numérico', 'Hasta 100mg/dl', 6, 1, '2026-05-19 14:07:17', '2026-05-19 14:07:17'),
(46, 158, 'General', 'CREATININA', 'mg/dl', 'numérico', '0.4 – 1.5mg/dl', 7, 1, '2026-05-19 14:21:40', '2026-05-19 14:32:56'),
(47, 158, 'General', 'UREA', 'mg/dl', 'numérico', '10 – 50mg/dl', 8, 1, '2026-05-19 14:22:20', '2026-05-19 14:33:04'),
(48, 158, 'General', 'ÁCIDO  URICO', 'mg/dl', 'numérico', '2.5 – 7.0mg/dl', 9, 1, '2026-05-19 14:23:10', '2026-05-19 14:33:28'),
(49, 158, 'General', 'Bilirrubina Total', 'mg/dl', 'numérico', 'Hasta 1.2 mg/dl', 10, 1, '2026-05-19 14:24:34', '2026-05-19 14:24:34'),
(50, 158, 'General', 'Bilirrubina Directa', 'mg/dl', 'numérico', 'Hasta 0.25mg/dl', 11, 1, '2026-05-19 14:25:40', '2026-05-19 14:25:40'),
(51, 158, 'General', 'Bilirrubina Indirecta', 'mg/dl', 'numérico', 'Hasta 0.5mg/dl', 12, 1, '2026-05-19 14:26:36', '2026-05-19 14:26:36'),
(52, 158, 'General', 'PROTEINAS', 'mg/ dl', 'numérico', '6.3 – 8.5mg/ dl', 13, 1, '2026-05-19 14:27:28', '2026-05-19 14:33:42'),
(53, 158, 'General', 'ALBUMINA', 'mg/dl', 'numérico', '3.5 – 5.1mg/dl', 14, 1, '2026-05-19 14:28:48', '2026-05-19 14:28:48'),
(54, 158, 'General', 'GLOBULINA', 'mg/dl', 'numérico', '2.8 – 3.1mg/dl', 15, 1, '2026-05-19 14:29:26', '2026-05-19 14:29:26'),
(55, 158, 'General', 'R. ALB/GLO.', '', 'numérico', '0.5 – 1.5', 16, 1, '2026-05-19 14:30:27', '2026-05-19 14:30:27'),
(56, 158, 'General', 'GTP', 'U/L', 'numérico', '3 – 44U/L', 17, 1, '2026-05-19 14:31:09', '2026-05-19 14:31:09'),
(57, 158, 'General', 'GTO', 'U/L', 'numérico', '8 – 33U/L', 18, 1, '2026-05-19 14:31:43', '2026-05-19 14:31:43'),
(58, 47, 'Macroscópico', 'Color', '', 'texto', '', 1, 1, '2026-05-19 14:39:54', '2026-05-19 14:39:54'),
(59, 47, 'Macroscópico', 'Olor', '', 'texto', '', 2, 1, '2026-05-19 14:40:22', '2026-05-19 14:40:22'),
(60, 47, 'Macroscópico', 'Aspecto', '', 'texto', '', 3, 1, '2026-05-19 14:40:51', '2026-05-19 14:40:51'),
(61, 47, 'Macroscópico', 'Consistencia', '', 'texto', '', 4, 1, '2026-05-19 14:41:22', '2026-05-19 15:02:07'),
(62, 47, 'Macroscópico', 'Reacción', '', 'texto', '', 5, 1, '2026-05-19 14:41:52', '2026-05-19 14:41:52'),
(63, 47, 'Macroscópico', 'Moco', '', 'texto', '', 6, 1, '2026-05-19 14:42:40', '2026-05-19 14:42:40'),
(64, 47, 'Macroscópico', 'Sangre', '', 'texto', '', 7, 1, '2026-05-19 14:43:03', '2026-05-19 14:43:03'),
(65, 47, 'Macroscópico', 'Restos Alimenticios', '', 'texto', '', 8, 1, '2026-05-19 14:43:36', '2026-05-19 14:43:49'),
(66, 47, 'Microscópico', 'Microbiota Intestinal', '', 'texto', '', 1, 1, '2026-05-19 14:44:25', '2026-05-19 14:44:25'),
(67, 47, 'Microscópico', 'Gránulos de almidón', '', 'texto', '', 2, 1, '2026-05-19 14:44:51', '2026-05-19 14:44:51'),
(68, 47, 'Microscópico', 'Fibras Musculares Digeridas', '', 'texto', '', 3, 1, '2026-05-19 14:45:20', '2026-05-19 14:45:20'),
(69, 47, 'Microscópico', 'Fibras Musculares No Digeridas', '', 'texto', '', 4, 1, '2026-05-19 14:45:49', '2026-05-19 15:02:23'),
(70, 47, 'Microscópico', 'Glóbulos de Grasas', '', 'texto', '', 5, 1, '2026-05-19 14:46:24', '2026-05-19 14:46:24'),
(71, 47, 'Microscópico', 'Blastoconidias y Conidias', '', 'texto', '', 6, 1, '2026-05-19 14:47:17', '2026-05-19 14:47:17'),
(72, 47, 'Microscópico', 'Cristales de Charcot Leyden', '', 'texto', '', 7, 1, '2026-05-19 14:47:42', '2026-05-19 14:47:42'),
(73, 47, 'Microscópico', 'Leucocitos', '', 'texto', '', 8, 1, '2026-05-19 14:48:29', '2026-05-19 14:48:29'),
(74, 47, 'Microscópico', 'Hematíes', '', 'texto', '', 9, 1, '2026-05-19 14:49:03', '2026-05-19 14:49:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examenes`
--

CREATE TABLE `examenes` (
  `id` int(11) NOT NULL,
  `categoria_id` int(11) NOT NULL,
  `nombre` varchar(200) NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `descripcion` text,
  `activo` tinyint(4) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `examenes`
--

INSERT INTO `examenes` (`id`, `categoria_id`, `nombre`, `codigo`, `descripcion`, `activo`, `created_at`, `updated_at`) VALUES
(1, 1, 'HEMATOLOGIA COMPLETA', 'HEM001', NULL, 1, '2025-11-23 20:15:33', '2026-02-11 22:12:23'),
(2, 1, 'PERFIL BASICO', 'HEM002', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(3, 1, 'PERFIL RUTINA', 'HEM003', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(4, 1, 'PERFIL GENERAL', 'HEM004', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(5, 1, 'PERFIL PRE OPERATORIO', 'HEM005', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(6, 1, 'PLAQUETAS', 'HEM006', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(7, 1, 'PT - PTT', 'HEM007', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(8, 1, 'FIBRINOGENO', 'HEM008', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(9, 1, 'VSG', 'HEM009', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(10, 1, 'FROTIS DE SANGRE PERIFERICA', 'HEM010', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(11, 1, 'GRUPO S (TIPIAJE)', 'HEM011', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(12, 1, 'HIERRO SERICO', 'HEM012', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(13, 1, 'SATURACION DE HIERRO', 'HEM013', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(14, 1, 'FERRITINA', 'HEM014', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(15, 1, 'VITAMINA B12', 'HEM015', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(16, 1, 'COCAINA', 'HEM016', NULL, 1, '2025-11-23 20:15:33', '2025-11-23 20:15:33'),
(17, 8, 'MARIHUANA', 'NEU005', '', 1, '2025-11-23 20:15:33', '2026-02-01 05:56:31'),
(18, 2, 'GLICEMIA BASAL', 'QUIM001', '', 1, '2025-11-23 20:17:10', '2026-02-11 21:29:52'),
(19, 2, 'UREA', 'QUIM002', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(20, 2, 'CREATININA', 'QUIM003', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(21, 2, 'COLESTEROL', 'QUIM004', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(22, 2, 'TRIGLICERIDOS', 'QUIM005', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(23, 2, 'ACIDO URICO', 'QUIM006', '', 1, '2025-11-23 20:17:10', '2026-03-28 08:38:50'),
(24, 2, 'CALCIO', 'QUIM007', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(25, 2, 'FOSFORO', 'QUIM008', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(26, 2, 'MAGNESIO', 'QUIM009', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(27, 2, 'TGO (TRANSAMINASA OXALACETICA)', 'QUIM010', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(28, 2, 'TGP (TRANSAMINASA PIRUVICA)', 'QUIM011', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(29, 2, 'BILIRRUBINA TOTAL Y FRACCIONADA', 'QUIM012', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(30, 2, 'PROTEINAS TOTALES Y FRACCIONADAS', 'QUIM013', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(31, 2, 'FOSFATASA ALCALINA', 'QUIM014', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(32, 2, 'LDH (LACTATO DESHIDROGENASA)', 'QUIM015', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(33, 2, 'GGT (GAMMA GLUTAMIL TRANSFERASA)', 'QUIM016', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(34, 2, 'LIPASA', 'QUIM017', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(35, 2, 'AMILASA', 'QUIM018', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(36, 2, 'ELECTROLITOS', 'QUIM019', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(37, 2, 'DEPURACION DE CREATININA', 'QUIM020', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(38, 2, 'CETONEMIA', 'QUIM021', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(39, 2, 'PROCALCITONINA', 'QUIM022', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(40, 2, 'TROPONINA CUANTITATIVA', 'QUIM023', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(41, 2, 'CK (CREATIN QUINASA)', 'QUIM024', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(42, 2, 'CK-MB', 'QUIM025', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(43, 2, 'DIMERO D', 'QUIM026', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(44, 2, 'HOMOCISTEINA', 'QUIM027', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(45, 2, 'PLOMO EN SANGRE', 'QUIM028', NULL, 1, '2025-11-23 20:17:10', '2025-11-23 20:17:10'),
(46, 3, 'ORINA PARCIAL', 'URO001', '', 1, '2025-11-23 20:17:47', '2026-02-11 22:23:35'),
(47, 3, 'EXAMEN DE HECES', 'URO002', NULL, 1, '2025-11-23 20:17:47', '2025-11-23 20:17:47'),
(48, 3, 'LEUCOGRAMA FECAL', 'URO003', NULL, 1, '2025-11-23 20:17:47', '2025-11-23 20:17:47'),
(49, 3, 'AZUCARES REDUCTORES', 'URO004', NULL, 1, '2025-11-23 20:17:47', '2025-11-23 20:17:47'),
(50, 3, 'SANGRE OCULTA EN HECES', 'URO005', NULL, 1, '2025-11-23 20:17:47', '2025-11-23 20:17:47'),
(51, 3, 'SUDAN III', 'URO006', NULL, 1, '2025-11-23 20:17:47', '2025-11-23 20:17:47'),
(52, 3, 'PROTEINURIA EN 24 HORAS', 'URO007', NULL, 1, '2025-11-23 20:17:47', '2025-11-23 20:17:47'),
(53, 3, 'RELACION CALCIO/CREATININA', 'URO008', NULL, 1, '2025-11-23 20:17:47', '2025-11-23 20:17:47'),
(54, 3, 'RELACION ACIDO URICO/CREATININA', 'URO009', NULL, 1, '2025-11-23 20:17:47', '2025-11-23 20:17:47'),
(64, 4, 'PRUEBA DE EMBARAZO (P.E.S.)', 'SERO001', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(65, 4, 'HCG CUANTIFICADA', 'SERO002', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(66, 4, 'PROTEINA C REACTIVA', 'SERO003', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(67, 4, 'FACTOR REUMATOIDE (R.A. TEST)', 'SERO004', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(68, 4, 'ANTIESTREPTOLISINA (A.S.T.O.)', 'SERO005', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(69, 4, 'CELULAS L.E.', 'SERO006', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(70, 4, 'CHAGAS', 'SERO007', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(71, 4, 'HIV', 'SERO008', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(72, 4, 'HIV ELISA', 'SERO009', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(73, 4, 'VDRL', 'SERO010', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(74, 4, 'INMUNOGLOBULINA G (IgG)', 'SERO011', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(75, 4, 'INMUNOGLOBULINA M (IgM)', 'SERO012', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(76, 4, 'INMUNOGLOBULINA A (IgA)', 'SERO013', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(77, 4, 'INMUNOGLOBULINA E (IgE)', 'SERO014', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(78, 4, 'IGA SECRETORA SALIVAL', 'SERO015', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(79, 4, 'HERPES SIMPLE I IgM', 'SERO016', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(80, 4, 'HERPES SIMPLE II IgG', 'SERO017', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(81, 4, 'TOXOPLASMOSIS IgM', 'SERO018', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(82, 4, 'TOXOPLASMOSIS IgG', 'SERO019', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(83, 4, 'CITOMEGALOVIRUS IgM', 'SERO020', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(84, 4, 'CITOMEGALOVIRUS IgG', 'SERO021', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(85, 4, 'DENGUE IgM', 'SERO022', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(86, 4, 'DENGUE IgG', 'SERO023', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(87, 4, 'HELICOBACTER PYLORI IgM', 'SERO024', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(88, 4, 'HELICOBACTER PYLORI IgG', 'SERO025', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(89, 4, 'LEPTOSPIROSIS IgM', 'SERO026', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(90, 4, 'LEPTOSPIROSIS IgG', 'SERO027', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(91, 4, 'VARICELA IgM', 'SERO028', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(92, 4, 'VARICELA IgG', 'SERO029', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(93, 4, 'RUBEOLA IgM', 'SERO030', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(94, 4, 'RUBEOLA IgG', 'SERO031', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(95, 4, 'HEPATITIS A', 'SERO032', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(96, 4, 'HEPATITIS B', 'SERO033', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(97, 4, 'HEPATITIS C', 'SERO034', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(98, 4, 'MULTIVIRAL', 'SERO035', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(99, 4, 'ANTIGENOS FEBRILES', 'SERO036', NULL, 1, '2025-11-23 20:19:22', '2025-11-23 20:19:22'),
(100, 5, 'TIROXINA TOTAL (T4)', 'HORM001', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(101, 5, 'TIROXINA LIBRE (T4L)', 'HORM002', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(102, 5, 'TRIYODOTIRONINA (T3)', 'HORM003', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(103, 5, 'TSH', 'HORM004', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(104, 5, 'TSH ULTRASENSIBLE', 'HORM005', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(105, 5, 'TIROGLOBULINA', 'HORM006', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(106, 5, 'ANTICUERPOS ANTI-TIROGLOBULINA', 'HORM007', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(107, 5, 'ANTICUERPOS ANTI-TPO', 'HORM008', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(108, 5, 'ANCA C', 'HORM009', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(109, 5, 'ANCA P', 'HORM010', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(110, 5, 'ANTICUERPOS ANTICARDIOLIPINA IgM', 'HORM011', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(111, 5, 'ANTICUERPOS ANTICARDIOLIPINA IgG', 'HORM012', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(112, 5, 'ANTICUERPOS ANTIFOSFOLIPIDOS IgG', 'HORM013', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(113, 5, 'ANTICUERPOS ANTI-PEPTIDO CITRULINADO (CCP)', 'HORM014', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(114, 5, 'CORTISOL', 'HORM015', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(115, 5, 'PSA TOTAL', 'HORM016', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(116, 5, 'PSA LIBRE', 'HORM017', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(117, 5, 'INSULINA BASAL', 'HORM018', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(118, 5, 'INSULINA POSTPRANDIAL', 'HORM019', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(119, 5, 'HEMOGLOBINA GLICOSILADA (A1C)', 'HORM020', NULL, 1, '2025-11-23 20:19:42', '2026-02-11 22:13:07'),
(120, 5, 'ESTRADIOL', 'HORM021', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(121, 5, 'ESTRIOL', 'HORM022', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(122, 5, 'ESTROGENOS TOTALES', 'HORM023', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(123, 5, 'HORMONA LUTEINIZANTE (LH)', 'HORM024', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(124, 5, 'HORMONA FOLICULO ESTIMULANTE (FSH)', 'HORM025', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(125, 5, 'PROGESTERONA', 'HORM026', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(126, 5, 'PROLACTINA', 'HORM027', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(127, 5, 'TESTOSTERONA TOTAL', 'HORM028', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(128, 5, 'TESTOSTERONA LIBRE', 'HORM029', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(129, 5, 'HORMONA DE CRECIMIENTO', 'HORM030', NULL, 1, '2025-11-23 20:19:42', '2025-11-23 20:19:42'),
(130, 6, 'ALFAFETOPROTEINA', 'TUM001', NULL, 1, '2025-11-23 20:20:07', '2025-11-23 20:20:07'),
(131, 6, 'ANTIGENO CARCINOEMBRIONARIO (CEA)', 'TUM002', NULL, 1, '2025-11-23 20:20:07', '2025-11-23 20:20:07'),
(132, 6, 'CA 125', 'TUM003', NULL, 1, '2025-11-23 20:20:07', '2025-11-23 20:20:07'),
(133, 6, 'CA 19-9', 'TUM004', NULL, 1, '2025-11-23 20:20:07', '2025-11-23 20:20:07'),
(134, 6, 'CA 15-3', 'TUM005', NULL, 1, '2025-11-23 20:20:07', '2025-11-23 20:20:07'),
(135, 7, 'EXUDADO FARINGEO', 'CULT001', NULL, 1, '2025-11-23 20:20:24', '2025-11-23 20:20:24'),
(136, 7, 'COPROCULTIVO', 'CULT002', NULL, 1, '2025-11-23 20:20:24', '2026-02-12 11:23:23'),
(137, 7, 'UROCULTIVO', 'CULT003', NULL, 1, '2025-11-23 20:20:24', '2025-11-23 20:20:24'),
(138, 7, 'CULTIVO DE SECRECION', 'CULT004', NULL, 1, '2025-11-23 20:20:24', '2025-11-23 20:20:24'),
(139, 7, 'CULTIVO DE ESPUTO', 'CULT005', NULL, 1, '2025-11-23 20:20:24', '2025-11-23 20:20:24'),
(140, 7, 'CULTIVO DE PUNTA DE CATETER', 'CULT006', NULL, 1, '2025-11-23 20:20:24', '2025-11-23 20:20:24'),
(141, 8, 'ACIDO VALPROICO', 'NEU001', NULL, 1, '2025-11-23 20:20:35', '2026-02-16 21:15:31'),
(142, 8, 'FENOBARBITAL', 'NEU002', NULL, 1, '2025-11-23 20:20:35', '2025-11-23 20:20:35'),
(143, 8, 'FENITOINA', 'NEU003', NULL, 1, '2025-11-23 20:20:35', '2025-11-23 20:20:35'),
(144, 8, 'CARBAMAZEPINA', 'NEU004', NULL, 1, '2025-11-23 20:20:35', '2025-11-23 20:20:35'),
(145, 2, 'GLICEMIA POSTPRANDIAL', 'QUIM029', '', 1, '2026-02-11 21:30:28', '2026-02-11 21:30:28'),
(146, 2, 'GLICEMIA POSTCARGA', 'QUIM030', '', 1, '2026-02-11 21:31:36', '2026-02-11 21:31:36'),
(147, 3, 'ORINA DE 24 HRS', 'URO010', '', 1, '2026-02-11 22:26:03', '2026-02-11 22:26:03'),
(155, 3, 'ORINA SEGUNDA', 'URO011', '', 1, '2026-02-11 22:53:59', '2026-02-11 22:53:59'),
(158, 2, 'Química P20', 'QUIM031', 'Metabolismo', 1, '2026-05-19 13:55:04', '2026-05-19 13:55:04');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examen_inventario`
--

CREATE TABLE `examen_inventario` (
  `id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL,
  `inventario_id` int(11) NOT NULL,
  `cantidad_estimada` decimal(10,2) NOT NULL DEFAULT '0.00',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `examen_inventario`
--

INSERT INTO `examen_inventario` (`id`, `examen_id`, `inventario_id`, `cantidad_estimada`, `activo`, `created_at`, `updated_at`) VALUES
(1, 1, 61, '100.00', 1, '2026-03-29 15:16:46', '2026-03-29 15:32:22'),
(5, 71, 61, '0.05', 1, '2026-03-29 15:23:35', '2026-03-29 15:23:35'),
(6, 1, 63, '1.00', 1, '2026-03-29 15:56:34', '2026-03-29 15:56:34'),
(7, 18, 61, '0.50', 1, '2026-03-31 15:42:21', '2026-03-31 15:42:21'),
(8, 4, 61, '0.05', 1, '2026-03-31 15:45:46', '2026-03-31 15:45:46'),
(9, 6, 61, '0.05', 1, '2026-03-31 15:46:46', '2026-03-31 15:46:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `examen_inventario_consumo`
--

CREATE TABLE `examen_inventario_consumo` (
  `id` int(11) NOT NULL,
  `muestra_examen_id` int(11) NOT NULL,
  `resultado_id` int(11) DEFAULT NULL,
  `examen_id` int(11) NOT NULL,
  `inventario_id` int(11) NOT NULL,
  `cantidad_estimada` decimal(10,2) NOT NULL DEFAULT '0.00',
  `cantidad_total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `descuento_inicial_aplicado` tinyint(1) NOT NULL DEFAULT '0',
  `estado` enum('estimado','ajustado') NOT NULL DEFAULT 'estimado',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `examen_inventario_consumo`
--

INSERT INTO `examen_inventario_consumo` (`id`, `muestra_examen_id`, `resultado_id`, `examen_id`, `inventario_id`, `cantidad_estimada`, `cantidad_total`, `descuento_inicial_aplicado`, `estado`, `created_at`, `updated_at`) VALUES
(9, 91, 23, 1, 61, '100.00', '100.00', 1, 'estimado', '2026-04-03 02:15:17', '2026-04-03 02:15:41'),
(10, 91, 23, 1, 63, '1.00', '1.00', 1, 'estimado', '2026-04-03 02:15:17', '2026-04-03 02:15:41'),
(17, 99, 31, 1, 61, '100.00', '100.00', 1, 'estimado', '2026-04-14 20:25:34', '2026-04-14 20:30:28'),
(18, 99, 31, 1, 63, '1.00', '1.00', 1, 'estimado', '2026-04-14 20:25:34', '2026-04-14 20:30:28'),
(19, 101, 30, 1, 61, '100.00', '100.00', 1, 'estimado', '2026-04-14 20:26:17', '2026-05-19 23:05:44'),
(20, 101, 30, 1, 63, '1.00', '1.00', 1, 'estimado', '2026-04-14 20:26:17', '2026-05-19 23:05:44'),
(21, 103, 33, 1, 61, '100.00', '100.00', 1, 'estimado', '2026-05-19 15:11:15', '2026-05-19 15:20:42'),
(22, 103, 33, 1, 63, '1.00', '2.00', 1, 'ajustado', '2026-05-19 15:11:15', '2026-05-19 15:20:42'),
(23, 104, 34, 1, 61, '100.00', '100.00', 1, 'estimado', '2026-05-19 16:50:38', '2026-05-19 16:53:18'),
(24, 104, 34, 1, 63, '1.00', '1.00', 1, 'estimado', '2026-05-19 16:50:38', '2026-05-19 16:53:18');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_passwords`
--

CREATE TABLE `historial_passwords` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `fecha_cambio` datetime DEFAULT CURRENT_TIMESTAMP,
  `intento` int(11) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventario`
--

CREATE TABLE `inventario` (
  `id` int(11) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `nombre_insumo` varchar(150) NOT NULL,
  `id_categoria` int(10) UNSIGNED NOT NULL,
  `id_proveedor` int(11) DEFAULT NULL,
  `unidad_medida` varchar(30) NOT NULL DEFAULT 'Unidad',
  `stock_actual` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock_minimo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock_maximo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `lote` varchar(50) DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `estado` enum('Activo','Inactivo','Vencido') NOT NULL DEFAULT 'Activo',
  `descripcion` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `inventario`
--

INSERT INTO `inventario` (`id`, `codigo`, `nombre_insumo`, `id_categoria`, `id_proveedor`, `unidad_medida`, `stock_actual`, `stock_minimo`, `stock_maximo`, `lote`, `fecha_vencimiento`, `estado`, `descripcion`, `created_at`, `updated_at`) VALUES
(1, 'ORI0001', 'Tiras reactivas', 1, 1, 'Caja', '50.00', '15.00', '120.00', 'ORI-L001', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(2, 'ORI0002', 'Acido sulfosalicilico', 1, 1, 'Frasco', '14.00', '8.00', '40.00', 'ORI-L002', '2028-09-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-31 22:03:33'),
(3, 'ORI0003', 'Reactivo de Roberts', 1, 1, 'Frasco', '18.00', '6.00', '36.00', 'ORI-L003', '2028-10-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(4, 'ORI0004', 'Reactivo de Benedict', 1, 1, 'Frasco', '18.00', '6.00', '36.00', 'ORI-L004', '2028-10-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(5, 'ORI0005', 'Tubo de ensayo', 1, 1, 'Caja', '35.00', '10.00', '70.00', 'ORI-L005', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(6, 'ORI0006', 'Pipeta Pasteur', 1, 1, 'Caja', '30.00', '10.00', '60.00', 'ORI-L006', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(7, 'HEC0001', 'Solucion salina', 2, 1, 'Frasco', '22.00', '8.00', '40.00', 'HEC-L001', '2028-06-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(8, 'HEC0002', 'Solucion de Lugol', 2, 1, 'Frasco', '18.00', '6.00', '36.00', 'HEC-L002', '2028-06-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(9, 'HEC0003', 'Cinta para medir pH', 2, 1, 'Caja', '16.00', '5.00', '30.00', 'HEC-L003', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(10, 'HEC0004', 'Aplicador primavera', 2, 1, 'Caja', '25.00', '8.00', '50.00', 'HEC-L004', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(11, 'SGT0001', 'Tubo para toma de muestra', 3, 1, 'Caja', '25.00', '8.00', '50.00', 'SGT-L001', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(12, 'SGT0002', 'Reactivo PCR', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L002', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(13, 'SGT0003', 'Reactivo RAT', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L003', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(14, 'SGT0004', 'Reactivo ASTO', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L004', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(15, 'SGT0005', 'Reactivo VDRL', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L005', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(16, 'SGT0006', 'Reactivo HIV', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L006', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(17, 'SGT0007', 'Reactivo HCG', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L007', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(18, 'SGT0008', 'Reactivo Helicobacter pylori', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L008', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(19, 'SGT0009', 'Reactivo Monotex', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L009', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(20, 'SGT0010', 'Reactivo Hepatitis A', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L010', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(21, 'SGT0011', 'Reactivo Hepatitis B core', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L011', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(22, 'SGT0012', 'Reactivo Hepatitis C', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L012', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(23, 'SGT0013', 'Reactivo Hepatitis B antigeno de superficie', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L013', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(24, 'SGT0014', 'Reactivo Toxoplasmosis IgM', 3, 1, 'Kit', '8.00', '2.00', '15.00', 'SGT-L014', '2027-11-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(25, 'HMT0001', 'Tubo tapa morada', 4, 1, 'Caja', '30.00', '10.00', '60.00', 'HMT-L001', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(26, 'HMT0002', 'Skalp', 4, 1, 'Caja', '20.00', '6.00', '40.00', 'HMT-L002', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(27, 'HMT0003', 'Liquido de Turk', 4, 1, 'Frasco', '18.00', '6.00', '36.00', 'HMT-L003', '2028-07-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(28, 'HMT0004', 'Oxalato de amonio', 4, 1, 'Frasco', '18.00', '6.00', '36.00', 'HMT-L004', '2028-07-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(29, 'HMT0005', 'Colorante Giemsa', 4, 1, 'Frasco', '18.00', '6.00', '36.00', 'HMT-L005', '2028-07-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(30, 'HMT0006', 'Tubo para microhematocrito', 4, 1, 'Caja', '25.00', '8.00', '50.00', 'HMT-L006', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(31, 'HMT0007', 'Plastilina para sellar tubos', 4, 1, 'Unidad', '10.00', '3.00', '20.00', 'HMT-L007', NULL, 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(32, 'HMT0008', 'Camara de Neubauer', 4, 1, 'Unidad', '3.00', '1.00', '6.00', 'HMT-E001', NULL, 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(33, 'HMT0009', 'Pipeta serologica', 4, 1, 'Caja', '20.00', '6.00', '40.00', 'HMT-L008', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(34, 'HMT0010', 'Pipeta automatica', 4, 1, 'Unidad', '4.00', '1.00', '8.00', 'HMT-E002', NULL, 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(35, 'COG0001', 'Tubo tapa azul', 5, 1, 'Caja', '20.00', '6.00', '40.00', 'COG-L001', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(36, 'COG0002', 'Cloruro de calcio', 5, 1, 'Frasco', '14.00', '5.00', '28.00', 'COG-L002', '2028-06-30', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(37, 'COG0003', 'Reactivo PT', 5, 1, 'Kit', '10.00', '3.00', '20.00', 'COG-L003', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(38, 'COG0004', 'Reactivo PTT', 5, 1, 'Kit', '10.00', '3.00', '20.00', 'COG-L004', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(39, 'QSA0001', 'Reactivo glucosa', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L001', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(40, 'QSA0002', 'Reactivo colesterol', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L002', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(41, 'QSA0003', 'Reactivo glicemia', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L003', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(42, 'QSA0004', 'Reactivo trigliceridos', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L004', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(43, 'QSA0005', 'Reactivo acido urico', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L005', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(44, 'QSA0006', 'Reactivo urea', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L006', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(45, 'QSA0007', 'Reactivo creatinina', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L007', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(46, 'QSA0008', 'Reactivo TGO', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L008', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(47, 'QSA0009', 'Reactivo TGP', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L009', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(48, 'QSA0010', 'Reactivo GGT', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L010', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(49, 'QSA0011', 'Reactivo ALP', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L011', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(50, 'QSA0012', 'Reactivo amilasa', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L012', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(51, 'QSA0013', 'Reactivo lipasa', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L013', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(52, 'QSA0014', 'Reactivo calcio', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L014', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(53, 'QSA0015', 'Reactivo fosforo', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L015', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(54, 'QSA0016', 'Reactivo proteina total', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L016', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(55, 'QSA0017', 'Reactivo albumina', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L017', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(56, 'QSA0018', 'Reactivo bilirrubina total', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L018', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(57, 'QSA0019', 'Reactivo bilirrubina directa', 6, 1, 'Kit', '10.00', '3.00', '20.00', 'QSA-L019', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(58, 'ESP0001', 'Reactivo prueba especial 1', 7, 1, 'Kit', '8.00', '2.00', '16.00', 'ESP-L001', '2027-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-03-28 07:22:42'),
(59, 'MIS0001', 'Lamina portaobjetos', 8, 1, 'Caja', '40.00', '12.00', '80.00', 'VER-L001', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-04-14 23:06:10'),
(60, 'MIS0002', 'Lamina cubreobjetos', 8, 1, 'Caja', '35.00', '10.00', '70.00', 'VER-L002', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-04-14 23:06:16'),
(61, 'MIS0003', 'Alcohol', 8, 1, 'mL', '399.75', '500.00', '1000.00', 'VER-L003', '2028-10-31', 'Activo', '', '2026-03-28 07:22:42', '2026-05-19 14:50:38'),
(62, 'MIS0004', 'Algodon', 8, 1, 'Bolsa', '30.00', '10.00', '60.00', 'VER-L004', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-04-14 23:06:30'),
(63, 'MIS0005', 'Jeringa', 8, 1, 'Unidad', '35.00', '15.00', '90.00', 'VER-L005', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-05-19 14:50:38'),
(64, 'MIS0006', 'Tubo tapa roja', 8, 1, 'Caja', '30.00', '10.00', '60.00', 'VER-L006', '2029-12-31', 'Activo', '', '2026-03-28 07:22:42', '2026-04-14 23:06:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `muestras`
--

CREATE TABLE `muestras` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `cita_id` int(11) DEFAULT NULL,
  `codigo` varchar(50) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `muestras`
--

INSERT INTO `muestras` (`id`, `paciente_id`, `cita_id`, `codigo`, `usuario_id`, `fecha_registro`, `created_at`, `updated_at`) VALUES
(35, 2, NULL, 'FC20260403-0002', 1, '2026-04-03 02:15:17', '2026-04-03 02:15:17', '2026-04-03 02:19:02'),
(38, 30, NULL, 'FC20260414-0002', 1, '2026-04-14 20:25:34', '2026-04-14 20:25:34', '2026-04-14 20:25:34'),
(39, 1, NULL, 'FC20260414-0003', 1, '2026-04-14 20:26:17', '2026-04-14 20:26:17', '2026-05-19 22:23:27'),
(40, 41, NULL, 'FC20260519-0001', 1, '2026-05-19 15:11:15', '2026-05-19 15:11:15', '2026-05-19 15:11:15'),
(41, 1, NULL, 'FC20260519-0002', 1, '2026-05-19 16:50:38', '2026-05-19 16:50:38', '2026-05-19 17:00:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `muestra_examenes`
--

CREATE TABLE `muestra_examenes` (
  `id` int(11) NOT NULL,
  `muestra_id` int(11) NOT NULL,
  `examen_id` int(11) NOT NULL,
  `tipo_muestra` varchar(80) DEFAULT NULL,
  `origen_muestra` varchar(80) DEFAULT 'laboratorio',
  `fecha_recoleccion` datetime DEFAULT NULL,
  `observacion` text,
  `estado` enum('pendiente','procesado','rechazada') DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `muestra_examenes`
--

INSERT INTO `muestra_examenes` (`id`, `muestra_id`, `examen_id`, `tipo_muestra`, `origen_muestra`, `fecha_recoleccion`, `observacion`, `estado`) VALUES
(91, 35, 1, 'Sangre total', 'laboratorio', '2026-04-03 02:15:00', '', ''),
(92, 35, 147, 'Suero', 'laboratorio', '2026-04-03 02:16:00', '', ''),
(99, 38, 1, 'Sangre total', 'laboratorio', '2026-04-14 20:25:00', '', 'procesado'),
(100, 38, 147, 'Sangre total', 'laboratorio', '2026-04-14 20:25:00', '', 'procesado'),
(101, 39, 1, 'Sangre total', 'laboratorio', '2026-04-14 20:26:00', '', 'procesado'),
(103, 40, 1, 'Sangre total', 'laboratorio', '2026-05-19 15:10:00', '', 'procesado'),
(104, 41, 1, 'Sangre total', 'laboratorio', '2026-05-19 16:49:00', '', 'procesado'),
(105, 41, 158, 'Sangre total', 'laboratorio', '2026-05-19 16:50:00', '', 'procesado'),
(106, 41, 46, 'Orinas', 'laboratorio', '2026-05-19 16:50:00', '', 'procesado'),
(107, 41, 47, 'Heces', 'laboratorio', '2026-05-19 16:50:00', '', 'procesado');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pacientes`
--

CREATE TABLE `pacientes` (
  `id` int(11) NOT NULL,
  `tipo_persona` enum('Venezolano','Extranjero','Jurídico','Pasaporte','Menor sin cédula') NOT NULL DEFAULT 'Venezolano',
  `cedula` varchar(20) NOT NULL,
  `cedula_representante` varchar(20) DEFAULT NULL,
  `nombre` varchar(120) NOT NULL,
  `apellido` varchar(120) NOT NULL,
  `genero` enum('Masculino','Femenino','Otro') NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `edad` int(11) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `direccion` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `usuario_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `pacientes`
--

INSERT INTO `pacientes` (`id`, `tipo_persona`, `cedula`, `cedula_representante`, `nombre`, `apellido`, `genero`, `fecha_nacimiento`, `edad`, `telefono`, `email`, `direccion`, `created_at`, `updated_at`, `usuario_id`) VALUES
(1, 'Venezolano', '30542925', NULL, 'German', 'Silva', 'Masculino', '2003-01-06', 23, '04128936611', 'germanasilvaaular@gmail.com', 'Calle El Saman CJ Marlene Ortiz Nro. 8 A', '2025-11-16 13:34:59', '2026-04-03 07:04:59', 1),
(2, 'Venezolano', '29890935', NULL, 'Abraham', 'Mendez', 'Masculino', '2002-09-02', 23, '04127774309', 'abrahammendezrisquez@gmail.com', 'Barrio San Carlos', '2025-11-16 14:24:59', '2026-02-11 13:17:46', 1),
(4, 'Venezolano', '25708755', NULL, 'Fabiola', 'Aular', 'Femenino', '1994-04-27', 31, '04243115148', 'fabiolazaret07@gmail.com', 'Los Samanes', '2025-11-16 15:01:24', '2026-02-11 13:17:46', 1),
(5, 'Venezolano', '31819205', NULL, 'Arianny', 'Gonzalez', 'Femenino', '2006-11-17', 19, '04128936611', 'ariannydvgp@gmail.com', 'Palo negro', '2025-11-16 15:03:17', '2026-02-11 13:17:46', 1),
(9, 'Venezolano', '31755529', NULL, 'Alejandra', 'Perez', 'Masculino', '0000-00-00', 19, '04243844732', 'alejandra@gmail.com', 'Calle El Saman CJ Marlene Ortiz Nro. 8 A', '2025-11-16 23:43:45', '2026-02-11 13:17:46', 1),
(19, 'Venezolano', '31894026', NULL, 'Dilia', 'Perez Aular', 'Femenino', '2004-07-14', 21, '04243844732', 'dilia@gmail.com', 'Calle El Saman CJ Marlene Ortiz Nro. 8 A', '2025-11-17 00:28:03', '2026-02-11 13:17:46', 1),
(23, 'Venezolano', '31158546', NULL, 'Victor', 'Gutierrez', 'Masculino', '2006-01-18', 19, '04124860828', 'victorgutierrez005@gmail.com', 'Santa Rita', '2025-11-18 21:03:45', '2026-02-11 13:17:46', 1),
(24, 'Venezolano', '12169670', NULL, 'Nora', 'Poveda', 'Femenino', '1976-02-07', 50, '04127532956', 'norapoveda021713@gmail.com', 'Palo Negro La Pica Casa Nro 22 -A', '2025-11-23 18:10:00', '2026-03-29 16:49:04', 1),
(25, 'Venezolano', '18176078', NULL, 'Dayana', 'Suarez', 'Femenino', '1986-10-01', 39, '04144455439', 'victorgutierrez005@gmail.com', 'maracay, calle carabobo', '2025-11-24 15:15:40', '2026-02-11 13:17:46', 1),
(26, 'Venezolano', '13780965', NULL, 'Luis', 'Aponte', 'Masculino', '1980-01-01', 45, '04128936611', 'luis@gmail.com', 'Barrio la coromoto', '2025-12-08 14:28:52', '2026-02-11 13:17:46', 1),
(28, 'Venezolano', '31158342', NULL, 'Agujas', 'Extrada', 'Masculino', '2006-01-18', 20, '04144455439', 'fasdfasd@fadfa', '', '2026-01-24 09:24:41', '2026-02-11 13:17:46', 1),
(29, 'Venezolano', '14576701', NULL, 'Alejandrina', 'Aular Moreno', 'Femenino', '1980-01-27', 46, '04128936611', 'aaularmoreno@gmail.com', 'Calle El Saman CJ Marlene Ortiz Nro. 8 A Barrio San Carlos', '2026-02-01 00:16:28', '2026-02-11 13:17:46', 1),
(30, 'Venezolano', '30351443', NULL, 'Jose', 'Caceres', 'Masculino', '2004-06-11', 21, '04128936611', 'jose@gmail.com', 'San José', '2026-02-10 01:49:20', '2026-02-11 13:17:46', 1),
(31, 'Venezolano', '125445234', NULL, 'Jose', 'Guerra', 'Masculino', '1980-01-23', 46, '04123479127', 'JoseAlber@gmail.com', 'maracay, santa rita', '2026-02-16 23:31:29', '2026-02-16 23:31:29', 1),
(33, 'Menor sin cédula', '305429251', NULL, 'Carmen', 'Silva', 'Femenino', '2024-01-16', 2, '04128936611', 'galesaular@gmail.com', 'Calle El Saman CJ Marlene Ortiz Nro. 8 A', '2026-03-25 16:22:04', '2026-03-25 18:13:00', 1),
(34, 'Menor sin cédula', '305429252', NULL, 'Josue', 'Silva', 'Masculino', '2025-07-16', 0, '04128936611', 'galesaular@gmail.com', 'Calle El Saman CJ Marlene Ortiz Nro. 8 A', '2026-03-25 16:24:52', '2026-03-25 18:13:03', 1),
(35, 'Menor sin cédula', '305429253', '30542925', 'Aura', 'Silva', 'Femenino', '2026-01-25', 0, '04128936611', 'galesaular@gmail.com', 'Calle El Saman CJ Marlene Ortiz Nro. 8 A', '2026-03-25 18:31:25', '2026-03-25 18:32:39', 1),
(36, 'Menor sin cédula', '317555291', '31755529', 'Gema', 'Perez', 'Femenino', '2022-09-22', 3, '04128936611', 'aaularmoreno@gmail.com', 'Barrio San Carlos', '2026-03-26 00:50:47', '2026-03-26 00:50:47', 1),
(37, 'Menor sin cédula', '145767011', '14576701', 'Gema', 'Perez', 'Femenino', '2022-09-22', 3, '04128936611', 'aaularmoreno@gmail.com', '', '2026-03-29 16:38:52', '2026-03-29 17:06:20', 1),
(38, 'Menor sin cédula', '257087551', '25708755', 'Zaret', 'Aular', 'Femenino', '2025-12-10', 0, '04243115148', 'fabiola@gmail.com', 'Los Samanes', '2026-03-29 17:05:38', '2026-03-29 17:05:38', 1),
(39, 'Venezolano', '34182707', NULL, 'Marlon', 'Ramos', 'Masculino', '2011-03-30', 15, '04128923512', 'execanelitafncs@gmail.com', 'San Jose', '2026-04-03 05:20:19', '2026-04-03 05:24:38', 1),
(40, 'Menor sin cédula', '305429254', '30542925', 'junior', 'aular', 'Masculino', '2025-10-02', 0, '', 'laboratoriofuertecastillo@gmail.com', 'san carlos', '2026-05-19 15:06:07', '2026-05-19 15:06:07', 1),
(41, 'Venezolano', '13517816', NULL, 'deisys', 'castillo', 'Femenino', '1979-01-26', 47, '04128956893', 'laboratoriofuertecastillo@gmail.com', '', '2026-05-19 15:08:28', '2026-05-19 15:08:28', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `id` int(11) NOT NULL,
  `nombre_proveedor` varchar(150) NOT NULL,
  `tipo_rif` enum('Juridico','Gubernamental','Comunal','Pasaporte','Venezolano','Extranjero') DEFAULT NULL,
  `rif` varchar(20) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `direccion` text,
  `venta` enum('Al mayor','Al detal') NOT NULL DEFAULT 'Al detal',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `proveedores`
--

INSERT INTO `proveedores` (`id`, `nombre_proveedor`, `tipo_rif`, `rif`, `telefono`, `email`, `direccion`, `venta`, `created_at`, `updated_at`) VALUES
(1, 'E B Fuerte Castillo', 'Venezolano', '305429259', '04128936611', 'laboratorio_fuerte_castillo@gmail.com', 'Calle El Saman', 'Al detal', '2026-03-28 02:00:59', '2026-03-31 15:24:20');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resultados`
--

CREATE TABLE `resultados` (
  `id` int(11) NOT NULL,
  `muestra_id` int(11) NOT NULL,
  `usuario_analista_id` int(11) NOT NULL,
  `usuario_validador_id` int(11) DEFAULT NULL,
  `observaciones` text,
  `estado` enum('pendiente','procesado','rechazado','validado','entregado') NOT NULL DEFAULT 'pendiente',
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_validacion` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `resultados`
--

INSERT INTO `resultados` (`id`, `muestra_id`, `usuario_analista_id`, `usuario_validador_id`, `observaciones`, `estado`, `fecha_registro`, `fecha_validacion`, `created_at`, `updated_at`) VALUES
(23, 35, 1, 1, 'muestra_examen_id:91', 'entregado', '2026-04-03 02:15:41', '2026-04-03 02:15:52', '2026-04-03 02:15:41', '2026-04-03 02:53:35'),
(24, 35, 1, 1, 'muestra_examen_id:92', 'entregado', '2026-04-03 02:17:48', '2026-04-03 02:18:18', '2026-04-03 02:17:48', '2026-04-03 02:53:35'),
(30, 39, 1, 1, 'muestra_examen_id:101', 'entregado', '2026-05-19 23:05:44', '2026-05-19 23:05:58', '2026-04-14 20:29:36', '2026-05-19 17:06:29'),
(31, 38, 1, 1, 'muestra_examen_id:99', 'entregado', '2026-04-14 20:30:28', '2026-04-14 20:44:02', '2026-04-14 20:30:28', '2026-04-14 20:44:50'),
(32, 38, 1, 1, 'muestra_examen_id:100', 'entregado', '2026-04-14 20:43:38', '2026-04-14 20:44:08', '2026-04-14 20:38:58', '2026-04-14 20:44:50'),
(33, 40, 1, 1, 'muestra_examen_id:103 | nota_validador:sde observaron presencia de microplaquetas.', 'entregado', '2026-05-19 15:20:41', '2026-05-19 15:22:18', '2026-05-19 15:20:41', '2026-05-19 15:29:27'),
(34, 41, 1, 1, 'muestra_examen_id:104', 'validado', '2026-05-19 16:53:17', '2026-05-19 17:06:06', '2026-05-19 16:53:17', '2026-05-19 17:06:06'),
(35, 41, 1, 1, 'muestra_examen_id:105', 'validado', '2026-05-19 16:55:07', '2026-05-19 17:06:09', '2026-05-19 16:55:07', '2026-05-19 17:06:09'),
(36, 41, 1, 1, 'muestra_examen_id:106', 'validado', '2026-05-19 17:00:05', '2026-05-19 17:06:13', '2026-05-19 17:00:05', '2026-05-19 17:06:13'),
(37, 41, 1, 1, 'muestra_examen_id:107', 'validado', '2026-05-19 17:05:10', '2026-05-19 17:06:17', '2026-05-19 17:05:10', '2026-05-19 17:06:17');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resultados_detalles`
--

CREATE TABLE `resultados_detalles` (
  `id` int(11) NOT NULL,
  `resultado_id` int(11) NOT NULL,
  `estudio_id` int(11) NOT NULL,
  `valor` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `resultados_detalles`
--

INSERT INTO `resultados_detalles` (`id`, `resultado_id`, `estudio_id`, `valor`) VALUES
(205, 23, 1, '13.5'),
(206, 23, 2, '45'),
(207, 23, 4, '56'),
(208, 23, 5, '28'),
(209, 23, 6, '33'),
(210, 24, 8, 'Normal'),
(211, 24, 9, 'Amarillo'),
(212, 24, 10, 'Lig. Turbio'),
(213, 24, 11, 'Suis generis'),
(214, 24, 12, 'Acida(5)'),
(215, 24, 13, '1020'),
(216, 24, 20, 'Escasa'),
(217, 24, 21, 'Moderada'),
(218, 24, 22, '1-3'),
(219, 24, 23, '3-5'),
(220, 24, 24, '----------'),
(221, 24, 25, 'Escasa'),
(222, 24, 26, '----------'),
(223, 24, 27, '----------'),
(224, 24, 28, '----------'),
(225, 24, 29, '----------'),
(226, 24, 30, '----------'),
(227, 24, 14, 'Positivo(+)'),
(228, 24, 15, 'Positivo(+)'),
(229, 24, 16, 'Negativo'),
(230, 24, 17, 'Negativo'),
(231, 24, 18, 'Negativo'),
(232, 24, 19, 'Negativo'),
(326, 31, 32, '55'),
(327, 31, 33, '26'),
(328, 31, 34, '3'),
(329, 31, 35, '5'),
(330, 31, 1, '223'),
(331, 31, 2, '4'),
(332, 31, 4, '4'),
(333, 31, 5, '4'),
(334, 31, 6, '7'),
(376, 32, 8, 'Normal'),
(377, 32, 9, 'Amarillo'),
(378, 32, 10, 'Lig. Turbio'),
(379, 32, 11, 'Suis generis'),
(380, 32, 12, 'Acida(5)'),
(381, 32, 13, '1020'),
(382, 32, 20, 'Escasa'),
(383, 32, 21, 'Moderada'),
(384, 32, 22, '1-3'),
(385, 32, 23, '3-5'),
(386, 32, 24, '----------'),
(387, 32, 25, 'Escasa'),
(388, 32, 26, '----------'),
(389, 32, 27, '----------'),
(390, 32, 28, '----------'),
(391, 32, 29, '----------'),
(392, 32, 30, '----------'),
(393, 32, 14, 'Positivo(+)'),
(394, 32, 15, 'Positivo(+)'),
(395, 32, 16, 'Negativo'),
(396, 32, 17, 'Negativo'),
(397, 32, 18, 'Negativo'),
(398, 32, 19, 'Negativo'),
(408, 30, 32, '55'),
(409, 30, 33, '26'),
(410, 30, 34, '3'),
(411, 30, 35, '5'),
(412, 30, 1, '2'),
(413, 30, 2, '45'),
(414, 30, 4, '4'),
(415, 30, 5, '5'),
(416, 30, 6, '2237'),
(417, 33, 32, '65'),
(418, 33, 33, '32'),
(419, 33, 34, '3'),
(420, 33, 35, '0'),
(421, 33, 1, '12.5'),
(422, 33, 2, '39.0'),
(423, 33, 6, '32.1'),
(424, 33, 36, '265.000'),
(425, 34, 32, '86'),
(426, 34, 33, '12'),
(427, 34, 34, '2'),
(428, 34, 35, '---'),
(429, 34, 1, '11.7'),
(430, 34, 2, '37.5'),
(431, 34, 6, '31.2'),
(432, 34, 36, '275.000'),
(433, 35, 40, '76'),
(434, 35, 41, '150'),
(435, 35, 42, '90'),
(436, 35, 43, '49'),
(437, 35, 44, '83'),
(438, 35, 45, '19'),
(439, 35, 46, '0.9'),
(440, 35, 47, '27'),
(441, 35, 48, '6.0'),
(442, 35, 49, '0.58'),
(443, 35, 50, '0.18'),
(444, 35, 51, '0.40'),
(445, 35, 52, '6.67'),
(446, 35, 53, '3.46'),
(447, 35, 54, '3.21'),
(448, 35, 55, '1.07'),
(449, 35, 56, '31'),
(450, 35, 57, '26'),
(451, 36, 8, 'Normal'),
(452, 36, 9, 'Amarillo'),
(453, 36, 10, 'Turbio'),
(454, 36, 11, 'Normal'),
(455, 36, 12, 'Acida (5)'),
(456, 36, 13, '1.030'),
(457, 36, 20, 'Moderadas'),
(458, 36, 21, 'Moderadas'),
(459, 36, 22, '4-5 | xc'),
(460, 36, 23, '4-6 | xc'),
(461, 36, 24, '-----'),
(462, 36, 25, 'Moderada'),
(463, 36, 26, '-----'),
(464, 36, 27, '-----'),
(465, 36, 28, '----- |  xc'),
(466, 36, 29, '-----'),
(467, 36, 37, '-----'),
(468, 36, 38, '-----'),
(469, 36, 30, '----- | xc'),
(470, 36, 39, '-----'),
(471, 36, 14, 'Negativo'),
(472, 36, 15, 'Negativo'),
(473, 36, 16, 'Negativo'),
(474, 36, 17, 'Negativo'),
(475, 36, 18, 'Negativo'),
(476, 36, 19, 'Negativo'),
(477, 37, 58, 'Amarillo'),
(478, 37, 59, 'Fétida'),
(479, 37, 60, 'Heterogéneo'),
(480, 37, 61, 'Blanda'),
(481, 37, 62, 'Acida'),
(482, 37, 63, 'Moderado'),
(483, 37, 64, 'Ausente'),
(484, 37, 65, 'Presentes'),
(485, 37, 66, 'DISMINUIDA'),
(486, 37, 67, 'MODERADOS'),
(487, 37, 68, '-----'),
(488, 37, 69, '-----'),
(489, 37, 70, '-----'),
(490, 37, 71, 'GEMANTES ABUNDANTES'),
(491, 37, 72, '-----'),
(492, 37, 73, '8 – 10 | xc'),
(493, 37, 74, '2 - 4 | xc');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre`, `created_at`, `updated_at`) VALUES
(1, 'Administrador', '2025-11-16 00:08:50', '2025-11-16 00:08:50'),
(2, 'Recepcionista', '2025-11-16 00:08:50', '2025-11-16 00:08:50'),
(3, 'Técnico', '2025-11-16 00:08:50', '2025-11-16 00:08:50');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_usuario`
--

CREATE TABLE `sesiones_usuario` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `token_sesion` varchar(255) DEFAULT NULL,
  `direccion_ip` varchar(50) DEFAULT NULL,
  `agente_usuario` text,
  `fecha_inicio` datetime DEFAULT CURRENT_TIMESTAMP,
  `ultima_actividad` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_expiracion` datetime DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `sesiones_usuario`
--

INSERT INTO `sesiones_usuario` (`id`, `usuario_id`, `token_sesion`, `direccion_ip`, `agente_usuario`, `fecha_inicio`, `ultima_actividad`, `fecha_expiracion`, `fecha_cierre`, `activa`) VALUES
(1, 1, 'l9mrf4ftf4b1cfvtacrdcbaff4', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-26 15:47:25', '2026-04-26 15:48:20', '2026-04-26 23:47:25', '2026-04-26 15:48:20', 0),
(2, 1, 'ajq486q37fd7tchmev7g0uhg2v', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-26 15:50:24', '2026-04-26 16:03:39', '2026-04-26 23:50:24', '2026-04-26 16:03:39', 0),
(3, 2, 'ngiep3d7mkra30hv0qj5tfonkd', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-26 16:05:48', '2026-04-26 16:06:48', '2026-04-27 00:05:48', '2026-04-26 16:06:48', 0),
(4, 2, 'beil9ufu2l0p5l9n29i886u7jg', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-26 16:07:13', '2026-04-26 16:09:15', '2026-04-27 00:07:13', '2026-04-26 16:09:15', 0),
(5, 1, 'nnke0i107li1e2m0sr0tecfrpn', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-26 16:10:19', '2026-04-26 17:10:58', '2026-04-27 00:10:19', '2026-04-26 17:10:58', 0),
(6, 2, 'n7prlqcesg5n6lsoaunq9vhqvv', '192.168.1.101', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.4 Mobile/15E148 Safari/604.1', '2026-04-26 16:35:05', '2026-04-26 16:36:24', '2026-04-27 00:35:05', '2026-04-26 16:36:24', 0),
(7, 1, 'i14pcbnff4soom7lfm8add6cr9', '192.168.1.101', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.4 Mobile/15E148 Safari/604.1', '2026-04-26 16:36:37', '2026-04-26 16:38:29', '2026-04-27 00:36:37', '2026-04-26 16:38:29', 0),
(8, 1, '5e1imo72cvjn4masg181oh3arr', '192.168.1.101', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.4 Mobile/15E148 Safari/604.1', '2026-04-26 16:46:56', '2026-04-26 16:47:37', '2026-04-27 00:46:56', '2026-04-26 16:47:37', 0),
(9, 2, '4q72ghu2u63i1ihhm6qkjvusqi', '192.168.1.101', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.4 Mobile/15E148 Safari/604.1', '2026-04-26 16:47:48', '2026-04-26 16:48:00', '2026-04-27 00:47:48', '2026-04-26 16:48:00', 0),
(10, 2, '9tj0gu5baaqd7ik988373jghvv', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-26 17:52:24', '2026-04-26 20:58:41', '2026-04-27 01:52:24', '2026-04-26 20:58:41', 0),
(11, 2, 'rekbi006h025s9oqvt41c9d4s1', '192.168.1.101', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.4 Mobile/15E148 Safari/604.1', '2026-04-26 20:56:09', '2026-04-26 20:56:16', '2026-04-27 04:56:09', '2026-04-26 20:56:16', 0),
(12, 1, '6iappcf4mj34fc5ati1l1ec842', '192.168.1.101', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.4 Mobile/15E148 Safari/604.1', '2026-04-26 20:56:27', '2026-04-26 20:58:21', '2026-04-27 04:56:27', '2026-04-26 20:58:21', 0),
(13, 1, '2t6q9rqmfppm18vnenbdarsg0i', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-26 21:00:34', '2026-04-26 21:58:39', '2026-04-27 05:00:34', '2026-04-26 21:58:39', 0),
(14, 1, 'kg0c7p4vbn05a1b7f4p7a7mlkb', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-26 22:36:15', '2026-04-26 22:37:21', '2026-04-27 06:36:15', '2026-04-26 22:37:21', 0),
(15, 1, '7dc3653njbb3qeq4621gu3hqeu', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-05-01 13:55:17', '2026-05-02 20:26:14', '2026-05-01 21:55:17', '2026-05-02 20:26:14', 0),
(16, 1, 'hu7ak7cncig4opehrpm99ob2am', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-18 01:08:17', '2026-05-18 01:44:13', '2026-05-18 09:08:17', '2026-05-18 01:44:13', 0),
(17, 1, '73pk4t3r2m9ueopvo7n3pha8eo', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-18 01:44:53', '2026-05-18 01:44:53', '2026-05-18 09:44:53', NULL, 1),
(18, 1, 'bvjt5foi8g7h39pgg251sob2c0', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-18 01:44:53', '2026-05-18 01:45:43', '2026-05-18 09:44:53', '2026-05-18 01:45:43', 0),
(19, 1, 'dtem414frggtl8vdcrkrvuojp7', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-19 19:27:25', '2026-05-19 22:56:27', '2026-05-20 03:27:25', '2026-05-19 22:56:27', 0),
(20, 2, '3lo285b7ambusam9bcmlrc0ajn', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-19 22:56:44', '2026-05-19 22:59:14', '2026-05-20 06:56:44', '2026-05-19 22:59:14', 0),
(21, 3, 'nmfk2vdtrmo1el6s2oe9378c8u', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-19 22:59:26', '2026-05-19 22:59:45', '2026-05-20 06:59:26', '2026-05-19 22:59:45', 0),
(22, 1, 'bj0cmbefolthsam9pagjtt23lc', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-19 23:02:19', '2026-05-19 23:12:13', '2026-05-20 07:02:19', '2026-05-19 23:12:13', 0),
(23, 1, 'ge9kvlilrvci6r8od5ksv491qk', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/109.0.0.0 Safari/537.36', '2026-05-19 17:10:16', '2026-05-19 17:10:16', '2026-05-19 19:10:16', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `id_rol` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `usuario` varchar(80) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  `pregunta1` varchar(255) DEFAULT NULL,
  `respuesta1` varchar(255) DEFAULT NULL,
  `pregunta2` varchar(255) DEFAULT NULL,
  `respuesta2` varchar(255) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `token_expiracion` datetime DEFAULT NULL,
  `estatus` tinyint(4) DEFAULT '1',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `intentos_fallidos` int(11) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `id_rol`, `nombre`, `usuario`, `email`, `password`, `fecha_registro`, `pregunta1`, `respuesta1`, `pregunta2`, `respuesta2`, `reset_token`, `token_expiracion`, `estatus`, `updated_at`, `intentos_fallidos`) VALUES
(1, 1, 'Deisys Castillos', 'Admin', 'laboratoriofuertecastillo@gmail.com', '$2y$10$azIdw9l4KEjm1oYjtPgXZOqVzVC4Ixb/E6zWXPesTs7ufG67rHJhy', '2025-11-16 00:12:55', '¿En qué ciudad naciste?', '$2y$10$lBbkXoq9IkWwSEz/sYKDYu5Zqs8nmEl5fz6bfz/6Wp4wxLb/7L0Bi', '¿Cuál es el nombre de tu primer escuela?', '$2y$10$KwgpHa0uInKFMJcwSf1pG.CI2o8m.a8dkCYR2aEGsxOfa8GB8IQUq', NULL, NULL, 1, '2026-05-19 22:55:19', 0),
(2, 2, 'German Silva Aular', 'recepcionista', 'galesaular@gmail.com', '$2y$10$9TwHyxUZ8NsCJgD881gzI./2HNFlouUI88lyum47FrdKBTIjbWhnm', '2025-11-16 00:32:08', '¿En qué ciudad naciste?', '$2y$10$gOsf29D9.fStBLEsBaepjuZyyHQgvh8O4c9YafVYW4sgE/Y6Hx0ka', '¿Cuál es tu deporte favorito?', '$2y$10$JSHpLl9CqixwEqvA.UR6fuCBj2L2IhrbkWkajGHGkpB1EeKlll.tG', NULL, NULL, 1, '2026-05-19 23:01:34', 0),
(3, 3, 'Victor Gutierrez', 'tecnico', 'victorgutierrez005@gmail.com', '$2y$10$aUrHjPEpu/xm9pQ9Vq2WrOvK6RT/HvE8wcsvxtahcfZk0HXtUJrIe', '2025-11-16 13:27:28', '¿En qué ciudad naciste?', '$2y$10$qrNNvbv2OLdbmTPphtmVYuuYIFar/t.A1g.UhPnCryzvU7kURUVLC', '¿Cuál es tu ciudad favorita?', '$2y$10$mn0H9GSEDbBZx.9Dr2MpBuGex5KHz/nTlF3hC8l5/Y0UI4rQ5swGi', '928930', '2025-12-04 17:09:58', 1, '2026-05-19 22:55:45', 0);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_aud_fecha` (`fecha`),
  ADD KEY `idx_aud_usuario_fecha` (`usuario_id`,`fecha`),
  ADD KEY `idx_aud_modulo_fecha` (`modulo`,`fecha`),
  ADD KEY `idx_aud_accion_fecha` (`accion`,`fecha`),
  ADD KEY `idx_aud_entidad` (`entidad`,`entidad_id`),
  ADD KEY `idx_aud_estado_fecha` (`estado`,`fecha`);

--
-- Indices de la tabla `categorias_analisis`
--
ALTER TABLE `categorias_analisis`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `categorias_inventario`
--
ALTER TABLE `categorias_inventario`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD UNIQUE KEY `uq_categorias_codigo` (`codigo`);

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `examen_id` (`examen_id`);

--
-- Indices de la tabla `citas_examenes`
--
ALTER TABLE `citas_examenes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cita_id` (`cita_id`),
  ADD KEY `examen_id` (`examen_id`);

--
-- Indices de la tabla `estudios_examenes`
--
ALTER TABLE `estudios_examenes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_estudio_examen` (`examen_id`);

--
-- Indices de la tabla `examenes`
--
ALTER TABLE `examenes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `categoria_id` (`categoria_id`);

--
-- Indices de la tabla `examen_inventario`
--
ALTER TABLE `examen_inventario`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_examen_inventario` (`examen_id`,`inventario_id`),
  ADD KEY `idx_examen_inventario_inventario` (`inventario_id`);

--
-- Indices de la tabla `examen_inventario_consumo`
--
ALTER TABLE `examen_inventario_consumo`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_consumo_muestra_impl` (`muestra_examen_id`,`inventario_id`),
  ADD KEY `idx_consumo_resultado` (`resultado_id`),
  ADD KEY `idx_consumo_examen` (`examen_id`),
  ADD KEY `idx_consumo_inventario` (`inventario_id`);

--
-- Indices de la tabla `historial_passwords`
--
ALTER TABLE `historial_passwords`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario_fecha` (`usuario_id`,`fecha_cambio`);

--
-- Indices de la tabla `inventario`
--
ALTER TABLE `inventario`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_inventario_codigo` (`codigo`),
  ADD KEY `idx_inventario_categoria` (`id_categoria`),
  ADD KEY `idx_inventario_proveedor` (`id_proveedor`);

--
-- Indices de la tabla `muestras`
--
ALTER TABLE `muestras`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `fk_muestra_paciente` (`paciente_id`),
  ADD KEY `fk_muestra_cita` (`cita_id`),
  ADD KEY `fk_muestra_usuario` (`usuario_id`);

--
-- Indices de la tabla `muestra_examenes`
--
ALTER TABLE `muestra_examenes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_muestra_examenes_muestra` (`muestra_id`),
  ADD KEY `fk_muestra_examenes_examen` (`examen_id`);

--
-- Indices de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cedula` (`cedula`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `idx_cedula_representante` (`cedula_representante`);

--
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_proveedores_rif` (`rif`),
  ADD KEY `idx_proveedores_nombre` (`nombre_proveedor`);

--
-- Indices de la tabla `resultados`
--
ALTER TABLE `resultados`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_resultado_muestra` (`muestra_id`),
  ADD KEY `fk_resultado_analista` (`usuario_analista_id`),
  ADD KEY `fk_resultado_validador` (`usuario_validador_id`);

--
-- Indices de la tabla `resultados_detalles`
--
ALTER TABLE `resultados_detalles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_res_det_cabecera` (`resultado_id`),
  ADD KEY `fk_res_det_estudio` (`estudio_id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `sesiones_usuario`
--
ALTER TABLE `sesiones_usuario`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sesiones_usuario_usuario_id` (`usuario_id`),
  ADD KEY `idx_sesiones_usuario_activa` (`activa`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_usuario_rol` (`id_rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditoria`
--
ALTER TABLE `auditoria`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=304;

--
-- AUTO_INCREMENT de la tabla `categorias_analisis`
--
ALTER TABLE `categorias_analisis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `categorias_inventario`
--
ALTER TABLE `categorias_inventario`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `citas_examenes`
--
ALTER TABLE `citas_examenes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

--
-- AUTO_INCREMENT de la tabla `estudios_examenes`
--
ALTER TABLE `estudios_examenes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT de la tabla `examenes`
--
ALTER TABLE `examenes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=159;

--
-- AUTO_INCREMENT de la tabla `examen_inventario`
--
ALTER TABLE `examen_inventario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `examen_inventario_consumo`
--
ALTER TABLE `examen_inventario_consumo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT de la tabla `historial_passwords`
--
ALTER TABLE `historial_passwords`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `inventario`
--
ALTER TABLE `inventario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT de la tabla `muestras`
--
ALTER TABLE `muestras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT de la tabla `muestra_examenes`
--
ALTER TABLE `muestra_examenes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=108;

--
-- AUTO_INCREMENT de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `resultados`
--
ALTER TABLE `resultados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT de la tabla `resultados_detalles`
--
ALTER TABLE `resultados_detalles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=494;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `sesiones_usuario`
--
ALTER TABLE `sesiones_usuario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD CONSTRAINT `fk_auditoria_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`),
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`examen_id`) REFERENCES `examenes` (`id`);

--
-- Filtros para la tabla `citas_examenes`
--
ALTER TABLE `citas_examenes`
  ADD CONSTRAINT `citas_examenes_ibfk_1` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citas_examenes_ibfk_2` FOREIGN KEY (`examen_id`) REFERENCES `examenes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `estudios_examenes`
--
ALTER TABLE `estudios_examenes`
  ADD CONSTRAINT `fk_estudio_examen` FOREIGN KEY (`examen_id`) REFERENCES `examenes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `examenes`
--
ALTER TABLE `examenes`
  ADD CONSTRAINT `examenes_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_analisis` (`id`);

--
-- Filtros para la tabla `examen_inventario`
--
ALTER TABLE `examen_inventario`
  ADD CONSTRAINT `fk_examen_inventario_examen` FOREIGN KEY (`examen_id`) REFERENCES `examenes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_examen_inventario_inventario` FOREIGN KEY (`inventario_id`) REFERENCES `inventario` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `examen_inventario_consumo`
--
ALTER TABLE `examen_inventario_consumo`
  ADD CONSTRAINT `fk_consumo_examen` FOREIGN KEY (`examen_id`) REFERENCES `examenes` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_consumo_inventario` FOREIGN KEY (`inventario_id`) REFERENCES `inventario` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_consumo_muestra_examen` FOREIGN KEY (`muestra_examen_id`) REFERENCES `muestra_examenes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_consumo_resultado` FOREIGN KEY (`resultado_id`) REFERENCES `resultados` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `historial_passwords`
--
ALTER TABLE `historial_passwords`
  ADD CONSTRAINT `historial_passwords_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `inventario`
--
ALTER TABLE `inventario`
  ADD CONSTRAINT `fk_inventario_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias_inventario` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inventario_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `muestras`
--
ALTER TABLE `muestras`
  ADD CONSTRAINT `fk_muestra_cita` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_muestra_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_muestra_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_muestras_cita` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`),
  ADD CONSTRAINT `fk_muestras_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`),
  ADD CONSTRAINT `fk_muestras_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `muestra_examenes`
--
ALTER TABLE `muestra_examenes`
  ADD CONSTRAINT `fk_muestra_examenes_examen` FOREIGN KEY (`examen_id`) REFERENCES `examenes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_muestra_examenes_muestra` FOREIGN KEY (`muestra_id`) REFERENCES `muestras` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `muestra_examenes_ibfk_1` FOREIGN KEY (`muestra_id`) REFERENCES `muestras` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `muestra_examenes_ibfk_2` FOREIGN KEY (`examen_id`) REFERENCES `examenes` (`id`);

--
-- Filtros para la tabla `pacientes`
--
ALTER TABLE `pacientes`
  ADD CONSTRAINT `fk_paciente_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `resultados`
--
ALTER TABLE `resultados`
  ADD CONSTRAINT `fk_resultado_analista` FOREIGN KEY (`usuario_analista_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resultado_muestra` FOREIGN KEY (`muestra_id`) REFERENCES `muestras` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resultado_validador` FOREIGN KEY (`usuario_validador_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `resultados_detalles`
--
ALTER TABLE `resultados_detalles`
  ADD CONSTRAINT `fk_res_det_cabecera` FOREIGN KEY (`resultado_id`) REFERENCES `resultados` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_res_det_estudio` FOREIGN KEY (`estudio_id`) REFERENCES `estudios_examenes` (`id`);

--
-- Filtros para la tabla `sesiones_usuario`
--
ALTER TABLE `sesiones_usuario`
  ADD CONSTRAINT `fk_sesiones_usuario_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 18-07-2026 a las 03:17:54
-- Versión del servidor: 8.4.7
-- Versión de PHP: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `proyecto___inal`
--
DROP DATABASE IF EXISTS `proyecto___inal`;
CREATE DATABASE IF NOT EXISTS `proyecto___inal` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `proyecto___inal`;

DELIMITER $$
--
-- Procedimientos
--
DROP PROCEDURE IF EXISTS `crear_tablas_basicas`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `crear_tablas_basicas` ()   BEGIN
    CALL limpiar_bd();
END$$

DROP PROCEDURE IF EXISTS `establecer_usuario_auditoria`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `establecer_usuario_auditoria` (IN `p_usuario` INT)   BEGIN
  SET @auditoria_usuario := p_usuario;
END$$

DROP PROCEDURE IF EXISTS `limpiar_bd`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `limpiar_bd` ()   BEGIN
    SET FOREIGN_KEY_CHECKS = 0;

    TRUNCATE TABLE auditoria;
    TRUNCATE TABLE marca;
    TRUNCATE TABLE usuario;
    TRUNCATE TABLE persona;
    TRUNCATE TABLE horarios;

    SET FOREIGN_KEY_CHECKS = 1;

    INSERT INTO horarios (ID_Horario, Turno, Entrada, Salida) VALUES
        (1,'Matutino','06:00:00','12:00:00'),
        (2,'Vespertino','12:00:00','18:00:00'),
        (3,'Nocturno','18:00:00','23:00:00');

    INSERT INTO persona (Cedula, Nombre, Apellido, Baja) VALUES
        (11,'Alex','Maxi',0),
        (18,'Fran','Martinez',0),
        (24,'Ivi','Garay',0);

    INSERT INTO usuario (Cedula, Rol, Clave, Baja, Equipo, ID_Horario) VALUES
        (11,'Administrador','$2y$10$RJZl3LaN3JjMwMWX1Zwmr.DWeAIEt/g8.qB2komT.jQgDHCBifK32',0,'Testing',1),
        (24,'Administrador','$2y$10$/Mw1JVaqTrTigI0yHYC5PO7C8HBvrx4svl2VqN5/8TZ/EfLyV02Si',0,'Analista',1),
        (18,'Administrador','$2y$10$Rjkhf9Wc7MNZMrttkaC.Z.HQCO8dcUDHh5fDr0L/vTgKw2dtEmPE.',0,'Analista',1);
END$$

DROP PROCEDURE IF EXISTS `poblar_bd`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `poblar_bd` ()   BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE nombres VARCHAR(255);
    DECLARE apellidos VARCHAR(255);
    DECLARE roles ENUM('Administrador','Supervisor','Funcionario');
    DECLARE equipos ENUM('Analista','Programador','Testing');
    DECLARE turnos INT;
    DECLARE ced INT;
    DECLARE idu INT;
    DECLARE fecha_base DATETIME;
    DECLARE salida DATETIME;
    DECLARE descanso_entrada DATETIME;
    DECLARE descanso_salida DATETIME;
    DECLARE duracion_descanso INT;

  
    WHILE i <= 50 DO

        SET nombres = ELT(FLOOR(1 + RAND() * 20),
            'Marcelo','Antonio','Agustin','Facundo','Leonardo',
            'Gaston','Matias','Lucas','Sebastian','Walter',
            'Diego','Carlos','Pablo','Nicolas','Maximiliano',
            'Nahuel','Cristian','Thiago','Valentin','Kevin');

        SET apellidos = ELT(FLOOR(1 + RAND() * 20),
            'Zalayeta','Pacheco','Canobbio','Pellistri','Fernandez',
            'Forlan','Bengoechea','Rodriguez','Torres','Sosa',
            'Olivera','Menosse','Varela','Coelho','Ramos',
            'Aguirregaray','Freitas','Afonso','Silva','Corujo');

        SET roles = ELT(FLOOR(1 + RAND() * 3),
            'Administrador','Supervisor','Funcionario');

        SET equipos = ELT(FLOOR(1 + RAND() * 3),
            'Analista','Programador','Testing');

        SET turnos = FLOOR(1 + RAND() * 3);
        SET ced = 2000 + i;

        INSERT INTO persona (Cedula, Nombre, Apellido)
        VALUES (ced, nombres, apellidos);

        INSERT INTO usuario (Cedula, Rol, Clave, Equipo, ID_Horario)
        VALUES (
            ced,
            roles,
            ELT(
                MOD(i-1,1) + 1,
                '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK'
            ),
            equipos,
            turnos
        );

        SET i = i + 1;
    END WHILE;

    SET i = 1;

    WHILE i <= 50 DO

        SET idu = FLOOR(1 + RAND() * 50);

        SET fecha_base = NOW() - INTERVAL FLOOR(RAND() * 10) DAY;
        SET fecha_base = DATE(fecha_base) + INTERVAL (6 + FLOOR(RAND() * 4)) HOUR;

        SET salida = fecha_base + INTERVAL (4 + FLOOR(RAND() * 4)) HOUR;

        SET duracion_descanso = ELT(FLOOR(1 + RAND() * 2), 15, 30);

        SET descanso_entrada = fecha_base + INTERVAL (2 + FLOOR(RAND() * 1)) HOUR;
        SET descanso_salida = descanso_entrada + INTERVAL duracion_descanso MINUTE;

        INSERT INTO marca (
            ID_Usuario,
            FechayHora_Entrada,
            FechayHora_Salida,
            FechayHoraDescansoEntrada,
            FechayHoraDescansoSalida,
            TipoDeMarca,
            Motivo
        )
        VALUES (
            idu,
            fecha_base,
            salida,
            descanso_entrada,
            descanso_salida,
            ELT(FLOOR(1 + RAND() * 2), 'Regular', 'Irregular'),
            ELT(FLOOR(1 + RAND() * 5),
                'Sin novedad', 'Llego tarde', 'Error reloj', 'Salida anticipada', 'Otro')
        );

        SET i = i + 1;

    END WHILE;

END$$

DROP PROCEDURE IF EXISTS `poblar_datos_prueba`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `poblar_datos_prueba` ()   BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE nombres VARCHAR(255);
    DECLARE apellidos VARCHAR(255);
    DECLARE roles ENUM('Administrador','Supervisor','Funcionario');
    DECLARE equipos ENUM('Analista','Programador','Testing');
    DECLARE turnos INT;
    DECLARE ced INT;
    DECLARE idu INT;
    DECLARE fecha_base DATETIME;
    DECLARE salida DATETIME;
    DECLARE descanso_entrada DATETIME;
    DECLARE descanso_salida DATETIME;
    DECLARE duracion_descanso INT;

    -- Generar 50 personas y usuarios
    WHILE i <= 50 DO
        SET nombres = ELT(FLOOR(1 + RAND() * 10),
            'Juan','Maria','Pedro','Lucia','Nicolas','Ana','Jorge','Camila','Matias','Florencia');
        SET apellidos = ELT(FLOOR(1 + RAND() * 10),
            'Perez','Gomez','Fernandez','Rodriguez','Lopez','Diaz','Sosa','Martinez','Silva','Ramos');
        SET roles = ELT(FLOOR(1 + RAND() * 3),
            'Administrador','Supervisor','Funcionario');
        SET equipos = ELT(FLOOR(1 + RAND() * 3),
            'Analista','Programador','Testing');
        SET turnos = FLOOR(1 + RAND() * 3);
        SET ced = 2000 + i;

        INSERT INTO persona (Cedula, Nombre, Apellido)
        VALUES (ced, nombres, apellidos);

        INSERT INTO usuario (Cedula, Rol, Clave, Equipo, ID_Horario)
        VALUES (ced, roles, '123', equipos, turnos);

        SET i = i + 1;
    END WHILE;

    -- Generar 50 marcas
    SET i = 1;
    WHILE i <= 50 DO
        SET idu = FLOOR(1 + RAND() * 50);
        SET fecha_base = NOW() - INTERVAL FLOOR(RAND() * 10) DAY;
        SET fecha_base = DATE(fecha_base) + INTERVAL (6 + FLOOR(RAND() * 4)) HOUR;
        SET salida = fecha_base + INTERVAL (4 + FLOOR(RAND() * 4)) HOUR;
        SET duracion_descanso = ELT(FLOOR(1 + RAND() * 2), 15, 30);
        SET descanso_entrada = fecha_base + INTERVAL (2 + FLOOR(RAND() * 1)) HOUR;
        SET descanso_salida = descanso_entrada + INTERVAL duracion_descanso MINUTE;

        INSERT INTO marca (
            ID_Usuario,
            FechayHora_Entrada,
            FechayHora_Salida,
            FechayHoraDescansoEntrada,
            FechayHoraDescansoSalida,
            TipoDeMarca,
            Motivo
        )
        VALUES (
            idu,
            fecha_base,
            salida,
            descanso_entrada,
            descanso_salida,
            ELT(FLOOR(1 + RAND() * 2), 'Regular', 'Irregular'),
            ELT(FLOOR(1 + RAND() * 5),
                'Sin novedad', 'Llego tarde', 'Error reloj', 'Salida anticipada', 'Otro')
        );

        SET i = i + 1;
    END WHILE;

    SELECT 'Datos de prueba generados correctamente' AS Resultado;
END$$

DROP PROCEDURE IF EXISTS `set_auditoria_usuario`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `set_auditoria_usuario` (IN `p_usuario` INT)   BEGIN
  SET @auditoria_usuario := p_usuario;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria`
--

DROP TABLE IF EXISTS `auditoria`;
CREATE TABLE IF NOT EXISTS `auditoria` (
  `ID_Auditoria` int NOT NULL AUTO_INCREMENT,
  `ID_Usuario` int DEFAULT NULL,
  `Accion` enum('INSERT','UPDATE','DELETE','SELECT','OTHER') NOT NULL,
  `Tabla_Afectada` varchar(50) NOT NULL,
  `Registro_Afectado` varchar(255) DEFAULT NULL,
  `Fecha_Hora` datetime DEFAULT CURRENT_TIMESTAMP,
  `Descripcion` text,
  PRIMARY KEY (`ID_Auditoria`),
  KEY `ID_Usuario` (`ID_Usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=165 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `auditoria`
--

INSERT INTO `auditoria` (`ID_Auditoria`, `ID_Usuario`, `Accion`, `Tabla_Afectada`, `Registro_Afectado`, `Fecha_Hora`, `Descripcion`) VALUES
(1, NULL, 'INSERT', 'horarios', '1', '2025-11-15 07:43:45', 'Insert horario ID: 1'),
(2, NULL, 'INSERT', 'horarios', '2', '2025-11-15 07:43:45', 'Insert horario ID: 2'),
(3, NULL, 'INSERT', 'horarios', '3', '2025-11-15 07:43:45', 'Insert horario ID: 3'),
(4, NULL, 'INSERT', 'persona', '11', '2025-11-15 07:43:45', 'Se inserto persona con Cedula: 11'),
(5, NULL, 'INSERT', 'persona', '18', '2025-11-15 07:43:45', 'Se inserto persona con Cedula: 18'),
(6, NULL, 'INSERT', 'persona', '24', '2025-11-15 07:43:45', 'Se inserto persona con Cedula: 24'),
(7, 1, 'INSERT', 'usuario', '1', '2025-11-15 07:43:45', 'Insert usuario ID: 1'),
(8, 2, 'INSERT', 'usuario', '2', '2025-11-15 07:43:45', 'Insert usuario ID: 2'),
(9, 3, 'INSERT', 'usuario', '3', '2025-11-15 07:43:45', 'Insert usuario ID: 3'),
(10, NULL, 'INSERT', 'persona', '2001', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2001'),
(11, 4, 'INSERT', 'usuario', '4', '2025-11-15 07:43:50', 'Insert usuario ID: 4'),
(12, NULL, 'INSERT', 'persona', '2002', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2002'),
(13, 5, 'INSERT', 'usuario', '5', '2025-11-15 07:43:50', 'Insert usuario ID: 5'),
(14, NULL, 'INSERT', 'persona', '2003', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2003'),
(15, 6, 'INSERT', 'usuario', '6', '2025-11-15 07:43:50', 'Insert usuario ID: 6'),
(16, NULL, 'INSERT', 'persona', '2004', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2004'),
(17, 7, 'INSERT', 'usuario', '7', '2025-11-15 07:43:50', 'Insert usuario ID: 7'),
(18, NULL, 'INSERT', 'persona', '2005', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2005'),
(19, 8, 'INSERT', 'usuario', '8', '2025-11-15 07:43:50', 'Insert usuario ID: 8'),
(20, NULL, 'INSERT', 'persona', '2006', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2006'),
(21, 9, 'INSERT', 'usuario', '9', '2025-11-15 07:43:50', 'Insert usuario ID: 9'),
(22, NULL, 'INSERT', 'persona', '2007', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2007'),
(23, 10, 'INSERT', 'usuario', '10', '2025-11-15 07:43:50', 'Insert usuario ID: 10'),
(24, NULL, 'INSERT', 'persona', '2008', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2008'),
(25, 11, 'INSERT', 'usuario', '11', '2025-11-15 07:43:50', 'Insert usuario ID: 11'),
(26, NULL, 'INSERT', 'persona', '2009', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2009'),
(27, 12, 'INSERT', 'usuario', '12', '2025-11-15 07:43:50', 'Insert usuario ID: 12'),
(28, NULL, 'INSERT', 'persona', '2010', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2010'),
(29, 13, 'INSERT', 'usuario', '13', '2025-11-15 07:43:50', 'Insert usuario ID: 13'),
(30, NULL, 'INSERT', 'persona', '2011', '2025-11-15 07:43:50', 'Se inserto persona con Cedula: 2011'),
(31, 14, 'INSERT', 'usuario', '14', '2025-11-15 07:43:51', 'Insert usuario ID: 14'),
(32, NULL, 'INSERT', 'persona', '2012', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2012'),
(33, 15, 'INSERT', 'usuario', '15', '2025-11-15 07:43:51', 'Insert usuario ID: 15'),
(34, NULL, 'INSERT', 'persona', '2013', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2013'),
(35, 16, 'INSERT', 'usuario', '16', '2025-11-15 07:43:51', 'Insert usuario ID: 16'),
(36, NULL, 'INSERT', 'persona', '2014', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2014'),
(37, 17, 'INSERT', 'usuario', '17', '2025-11-15 07:43:51', 'Insert usuario ID: 17'),
(38, NULL, 'INSERT', 'persona', '2015', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2015'),
(39, 18, 'INSERT', 'usuario', '18', '2025-11-15 07:43:51', 'Insert usuario ID: 18'),
(40, NULL, 'INSERT', 'persona', '2016', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2016'),
(41, 19, 'INSERT', 'usuario', '19', '2025-11-15 07:43:51', 'Insert usuario ID: 19'),
(42, NULL, 'INSERT', 'persona', '2017', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2017'),
(43, 20, 'INSERT', 'usuario', '20', '2025-11-15 07:43:51', 'Insert usuario ID: 20'),
(44, NULL, 'INSERT', 'persona', '2018', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2018'),
(45, 21, 'INSERT', 'usuario', '21', '2025-11-15 07:43:51', 'Insert usuario ID: 21'),
(46, NULL, 'INSERT', 'persona', '2019', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2019'),
(47, 22, 'INSERT', 'usuario', '22', '2025-11-15 07:43:51', 'Insert usuario ID: 22'),
(48, NULL, 'INSERT', 'persona', '2020', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2020'),
(49, 23, 'INSERT', 'usuario', '23', '2025-11-15 07:43:51', 'Insert usuario ID: 23'),
(50, NULL, 'INSERT', 'persona', '2021', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2021'),
(51, 24, 'INSERT', 'usuario', '24', '2025-11-15 07:43:51', 'Insert usuario ID: 24'),
(52, NULL, 'INSERT', 'persona', '2022', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2022'),
(53, 25, 'INSERT', 'usuario', '25', '2025-11-15 07:43:51', 'Insert usuario ID: 25'),
(54, NULL, 'INSERT', 'persona', '2023', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2023'),
(55, 26, 'INSERT', 'usuario', '26', '2025-11-15 07:43:51', 'Insert usuario ID: 26'),
(56, NULL, 'INSERT', 'persona', '2024', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2024'),
(57, 27, 'INSERT', 'usuario', '27', '2025-11-15 07:43:51', 'Insert usuario ID: 27'),
(58, NULL, 'INSERT', 'persona', '2025', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2025'),
(59, 28, 'INSERT', 'usuario', '28', '2025-11-15 07:43:51', 'Insert usuario ID: 28'),
(60, NULL, 'INSERT', 'persona', '2026', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2026'),
(61, 29, 'INSERT', 'usuario', '29', '2025-11-15 07:43:51', 'Insert usuario ID: 29'),
(62, NULL, 'INSERT', 'persona', '2027', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2027'),
(63, 30, 'INSERT', 'usuario', '30', '2025-11-15 07:43:51', 'Insert usuario ID: 30'),
(64, NULL, 'INSERT', 'persona', '2028', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2028'),
(65, 31, 'INSERT', 'usuario', '31', '2025-11-15 07:43:51', 'Insert usuario ID: 31'),
(66, NULL, 'INSERT', 'persona', '2029', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2029'),
(67, 32, 'INSERT', 'usuario', '32', '2025-11-15 07:43:51', 'Insert usuario ID: 32'),
(68, NULL, 'INSERT', 'persona', '2030', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2030'),
(69, 33, 'INSERT', 'usuario', '33', '2025-11-15 07:43:51', 'Insert usuario ID: 33'),
(70, NULL, 'INSERT', 'persona', '2031', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2031'),
(71, 34, 'INSERT', 'usuario', '34', '2025-11-15 07:43:51', 'Insert usuario ID: 34'),
(72, NULL, 'INSERT', 'persona', '2032', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2032'),
(73, 35, 'INSERT', 'usuario', '35', '2025-11-15 07:43:51', 'Insert usuario ID: 35'),
(74, NULL, 'INSERT', 'persona', '2033', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2033'),
(75, 36, 'INSERT', 'usuario', '36', '2025-11-15 07:43:51', 'Insert usuario ID: 36'),
(76, NULL, 'INSERT', 'persona', '2034', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2034'),
(77, 37, 'INSERT', 'usuario', '37', '2025-11-15 07:43:51', 'Insert usuario ID: 37'),
(78, NULL, 'INSERT', 'persona', '2035', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2035'),
(79, 38, 'INSERT', 'usuario', '38', '2025-11-15 07:43:51', 'Insert usuario ID: 38'),
(80, NULL, 'INSERT', 'persona', '2036', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2036'),
(81, 39, 'INSERT', 'usuario', '39', '2025-11-15 07:43:51', 'Insert usuario ID: 39'),
(82, NULL, 'INSERT', 'persona', '2037', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2037'),
(83, 40, 'INSERT', 'usuario', '40', '2025-11-15 07:43:51', 'Insert usuario ID: 40'),
(84, NULL, 'INSERT', 'persona', '2038', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2038'),
(85, 41, 'INSERT', 'usuario', '41', '2025-11-15 07:43:51', 'Insert usuario ID: 41'),
(86, NULL, 'INSERT', 'persona', '2039', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2039'),
(87, 42, 'INSERT', 'usuario', '42', '2025-11-15 07:43:51', 'Insert usuario ID: 42'),
(88, NULL, 'INSERT', 'persona', '2040', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2040'),
(89, 43, 'INSERT', 'usuario', '43', '2025-11-15 07:43:51', 'Insert usuario ID: 43'),
(90, NULL, 'INSERT', 'persona', '2041', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2041'),
(91, 44, 'INSERT', 'usuario', '44', '2025-11-15 07:43:51', 'Insert usuario ID: 44'),
(92, NULL, 'INSERT', 'persona', '2042', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2042'),
(93, 45, 'INSERT', 'usuario', '45', '2025-11-15 07:43:51', 'Insert usuario ID: 45'),
(94, NULL, 'INSERT', 'persona', '2043', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2043'),
(95, 46, 'INSERT', 'usuario', '46', '2025-11-15 07:43:51', 'Insert usuario ID: 46'),
(96, NULL, 'INSERT', 'persona', '2044', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2044'),
(97, 47, 'INSERT', 'usuario', '47', '2025-11-15 07:43:51', 'Insert usuario ID: 47'),
(98, NULL, 'INSERT', 'persona', '2045', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2045'),
(99, 48, 'INSERT', 'usuario', '48', '2025-11-15 07:43:51', 'Insert usuario ID: 48'),
(100, NULL, 'INSERT', 'persona', '2046', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2046'),
(101, 49, 'INSERT', 'usuario', '49', '2025-11-15 07:43:51', 'Insert usuario ID: 49'),
(102, NULL, 'INSERT', 'persona', '2047', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2047'),
(103, 50, 'INSERT', 'usuario', '50', '2025-11-15 07:43:51', 'Insert usuario ID: 50'),
(104, NULL, 'INSERT', 'persona', '2048', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2048'),
(105, 51, 'INSERT', 'usuario', '51', '2025-11-15 07:43:51', 'Insert usuario ID: 51'),
(106, NULL, 'INSERT', 'persona', '2049', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2049'),
(107, 52, 'INSERT', 'usuario', '52', '2025-11-15 07:43:51', 'Insert usuario ID: 52'),
(108, NULL, 'INSERT', 'persona', '2050', '2025-11-15 07:43:51', 'Se inserto persona con Cedula: 2050'),
(109, 53, 'INSERT', 'usuario', '53', '2025-11-15 07:43:51', 'Insert usuario ID: 53'),
(110, 11, 'INSERT', 'marca', '1', '2025-11-15 07:43:51', 'Insert marca ID: 1'),
(111, 23, 'INSERT', 'marca', '2', '2025-11-15 07:43:51', 'Insert marca ID: 2'),
(112, 13, 'INSERT', 'marca', '3', '2025-11-15 07:43:51', 'Insert marca ID: 3'),
(113, 11, 'INSERT', 'marca', '4', '2025-11-15 07:43:51', 'Insert marca ID: 4'),
(114, 4, 'INSERT', 'marca', '5', '2025-11-15 07:43:51', 'Insert marca ID: 5'),
(115, 29, 'INSERT', 'marca', '6', '2025-11-15 07:43:51', 'Insert marca ID: 6'),
(116, 22, 'INSERT', 'marca', '7', '2025-11-15 07:43:51', 'Insert marca ID: 7'),
(117, 20, 'INSERT', 'marca', '8', '2025-11-15 07:43:51', 'Insert marca ID: 8'),
(118, 17, 'INSERT', 'marca', '9', '2025-11-15 07:43:51', 'Insert marca ID: 9'),
(119, 15, 'INSERT', 'marca', '10', '2025-11-15 07:43:51', 'Insert marca ID: 10'),
(120, 26, 'INSERT', 'marca', '11', '2025-11-15 07:43:51', 'Insert marca ID: 11'),
(121, 50, 'INSERT', 'marca', '12', '2025-11-15 07:43:51', 'Insert marca ID: 12'),
(122, 44, 'INSERT', 'marca', '13', '2025-11-15 07:43:51', 'Insert marca ID: 13'),
(123, 12, 'INSERT', 'marca', '14', '2025-11-15 07:43:51', 'Insert marca ID: 14'),
(124, 14, 'INSERT', 'marca', '15', '2025-11-15 07:43:51', 'Insert marca ID: 15'),
(125, 3, 'INSERT', 'marca', '16', '2025-11-15 07:43:51', 'Insert marca ID: 16'),
(126, 4, 'INSERT', 'marca', '17', '2025-11-15 07:43:51', 'Insert marca ID: 17'),
(127, 7, 'INSERT', 'marca', '18', '2025-11-15 07:43:51', 'Insert marca ID: 18'),
(128, 42, 'INSERT', 'marca', '19', '2025-11-15 07:43:51', 'Insert marca ID: 19'),
(129, 36, 'INSERT', 'marca', '20', '2025-11-15 07:43:51', 'Insert marca ID: 20'),
(130, 33, 'INSERT', 'marca', '21', '2025-11-15 07:43:51', 'Insert marca ID: 21'),
(131, 1, 'INSERT', 'marca', '22', '2025-11-15 07:43:51', 'Insert marca ID: 22'),
(132, 7, 'INSERT', 'marca', '23', '2025-11-15 07:43:51', 'Insert marca ID: 23'),
(133, 38, 'INSERT', 'marca', '24', '2025-11-15 07:43:51', 'Insert marca ID: 24'),
(134, 16, 'INSERT', 'marca', '25', '2025-11-15 07:43:51', 'Insert marca ID: 25'),
(135, 16, 'INSERT', 'marca', '26', '2025-11-15 07:43:51', 'Insert marca ID: 26'),
(136, 38, 'INSERT', 'marca', '27', '2025-11-15 07:43:51', 'Insert marca ID: 27'),
(137, 47, 'INSERT', 'marca', '28', '2025-11-15 07:43:51', 'Insert marca ID: 28'),
(138, 38, 'INSERT', 'marca', '29', '2025-11-15 07:43:51', 'Insert marca ID: 29'),
(139, 10, 'INSERT', 'marca', '30', '2025-11-15 07:43:51', 'Insert marca ID: 30'),
(140, 14, 'INSERT', 'marca', '31', '2025-11-15 07:43:51', 'Insert marca ID: 31'),
(141, 19, 'INSERT', 'marca', '32', '2025-11-15 07:43:51', 'Insert marca ID: 32'),
(142, 40, 'INSERT', 'marca', '33', '2025-11-15 07:43:51', 'Insert marca ID: 33'),
(143, 5, 'INSERT', 'marca', '34', '2025-11-15 07:43:51', 'Insert marca ID: 34'),
(144, 28, 'INSERT', 'marca', '35', '2025-11-15 07:43:51', 'Insert marca ID: 35'),
(145, 17, 'INSERT', 'marca', '36', '2025-11-15 07:43:51', 'Insert marca ID: 36'),
(146, 40, 'INSERT', 'marca', '37', '2025-11-15 07:43:51', 'Insert marca ID: 37'),
(147, 36, 'INSERT', 'marca', '38', '2025-11-15 07:43:51', 'Insert marca ID: 38'),
(148, 5, 'INSERT', 'marca', '39', '2025-11-15 07:43:51', 'Insert marca ID: 39'),
(149, 47, 'INSERT', 'marca', '40', '2025-11-15 07:43:51', 'Insert marca ID: 40'),
(150, 36, 'INSERT', 'marca', '41', '2025-11-15 07:43:51', 'Insert marca ID: 41'),
(151, 47, 'INSERT', 'marca', '42', '2025-11-15 07:43:51', 'Insert marca ID: 42'),
(152, 18, 'INSERT', 'marca', '43', '2025-11-15 07:43:51', 'Insert marca ID: 43'),
(153, 11, 'INSERT', 'marca', '44', '2025-11-15 07:43:51', 'Insert marca ID: 44'),
(154, 14, 'INSERT', 'marca', '45', '2025-11-15 07:43:51', 'Insert marca ID: 45'),
(155, 40, 'INSERT', 'marca', '46', '2025-11-15 07:43:51', 'Insert marca ID: 46'),
(156, 19, 'INSERT', 'marca', '47', '2025-11-15 07:43:51', 'Insert marca ID: 47'),
(157, 24, 'INSERT', 'marca', '48', '2025-11-15 07:43:51', 'Insert marca ID: 48'),
(158, 41, 'INSERT', 'marca', '49', '2025-11-15 07:43:51', 'Insert marca ID: 49'),
(159, 40, 'INSERT', 'marca', '50', '2025-11-15 07:43:51', 'Insert marca ID: 50'),
(160, NULL, 'UPDATE', 'persona', '24', '2026-07-18 00:13:54', ' | Nombre: Ivi -> Joel'),
(161, NULL, 'UPDATE', 'persona', '24', '2026-07-18 00:14:27', ' | Apellido: Garay -> Martinez'),
(162, NULL, 'UPDATE', 'persona', '18', '2026-07-18 00:14:46', ' | Nombre: Fran -> Jose'),
(163, NULL, 'UPDATE', 'persona', '18', '2026-07-18 00:15:17', ' | Apellido: Martinez -> Perez'),
(164, NULL, 'UPDATE', 'persona', '24', '2026-07-18 00:15:17', ' | Apellido: Martinez -> Perez');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horarios`
--

DROP TABLE IF EXISTS `horarios`;
CREATE TABLE IF NOT EXISTS `horarios` (
  `ID_Horario` int NOT NULL,
  `Turno` enum('Matutino','Vespertino','Nocturno') NOT NULL,
  `Entrada` time NOT NULL,
  `Salida` time NOT NULL,
  PRIMARY KEY (`ID_Horario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `horarios`
--

INSERT INTO `horarios` (`ID_Horario`, `Turno`, `Entrada`, `Salida`) VALUES
(1, 'Matutino', '06:00:00', '12:00:00'),
(2, 'Vespertino', '12:00:00', '18:00:00'),
(3, 'Nocturno', '18:00:00', '23:00:00');

--
-- Disparadores `horarios`
--
DROP TRIGGER IF EXISTS `despues_actualizar_horario`;
DELIMITER $$
CREATE TRIGGER `despues_actualizar_horario` AFTER UPDATE ON `horarios` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (@auditoria_usuario, 'UPDATE', 'horarios', OLD.ID_Horario,
          CONCAT('Horario actualizado ID: ', OLD.ID_Horario));
END
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `despues_eliminar_horario`;
DELIMITER $$
CREATE TRIGGER `despues_eliminar_horario` AFTER DELETE ON `horarios` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (@auditoria_usuario, 'DELETE', 'horarios', OLD.ID_Horario,
          CONCAT('Horario eliminado ID: ', OLD.ID_Horario));
END
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `despues_insertar_horario`;
DELIMITER $$
CREATE TRIGGER `despues_insertar_horario` AFTER INSERT ON `horarios` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (@auditoria_usuario, 'INSERT', 'horarios', NEW.ID_Horario,
          CONCAT('Insert horario ID: ', NEW.ID_Horario));
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marca`
--

DROP TABLE IF EXISTS `marca`;
CREATE TABLE IF NOT EXISTS `marca` (
  `ID_Marca` int NOT NULL AUTO_INCREMENT,
  `ID_Usuario` int NOT NULL,
  `FechayHora_Entrada` datetime DEFAULT CURRENT_TIMESTAMP,
  `FechayHora_Salida` datetime DEFAULT NULL,
  `FechayHoraDescansoEntrada` datetime DEFAULT NULL,
  `FechayHoraDescansoSalida` datetime DEFAULT NULL,
  `Validacion` tinyint(1) DEFAULT '0',
  `TipoDeMarca` enum('Regular','Irregular') NOT NULL DEFAULT 'Regular',
  `Motivo` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`ID_Marca`),
  KEY `ID_Usuario` (`ID_Usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `marca`
--

INSERT INTO `marca` (`ID_Marca`, `ID_Usuario`, `FechayHora_Entrada`, `FechayHora_Salida`, `FechayHoraDescansoEntrada`, `FechayHoraDescansoSalida`, `Validacion`, `TipoDeMarca`, `Motivo`) VALUES
(1, 11, '2025-11-15 08:00:00', '2025-11-15 14:00:00', '2025-11-15 10:00:00', '2025-11-15 10:15:00', 0, 'Regular', 'Otro'),
(2, 23, '2025-11-12 08:00:00', '2025-11-12 15:00:00', '2025-11-12 10:00:00', '2025-11-12 10:15:00', 0, 'Irregular', 'Otro'),
(3, 13, '2025-11-07 07:00:00', '2025-11-07 12:00:00', '2025-11-07 09:00:00', '2025-11-07 09:30:00', 0, 'Irregular', 'Llego tarde'),
(4, 11, '2025-11-12 09:00:00', '2025-11-12 16:00:00', '2025-11-12 11:00:00', '2025-11-12 11:30:00', 0, 'Irregular', 'Error reloj'),
(5, 4, '2025-11-09 09:00:00', '2025-11-09 14:00:00', '2025-11-09 11:00:00', '2025-11-09 11:30:00', 0, 'Irregular', 'Otro'),
(6, 29, '2025-11-11 07:00:00', '2025-11-11 12:00:00', '2025-11-11 09:00:00', '2025-11-11 09:30:00', 0, 'Regular', 'Error reloj'),
(7, 22, '2025-11-10 08:00:00', '2025-11-10 13:00:00', '2025-11-10 10:00:00', '2025-11-10 10:30:00', 0, 'Regular', 'Otro'),
(8, 20, '2025-11-10 08:00:00', '2025-11-10 15:00:00', '2025-11-10 10:00:00', '2025-11-10 10:15:00', 0, 'Irregular', 'Otro'),
(9, 17, '2025-11-15 07:00:00', '2025-11-15 11:00:00', '2025-11-15 09:00:00', '2025-11-15 09:15:00', 0, 'Irregular', 'Otro'),
(10, 15, '2025-11-07 07:00:00', '2025-11-07 13:00:00', '2025-11-07 09:00:00', '2025-11-07 09:15:00', 0, 'Regular', 'Error reloj'),
(11, 26, '2025-11-06 06:00:00', '2025-11-06 13:00:00', '2025-11-06 08:00:00', '2025-11-06 08:30:00', 0, 'Irregular', 'Otro'),
(12, 50, '2025-11-10 08:00:00', '2025-11-10 12:00:00', '2025-11-10 10:00:00', '2025-11-10 10:15:00', 0, 'Irregular', 'Sin novedad'),
(13, 44, '2025-11-07 07:00:00', '2025-11-07 14:00:00', '2025-11-07 09:00:00', '2025-11-07 09:30:00', 0, 'Regular', 'Error reloj'),
(14, 12, '2025-11-10 06:00:00', '2025-11-10 13:00:00', '2025-11-10 08:00:00', '2025-11-10 08:15:00', 0, 'Regular', 'Otro'),
(15, 14, '2025-11-09 06:00:00', '2025-11-09 11:00:00', '2025-11-09 08:00:00', '2025-11-09 08:30:00', 0, 'Irregular', 'Llego tarde'),
(16, 3, '2025-11-11 09:00:00', '2025-11-11 14:00:00', '2025-11-11 11:00:00', '2025-11-11 11:30:00', 0, 'Regular', 'Salida anticipada'),
(17, 4, '2025-11-12 07:00:00', '2025-11-12 11:00:00', '2025-11-12 09:00:00', '2025-11-12 09:30:00', 0, 'Regular', 'Error reloj'),
(18, 7, '2025-11-15 09:00:00', '2025-11-15 15:00:00', '2025-11-15 11:00:00', '2025-11-15 11:30:00', 0, 'Regular', 'Otro'),
(19, 42, '2025-11-08 06:00:00', '2025-11-08 13:00:00', '2025-11-08 08:00:00', '2025-11-08 08:15:00', 0, 'Regular', 'Otro'),
(20, 36, '2025-11-08 09:00:00', '2025-11-08 15:00:00', '2025-11-08 11:00:00', '2025-11-08 11:15:00', 0, 'Regular', 'Sin novedad'),
(21, 33, '2025-11-14 09:00:00', '2025-11-14 13:00:00', '2025-11-14 11:00:00', '2025-11-14 11:30:00', 0, 'Regular', 'Error reloj'),
(22, 1, '2025-11-11 09:00:00', '2025-11-11 15:00:00', '2025-11-11 11:00:00', '2025-11-11 11:15:00', 0, 'Regular', 'Otro'),
(23, 7, '2025-11-08 06:00:00', '2025-11-08 10:00:00', '2025-11-08 08:00:00', '2025-11-08 08:15:00', 0, 'Regular', 'Otro'),
(24, 38, '2025-11-13 06:00:00', '2025-11-13 12:00:00', '2025-11-13 08:00:00', '2025-11-13 08:15:00', 0, 'Regular', 'Llego tarde'),
(25, 16, '2025-11-07 06:00:00', '2025-11-07 12:00:00', '2025-11-07 08:00:00', '2025-11-07 08:30:00', 0, 'Regular', 'Salida anticipada'),
(26, 16, '2025-11-13 07:00:00', '2025-11-13 13:00:00', '2025-11-13 09:00:00', '2025-11-13 09:30:00', 0, 'Regular', 'Otro'),
(27, 38, '2025-11-07 09:00:00', '2025-11-07 13:00:00', '2025-11-07 11:00:00', '2025-11-07 11:30:00', 0, 'Irregular', 'Salida anticipada'),
(28, 47, '2025-11-12 09:00:00', '2025-11-12 16:00:00', '2025-11-12 11:00:00', '2025-11-12 11:15:00', 0, 'Irregular', 'Otro'),
(29, 38, '2025-11-14 07:00:00', '2025-11-14 13:00:00', '2025-11-14 09:00:00', '2025-11-14 09:15:00', 0, 'Regular', 'Llego tarde'),
(30, 10, '2025-11-13 07:00:00', '2025-11-13 13:00:00', '2025-11-13 09:00:00', '2025-11-13 09:30:00', 0, 'Irregular', 'Sin novedad'),
(31, 14, '2025-11-12 09:00:00', '2025-11-12 13:00:00', '2025-11-12 11:00:00', '2025-11-12 11:30:00', 0, 'Irregular', 'Llego tarde'),
(32, 19, '2025-11-13 09:00:00', '2025-11-13 14:00:00', '2025-11-13 11:00:00', '2025-11-13 11:15:00', 0, 'Regular', 'Error reloj'),
(33, 40, '2025-11-09 09:00:00', '2025-11-09 16:00:00', '2025-11-09 11:00:00', '2025-11-09 11:15:00', 0, 'Irregular', 'Salida anticipada'),
(34, 5, '2025-11-13 09:00:00', '2025-11-13 16:00:00', '2025-11-13 11:00:00', '2025-11-13 11:15:00', 0, 'Irregular', 'Llego tarde'),
(35, 28, '2025-11-15 07:00:00', '2025-11-15 14:00:00', '2025-11-15 09:00:00', '2025-11-15 09:15:00', 0, 'Regular', 'Salida anticipada'),
(36, 17, '2025-11-11 06:00:00', '2025-11-11 13:00:00', '2025-11-11 08:00:00', '2025-11-11 08:15:00', 0, 'Irregular', 'Otro'),
(37, 40, '2025-11-15 06:00:00', '2025-11-15 11:00:00', '2025-11-15 08:00:00', '2025-11-15 08:30:00', 0, 'Irregular', 'Sin novedad'),
(38, 36, '2025-11-15 06:00:00', '2025-11-15 10:00:00', '2025-11-15 08:00:00', '2025-11-15 08:30:00', 0, 'Irregular', 'Salida anticipada'),
(39, 5, '2025-11-15 06:00:00', '2025-11-15 11:00:00', '2025-11-15 08:00:00', '2025-11-15 08:15:00', 0, 'Irregular', 'Sin novedad'),
(40, 47, '2025-11-10 06:00:00', '2025-11-10 10:00:00', '2025-11-10 08:00:00', '2025-11-10 08:30:00', 0, 'Irregular', 'Otro'),
(41, 36, '2025-11-14 07:00:00', '2025-11-14 13:00:00', '2025-11-14 09:00:00', '2025-11-14 09:15:00', 0, 'Irregular', 'Salida anticipada'),
(42, 47, '2025-11-12 06:00:00', '2025-11-12 11:00:00', '2025-11-12 08:00:00', '2025-11-12 08:15:00', 0, 'Regular', 'Otro'),
(43, 18, '2025-11-13 07:00:00', '2025-11-13 13:00:00', '2025-11-13 09:00:00', '2025-11-13 09:30:00', 0, 'Irregular', 'Llego tarde'),
(44, 11, '2025-11-11 08:00:00', '2025-11-11 12:00:00', '2025-11-11 10:00:00', '2025-11-11 10:15:00', 0, 'Irregular', 'Sin novedad'),
(45, 14, '2025-11-13 08:00:00', '2025-11-13 12:00:00', '2025-11-13 10:00:00', '2025-11-13 10:30:00', 0, 'Regular', 'Error reloj'),
(46, 40, '2025-11-11 09:00:00', '2025-11-11 13:00:00', '2025-11-11 11:00:00', '2025-11-11 11:30:00', 0, 'Regular', 'Llego tarde'),
(47, 19, '2025-11-08 08:00:00', '2025-11-08 15:00:00', '2025-11-08 10:00:00', '2025-11-08 10:15:00', 0, 'Irregular', 'Error reloj'),
(48, 24, '2025-11-15 09:00:00', '2025-11-15 14:00:00', '2025-11-15 11:00:00', '2025-11-15 11:30:00', 0, 'Irregular', 'Error reloj'),
(49, 41, '2025-11-08 06:00:00', '2025-11-08 13:00:00', '2025-11-08 08:00:00', '2025-11-08 08:15:00', 0, 'Regular', 'Llego tarde'),
(50, 40, '2025-11-12 07:00:00', '2025-11-12 12:00:00', '2025-11-12 09:00:00', '2025-11-12 09:15:00', 0, 'Regular', 'Otro');

--
-- Disparadores `marca`
--
DROP TRIGGER IF EXISTS `despues_actualizar_marca`;
DELIMITER $$
CREATE TRIGGER `despues_actualizar_marca` AFTER UPDATE ON `marca` FOR EACH ROW BEGIN
  IF NEW.Validacion = 1 AND OLD.Validacion = 0 THEN
    INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
    VALUES (COALESCE(@auditoria_usuario, NEW.ID_Usuario), 'UPDATE', 'marca', OLD.ID_Marca,
            CONCAT('Marca validada ID: ', OLD.ID_Marca));
  ELSE
    INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
    VALUES (COALESCE(@auditoria_usuario, NEW.ID_Usuario), 'UPDATE', 'marca', OLD.ID_Marca,
            CONCAT('Marca modificada ID: ', OLD.ID_Marca));
  END IF;
END
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `despues_eliminar_marca`;
DELIMITER $$
CREATE TRIGGER `despues_eliminar_marca` AFTER DELETE ON `marca` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (COALESCE(@auditoria_usuario, OLD.ID_Usuario), 'DELETE', 'marca', OLD.ID_Marca,
          CONCAT('Marca eliminada ID: ', OLD.ID_Marca));
END
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `despues_insertar_marca`;
DELIMITER $$
CREATE TRIGGER `despues_insertar_marca` AFTER INSERT ON `marca` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (COALESCE(@auditoria_usuario, NEW.ID_Usuario), 'INSERT', 'marca', NEW.ID_Marca,
          CONCAT('Insert marca ID: ', NEW.ID_Marca));
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `persona`
--

DROP TABLE IF EXISTS `persona`;
CREATE TABLE IF NOT EXISTS `persona` (
  `Cedula` int NOT NULL,
  `Nombre` varchar(32) NOT NULL,
  `Apellido` varchar(32) NOT NULL,
  `Baja` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`Cedula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `persona`
--

INSERT INTO `persona` (`Cedula`, `Nombre`, `Apellido`, `Baja`) VALUES
(11, 'Alex', 'Maxi', 0),
(18, 'Jose', 'Perez', 0),
(24, 'Joel', 'Perez', 0),
(2001, 'Nicolas', 'Varela', 0),
(2002, 'Agustin', 'Forlan', 0),
(2003, 'Walter', 'Pellistri', 0),
(2004, 'Maximiliano', 'Corujo', 0),
(2005, 'Facundo', 'Corujo', 0),
(2006, 'Diego', 'Silva', 0),
(2007, 'Kevin', 'Pacheco', 0),
(2008, 'Valentin', 'Aguirregaray', 0),
(2009, 'Pablo', 'Afonso', 0),
(2010, 'Kevin', 'Pellistri', 0),
(2011, 'Lucas', 'Pellistri', 0),
(2012, 'Gaston', 'Coelho', 0),
(2013, 'Nicolas', 'Coelho', 0),
(2014, 'Matias', 'Canobbio', 0),
(2015, 'Kevin', 'Forlan', 0),
(2016, 'Walter', 'Afonso', 0),
(2017, 'Agustin', 'Silva', 0),
(2018, 'Leonardo', 'Forlan', 0),
(2019, 'Nahuel', 'Fernandez', 0),
(2020, 'Sebastian', 'Aguirregaray', 0),
(2021, 'Facundo', 'Coelho', 0),
(2022, 'Sebastian', 'Aguirregaray', 0),
(2023, 'Matias', 'Coelho', 0),
(2024, 'Maximiliano', 'Afonso', 0),
(2025, 'Cristian', 'Varela', 0),
(2026, 'Matias', 'Aguirregaray', 0),
(2027, 'Diego', 'Canobbio', 0),
(2028, 'Nicolas', 'Corujo', 0),
(2029, 'Facundo', 'Rodriguez', 0),
(2030, 'Diego', 'Corujo', 0),
(2031, 'Thiago', 'Varela', 0),
(2032, 'Valentin', 'Forlan', 0),
(2033, 'Valentin', 'Varela', 0),
(2034, 'Facundo', 'Sosa', 0),
(2035, 'Lucas', 'Afonso', 0),
(2036, 'Agustin', 'Pellistri', 0),
(2037, 'Nahuel', 'Pellistri', 0),
(2038, 'Kevin', 'Ramos', 0),
(2039, 'Diego', 'Bengoechea', 0),
(2040, 'Valentin', 'Coelho', 0),
(2041, 'Lucas', 'Corujo', 0),
(2042, 'Gaston', 'Varela', 0),
(2043, 'Walter', 'Ramos', 0),
(2044, 'Agustin', 'Pacheco', 0),
(2045, 'Valentin', 'Sosa', 0),
(2046, 'Facundo', 'Pellistri', 0),
(2047, 'Lucas', 'Torres', 0),
(2048, 'Sebastian', 'Varela', 0),
(2049, 'Carlos', 'Sosa', 0),
(2050, 'Matias', 'Freitas', 0);

--
-- Disparadores `persona`
--
DROP TRIGGER IF EXISTS `despues_actualizar_persona`;
DELIMITER $$
CREATE TRIGGER `despues_actualizar_persona` AFTER UPDATE ON `persona` FOR EACH ROW BEGIN
  DECLARE v_cambios TEXT DEFAULT '';
  IF NEW.Baja = 1 AND OLD.Baja = 0 THEN
    SET v_cambios = CONCAT('Persona dada de baja (Cedula: ', OLD.Cedula, ').');
  ELSEIF NEW.Baja = 0 AND OLD.Baja = 1 THEN
    SET v_cambios = CONCAT('Persona dada de alta nuevamente (Cedula: ', OLD.Cedula, ').');
  ELSE
    IF NEW.Nombre <> OLD.Nombre THEN
      SET v_cambios = CONCAT(v_cambios, ' | Nombre: ', OLD.Nombre, ' -> ', NEW.Nombre);
    END IF;
    IF NEW.Apellido <> OLD.Apellido THEN
      SET v_cambios = CONCAT(v_cambios, ' | Apellido: ', OLD.Apellido, ' -> ', NEW.Apellido);
    END IF;
    IF v_cambios = '' THEN
      SET v_cambios = 'Actualizacion sin cambios relevantes.';
    END IF;
  END IF;
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (@auditoria_usuario, 'UPDATE', 'persona', OLD.Cedula, v_cambios);
END
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `despues_eliminar_persona`;
DELIMITER $$
CREATE TRIGGER `despues_eliminar_persona` AFTER DELETE ON `persona` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (@auditoria_usuario, 'DELETE', 'persona', OLD.Cedula,
          CONCAT('Persona eliminada (Cedula: ', OLD.Cedula, ').'));
END
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `despues_insertar_persona`;
DELIMITER $$
CREATE TRIGGER `despues_insertar_persona` AFTER INSERT ON `persona` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (@auditoria_usuario, 'INSERT', 'persona', NEW.Cedula,
          CONCAT('Se inserto persona con Cedula: ', NEW.Cedula));
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

DROP TABLE IF EXISTS `usuario`;
CREATE TABLE IF NOT EXISTS `usuario` (
  `ID_Usuario` int NOT NULL AUTO_INCREMENT,
  `Cedula` int NOT NULL,
  `Rol` enum('Administrador','Supervisor','Funcionario') NOT NULL,
  `Clave` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `Baja` tinyint(1) DEFAULT '0',
  `Equipo` enum('Analista','Programador','Testing') NOT NULL,
  `ID_Horario` int NOT NULL,
  PRIMARY KEY (`ID_Usuario`),
  KEY `Cedula` (`Cedula`),
  KEY `ID_Horario` (`ID_Horario`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`ID_Usuario`, `Cedula`, `Rol`, `Clave`, `Baja`, `Equipo`, `ID_Horario`) VALUES
(1, 11, 'Administrador', '$2y$10$RJZl3LaN3JjMwMWX1Zwmr.DWeAIEt/g8.qB2komT.jQgDHCBifK32', 0, 'Testing', 1),
(2, 24, 'Administrador', '$2y$10$/Mw1JVaqTrTigI0yHYC5PO7C8HBvrx4svl2VqN5/8TZ/EfLyV02Si', 0, 'Analista', 1),
(3, 18, 'Administrador', '$2y$10$Rjkhf9Wc7MNZMrttkaC.Z.HQCO8dcUDHh5fDr0L/vTgKw2dtEmPE.', 0, 'Analista', 1),
(4, 2001, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 1),
(5, 2002, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 1),
(6, 2003, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1),
(7, 2004, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1),
(8, 2005, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 3),
(9, 2006, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 3),
(10, 2007, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 2),
(11, 2008, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 2),
(12, 2009, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 1),
(13, 2010, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 2),
(14, 2011, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1),
(15, 2012, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 2),
(16, 2013, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 1),
(17, 2014, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 2),
(18, 2015, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 1),
(19, 2016, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 3),
(20, 2017, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 3),
(21, 2018, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 3),
(22, 2019, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 3),
(23, 2020, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 2),
(24, 2021, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 3),
(25, 2022, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 1),
(26, 2023, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 3),
(27, 2024, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 2),
(28, 2025, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 1),
(29, 2026, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 2),
(30, 2027, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1),
(31, 2028, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1),
(32, 2029, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 1),
(33, 2030, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 2),
(34, 2031, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1),
(35, 2032, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 1),
(36, 2033, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 1),
(37, 2034, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 2),
(38, 2035, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 2),
(39, 2036, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 1),
(40, 2037, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 3),
(41, 2038, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 3),
(42, 2039, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1),
(43, 2040, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 1),
(44, 2041, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 2),
(45, 2042, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 1),
(46, 2043, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 3),
(47, 2044, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 2),
(48, 2045, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Testing', 3),
(49, 2046, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Analista', 2),
(50, 2047, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 3),
(51, 2048, 'Funcionario', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 3),
(52, 2049, 'Supervisor', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1),
(53, 2050, 'Administrador', '$2y$10$bpx9X9SgRlnp73UH1jP/GenshkK.s1/fxZslk7ZEDsQJ9zo9od4NK', 0, 'Programador', 1);

--
-- Disparadores `usuario`
--
DROP TRIGGER IF EXISTS `despues_actualizar_usuario`;
DELIMITER $$
CREATE TRIGGER `despues_actualizar_usuario` AFTER UPDATE ON `usuario` FOR EACH ROW BEGIN
  DECLARE v_cambios TEXT DEFAULT '';
  IF NEW.Baja = 1 AND OLD.Baja = 0 THEN
    SET v_cambios = CONCAT('Usuario dado de baja (ID: ', OLD.ID_Usuario, ').');
  ELSEIF NEW.Baja = 0 AND OLD.Baja = 1 THEN
    SET v_cambios = CONCAT('Usuario dado de alta (ID: ', OLD.ID_Usuario, ').');
  ELSE
    IF NEW.Rol <> OLD.Rol THEN
      SET v_cambios = CONCAT(v_cambios, ' | Rol: ', OLD.Rol, ' -> ', NEW.Rol);
    END IF;
    IF NEW.Equipo <> OLD.Equipo THEN
      SET v_cambios = CONCAT(v_cambios, ' | Equipo: ', OLD.Equipo, ' -> ', NEW.Equipo);
    END IF;
    IF NEW.Clave <> OLD.Clave THEN
      SET v_cambios = CONCAT(v_cambios, ' | Clave actualizada');
    END IF;
  END IF;
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (COALESCE(@auditoria_usuario, OLD.ID_Usuario), 'UPDATE', 'usuario', OLD.ID_Usuario, v_cambios);
END
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `despues_eliminar_usuario`;
DELIMITER $$
CREATE TRIGGER `despues_eliminar_usuario` AFTER DELETE ON `usuario` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (COALESCE(@auditoria_usuario, OLD.ID_Usuario), 'DELETE', 'usuario', OLD.ID_Usuario,
          CONCAT('Usuario eliminado (ID: ', OLD.ID_Usuario, ').'));
END
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `despues_insertar_usuario`;
DELIMITER $$
CREATE TRIGGER `despues_insertar_usuario` AFTER INSERT ON `usuario` FOR EACH ROW BEGIN
  INSERT INTO auditoria (ID_Usuario, Accion, Tabla_Afectada, Registro_Afectado, Descripcion)
  VALUES (COALESCE(@auditoria_usuario, NEW.ID_Usuario), 'INSERT', 'usuario', NEW.ID_Usuario,
          CONCAT('Insert usuario ID: ', NEW.ID_Usuario));
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_supervision_empleados`
-- (Véase abajo para la vista actual)
--
DROP VIEW IF EXISTS `vw_supervision_empleados`;
CREATE TABLE IF NOT EXISTS `vw_supervision_empleados` (
`Apellido` varchar(32)
,`Cedula` int
,`Equipo` enum('Analista','Programador','Testing')
,`FechayHora_Entrada` datetime
,`FechayHora_Salida` datetime
,`FechayHoraDescansoEntrada` datetime
,`FechayHoraDescansoSalida` datetime
,`ID_Marca` int
,`ID_Usuario` int
,`MinutosTrabajados` bigint
,`Motivo` varchar(32)
,`Nombre` varchar(32)
,`PersonaBaja` tinyint(1)
,`Rol` enum('Administrador','Supervisor','Funcionario')
,`TipoDeMarca` enum('Regular','Irregular')
,`Turno` enum('Matutino','Vespertino','Nocturno')
,`TurnoEntrada` time
,`TurnoSalida` time
,`UsuarioBaja` tinyint(1)
,`Validacion` tinyint(1)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_supervision_empleados`
--
DROP TABLE IF EXISTS `vw_supervision_empleados`;

DROP VIEW IF EXISTS `vw_supervision_empleados`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_supervision_empleados`  AS SELECT `u`.`ID_Usuario` AS `ID_Usuario`, `p`.`Cedula` AS `Cedula`, `p`.`Nombre` AS `Nombre`, `p`.`Apellido` AS `Apellido`, `u`.`Rol` AS `Rol`, `u`.`Equipo` AS `Equipo`, `u`.`Baja` AS `UsuarioBaja`, `p`.`Baja` AS `PersonaBaja`, `h`.`Turno` AS `Turno`, `h`.`Entrada` AS `TurnoEntrada`, `h`.`Salida` AS `TurnoSalida`, `m`.`ID_Marca` AS `ID_Marca`, `m`.`FechayHora_Entrada` AS `FechayHora_Entrada`, `m`.`FechayHora_Salida` AS `FechayHora_Salida`, `m`.`FechayHoraDescansoEntrada` AS `FechayHoraDescansoEntrada`, `m`.`FechayHoraDescansoSalida` AS `FechayHoraDescansoSalida`, `m`.`Validacion` AS `Validacion`, `m`.`TipoDeMarca` AS `TipoDeMarca`, `m`.`Motivo` AS `Motivo`, (timestampdiff(MINUTE,`m`.`FechayHora_Entrada`,coalesce(`m`.`FechayHora_Salida`,now())) - coalesce(timestampdiff(MINUTE,`m`.`FechayHoraDescansoEntrada`,`m`.`FechayHoraDescansoSalida`),0)) AS `MinutosTrabajados` FROM (((`usuario` `u` join `persona` `p` on((`p`.`Cedula` = `u`.`Cedula`))) join `horarios` `h` on((`h`.`ID_Horario` = `u`.`ID_Horario`))) left join `marca` `m` on((`m`.`ID_Usuario` = `u`.`ID_Usuario`))) ;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditoria`
--
ALTER TABLE `auditoria`
  ADD CONSTRAINT `auditoria_ibfk_1` FOREIGN KEY (`ID_Usuario`) REFERENCES `usuario` (`ID_Usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `marca`
--
ALTER TABLE `marca`
  ADD CONSTRAINT `marca_ibfk_1` FOREIGN KEY (`ID_Usuario`) REFERENCES `usuario` (`ID_Usuario`);

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `usuario_ibfk_1` FOREIGN KEY (`Cedula`) REFERENCES `persona` (`Cedula`),
  ADD CONSTRAINT `usuario_ibfk_2` FOREIGN KEY (`ID_Horario`) REFERENCES `horarios` (`ID_Horario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

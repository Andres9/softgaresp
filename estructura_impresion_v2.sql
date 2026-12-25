-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: garesp_prueba_impresion_v2
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `impresion_v2_compras`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_compras` (
  `id_compra` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `categoria` enum('papel','tinta','toner','otro') NOT NULL,
  `descripcion` varchar(200) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 1.00,
  `importe` decimal(12,2) NOT NULL,
  `observaciones` text DEFAULT NULL,
  PRIMARY KEY (`id_compra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_comprobantes`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_comprobantes` (
  `id_comprobante` int(11) NOT NULL AUTO_INCREMENT,
  `id_trabajo` int(11) NOT NULL,
  `fecha_emision` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_comprobante`),
  UNIQUE KEY `uq_comprobante_trabajo` (`id_trabajo`),
  CONSTRAINT `fk_comprobante_trabajo` FOREIGN KEY (`id_trabajo`) REFERENCES `impresion_v2_trabajos` (`id_trabajo`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_configuracion`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_configuracion` (
  `id` int(11) NOT NULL,
  `porcentaje_insumos` decimal(5,2) NOT NULL DEFAULT 25.00,
  `porcentaje_mantenimiento` decimal(5,2) NOT NULL DEFAULT 10.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_costos`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_costos` (
  `id_costo` int(11) NOT NULL AUTO_INCREMENT,
  `id_impresora` int(11) DEFAULT NULL,
  `concepto` enum('papel_carta','papel_oficio','toner_bn','tinta_bn','tinta_color') NOT NULL,
  `costo_unitario` decimal(12,6) NOT NULL,
  `vigente_desde` date NOT NULL,
  PRIMARY KEY (`id_costo`),
  KEY `id_impresora` (`id_impresora`),
  CONSTRAINT `impresion_v2_costos_ibfk_1` FOREIGN KEY (`id_impresora`) REFERENCES `impresion_v2_impresoras` (`id_impresora`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_detalles`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_detalles` (
  `id_detalle` int(11) NOT NULL AUTO_INCREMENT,
  `id_trabajo` int(11) NOT NULL,
  `id_impresora` int(11) DEFAULT NULL,
  `operacion` enum('impresion','copia','escaneo') NOT NULL,
  `tipo_impresion` enum('blanco_negro','color','no_aplica') NOT NULL,
  `tamano` enum('carta','oficio','otro') NOT NULL DEFAULT 'carta',
  `modalidad` enum('simple','duplex','no_aplica') NOT NULL DEFAULT 'simple',
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL DEFAULT 0.00,
  `precio_reverso` decimal(10,2) NOT NULL DEFAULT 0.00,
  `importe` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_papel` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_consumibles` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detalle`),
  KEY `id_trabajo` (`id_trabajo`),
  CONSTRAINT `impresion_v2_detalles_ibfk_1` FOREIGN KEY (`id_trabajo`) REFERENCES `impresion_v2_trabajos` (`id_trabajo`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_impresoras`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_impresoras` (
  `id_impresora` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `tecnologia` varchar(50) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_impresora`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_mantenimiento`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_mantenimiento` (
  `id_mantenimiento` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `id_impresora` int(11) NOT NULL,
  `descripcion` varchar(200) NOT NULL,
  `importe` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id_mantenimiento`),
  KEY `id_impresora` (`id_impresora`),
  CONSTRAINT `impresion_v2_mantenimiento_ibfk_1` FOREIGN KEY (`id_impresora`) REFERENCES `impresion_v2_impresoras` (`id_impresora`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_tarifas`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_tarifas` (
  `id_tarifa` int(11) NOT NULL AUTO_INCREMENT,
  `tamano` enum('carta','oficio') NOT NULL,
  `modalidad` enum('simple','duplex') NOT NULL,
  `desde` int(11) NOT NULL,
  `hasta` int(11) DEFAULT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_tarifa`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_tarifas_color`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_tarifas_color` (
  `id_tarifa` int(11) NOT NULL AUTO_INCREMENT,
  `precio_minimo` decimal(10,2) NOT NULL DEFAULT 1.50,
  `precio_maximo` decimal(10,2) NOT NULL DEFAULT 8.00,
  `vigente` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_tarifa`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `impresion_v2_trabajos`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impresion_v2_trabajos` (
  `id_trabajo` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `id_impresora` int(11) DEFAULT NULL,
  `tipo` enum('cliente','propio') NOT NULL,
  `cliente` varchar(150) DEFAULT NULL,
  `metodo_pago` enum('efectivo','transferencia','tarjeta') DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `total_cobrado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_estimado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reserva_insumos` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reserva_mantenimiento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ganancia_disponible` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_trabajo`),
  KEY `id_impresora` (`id_impresora`),
  CONSTRAINT `impresion_v2_trabajos_ibfk_1` FOREIGN KEY (`id_impresora`) REFERENCES `impresion_v2_impresoras` (`id_impresora`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-24 15:55:45

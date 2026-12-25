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

DROP TABLE IF EXISTS `impresion_v2_compras`;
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
-- Dumping data for table `impresion_v2_compras`
--

LOCK TABLES `impresion_v2_compras` WRITE;
/*!40000 ALTER TABLE `impresion_v2_compras` DISABLE KEYS */;
/*!40000 ALTER TABLE `impresion_v2_compras` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_comprobantes`
--

DROP TABLE IF EXISTS `impresion_v2_comprobantes`;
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
-- Dumping data for table `impresion_v2_comprobantes`
--

LOCK TABLES `impresion_v2_comprobantes` WRITE;
/*!40000 ALTER TABLE `impresion_v2_comprobantes` DISABLE KEYS */;
INSERT INTO `impresion_v2_comprobantes` VALUES (1,11,'2026-12-24 15:38:46'),(3,10,'2026-12-24 15:40:23'),(4,3,'2026-12-24 15:40:27'),(6,9,'2026-12-24 15:44:30'),(7,8,'2026-12-24 15:46:06');
/*!40000 ALTER TABLE `impresion_v2_comprobantes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_configuracion`
--

DROP TABLE IF EXISTS `impresion_v2_configuracion`;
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
-- Dumping data for table `impresion_v2_configuracion`
--

LOCK TABLES `impresion_v2_configuracion` WRITE;
/*!40000 ALTER TABLE `impresion_v2_configuracion` DISABLE KEYS */;
INSERT INTO `impresion_v2_configuracion` VALUES (1,25.00,10.00);
/*!40000 ALTER TABLE `impresion_v2_configuracion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_costos`
--

DROP TABLE IF EXISTS `impresion_v2_costos`;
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
-- Dumping data for table `impresion_v2_costos`
--

LOCK TABLES `impresion_v2_costos` WRITE;
/*!40000 ALTER TABLE `impresion_v2_costos` DISABLE KEYS */;
INSERT INTO `impresion_v2_costos` VALUES (1,NULL,'papel_carta',0.200000,'2026-12-23'),(2,NULL,'papel_oficio',0.360000,'2026-12-23'),(3,1,'toner_bn',0.100000,'2026-12-23'),(4,2,'tinta_bn',0.050000,'2026-12-23'),(5,2,'tinta_color',0.128571,'2026-12-23');
/*!40000 ALTER TABLE `impresion_v2_costos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_detalles`
--

DROP TABLE IF EXISTS `impresion_v2_detalles`;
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
-- Dumping data for table `impresion_v2_detalles`
--

LOCK TABLES `impresion_v2_detalles` WRITE;
/*!40000 ALTER TABLE `impresion_v2_detalles` DISABLE KEYS */;
INSERT INTO `impresion_v2_detalles` VALUES (1,1,NULL,'impresion','blanco_negro','carta','simple',10,1.00,0.00,0.00,2.00,1.00,3.00),(2,2,NULL,'impresion','blanco_negro','carta','simple',10,1.00,0.00,10.00,2.00,1.00,3.00),(3,3,NULL,'impresion','blanco_negro','carta','simple',5,1.00,0.00,5.00,1.00,0.50,1.50),(4,3,NULL,'escaneo','no_aplica','otro','no_aplica',3,3.00,0.00,9.00,0.00,0.00,0.00),(5,4,NULL,'impresion','blanco_negro','carta','simple',5,1.00,0.00,0.00,1.00,0.50,1.50),(6,4,NULL,'impresion','blanco_negro','carta','simple',3,1.00,0.00,0.00,0.60,0.30,0.90),(7,5,NULL,'impresion','blanco_negro','carta','simple',5,1.00,0.00,0.00,1.00,0.50,1.50),(8,5,NULL,'impresion','blanco_negro','carta','simple',3,1.00,0.00,0.00,0.60,0.30,0.90),(9,6,NULL,'impresion','blanco_negro','carta','simple',5,1.00,0.00,0.00,1.00,0.50,1.50),(10,6,NULL,'escaneo','no_aplica','otro','no_aplica',3,3.00,0.00,0.00,0.00,0.00,0.00),(11,7,NULL,'impresion','blanco_negro','carta','simple',10,1.00,0.00,10.00,2.00,1.00,3.00),(12,8,NULL,'impresion','blanco_negro','carta','simple',10,1.00,0.00,10.00,2.00,0.50,2.50),(13,8,NULL,'escaneo','no_aplica','otro','no_aplica',3,3.00,0.00,9.00,0.00,0.00,0.00),(14,8,NULL,'impresion','color','carta','simple',1,5.00,0.00,5.00,0.20,0.13,0.33),(15,9,1,'impresion','blanco_negro','carta','simple',5,1.00,0.00,5.00,1.00,0.50,1.50),(16,10,2,'impresion','color','carta','simple',3,5.00,0.00,15.00,0.60,0.39,0.99),(17,11,1,'impresion','blanco_negro','carta','simple',10,1.00,0.00,10.00,2.00,1.00,3.00),(18,11,2,'impresion','color','carta','simple',3,5.00,0.00,15.00,0.60,0.39,0.99),(19,11,NULL,'escaneo','no_aplica','otro','no_aplica',2,3.00,0.00,6.00,0.00,0.00,0.00);
/*!40000 ALTER TABLE `impresion_v2_detalles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_impresoras`
--

DROP TABLE IF EXISTS `impresion_v2_impresoras`;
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
-- Dumping data for table `impresion_v2_impresoras`
--

LOCK TABLES `impresion_v2_impresoras` WRITE;
/*!40000 ALTER TABLE `impresion_v2_impresoras` DISABLE KEYS */;
INSERT INTO `impresion_v2_impresoras` VALUES (1,'Kyocera ECOSYS M2040dn','Laser monocromatica',1),(2,'Canon PIXMA G4110','Inyeccion de tinta',1);
/*!40000 ALTER TABLE `impresion_v2_impresoras` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_mantenimiento`
--

DROP TABLE IF EXISTS `impresion_v2_mantenimiento`;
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
-- Dumping data for table `impresion_v2_mantenimiento`
--

LOCK TABLES `impresion_v2_mantenimiento` WRITE;
/*!40000 ALTER TABLE `impresion_v2_mantenimiento` DISABLE KEYS */;
/*!40000 ALTER TABLE `impresion_v2_mantenimiento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_tarifas`
--

DROP TABLE IF EXISTS `impresion_v2_tarifas`;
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
-- Dumping data for table `impresion_v2_tarifas`
--

LOCK TABLES `impresion_v2_tarifas` WRITE;
/*!40000 ALTER TABLE `impresion_v2_tarifas` DISABLE KEYS */;
INSERT INTO `impresion_v2_tarifas` VALUES (1,'carta','simple',1,50,1.00),(2,'carta','simple',51,NULL,0.70),(3,'carta','duplex',1,50,2.00),(4,'carta','duplex',51,NULL,1.40),(5,'oficio','simple',1,50,1.50),(6,'oficio','simple',51,NULL,1.20),(7,'oficio','duplex',1,50,3.00),(8,'oficio','duplex',51,NULL,2.40);
/*!40000 ALTER TABLE `impresion_v2_tarifas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_tarifas_color`
--

DROP TABLE IF EXISTS `impresion_v2_tarifas_color`;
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
-- Dumping data for table `impresion_v2_tarifas_color`
--

LOCK TABLES `impresion_v2_tarifas_color` WRITE;
/*!40000 ALTER TABLE `impresion_v2_tarifas_color` DISABLE KEYS */;
INSERT INTO `impresion_v2_tarifas_color` VALUES (1,1.00,8.00,1);
/*!40000 ALTER TABLE `impresion_v2_tarifas_color` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impresion_v2_trabajos`
--

DROP TABLE IF EXISTS `impresion_v2_trabajos`;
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

--
-- Dumping data for table `impresion_v2_trabajos`
--

LOCK TABLES `impresion_v2_trabajos` WRITE;
/*!40000 ALTER TABLE `impresion_v2_trabajos` DISABLE KEYS */;
INSERT INTO `impresion_v2_trabajos` VALUES (1,'2026-12-23 19:22:39',1,'propio','','','',0.00,3.00,0.00,0.00,0.00),(2,'2026-12-23 19:23:23',1,'cliente','Prueba de guardado','','',10.00,3.00,2.50,1.00,6.50),(3,'2026-12-23 19:25:48',1,'cliente','Prueba varios conceptos','','',14.00,1.50,3.50,1.40,9.10),(4,'2026-12-23 19:28:27',1,'propio','','','',0.00,2.40,0.00,0.00,0.00),(5,'2026-12-23 19:30:39',1,'propio','','','',0.00,2.40,0.00,0.00,0.00),(6,'2026-12-23 19:37:13',1,'propio','','','',0.00,1.50,0.00,0.00,0.00),(7,'2026-12-23 19:43:19',1,'cliente','GENERICO','','',10.00,3.00,2.50,1.00,6.50),(8,'2026-12-24 13:09:40',2,'cliente','Prueba','','',24.00,2.83,6.00,2.40,15.60),(9,'2026-12-24 13:44:27',NULL,'cliente','Prueba','','',5.00,1.50,1.25,0.50,3.25),(10,'2026-12-24 13:45:44',NULL,'cliente','Prueba','','',15.00,0.99,3.75,1.50,9.75),(11,'2026-12-24 13:47:57',NULL,'cliente','Prueba','','',31.00,3.99,7.75,3.10,20.15);
/*!40000 ALTER TABLE `impresion_v2_trabajos` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-24 15:51:32

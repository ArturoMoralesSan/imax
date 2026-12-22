-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: imax
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'dashboard.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(2,'services.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(3,'services.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(4,'services.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(5,'services.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(6,'expenses.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(7,'expenses.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(8,'expenses.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(9,'expenses.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(10,'delete-requests.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(11,'delete-requests.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(12,'delete-requests.approve','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(13,'doctors.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(14,'doctors.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(15,'doctors.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(16,'doctors.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(17,'studies.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(18,'studies.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(19,'studies.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(20,'studies.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(21,'payments.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(22,'payments.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(23,'payments.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(24,'payments.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(25,'type-expenses.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(26,'type-expenses.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(27,'type-expenses.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(28,'type-expenses.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(29,'branches.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(30,'branches.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(31,'branches.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(32,'branches.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(33,'branches.all','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(34,'races.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(35,'races.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(36,'races.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(37,'races.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(38,'registrations.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(39,'registrations.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(40,'registrations.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(41,'registrations.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(42,'statistics.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(43,'closures.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(44,'giveaways.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(45,'giveaways.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(46,'giveaways.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(47,'giveaways.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(48,'giveaways.validate','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(49,'users.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(50,'users.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(51,'users.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(52,'users.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(53,'roles.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(54,'roles.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(55,'roles.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(56,'roles.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(57,'permissions.view','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(58,'permissions.create','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(59,'permissions.edit','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(60,'permissions.delete','web','2026-12-18 01:14:44','2026-12-18 01:14:44');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'SuperAdmin','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(2,'encargado','web','2026-12-18 01:14:44','2026-12-18 01:14:44'),(3,'sorteos','web','2026-12-18 01:14:44','2026-12-18 01:14:44');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_has_permissions`
--

DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_has_permissions`
--

LOCK TABLES `role_has_permissions` WRITE;
/*!40000 ALTER TABLE `role_has_permissions` DISABLE KEYS */;
INSERT INTO `role_has_permissions` VALUES (1,2),(2,2),(3,2),(4,2),(6,2),(7,2),(8,2),(10,2),(11,2),(13,2),(14,2),(15,2),(16,2),(34,2),(35,2),(36,2),(37,2),(38,2),(39,2),(40,2),(41,2),(1,3),(44,3),(45,3),(46,3),(47,3),(48,3);
/*!40000 ALTER TABLE `role_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_permissions`
--

DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_permissions`
--

LOCK TABLES `model_has_permissions` WRITE;
/*!40000 ALTER TABLE `model_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `model_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_roles`
--

DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_roles`
--

LOCK TABLES `model_has_roles` WRITE;
/*!40000 ALTER TABLE `model_has_roles` DISABLE KEYS */;
INSERT INTO `model_has_roles` VALUES (2,'App\\Models\\User',1),(1,'App\\Models\\User',3),(2,'App\\Models\\User',4),(2,'App\\Models\\User',8),(2,'App\\Models\\User',9),(1,'App\\Models\\User',10),(2,'App\\Models\\User',11),(2,'App\\Models\\User',18),(2,'App\\Models\\User',19);
/*!40000 ALTER TABLE `model_has_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menus`
--

DROP TABLE IF EXISTS `menus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `menus` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order` int unsigned NOT NULL DEFAULT '0',
  `route` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_submenu` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menus`
--

LOCK TABLES `menus` WRITE;
/*!40000 ALTER TABLE `menus` DISABLE KEYS */;
INSERT INTO `menus` VALUES (1,'Panel','LayoutDashboard',1,'admin.dashboard',0,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(2,'Servicios','ClipboardList',2,NULL,1,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(3,'Gastos','Wallet',3,NULL,1,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(4,'Indicadores','ChartColumn',4,NULL,1,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(5,'Carreras','Trophy',5,NULL,1,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(6,'Sorteos','Gift',6,NULL,1,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(7,'Administración','Settings',7,NULL,1,'2026-12-18 01:14:44','2026-12-18 01:14:44');
/*!40000 ALTER TABLE `menus` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `links`
--

DROP TABLE IF EXISTS `links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `menu_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order` int unsigned NOT NULL DEFAULT '0',
  `route` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permission_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `links_menu_id_foreign` (`menu_id`),
  KEY `links_permission_id_foreign` (`permission_id`),
  CONSTRAINT `links_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE CASCADE,
  CONSTRAINT `links_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `links`
--

LOCK TABLES `links` WRITE;
/*!40000 ALTER TABLE `links` DISABLE KEYS */;
INSERT INTO `links` VALUES (1,2,'Registrar servicio','FilePlus',1,'admin.services.create',3,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(2,2,'Lista de servicios','ClipboardList',2,'admin.services.index',2,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(3,2,'Doctores','Stethoscope',3,'admin.doctors.index',13,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(4,2,'Estudios','ScanLine',4,'admin.studies.index',17,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(5,2,'Tipos de pago','CreditCard',5,'admin.payments.index',21,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(6,2,'Sucursales','Building2',6,'admin.branches.index',29,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(7,3,'Registrar gasto','FilePlus',1,'admin.expenses.create',7,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(8,3,'Lista de gastos','Receipt',2,'admin.expenses.index',6,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(9,3,'Tipos de gasto','Tag',3,'admin.type-expenses.index',25,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(10,4,'Estadísticas de servicios','ChartColumn',1,'admin.statistics.services',42,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(11,4,'Estadísticas de gastos','ChartPie',2,'admin.statistics.expenses',42,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(12,4,'Cierres diarios','Calculator',3,'admin.closures.index',43,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(13,5,'Carreras','Flag',1,'admin.races.index',34,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(14,5,'Participantes','UsersRound',2,'admin.registrations.index',38,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(15,5,'Estadísticas','ChartColumn',3,'admin.registrations.stats',38,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(16,6,'Lista de sorteos','Gift',1,'admin.giveaways.index',44,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(17,6,'Validar participante','BadgeCheck',2,'admin.giveaways.validator',48,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(18,7,'Solicitudes de eliminación','Trash2',1,'admin.delete-requests.index',10,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(19,7,'Usuarios','Users',2,'admin.users.index',49,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(20,7,'Roles','Shield',3,'admin.roles.index',53,'2026-12-18 01:14:44','2026-12-18 01:14:44'),(21,7,'Permisos','KeyRound',4,'admin.permissions.index',57,'2026-12-18 01:14:44','2026-12-18 01:14:44');
/*!40000 ALTER TABLE `links` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-20 17:43:33

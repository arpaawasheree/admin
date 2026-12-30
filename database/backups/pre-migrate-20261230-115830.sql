-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: administrator_sman3_slo_sch_id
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
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `subject_type` varchar(120) DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=379 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 09:23:51',NULL),(2,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 09:25:15',NULL),(3,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 09:26:29',NULL),(4,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 15:26:47',NULL),(5,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 15:30:49',NULL),(6,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 15:38:03',NULL),(7,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 15:42:00',NULL),(8,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 15:43:29',NULL),(9,1,'login',NULL,NULL,'127.0.0.1','2026-09-30 15:50:28',NULL),(10,1,'login',NULL,NULL,'127.0.0.1','2026-10-01 02:44:39',NULL),(11,1,'login',NULL,NULL,'127.0.0.1','2026-10-01 02:52:55',NULL),(12,1,'login',NULL,NULL,'127.0.0.1','2026-10-01 04:12:25',NULL),(13,1,'login',NULL,NULL,'127.0.0.1','2026-10-01 04:37:40',NULL),(14,1,'login',NULL,NULL,'127.0.0.1','2026-10-01 04:43:28',NULL),(15,1,'login',NULL,NULL,'127.0.0.1','2026-10-01 05:15:39',NULL),(16,1,'logout',NULL,NULL,'127.0.0.1','2026-10-01 05:18:03',NULL),(17,1,'login',NULL,NULL,'127.0.0.1','2026-10-01 05:26:09',NULL),(18,1,'login',NULL,NULL,'127.0.0.1','2026-10-01 05:44:20',NULL),(19,1,'login',NULL,NULL,'127.0.0.1','2026-10-02 00:55:27',NULL),(20,1,'login',NULL,NULL,'127.0.0.1','2026-10-02 01:15:36',NULL),(21,1,'logout',NULL,NULL,'127.0.0.1','2026-10-02 01:19:04',NULL),(22,2,'login',NULL,NULL,'127.0.0.1','2026-10-02 01:48:49',NULL),(23,2,'login',NULL,NULL,'127.0.0.1','2026-10-02 02:04:23',NULL),(24,2,'login',NULL,NULL,'127.0.0.1','2026-10-02 02:07:09',NULL),(25,3,'login',NULL,NULL,'127.0.0.1','2026-10-02 02:12:29',NULL),(26,3,'login',NULL,NULL,'127.0.0.1','2026-10-02 02:13:51',NULL),(27,3,'login',NULL,NULL,'127.0.0.1','2026-10-02 02:15:11',NULL),(28,2,'login',NULL,NULL,'127.0.0.1','2026-10-02 02:51:08',NULL),(29,4,'login',NULL,NULL,'127.0.0.1','2026-10-02 05:41:34',NULL),(30,4,'login',NULL,NULL,'127.0.0.1','2026-10-02 05:41:57',NULL),(31,2,'work.delete','App\\Models\\Work',2,'127.0.0.1','2026-10-02 05:46:46',NULL),(32,2,'backup.export-all',NULL,NULL,'127.0.0.1','2026-10-02 06:03:33',NULL),(33,10,'login',NULL,NULL,'127.0.0.1','2026-10-03 02:17:49',NULL),(34,10,'logout',NULL,NULL,'127.0.0.1','2026-10-03 04:14:57',NULL),(35,18,'login',NULL,NULL,'127.0.0.1','2026-10-03 04:18:18',NULL),(36,18,'logout',NULL,NULL,'127.0.0.1','2026-10-03 04:18:44',NULL),(37,10,'login',NULL,NULL,'127.0.0.1','2026-10-03 04:18:52',NULL),(38,10,'login',NULL,NULL,'127.0.0.1','2026-10-03 08:40:31',NULL),(39,10,'inbox.delete','App\\Models\\Aspiration',2,'127.0.0.1','2026-10-03 08:55:51',NULL),(40,10,'inbox.delete','App\\Models\\Aspiration',1,'127.0.0.1','2026-10-03 08:55:53',NULL),(41,10,'inbox.delete','App\\Models\\ServiceRequest',1,'127.0.0.1','2026-10-03 08:59:32',NULL),(42,10,'member.update','App\\Models\\Member',1,'127.0.0.1','2026-10-03 09:00:29',NULL),(43,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-03 11:17:40',NULL),(44,10,'article.create','App\\Models\\Article',1,'127.0.0.1','2026-10-03 12:21:19',NULL),(45,10,'article.update','App\\Models\\Article',1,'127.0.0.1','2026-10-03 12:21:31',NULL),(46,10,'login',NULL,NULL,'127.0.0.1','2026-10-03 22:31:05',NULL),(47,10,'login',NULL,NULL,'127.0.0.1','2026-10-04 09:27:39',NULL),(48,10,'navigation.update','App\\Models\\Navigation',1,'127.0.0.1','2026-10-04 09:28:48',NULL),(49,10,'navigation.update','App\\Models\\Navigation',1,'127.0.0.1','2026-10-04 09:29:11',NULL),(50,10,'division.update','App\\Models\\Division',1,'127.0.0.1','2026-10-04 09:29:16',NULL),(51,10,'navigation.update','App\\Models\\Navigation',2,'127.0.0.1','2026-10-04 09:29:21',NULL),(52,10,'event.create','App\\Models\\Event',1,'127.0.0.1','2026-10-04 09:31:13',NULL),(53,10,'event.create','App\\Models\\Event',2,'127.0.0.1','2026-10-04 09:31:33',NULL),(54,32,'login',NULL,NULL,'127.0.0.1','2026-10-04 12:17:20',NULL),(55,32,'logout',NULL,NULL,'127.0.0.1','2026-10-04 12:18:31',NULL),(56,10,'login',NULL,NULL,'127.0.0.1','2026-10-04 12:18:36',NULL),(57,10,'login',NULL,NULL,'127.0.0.1','2026-10-05 11:01:22',NULL),(58,10,'login',NULL,NULL,'127.0.0.1','2026-10-05 14:26:39',NULL),(59,4,'login',NULL,NULL,'127.0.0.1','2026-10-07 14:11:40',NULL),(60,4,'password.change',NULL,NULL,'127.0.0.1','2026-10-07 14:12:45',NULL),(61,4,'user.update','App\\Models\\User',10,'127.0.0.1','2026-10-07 14:19:27',NULL),(62,4,'logout',NULL,NULL,'127.0.0.1','2026-10-07 14:19:58',NULL),(63,10,'login',NULL,NULL,'127.0.0.1','2026-10-07 14:20:14',NULL),(64,10,'login',NULL,NULL,'127.0.0.1','2026-10-07 22:00:08',NULL),(65,10,'password.change',NULL,NULL,'127.0.0.1','2026-10-07 22:01:48',NULL),(66,10,'user.update','App\\Models\\User',10,'127.0.0.1','2026-10-07 22:02:22',NULL),(67,10,'login',NULL,NULL,'127.0.0.1','2026-10-08 12:33:20',NULL),(68,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-08 12:47:52',NULL),(69,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-08 12:47:57',NULL),(70,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-08 12:48:04',NULL),(71,10,'login',NULL,NULL,'127.0.0.1','2026-10-09 06:36:45',NULL),(72,10,'recruitment.status',NULL,NULL,'127.0.0.1','2026-10-09 06:38:05',NULL),(73,10,'faq.reorder','App\\Models\\Faq',1,'127.0.0.1','2026-10-09 07:58:35',NULL),(74,10,'faq.reorder','App\\Models\\Faq',2,'127.0.0.1','2026-10-09 07:58:36',NULL),(75,10,'faq.reorder','App\\Models\\Faq',1,'127.0.0.1','2026-10-09 07:58:37',NULL),(76,10,'recruitment.question','App\\Models\\RecruitmentQuestion',4,'127.0.0.1','2026-10-09 08:09:32',NULL),(77,10,'login',NULL,NULL,'127.0.0.1','2026-10-09 13:06:01',NULL),(78,10,'member.delete','App\\Models\\Member',1,'127.0.0.1','2026-10-09 13:06:10',NULL),(79,10,'media.update','App\\Models\\SiteMedia',5,'127.0.0.1','2026-10-09 15:53:30',NULL),(80,10,'media.update','App\\Models\\SiteMedia',5,'127.0.0.1','2026-10-09 15:54:13',NULL),(81,10,'logout',NULL,NULL,'127.0.0.1','2026-10-09 16:00:55',NULL),(82,10,'login',NULL,NULL,'127.0.0.1','2026-10-09 16:01:37',NULL),(83,10,'user.update','App\\Models\\User',32,'127.0.0.1','2026-10-09 16:33:35',NULL),(84,10,'logout',NULL,NULL,'127.0.0.1','2026-10-09 16:33:40',NULL),(85,32,'login',NULL,NULL,'127.0.0.1','2026-10-09 16:33:50',NULL),(86,32,'logout',NULL,NULL,'127.0.0.1','2026-10-09 17:08:57',NULL),(87,10,'login',NULL,NULL,'127.0.0.1','2026-10-09 17:08:59',NULL),(88,10,'logout',NULL,NULL,'127.0.0.1','2026-10-09 17:09:01',NULL),(89,32,'login',NULL,NULL,'127.0.0.1','2026-10-09 17:09:13',NULL),(90,10,'login',NULL,NULL,'127.0.0.1','2026-10-10 01:37:26',NULL),(91,10,'media.update','App\\Models\\SiteMedia',7,'127.0.0.1','2026-10-10 01:39:59',NULL),(92,10,'media.update','App\\Models\\SiteMedia',4,'127.0.0.1','2026-10-10 01:40:19',NULL),(93,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 02:02:45',NULL),(94,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 02:03:36',NULL),(95,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 02:04:10',NULL),(96,10,'work.update','App\\Models\\Work',23,'127.0.0.1','2026-10-10 03:21:34',NULL),(97,10,'work.update','App\\Models\\Work',23,'127.0.0.1','2026-10-10 03:44:05',NULL),(98,10,'work.update','App\\Models\\Work',23,'127.0.0.1','2026-10-10 04:53:58',NULL),(99,10,'work.update','App\\Models\\Work',23,'127.0.0.1','2026-10-10 05:01:07',NULL),(100,10,'login',NULL,NULL,'127.0.0.1','2026-10-10 10:46:25',NULL),(101,10,'login',NULL,NULL,'127.0.0.1','2026-10-10 14:10:11',NULL),(102,10,'work.update','App\\Models\\Work',23,'127.0.0.1','2026-10-10 14:10:35',NULL),(103,10,'work.update','App\\Models\\Work',3,'127.0.0.1','2026-10-10 14:11:32',NULL),(104,10,'work.update','App\\Models\\Work',3,'127.0.0.1','2026-10-10 14:19:01',NULL),(105,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 14:19:35',NULL),(106,10,'work.update','App\\Models\\Work',23,'127.0.0.1','2026-10-10 14:19:44',NULL),(107,10,'work.update','App\\Models\\Work',3,'127.0.0.1','2026-10-10 14:19:51',NULL),(108,10,'work.update','App\\Models\\Work',4,'127.0.0.1','2026-10-10 14:20:47',NULL),(109,10,'work.update','App\\Models\\Work',3,'127.0.0.1','2026-10-10 14:20:54',NULL),(110,10,'work.update','App\\Models\\Work',4,'127.0.0.1','2026-10-10 14:34:32',NULL),(111,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 15:11:32',NULL),(112,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 15:11:46',NULL),(113,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 15:12:02',NULL),(114,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 15:52:20',NULL),(115,10,'work.update','App\\Models\\Work',23,'127.0.0.1','2026-10-10 16:50:22',NULL),(116,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-10 16:53:15',NULL),(117,10,'login',NULL,NULL,'127.0.0.1','2026-10-10 21:55:02',NULL),(118,10,'work.update','App\\Models\\Work',3,'127.0.0.1','2026-10-10 22:09:52',NULL),(119,10,'work.update','App\\Models\\Work',4,'127.0.0.1','2026-10-10 23:19:16',NULL),(120,10,'work.update','App\\Models\\Work',5,'127.0.0.1','2026-10-10 23:35:22',NULL),(121,10,'work.update','App\\Models\\Work',5,'127.0.0.1','2026-10-10 23:44:40',NULL),(122,10,'login',NULL,NULL,'127.0.0.1','2026-10-11 02:06:54',NULL),(123,10,'login',NULL,NULL,'127.0.0.1','2026-10-11 02:07:12',NULL),(124,10,'login',NULL,NULL,'127.0.0.1','2026-10-11 02:07:36',NULL),(125,10,'login',NULL,NULL,'127.0.0.1','2026-10-11 02:08:32',NULL),(126,10,'work.update','App\\Models\\Work',6,'127.0.0.1','2026-10-11 02:20:37',NULL),(127,10,'work.update','App\\Models\\Work',7,'127.0.0.1','2026-10-11 02:35:52',NULL),(128,10,'work.update','App\\Models\\Work',8,'127.0.0.1','2026-10-11 04:31:14',NULL),(129,10,'work.update','App\\Models\\Work',9,'127.0.0.1','2026-10-11 04:58:07',NULL),(130,10,'work.update','App\\Models\\Work',6,'127.0.0.1','2026-10-11 04:58:19',NULL),(131,10,'work.update','App\\Models\\Work',10,'127.0.0.1','2026-10-11 05:21:24',NULL),(132,10,'work.update','App\\Models\\Work',10,'127.0.0.1','2026-10-11 05:22:18',NULL),(133,10,'login',NULL,NULL,'127.0.0.1','2026-10-11 10:23:15',NULL),(134,10,'work.update','App\\Models\\Work',11,'127.0.0.1','2026-10-11 10:26:52',NULL),(135,10,'work.update','App\\Models\\Work',12,'127.0.0.1','2026-10-11 10:43:08',NULL),(136,10,'work.update','App\\Models\\Work',13,'127.0.0.1','2026-10-11 11:42:13',NULL),(137,10,'work.update','App\\Models\\Work',14,'127.0.0.1','2026-10-11 11:58:25',NULL),(138,10,'work.create','App\\Models\\Work',24,'127.0.0.1','2026-10-11 12:28:02',NULL),(139,10,'recruitment.question','App\\Models\\RecruitmentQuestion',4,'127.0.0.1','2026-10-11 13:48:06',NULL),(140,10,'login',NULL,NULL,'127.0.0.1','2026-10-12 10:48:49',NULL),(141,10,'login',NULL,NULL,'127.0.0.1','2026-10-13 03:06:33',NULL),(142,10,'login',NULL,NULL,'127.0.0.1','2026-10-13 10:37:04',NULL),(143,10,'work.update','App\\Models\\Work',24,'127.0.0.1','2026-10-13 10:41:32',NULL),(144,10,'work.update','App\\Models\\Work',1,'127.0.0.1','2026-10-13 10:41:52',NULL),(145,10,'work.update','App\\Models\\Work',23,'127.0.0.1','2026-10-13 10:42:18',NULL),(146,10,'work.update','App\\Models\\Work',3,'127.0.0.1','2026-10-13 10:42:25',NULL),(147,10,'work.update','App\\Models\\Work',4,'127.0.0.1','2026-10-13 10:42:35',NULL),(148,10,'work.update','App\\Models\\Work',5,'127.0.0.1','2026-10-13 10:42:46',NULL),(149,10,'work.update','App\\Models\\Work',6,'127.0.0.1','2026-10-13 10:42:55',NULL),(150,10,'work.update','App\\Models\\Work',7,'127.0.0.1','2026-10-13 10:43:14',NULL),(151,10,'work.update','App\\Models\\Work',8,'127.0.0.1','2026-10-13 10:43:24',NULL),(152,10,'work.update','App\\Models\\Work',9,'127.0.0.1','2026-10-13 10:43:39',NULL),(153,10,'work.update','App\\Models\\Work',10,'127.0.0.1','2026-10-13 10:44:02',NULL),(154,10,'work.update','App\\Models\\Work',11,'127.0.0.1','2026-10-13 10:44:12',NULL),(155,10,'work.update','App\\Models\\Work',12,'127.0.0.1','2026-10-13 10:44:31',NULL),(156,10,'work.update','App\\Models\\Work',13,'127.0.0.1','2026-10-13 10:44:40',NULL),(157,10,'work.update','App\\Models\\Work',14,'127.0.0.1','2026-10-13 10:44:49',NULL),(158,10,'login',NULL,NULL,'127.0.0.1','2026-10-14 12:01:46',NULL),(159,10,'login',NULL,NULL,'127.0.0.1','2026-10-14 12:02:18',NULL),(160,10,'login',NULL,NULL,'127.0.0.1','2026-10-15 10:42:09',NULL),(161,10,'login',NULL,NULL,'182.9.8.79','2026-10-17 23:42:09',NULL),(162,10,'user.update','App\\Models\\User',11,'182.9.8.79','2026-10-17 23:43:15',NULL),(163,10,'user.update','App\\Models\\User',11,'182.9.8.79','2026-10-17 23:43:26',NULL),(164,11,'login',NULL,NULL,'140.213.170.148','2026-10-17 23:44:32',NULL),(165,11,'inbox.read','App\\Models\\Aspiration',1,'140.213.170.148','2026-10-17 23:45:00',NULL),(166,10,'role.update','App\\Models\\Role',6,'182.9.8.79','2026-10-17 23:47:32',NULL),(167,10,'role.update','App\\Models\\Role',7,'182.9.8.79','2026-10-17 23:47:32',NULL),(168,11,'member.update','App\\Models\\Member',8,'140.213.168.173','2026-10-17 23:49:12',NULL),(169,11,'login',NULL,NULL,'140.213.164.3','2026-10-18 01:57:10',NULL),(170,11,'member.update','App\\Models\\Member',8,'140.213.164.3','2026-10-18 01:58:10',NULL),(171,11,'member.update','App\\Models\\Member',8,'140.213.164.3','2026-10-18 01:58:51',NULL),(172,11,'login',NULL,NULL,'204.51.36.209','2026-10-18 05:46:53',NULL),(173,11,'member.update','App\\Models\\Member',8,'204.51.36.209','2026-10-18 05:52:04',NULL),(174,11,'member.update','App\\Models\\Member',8,'204.51.36.209','2026-10-18 05:52:21',NULL),(175,11,'member.update','App\\Models\\Member',8,'204.51.36.209','2026-10-18 05:53:45',NULL),(176,11,'inbox.read','App\\Models\\Aspiration',2,'204.51.36.209','2026-10-18 05:54:40',NULL),(177,11,'media.upload',NULL,NULL,'204.51.36.209','2026-10-18 05:55:43',NULL),(178,11,'member.update','App\\Models\\Member',8,'204.51.36.209','2026-10-18 05:56:07',NULL),(179,10,'login',NULL,NULL,'182.9.8.79','2026-10-18 09:19:51',NULL),(180,10,'work.update','App\\Models\\Work',7,'182.9.8.79','2026-10-18 09:21:24',NULL),(181,11,'media.update','App\\Models\\SiteMedia',1,'204.51.36.209','2026-10-18 11:34:05',NULL),(182,11,'login',NULL,NULL,'112.109.19.58','2026-10-19 01:47:33',NULL),(183,11,'logout',NULL,NULL,'112.109.19.58','2026-10-19 01:48:18',NULL),(184,11,'login',NULL,NULL,'112.109.19.58','2026-10-19 01:48:48',NULL),(185,11,'user.update','App\\Models\\User',29,'112.109.19.58','2026-10-19 01:54:51',NULL),(186,11,'user.update','App\\Models\\User',29,'112.109.19.58','2026-10-19 01:55:17',NULL),(187,11,'logout',NULL,NULL,'112.109.19.58','2026-10-19 01:55:22',NULL),(188,29,'login',NULL,NULL,'112.109.19.58','2026-10-19 01:55:38',NULL),(189,29,'recruitment.status',NULL,NULL,'112.109.19.58','2026-10-19 01:56:31',NULL),(190,29,'logout',NULL,NULL,'112.109.19.58','2026-10-19 01:58:14',NULL),(191,11,'login',NULL,NULL,'112.109.19.58','2026-10-19 01:58:17',NULL),(192,11,'role.update','App\\Models\\Role',6,'112.109.19.58','2026-10-19 01:59:19',NULL),(193,11,'role.update','App\\Models\\Role',7,'112.109.19.58','2026-10-19 01:59:19',NULL),(194,11,'member.update','App\\Models\\Member',8,'112.109.19.58','2026-10-19 01:59:52',NULL),(195,11,'member.update','App\\Models\\Member',8,'112.109.19.58','2026-10-19 02:00:24',NULL),(196,10,'login',NULL,NULL,'103.23.224.198','2026-10-19 07:48:44',NULL),(197,10,'login',NULL,NULL,'182.9.8.79','2026-10-19 11:33:00',NULL),(198,11,'login',NULL,NULL,'140.213.168.141','2026-10-19 11:35:04',NULL),(199,11,'user.create','App\\Models\\User',34,'140.213.162.80','2026-10-19 11:56:44',NULL),(200,34,'login',NULL,NULL,'103.51.205.48','2026-10-19 11:58:07',NULL),(201,10,'member.update','App\\Models\\Member',10,'182.9.8.79','2026-10-19 11:59:47',NULL),(202,10,'member.update','App\\Models\\Member',26,'182.9.8.79','2026-10-19 12:00:59',NULL),(203,10,'member.update','App\\Models\\Member',2,'182.9.8.79','2026-10-19 12:01:40',NULL),(204,10,'member.update','App\\Models\\Member',22,'182.9.8.79','2026-10-19 12:02:27',NULL),(205,10,'member.update','App\\Models\\Member',16,'182.9.8.79','2026-10-19 12:03:30',NULL),(206,10,'member.update','App\\Models\\Member',17,'182.9.8.79','2026-10-19 12:04:46',NULL),(207,10,'member.update','App\\Models\\Member',23,'182.9.8.79','2026-10-19 12:07:14',NULL),(208,10,'member.update','App\\Models\\Member',7,'182.9.8.79','2026-10-19 12:09:57',NULL),(209,10,'member.update','App\\Models\\Member',25,'182.9.8.79','2026-10-19 12:10:40',NULL),(210,10,'member.update','App\\Models\\Member',6,'182.9.8.79','2026-10-19 12:11:42',NULL),(211,10,'member.update','App\\Models\\Member',18,'182.9.8.79','2026-10-19 12:12:42',NULL),(212,10,'member.update','App\\Models\\Member',20,'182.9.8.79','2026-10-19 12:13:31',NULL),(213,10,'member.update','App\\Models\\Member',15,'182.9.8.79','2026-10-19 12:14:33',NULL),(214,10,'member.update','App\\Models\\Member',11,'182.9.8.79','2026-10-19 12:16:36',NULL),(215,10,'member.update','App\\Models\\Member',12,'182.9.8.79','2026-10-19 12:18:08',NULL),(216,10,'member.update','App\\Models\\Member',5,'182.9.8.79','2026-10-19 12:20:34',NULL),(217,10,'member.update','App\\Models\\Member',3,'182.9.8.79','2026-10-19 12:21:41',NULL),(218,10,'member.update','App\\Models\\Member',14,'182.9.8.79','2026-10-19 12:22:21',NULL),(219,10,'member.update','App\\Models\\Member',19,'182.9.8.79','2026-10-19 12:24:02',NULL),(220,10,'member.update','App\\Models\\Member',21,'182.9.8.79','2026-10-19 12:24:36',NULL),(221,10,'member.update','App\\Models\\Member',9,'182.9.8.79','2026-10-19 12:25:20',NULL),(222,10,'member.update','App\\Models\\Member',24,'182.9.8.79','2026-10-19 12:26:21',NULL),(223,11,'member.update','App\\Models\\Member',8,'204.51.38.58','2026-10-19 12:31:57',NULL),(224,11,'member.update','App\\Models\\Member',8,'204.51.38.58','2026-10-19 12:32:50',NULL),(225,11,'member.update','App\\Models\\Member',4,'204.51.38.58','2026-10-19 12:33:21',NULL),(226,11,'work.update','App\\Models\\Work',22,'204.51.38.58','2026-10-19 12:34:45',NULL),(227,11,'work.update','App\\Models\\Work',21,'204.51.38.58','2026-10-19 12:34:54',NULL),(228,11,'work.update','App\\Models\\Work',20,'204.51.38.58','2026-10-19 12:35:13',NULL),(229,11,'work.update','App\\Models\\Work',19,'204.51.38.58','2026-10-19 12:35:23',NULL),(230,11,'work.update','App\\Models\\Work',18,'204.51.38.58','2026-10-19 12:35:32',NULL),(231,11,'work.update','App\\Models\\Work',17,'204.51.38.58','2026-10-19 12:35:43',NULL),(232,10,'member.update','App\\Models\\Member',13,'182.9.8.79','2026-10-19 12:37:12',NULL),(233,10,'member.update','App\\Models\\Member',11,'182.9.8.79','2026-10-19 12:40:10',NULL),(234,11,'login',NULL,NULL,'204.51.38.58','2026-10-19 12:44:17',NULL),(235,10,'member.update','App\\Models\\Member',25,'182.9.8.79','2026-10-19 12:45:49',NULL),(236,10,'member.update','App\\Models\\Member',26,'182.9.8.79','2026-10-19 12:47:07',NULL),(237,11,'work.create','App\\Models\\Work',25,'204.51.38.58','2026-10-19 12:49:56',NULL),(238,11,'work.update','App\\Models\\Work',15,'204.51.38.58','2026-10-19 13:04:42',NULL),(239,11,'work.update','App\\Models\\Work',16,'204.51.38.58','2026-10-19 13:04:50',NULL),(240,11,'work.update','App\\Models\\Work',15,'204.51.38.58','2026-10-19 13:05:22',NULL),(241,10,'work.update','App\\Models\\Work',25,'182.9.8.79','2026-10-19 13:07:41',NULL),(242,11,'member.update','App\\Models\\Member',9,'204.51.38.58','2026-10-19 13:07:48',NULL),(243,10,'work.update','App\\Models\\Work',25,'182.9.8.79','2026-10-19 13:07:59',NULL),(244,11,'work.update','App\\Models\\Work',25,'204.51.38.58','2026-10-19 13:10:04',NULL),(245,11,'member.update','App\\Models\\Member',4,'204.51.38.58','2026-10-19 13:12:15',NULL),(246,10,'inbox.delete','App\\Models\\Aspiration',2,'182.9.8.79','2026-10-19 13:23:57',NULL),(247,10,'inbox.delete','App\\Models\\Aspiration',1,'182.9.8.79','2026-10-19 13:23:59',NULL),(248,11,'role.update','App\\Models\\Role',6,'204.51.38.58','2026-10-19 14:58:58',NULL),(249,11,'role.update','App\\Models\\Role',7,'204.51.38.58','2026-10-19 14:58:58',NULL),(250,10,'login',NULL,NULL,'182.9.8.79','2026-10-19 22:28:59',NULL),(251,10,'member.update','App\\Models\\Member',17,'182.9.8.79','2026-10-19 22:39:15',NULL),(252,10,'member.update','App\\Models\\Member',15,'182.9.8.79','2026-10-19 22:41:56',NULL),(253,10,'member.update','App\\Models\\Member',25,'182.9.8.79','2026-10-19 22:42:09',NULL),(254,11,'login',NULL,NULL,'112.109.19.58','2026-10-20 05:07:58',NULL),(255,11,'media.update','App\\Models\\SiteMedia',9,'112.109.19.58','2026-10-20 06:48:58',NULL),(256,11,'recruitment.status',NULL,NULL,'204.51.38.58','2026-10-20 10:31:53',NULL),(257,11,'recruitment.apply','App\\Models\\RecruitmentApplication',1,'204.51.38.58','2026-10-20 10:32:17',NULL),(258,11,'recruitment.status',NULL,NULL,'204.51.38.58','2026-10-20 10:32:53',NULL),(259,11,'login',NULL,NULL,'204.51.38.58','2026-10-20 11:43:15',NULL),(260,11,'user.update','App\\Models\\User',7,'204.51.38.58','2026-10-20 12:11:11',NULL),(261,11,'member.update','App\\Models\\Member',8,'204.51.38.58','2026-10-20 13:30:49',NULL),(262,11,'member.update','App\\Models\\Member',8,'204.51.38.58','2026-10-20 13:31:52',NULL),(263,11,'media.update','App\\Models\\SiteMedia',3,'204.51.38.58','2026-10-20 13:33:06',NULL),(264,10,'login',NULL,NULL,'112.109.19.58','2026-10-21 04:35:55',NULL),(265,10,'media.delete','App\\Models\\SiteMedia',1,'112.109.19.58','2026-10-21 04:37:01',NULL),(266,10,'media.delete','App\\Models\\SiteMedia',2,'112.109.19.58','2026-10-21 04:37:14',NULL),(267,11,'login',NULL,NULL,'140.213.168.154','2026-10-21 07:45:49',NULL),(268,11,'login',NULL,NULL,'140.213.168.154','2026-10-21 07:46:15',NULL),(269,11,'user.update','App\\Models\\User',34,'140.213.168.154','2026-10-21 07:49:20',NULL),(270,11,'user.update','App\\Models\\User',34,'140.213.168.154','2026-10-21 07:49:33',NULL),(271,11,'login',NULL,NULL,'140.213.168.72','2026-10-22 06:55:52',NULL),(272,11,'member.update','App\\Models\\Member',8,'140.213.168.72','2026-10-22 06:58:25',NULL),(273,11,'login',NULL,NULL,'204.51.34.97','2026-10-22 12:05:48',NULL),(274,11,'login',NULL,NULL,'204.51.34.97','2026-10-22 12:06:08',NULL),(275,11,'login',NULL,NULL,'204.51.34.97','2026-10-22 12:39:21',NULL),(276,10,'login',NULL,NULL,'182.9.1.155','2026-10-22 12:58:22',NULL),(277,10,'login',NULL,NULL,'182.9.1.155','2026-10-22 12:58:22',NULL),(278,10,'media.update','App\\Models\\SiteMedia',3,'182.9.1.155','2026-10-22 12:58:47',NULL),(279,10,'media.update','App\\Models\\SiteMedia',3,'182.9.1.155','2026-10-22 12:59:34',NULL),(280,10,'media.create','App\\Models\\SiteMedia',18,'182.9.1.155','2026-10-22 13:00:36',NULL),(281,10,'member.update','App\\Models\\Member',9,'182.9.1.155','2026-10-22 13:29:17',NULL),(282,11,'work.update','App\\Models\\Work',24,'204.51.34.97','2026-10-22 13:31:50',NULL),(283,11,'work.update','App\\Models\\Work',1,'204.51.34.97','2026-10-22 13:32:04',NULL),(284,11,'work.update','App\\Models\\Work',23,'204.51.34.97','2026-10-22 13:48:33',NULL),(285,11,'work.update','App\\Models\\Work',4,'204.51.34.97','2026-10-22 13:48:42',NULL),(286,11,'work.update','App\\Models\\Work',4,'204.51.34.97','2026-10-22 13:48:51',NULL),(287,11,'work.update','App\\Models\\Work',6,'204.51.34.97','2026-10-22 13:49:00',NULL),(288,11,'work.update','App\\Models\\Work',9,'204.51.34.97','2026-10-22 13:49:18',NULL),(289,11,'work.update','App\\Models\\Work',10,'204.51.34.97','2026-10-22 13:49:33',NULL),(290,11,'work.update','App\\Models\\Work',11,'204.51.34.97','2026-10-22 13:49:49',NULL),(291,11,'work.update','App\\Models\\Work',13,'204.51.34.97','2026-10-22 13:49:58',NULL),(292,11,'work.update','App\\Models\\Work',12,'204.51.34.97','2026-10-22 13:50:10',NULL),(293,11,'work.update','App\\Models\\Work',14,'204.51.34.97','2026-10-22 13:50:29',NULL),(294,11,'work.update','App\\Models\\Work',7,'204.51.34.97','2026-10-22 13:50:58',NULL),(295,11,'work.update','App\\Models\\Work',3,'204.51.34.97','2026-10-22 13:51:15',NULL),(296,11,'work.update','App\\Models\\Work',8,'204.51.34.97','2026-10-22 13:52:21',NULL),(297,11,'login',NULL,NULL,'140.213.177.20','2026-10-23 01:11:12',NULL),(298,10,'login',NULL,NULL,'114.10.151.77','2026-10-23 02:02:11',NULL),(299,10,'media.update','App\\Models\\SiteMedia',6,'114.10.151.77','2026-10-23 02:04:02',NULL),(300,10,'media.update','App\\Models\\SiteMedia',6,'114.10.151.77','2026-10-23 02:04:31',NULL),(301,10,'login',NULL,NULL,'182.9.1.155','2026-10-23 11:02:09',NULL),(302,11,'login',NULL,NULL,'204.51.40.24','2026-10-23 15:16:59',NULL),(303,11,'login',NULL,NULL,'204.51.40.24','2026-10-24 03:03:44',NULL),(304,11,'login',NULL,NULL,'140.213.164.232','2026-10-24 06:36:16',NULL),(305,10,'login',NULL,NULL,'182.9.1.155','2026-10-24 15:06:49',NULL),(306,11,'login',NULL,NULL,'140.213.176.238','2026-11-07 04:14:03',NULL),(307,11,'settings.update',NULL,NULL,'140.213.170.153','2026-11-07 04:18:30',NULL),(308,11,'user.update','App\\Models\\User',11,'140.213.170.153','2026-11-07 04:21:21',NULL),(309,11,'settings.update',NULL,NULL,'204.51.34.231','2026-11-07 04:32:13',NULL),(310,10,'login',NULL,NULL,'182.9.2.116','2026-11-07 05:03:04',NULL),(311,10,'login',NULL,NULL,'182.9.2.116','2026-11-07 05:03:12',NULL),(312,10,'settings.update',NULL,NULL,'182.9.2.116','2026-11-07 05:03:20',NULL),(313,10,'login',NULL,NULL,'182.9.2.116','2026-11-07 08:52:35',NULL),(314,10,'settings.update',NULL,NULL,'182.9.2.116','2026-11-07 08:52:39',NULL),(315,10,'settings.update',NULL,NULL,'182.9.2.116','2026-11-07 10:47:03',NULL),(316,NULL,'login.failed',NULL,NULL,'204.51.34.231','2026-11-08 07:26:37',NULL),(317,11,'login',NULL,NULL,'204.51.34.231','2026-11-08 07:26:52',NULL),(318,10,'login',NULL,NULL,'182.9.2.116','2026-11-08 08:10:55',NULL),(319,10,'login',NULL,NULL,'182.9.2.116','2026-11-08 08:10:55',NULL),(320,10,'login',NULL,NULL,'182.9.2.116','2026-11-08 12:01:34',NULL),(321,10,'settings.update',NULL,NULL,'182.9.2.116','2026-11-08 12:01:57',NULL),(322,11,'login',NULL,NULL,'204.51.34.231','2026-11-08 13:53:04',NULL),(323,11,'user.update','App\\Models\\User',25,'204.51.34.231','2026-11-08 13:53:59',NULL),(324,11,'logout',NULL,NULL,'204.51.34.231','2026-11-08 13:54:05',NULL),(325,NULL,'login.failed',NULL,NULL,'204.51.34.231','2026-11-08 13:54:14',NULL),(326,NULL,'login.failed',NULL,NULL,'204.51.34.231','2026-11-08 13:54:22',NULL),(327,25,'login',NULL,NULL,'204.51.34.231','2026-11-08 13:54:33',NULL),(328,25,'logout',NULL,NULL,'204.51.34.231','2026-11-08 13:56:20',NULL),(329,11,'login',NULL,NULL,'204.51.34.231','2026-11-08 13:56:46',NULL),(330,11,'login',NULL,NULL,'112.109.19.58','2026-11-08 23:35:55',NULL),(331,11,'role.update','App\\Models\\Role',6,'140.213.170.88','2026-11-09 01:16:25',NULL),(332,11,'role.update','App\\Models\\Role',7,'140.213.170.88','2026-11-09 01:16:25',NULL),(333,11,'login',NULL,NULL,'140.213.166.156','2026-11-09 05:30:40',NULL),(334,11,'settings.update',NULL,NULL,'140.213.166.156','2026-11-09 05:31:19',NULL),(335,NULL,'login.failed',NULL,NULL,'140.213.162.153','2026-11-09 07:00:00',NULL),(336,11,'login',NULL,NULL,'112.109.19.58','2026-11-10 02:42:42',NULL),(337,10,'login',NULL,NULL,'182.9.1.83','2026-11-13 10:12:12',NULL),(338,10,'settings.update',NULL,NULL,'182.9.1.83','2026-11-13 10:12:19',NULL),(339,11,'login',NULL,NULL,'172.68.164.98','2026-12-03 12:52:15',NULL),(340,11,'login',NULL,NULL,'172.68.164.98','2026-12-03 12:52:31',NULL),(341,11,'login',NULL,NULL,'172.68.164.98','2026-12-03 12:52:45',NULL),(342,11,'settings.update',NULL,NULL,'172.68.164.98','2026-12-03 12:53:02',NULL),(343,11,'login',NULL,NULL,'172.68.164.98','2026-12-07 15:39:41',NULL),(344,11,'login',NULL,NULL,'172.68.164.98','2026-12-07 15:39:55',NULL),(345,11,'login',NULL,NULL,'104.22.224.26','2026-12-07 15:40:28',NULL),(346,11,'login',NULL,NULL,'104.22.224.26','2026-12-07 15:40:42',NULL),(347,11,'member.update','App\\Models\\Member',8,'104.22.224.26','2026-12-07 15:41:03',NULL),(348,11,'article.create','App\\Models\\Article',2,'162.158.107.58','2026-12-07 15:42:16',NULL),(349,NULL,'login.failed',NULL,NULL,'172.71.124.214','2026-12-08 13:19:55',NULL),(350,NULL,'login.failed',NULL,NULL,'172.71.124.214','2026-12-08 13:20:03',NULL),(351,NULL,'login.failed',NULL,NULL,'172.71.124.214','2026-12-08 13:20:20',NULL),(352,11,'inbox.delete','App\\Models\\Aspiration',4,'172.70.93.107','2026-12-09 03:39:59',NULL),(353,11,'work.update','App\\Models\\Work',24,'172.70.93.107','2026-12-09 03:40:31',NULL),(354,11,'work.update','App\\Models\\Work',24,'172.70.93.107','2026-12-09 03:41:02',NULL),(355,11,'work.update','App\\Models\\Work',24,'172.70.93.107','2026-12-09 03:41:54',NULL),(356,11,'work.update','App\\Models\\Work',24,'162.158.107.57','2026-12-09 03:43:55',NULL),(357,11,'work.update','App\\Models\\Work',1,'162.158.107.57','2026-12-09 03:44:25',NULL),(358,11,'work.update','App\\Models\\Work',15,'172.68.242.28','2026-12-09 03:45:29',NULL),(359,11,'work.update','App\\Models\\Work',23,'172.70.189.137','2026-12-09 03:47:12',NULL),(360,11,'work.update','App\\Models\\Work',3,'172.70.189.137','2026-12-09 03:47:23',NULL),(361,11,'work.update','App\\Models\\Work',4,'172.70.189.137','2026-12-09 03:47:32',NULL),(362,11,'work.update','App\\Models\\Work',6,'172.68.164.98','2026-12-09 03:48:19',NULL),(363,11,'work.update','App\\Models\\Work',7,'172.68.164.98','2026-12-09 03:48:43',NULL),(364,11,'article.update','App\\Models\\Article',2,'172.70.142.97','2026-12-09 03:54:33',NULL),(365,11,'login',NULL,NULL,'172.68.242.29','2026-12-09 11:52:55',NULL),(366,11,'login',NULL,NULL,'162.158.88.102','2026-12-12 13:50:47',NULL),(373,NULL,'login',NULL,NULL,'127.0.0.1','2026-12-16 03:28:21',NULL),(374,NULL,'login.failed',NULL,NULL,'127.0.0.1','2026-12-16 10:22:41',NULL),(375,11,'login',NULL,NULL,'127.0.0.1','2026-12-23 12:38:24',NULL),(376,11,'login',NULL,NULL,'127.0.0.1','2026-12-23 12:38:58',NULL),(377,11,'login',NULL,NULL,'127.0.0.1','2026-12-29 02:14:51',NULL),(378,11,'login',NULL,NULL,'127.0.0.1','2026-12-29 02:15:57',NULL);
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `albums`
--

DROP TABLE IF EXISTS `albums`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `albums` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `albums_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `albums`
--

LOCK TABLES `albums` WRITE;
/*!40000 ALTER TABLE `albums` DISABLE KEYS */;
/*!40000 ALTER TABLE `albums` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `announcements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `message` text DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcements`
--

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `articles`
--

DROP TABLE IF EXISTS `articles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `articles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` varchar(500) DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'artikel',
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `featured_image` varchar(255) DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `focal_x` decimal(5,2) NOT NULL DEFAULT 50.00,
  `focal_y` decimal(5,2) NOT NULL DEFAULT 50.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `articles_slug_unique` (`slug`),
  KEY `articles_user_id_foreign` (`user_id`),
  CONSTRAINT `articles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `articles`
--

LOCK TABLES `articles` WRITE;
/*!40000 ALTER TABLE `articles` DISABLE KEYS */;
INSERT INTO `articles` VALUES (1,10,'tes','tes','aaaa','aaaaaaaaaaa','artikel','published',NULL,'2026-10-03 12:21:31','2026-10-03 12:21:19','2026-10-03 12:21:31',NULL,NULL,50.00,50.00),(2,11,'FRACTAL','fractal',NULL,'FRACTAL JOURNEYS\r\n<p> </p>\r\n<h3>Prologue</h3>\r\n<p>Humankind, the most advanced race. Indomitable, Full of determination, strongest, the ruler of the earth</p>\r\n<p>Ya, begitulah kata mereka—umat yang menganggap diri mereka puncak peradaban. Kini, paling tidak, manusia telah mencapai penguasaan teknologi yang mutakhir. Namun justru itulah yang perlahan menuntun mereka menuju kehancuran.</p>\r\n<p>Perang. Perang. Selalu berulang, sejarah yang tak pernah belajar. Pada akhirnya, umat manusia menciptakan senjata bunuh diri mereka sendiri—mesin pemusnah massal yang mereka juluki “the mighty sun”, dan senjata tandingannya, “lunar light.”. mereka menyebut mereka dengan julukan “pendamping dari sang kematian”</p>\r\n<p>Ironisnya, semua ini lahir bukan dari kebutuhan bertahan hidup, melainkan dari kesombongan—hasrat untuk menguasai,hasrat rakus rasa kekuasaan absolut, hingga akhirnya mereka membakar dunia dengan tangan mereka sendiri. Utopia menjelma mejadi sebuah fatamorgana semata dibawah bayang-bayang kekacauan</p>\r\n<p>Pada hari hari akhir peradaban masih terasa adanya belenggu dari peperangan yang mengikat manusia untuk terus memerangi satu sama lain.</p>\r\n<p>Akhirnya, pada saatnya amarah para manusia memuncak, perang terakbar dalam sejarah telah pecah. Mereka menamainya perang Eclipse—saksi pembantaian terakhir umat manusia. Cahaya kilatan dari senjata bersinar bagai bintang jatuh, menjatuhi kota-kota agung yang mereka bangga banggakan. Langit malam dan siang tak dapat dibedakan ,hanya langit mendung berwarna merah darah. Tidak ada pemenang ; hanya segelintir umat manusia yang tersisa—menyaksikan waktu terakhir dari peradaban manusia</p>\r\n<p>Peri kemanusiaan telah terbakar oleh api kehancuran. Penghabisan demi penghabisan telah merusak alam bumi ini. Untuk perang yang memanjang selama satu abad, telah membawa kekacauan pada struktur keseimbangan alam. “Bumi telah marah!” itulah seruan dari para pemain utama yang menjadi penyebabnya, sungguh ironis. Di tengah kehancuran itu</p>\r\n<p>Adakah perang itu menyisakan para pemenang ?.Bagaimanapun juga perang tersebut hanya menyisakan luka pada dunia mereka, dampak-dampak dari kekacauannya meruntuhkan peradaban yang mereka agung agungkan selama ini. Dunia telah terbakar, dan kota kota megah yang telah berdiri melebur menjadi debu yang bertebaran. Tampaknya dunia telah membisu di bawah langit yang retak bagai kaca—terbelah bagaikan luka yang sukar untuk sembuh. Laut menampakkan amarahnya menelan umat umat yang berdosa. Ketika jeritan perang terakhir mulai memudar, dunia menghela nafasnya—bukan karena lega akan berakhirnya penderitaan melainkan karena duka dari abu ambisi umat manusia</p>\r\n<p>Bumi yang menjadi tempat berdirinya peradaban umat manusia kini tampaknya sudah mulai muak dengan kekacauan manusia. Seluruh dunia bergemuruh hebat untuk menyambut hari akhir dunia—Bumi mengungkapkan rasa muak tersebut dengan berteriak melalui serangkaian bencana-bencana. Badai, gempa dan gemuruh lautan maha dahsyat yang bergejolak. Tampaknya ini sudah jelas, Bumi ingin mengatur ulang dirinya sendiri, tidak lain dan tidak bukan sang penjelmaan dari bencana itu sendiri “Calamity” sebuah entitas purba—lahir dari rasa keputusasaan, amarah ,kebencian, ketamakan dan kesombongan dari Umat manusia. Ia bukan kutukan.. ia adalah konsekuensi. Ia tidak memiliki nama yang pasti karena nama lahir dari Bahasa dan itu masih lebih muda darinya. Ia bukan dewa, ia bukan iblis; ia adalah perwujudan dari Bumi yang kehilangan keseimbangannya, kehendak dari dunia purba yang bangkit untuk menutup lingkaran dosa yang telah ditimbulkan manusia</p>\r\n<p>Di saat kehadirannya tampak alam tunduk padanya. Gunung -gunung menjadi lembah begitu pula sebaliknya. Kota megah hilang sekejap dalam badainya. Laut menguap-uap meraung raung sebab ombaknya telah menjadi gunung. “Calamity” datang bukan sebagai penghancur tetapi sebagai penyeimbang alam. Disebutkan dalam ramalan bahwa saat dunia manusia terjadi ketidakseimbangan makhluk kuno datang untuk mengatur ulang dunia memberikan kesempatan kedua untuk manusia. Serangkaikan kemarahan alam yang terjadi memaksa penyintas manusia untuk mencari cara untuk tetap hidup ditegah kegilaannya alam</p>\r\n<p>Beberapa umat manusia yang bertahan dari amarah “Calamity” bersembunyi dalam sunyi, membangun ulang peradaban di perut bumi. Permukaan bumi selepas amarah darinya masih belum aman bagi manusia yang hina untuk berdiri. Kematian menjadi pendamping manusia yang berani menapakkan kaki di permukaannya. Sekira kiranya 1000 tahun dari absensi manusia dari permukaan bumi, 1000 tahun lamanya manusia bersembunyi di perut bumi.</p>\r\n<p>Bumi memberi kesempatan kedua bagi Umat manusia . Ketampakan alam terasa asing bagi manusia , kini alam yang mereka kenal telah berubah dari apa yang leluhur mereka katakan. Bumi telah mereka kuasai menjadi asing, flora fauna aneh yang tak teridentifikasi mulai bermunculan di muka bumi. Sebuah awal baru bagi peradaban manusia, seperti Kembali ke zaman masa prasejarah—mengulang kehidupan manusia dari nol. Namun apakah manusia bisa membangun ulang era kejayaan mereka tanpa mengulangi dosa dosa dari masa lalunya?</p>\r\n<p> </p>\r\n<p> </p>\r\n<p> </p>\r\n<p> </p>\r\n<h3>CHAPTER 1</h3>\r\n<h4>Explorer Determination</h4>\r\n<p>Setelah seribu tahun bersembunyi di bawah tanah, manusia akhirnya kembali menjejakkan kaki di permukaan bumi, dunia yang asing bagi mereka</p>\r\n<p>Namun bagi sebagian orang dunia baru berarti petualangan baru pula. Bukan merupakan sebuah ancaman melainkan panggilan untuk menjelajah. Harta karun dari reruntuhan zaman dahulu, ilmu pengetahuan yang terkubur, itulah yang mendorong manusia untuk berlomba lomba mendapatkannya . mendorong manusia untuk melangkah maju dari keterpurukannya seribu tahun silam.</p>\r\n<p>petualang, penjelajah, para ilmuwan ,pemburu harta karun berjalan dengan mimpi yang sama ; yaitu menjelajah dan menemukan dunia baru yang belum pernah dijelajahi sebelumnya. The-Explorers itulah mereka orang orang yang mencari Dunia baru tersebut, harta karun adalah incaran--Tanah yang hilang menjadi destinasi mereka. Kesempatan baru di dunia yang masih awam di diri mereka , kesempatan yang berarti petualangan.</p>\r\n<p>Di samping bantaran sungai suara gemercik aliran sungai terdengar pelan , disertai dengan bau khas tanah basahnya . Cahaya matahari pagi bersinar dengan hangatnya menembus dedaunan ,jatuh di bawah sebuah pohon yang rindang dengan lembut. Disanalah seorang pemuda berbaju hijau sedang merapikan tas punggung berwarna merah miliknya. Dia dengan berhati hati merapikan satu persatu barang nya untuk ia periksa.</p>\r\n<p>“belati...?—check,</p>\r\n<p>kentang…tentu saja ada!</p>\r\n<p>Lalu…pancingan—check”</p>\r\n<p>ia pun menghitung satu satu barang bawaan dengan semangat, seolah dia tidak sabar dengan petualangan kedepannya. Gerakannya cepat, matanya berbinar, namun sesekali raut wajahnya meredup.</p>\r\n<p>“Hmmm… “ gumamnya pelan, “apakah ini cukup? , ini bakal jadi perjalanan panjang pertamaku….”.</p>\r\n<p>pemuda itu terdiam sejenak selagi bertanya kepada dirinya sendiri sambil Kembali memasukkan barang barangnya ke dalam tas. Angin pagi berhembus pelan, dan gemercik sungai seolah ikut mendengarkan keraguannya</p>\r\n<p>“mungkin aku harus mulai dari sekarang....</p>\r\n<p>Apabila tidak sekarang kapan lagi?”</p>\r\n<p>Dia pun bangkit berdiri sambil mengangkat tas miliknya, pandangannya menatap langit biru terbentang luas sampai cakrawala, dengan penuh tekad yang perlahan menguat dan mulai berjalan menembus sesemak dan rerumputan. Detak jantung si pemuda tersebut bergejolak bukan karena ia takut melainkan harapan besar karena dia ingin memulai sebuah petualangan besar.</p>\r\n<p>Pada hari itu, ia memulai petualangan besar pertamanya. Sebuah janji yang ia ikrarkan untuk dirinya sendiri , sebuah janji sang petualang sejati.</p>\r\n<p>Setelah beberapa lama dari perjalanannya yang jauh tersebut , ia kerap menjumpai beberapa orang seperti petualang lain, pedagang atau pun sebuah rintangan seperti jalan yang terjal ataupun daerah yang sulit di jangkau, tetapi ia bukanlah seorang yang putus semangatnya begitu saja.</p>\r\n<p>Pada akhirnya di sebuah stepa yang ditumbuhi oleh rerumputan hijau kekuningan dengan tanahnya yang terasa agak keras , pemuda itu melihat gadis yang memakai pakaian biru tua bak menyerupai biarawati dari kejauhan sedang perlahan berjalan ke arahnya itu. Semakin dekat jarak mereka , semakin jelas penampilannya . Busana itu berwarna biru tua dan di hiasi oleh jahitan bintang di lengan bajunya, sederhana namun mencolok di bawah cahaya matahari. Di punggungnya tergantung sebuah tas cokelat, sementara sebuah tongkat sihir panjang disandarkan di belakang bahunya, bergoyang pelan mengikuti langkahnya.</p>\r\n<p>Disaat gadis itu menyadari bahwa di depannya terdapat seseorang yang terlihat seperti petualang hatinya langsung semangat untuk menjumpainya. Tanpa ragu Ia menambah kecepatan berjalannya menuju pemuda tersebut sambil melambai-lambai , seakan memberi isyarat kepada orang didepanya</p>\r\n<p>Ia melambai lambai dengan semangat , sangking terlalu bersemangatnya, hingga langkahnya yang terlalu tergesa gesa tersebut terdengar membelah rerumputan hingga langkahnya sedikit goyah di rerumputan yang tidak rata. Gadis itu hampir tersandung disusul suara ranting patah dan nyaris kehilangan keseimbangan sebelum akhirnya berdiri tegak kembali. Ia pun menyeimbangkan diri dengan tawa kecilnya.</p>\r\n<p>Hehe… hampir saja,” gumamnya, seolah tidak terlalu memedulikannya.</p>\r\n<p>Begitu jarak mereka cukup dekat, ia berhenti tepat di depan pemuda itu. Nafasnya sedikit tersengal, bukan karena lelah, melainkan karena antusiasme atau semangat darinya yang senang menyambut orang .</p>\r\n<p>“Eh! Kamu petualang juga ya?” katanya cepat, suaranya ringan dan cerah. “Aku jarang ketemu orang di daerah ini!” Ia mencondongkan badan sedikit ke depan, memperhatikan pemuda itu dari ujung kepala sampai kaki, lalu kembali berdiri tegak seolah baru sadar dirinya terlalu dekat.</p>\r\n<p>“Oh—maaf!” katanya sambil terkekeh kecil. “Aku kebiasaannya gitu.”</p>\r\n<p>Ia merapikan tas punggungnya dengan gerakan tergesa-gesa dan hampir menjatuhkan sesuatu dari saku sampingnya sebelum buru-buru menahannya. Gadis itu berhenti sejenak dan tiba-tiba ia teringat sesuatu.</p>\r\n<p>“eh iya, aku lupa ngenalin diri” Katanya dengan suara yang sedikit disertai tawa ringan</p>\r\n<p>“Aku Lilian… , Lilian Kuznetsova!” ujarnya akhirnya, dengan senyum lebar yang sulit disembunyikan.</p>\r\n<p>“Kalau kamu tidak keberatan…”</p>\r\n<p>Tangannya bergerak kecil di depan dadanya, kedua jari telunjuknya saling bersentuhan tanpa tujuan yang jelas. Ucapannya sedikit terputus dengan agak diiringi dengan tertawa kecil yang canggung</p>\r\n<p>“boleh aku tahu namamu?”</p>\r\n<p>Pemuda itu pun terdiam sejenak sebelum menarik nafasnya dan melegakan tenggorokannya, ia lalu membuka mulutnya</p>\r\n<p>“Namaku Koomet !” ia berkata dengan nada yang lantang dan cerah</p>\r\n<p>“...Koomet Cometflair” lanjutnya, sambil menekuk tangan kanannya dan mendekatkan ke depan dada</p>\r\n<p>“Senang berkenalan denganmu Lilian” ucapnya kali ini dengan nada yang lembut sambil menjulurkan tangannya untuk menawarkan jabat tangan</p>\r\n<p>Lilian langsung menjabat tangannya dengan antusias-terlalu antusias hingga Koomet hampir kehilangan keseimbangan.</p>\r\n<p>“Nama yang bagus!” ucap Lilian di tengah jabat tangan mereka</p>\r\n<p>“dan kelihatannya kamu itu petualang banget!”</p>\r\n<p>“hehe… iya” jawab Koomet dengan tawa terkekeh sambil ia menggaruk bagian belakang kepalanya</p>\r\n<p>“ngomong ngomong kamu ini mau kemana?” tanya Lilian dengan mata berbinar penuh rasa ingin tahu</p>\r\n<p>“Jangan jangan kamu juga tersesat?” lanjutnya sambil memiringkan kepalanya</p>\r\n<p>“tidak, aku tidak tersesat kok” sahut Koomet cepat , kedua tangannya melambai ke kanan dan kiri , memberi isyarat menolak.</p>\r\n<p>“Aku sedang menuju desa New Coral, itu berada tidak jauh dari sini”</p>\r\n<p>“desa New Coral?!”</p>\r\n<p>jawab Lilian dengan senyumnya yang langsung mengembang seolah tak bisa ia tahan</p>\r\n<p>“Aku juga pengen kesana!” katanya riang sambil melompat kecil. Lalu berhenti mendadak</p>\r\n<p>“bentar-bentar” ucap Lilian sambil sibuk mencari cari peta di dalam tas punggungnya , ia mengeluarkan peta lusuh dari tasnya, peta yang penuh coretan dan lipatan</p>\r\n<p>“Itu dimana ya…”gumamnya sambil menunjuk beberapa gambar dan simbol di peta .“kok petanya agak membingungkan”</p>\r\n<p>Koomet melirik peta itu sambil berusaha menahan tawa</p>\r\n<p>“Maaf… tapi petanya kebalik”</p>\r\n<p>“HAH?!”</p>\r\n<p>Lilian langsung membalik peta, wajahnya memerah.</p>\r\n<p>“Pantas saja aku merasa arahnya agak aneh… makanya tidak ketemu desa itu”</p>\r\n<p>“Kalau begitu” kata Koomet , “mungkin kita bisa kesana bareng?, tujuan kita sama, kan ”</p>\r\n<p>Mata Lilian langsung berbinar</p>\r\n<p>“Beneran?!, kamu mau temani aku pergi kesana, dengan ku?!”</p>\r\n<p>“Iya… kalau kamu tidak keberatan”</p>\r\n<p>“Aku nggak keberatan kok! Malah senang!” jawab Lilian cepat, nadanya nyaris bertabrakan dengan kata-katanya sendiri. Ia melompat kecil lagi, sampai tongkat sihir di punggungnya hampir terjatuh.</p>\r\n<p>Keduanya pun tertawa bersama dan melanjutkan perjalanannya. Dan begitulah, di stepa luas itu, dua petualang muda melanjutkan perjalanan mereka Bersama menuju Desa New Coral tidak apa yang menanti mereka saat perjalanan, tapi pada akhirnya keduanya tidak sendirian dalam perjalanan tersebut.</p>\r\n<p>Perjalanan menuju desa berlangsung tanpa banyak hambatan. Jalan tanah membentang di depan mereka, diapit rerumputan yang bergoyang tertiup angin.</p>\r\n<p>“Desanya masih jauh?” tanya Lilian sambil menyesuaikan langkahnya.</p>\r\n<p>“Kata orang-orang, tinggal sedikit lagi,” jawab Koomet.</p>\r\n<p>“Oh, syukurlah”</p>\r\n<p>Lilian tertawa kecil “paling tidak, kita akan datang kesana sebelum petang”</p>\r\n<p>Ia menghela napas pelan, seolah baru menyadari betapa jauhnya ia telah berjalan</p>\r\n<p>Jejak roda dan tapak kaki mulai terlihat di tanah, pertanda pemukiman sudah dekat. Tanah di bawah kaki mereka terasa semakin padat, sementara jejak jalan setapak semakin jelas dan sering muncul. Dikejauhan , asap tipis membumbung perlahan ke langit—samar, namun cukup untuk menarik perhatian, bercampur dengan angin sore yang sejuk.</p>\r\n<p>Koomet menyadari bahwa Langkahnya tak lagi merasa berat seperti sebelumnya. Disampingnya Lilian berjalan lebih santai , sesekali meloleh kearah depan ,hingga akhirnya matanya menagkap deretan rumah dan bangunan pemukiman yang tampak kejauhan</p>\r\n<p>“itu dia desa nya!”</p>\r\n<p>ucapnya riang dengan sambil menunjuk kearah desa tersebut</p>\r\n<p>“kita sudah hampir sampai”</p>\r\n<p>Langkah Lilian yang tadinya santai mendadak dipercepat,nyaris berubah menjadi lari kecil. Koomet yang tidak menduganya langsung tertinggal beberapa langkah dibelakang</p>\r\n<p>“Heiii!” teriak Koomet sambil mempercepat langahnya</p>\r\n<p>“pelan dong jalannya!”</p>\r\n<p>Lilian baru berhenti beberapa langkah, lalu menoleh kebelakang dengan wajah sedikit terkejut</p>\r\n<p>“hehe… maaf ya” ucap Lilian sambil tertawa kecil, langkah nya melambat dan sedikit menggaruk kepalanya</p>\r\n<p>“aku terlalu bersemangat tadi”</p>\r\n<p>Tak lama kemudian akhirnya mereka sampailah ke desa New Coral.</p>\r\n<p>Di sepanjang jalan utama , para penduduk terlihat sibuk dengan pekarjaan masing-masing , terdengar suara ramai dari beberapa pedagang yang berkeliling terdengar saling bersahutan , sementara beberapa petani mendorong gerobak kayu mereka yang berisi jasil penen yang setengah penuh</p>\r\n<p>Desa itu tidak besar ataupun megah, Namun ada kesederhanaan yang hangat didalamnya yang seolah menunggu para petualang untuk singgah sejenak dari perjalanan panjang mereka. Di pinggiran desa, deretan sawah dan lahan pertanian warga terlihat beberapa tampak layu dan kering. Beberapa diantara-Nya bahkan terlihat rusak ,memberi kesan seolah telah terjadi sesuatu yang ganjil di sawah itu</p>\r\n<p>Sebuah papan kayu dengan tulisan “Tavern” dengan tulisan yang pudar tergantung di depan pintu masuk sebuah bangunan sederhana, berayun pelan mengikuti hembusan angin sore</p>\r\n<p>Begitu mereka melangkah masuk ke dalam tavern tersebut, udara hangat bercampur aroma kopi dan roti yang baru matang langsung menyambut mereka. Beberapa meja kayu terisi oleh penduduk desa yang tengah bercengkerama, sementara suara bincang , tawa dan keluhan bercampur dalam keramaian</p>\r\n<p>Koomet dan Lilian duduk di salah satu bangku kayu disana untuk beristirahat</p>\r\n<p>“ahh… akhirnya…” ucap Lilian sambil menghembuskan napas lega</p>\r\n<p>“kita bisa beristirahat disini malam ini…”</p>\r\n<p>Ia berhenti sejenak, lalu terdengar suara keroncongan dari perutnya. “…dan juga, kita bisa mengisi perut kita sejenak”</p>\r\n<p>“kamu bawa perbekalan apa saja?” gumam tanyanya polos</p>\r\n<p>Koomet melirik tasnya sejenak, lalu menghela napas pelan. “Cuma ini sih… jangan berharap banyak.”</p>\r\n<p>Lilian menoleh. “Eh?”</p>\r\n<p>“Persediaanku kentang.”</p>\r\n<p>“Hanya kentang?”</p>\r\n<p>“Hanya kentang.”</p>\r\n<p>Sejenak mereka terdiam, lalu keduanya tertawa kecil bersama.</p>\r\n<p>Tak jauh dari mereka disalah salah satu sudut tavern , beberapa petani tampak duduk mengelilingi meja, dengan wajah lelah dan pakaian lusuh. Suara mereka terdengar pelan namun cukup jelas di tengah keramaian.</p>\r\n<p>“Aduh… panennya gagal lagi” gumam salah satu petani sambil menunduk</p>\r\n<p>“kalau begini terus aku lama lama bangkrut ini” lanjutnya sambil menghela napasnya</p>\r\n<p>“Iya”, sahut petani yang lain</p>\r\n<p>“Padahal cuacanya baik baik saja , lagi pula ,Lahan kami rawat seperti biasa”</p>\r\n<p>Koomet dan Lilian saling melirik singkat, namun jelas bahwa mereka mendengar percakapan itu</p>\r\n<p>Seorang pria paruh baya di balik meja bartender melirik kearah mereka.</p>\r\n<p>“kalian pendatang baru ya?” tanyanya singkat</p>\r\n<p>Lilian mengangguk cepat. “Iya! Kami baru saja sampai!”</p>\r\n<p>Pandangan Koomet teralihkah ke pria tersebut, ia menoleh kearahnya memperlihatkan Koomet yang memakan kentangnya. Pria itu memperhatikannya sejenak, lalu melirik kearah tangan Koomet dengan kentangnya</p>\r\n<p>Koomet sedikit terkejut, lalu segera menegakkan duduknya.</p>\r\n<p>“Eh… permisi” ucapnya sambil menelan suapan terakhir.</p>\r\n<p>“aku mau bertanya”</p>\r\n<p>Bartender itu menyandarkan lengannya di atas meja kayu. “Soal panen kan?” tanyanya singkat.</p>\r\n<p>Koomet mengangguk pelan. “Iya. Sepertinya banyak yang membicarakannya.”</p>\r\n<p>Bartender itu menghela napas pendek, ekspresinya berubah jadi lebih serius. “Kalau begitu, sepertinya kamu datang di waktu yang kurang tepat… atau malahan tepat.”</p>\r\n<p>Dari bangkunya, Lilian berhenti mengunyah roti dan menoleh cepat. “Eh? Maksudnya gimana?”</p>\r\n<p>Bartender itu terdiam sejenak sebelum kembali mengelap gelas yang ada tangannya. “Kalau kalian memang penasaran,” katanya akhirnya, “lebih baik istirahat dulu malam ini. Besok pagi, temui kepala desa.”</p>\r\n<p>Ia berhenti sejenak, lalu melanjutkan dengan nada lebih rendah, “Masalah di desa ini… bukan sesuatu yang bisa dijelaskan dengan mudah.”</p>\r\n<p>Koomet mengangguk kepalanya pelan. Lilian menoleh padanya, matanya berbinar, bukan karena takut, melainkan karena rasa penasarannya.</p>\r\n<p>Di luar tavern, angin sore kembali berembus pelan, dengan lampu lampu rumah yang mulai menyala satu persatu. Sulit membayangkan bahwa tempat setenang ini menyimpan masalah tersembunyi didalamnya</p>\r\n<p>Namun bagi dua pendatang itu, malam ini bukan lah sekedar tempat singgah melainkan hanyalah awal dari perjalanan mereka.</p>','artikel','published','article-images/CNSwvtyZMipLXkL8mzBDvuBGYHyqZBpHOF4cpEud.png','2026-12-07 08:42:00','2026-12-07 15:42:16','2026-12-09 03:54:33',NULL,NULL,46.00,11.00);
/*!40000 ALTER TABLE `articles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `aspirations`
--

DROP TABLE IF EXISTS `aspirations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `aspirations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aspirations`
--

LOCK TABLES `aspirations` WRITE;
/*!40000 ALTER TABLE `aspirations` DISABLE KEYS */;
/*!40000 ALTER TABLE `aspirations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_records`
--

DROP TABLE IF EXISTS `attendance_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` bigint(20) unsigned NOT NULL,
  `member_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'hadir',
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_records_session_id_member_id_unique` (`session_id`,`member_id`),
  KEY `attendance_records_member_id_foreign` (`member_id`),
  CONSTRAINT `attendance_records_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_records_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_records`
--

LOCK TABLES `attendance_records` WRITE;
/*!40000 ALTER TABLE `attendance_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendance_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_sessions`
--

DROP TABLE IF EXISTS `attendance_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `division` varchar(50) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_sessions_created_by_foreign` (`created_by`),
  CONSTRAINT `attendance_sessions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_sessions`
--

LOCK TABLES `attendance_sessions` WRITE;
/*!40000 ALTER TABLE `attendance_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendance_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('administrator-smaga-cache-17ba0791499db908433b80f37c5fbc89b870084b','i:1;',1796788372),('administrator-smaga-cache-17ba0791499db908433b80f37c5fbc89b870084b:timer','i:1796788372;',1796788372),('administrator-smaga-cache-b0ccf4e949ccd7a65eb5ba7f0eefc276','i:7;',1794146209),('administrator-smaga-cache-b0ccf4e949ccd7a65eb5ba7f0eefc276:timer','i:1794146209;',1794146209),('administrator-smaga-cache-b8ebf3876b3df445a2e83931f8809137','i:15;',1797083507),('administrator-smaga-cache-b8ebf3876b3df445a2e83931f8809137:timer','i:1797083507;',1797083507),('administrator-smaga-cache-c4cce57a15c634d0d5f66bd3bad026e40a142835','i:1;',1796741773),('administrator-smaga-cache-c4cce57a15c634d0d5f66bd3bad026e40a142835:timer','i:1796741773;',1796741773),('administrator-smaga-cache-df2b4e09ef4a6ca9a111835498ebe613','i:9;',1794564792),('administrator-smaga-cache-df2b4e09ef4a6ca9a111835498ebe613:timer','i:1794564792;',1794564792),('administrator-smaga-cache-login-ip:140.213.162.153','i:1;',1794207660),('administrator-smaga-cache-login-ip:140.213.162.153:timer','i:1794207660;',1794207660),('administrator-smaga-cache-login-ip:172.71.124.214','i:3;',1796736055),('administrator-smaga-cache-login-ip:172.71.124.214:timer','i:1796736055;',1796736055),('administrator-smaga-cache-login-ip:204.51.34.231:timer','i:1794146114;',1794146114),('administrator-smaga-cache-login:fauzan|140.213.162.153','i:1;',1794207660),('administrator-smaga-cache-login:fauzan|140.213.162.153:timer','i:1794207660;',1794207660),('administrator-smaga-cache-login:horazonka\\|204.51.34.231','i:1;',1794122857),('administrator-smaga-cache-login:horazonka\\|204.51.34.231:timer','i:1794122857;',1794122857),('administrator-smaga-cache-login:horazonka|172.71.124.214','i:3;',1796736055),('administrator-smaga-cache-login:horazonka|172.71.124.214:timer','i:1796736055;',1796736055);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chair_messages`
--

DROP TABLE IF EXISTS `chair_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chair_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quote` varchar(400) NOT NULL,
  `name` varchar(80) NOT NULL,
  `title` varchar(120) NOT NULL,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chair_messages`
--

LOCK TABLES `chair_messages` WRITE;
/*!40000 ALTER TABLE `chair_messages` DISABLE KEYS */;
INSERT INTO `chair_messages` VALUES (1,'Administrator bukan hanya tentang siapa yang paling mahir. Ini tentang bagaimana kita bertumbuh bersama, berani mencoba, dan meninggalkan karya yang berarti bagi Smaga.','Muhammad Farras','Ketua Umum Administrator Smaga · Periode 2026/2027',1,'2026-10-09 06:35:24','2026-10-09 06:35:24');
/*!40000 ALTER TABLE `chair_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `divisions`
--

DROP TABLE IF EXISTS `divisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `divisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(50) NOT NULL,
  `label` varchar(80) NOT NULL,
  `title` varchar(80) NOT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `focus` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`focus`)),
  `output` varchar(255) DEFAULT NULL,
  `tone` varchar(20) NOT NULL DEFAULT 'cyan',
  `icon` varchar(30) NOT NULL DEFAULT 'news',
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `divisions_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `divisions`
--

LOCK TABLES `divisions` WRITE;
/*!40000 ALTER TABLE `divisions` DISABLE KEYS */;
INSERT INTO `divisions` VALUES (1,'jurnalistik','JOURNALISM','Jurnalistik','Mencatat yang terjadi di Smaga.','Kami meliput acara sekolah, menulis berita dan opini, mewawancarai narasumber, mengelola mading, dan menerbitkan podcast serta buletin.','[\"Reportase\",\"Wawancara\",\"Storytelling\",\"Podcast\"]','Artikel · Buletin · Dokumenter','cyan','news',0,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(2,'desain','GRAPHIC DESIGN','Desain Grafis','Membuat tiap acara terlihat meyakinkan.','Kami mengerjakan poster, feed media sosial, spanduk, dan kebutuhan visual acara sekolah supaya rapi dan konsisten.','[\"Branding\",\"UI\\/UX\",\"Layout\",\"Visual System\"]','Poster · Feed · Mascot · Layout','mint','palette',1,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(3,'programming','PROGRAMMING','Programming','Membuat alat digital untuk sekolah.','Kami membangun website, sistem absensi dan perpustakaan, serta percobaan aplikasi yang dipakai warga Smaga.','[\"Web\",\"Database\",\"Automation\",\"Logic\"]','Website · App · System · Script','lime','code',2,1,'2026-09-30 08:13:30','2026-09-30 08:13:30');
/*!40000 ALTER TABLE `divisions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `tanggal` datetime DEFAULT NULL,
  `lokasi` varchar(150) DEFAULT NULL,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,'aaa','aaa','2026-10-04 16:31:00','aaa',1,'2026-10-04 09:31:13','2026-10-04 09:31:13'),(2,'aaa','aaa','2026-10-04 22:36:00',NULL,1,'2026-10-04 09:31:33','2026-10-04 09:31:33');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `faqs`
--

DROP TABLE IF EXISTS `faqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faqs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `q` text NOT NULL,
  `a` text NOT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faqs`
--

LOCK TABLES `faqs` WRITE;
/*!40000 ALTER TABLE `faqs` DISABLE KEYS */;
INSERT INTO `faqs` VALUES (1,'Apa itu Administrator Smaga?','Administrator Smaga adalah ruang kolaborasi siswa untuk jurnalistik, desain grafis, programming, dokumentasi, dan kolaborasi kreatif.',1,1,'2026-09-30 08:13:30','2026-10-09 07:58:37'),(2,'Apakah harus sudah punya pengalaman?','Tidak. Yang paling penting adalah rasa ingin belajar, mau bekerja dalam tim, dan berani mencoba hal baru.',0,1,'2026-09-30 08:13:30','2026-10-09 07:58:37'),(3,'Bagaimana cara bergabung?','Hubungi pengurus Administrator. Informasi open recruitment akan diumumkan melalui kanal resmi sekolah.',2,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(4,'Apakah aspirasi saya akan diketahui orang lain?','Tidak. Form aspirasi ini dirancang tanpa meminta nama, email, atau identitas lain sehingga pesan dapat disampaikan secara anonim.',3,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(5,'Divisi apa saja yang ada di Administrator?','Ada tiga divisi: Jurnalistik, Desain Grafis, dan Programming. Ketiganya sering berkolaborasi dalam satu proyek bersama.',4,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(6,'Apakah boleh ikut lebih dari satu divisi?','Boleh, selama bisa membagi waktu dan komitmen. Banyak proyek justru membutuhkan kemampuan lintas divisi.',5,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(7,'Kapan open recruitment dibuka?','Open recruitment dibuka setiap awal periode kepengurusan dan diumumkan melalui kanal resmi sekolah serta pengurus.',6,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(8,'Apakah ada biaya pendaftaran?','Tidak ada. Seluruh kegiatan pembinaan di Administrator bersifat gratis bagi anggota.',7,1,'2026-09-30 08:13:30','2026-09-30 08:13:30');
/*!40000 ALTER TABLE `faqs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery_items`
--

DROP TABLE IF EXISTS `gallery_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `category` varchar(60) NOT NULL DEFAULT 'Kolaborasi',
  `date_label` varchar(80) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `tone` varchar(20) NOT NULL DEFAULT 'blue',
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery_items`
--

LOCK TABLES `gallery_items` WRITE;
/*!40000 ALTER TABLE `gallery_items` DISABLE KEYS */;
INSERT INTO `gallery_items` VALUES (1,'Persiapan Live Streaming','Programming','Tech Lab','Sesi belajar membangun interface web, struktur halaman, dan dasar deployment.','images/activity/sounkard.jpeg','lime',0,1,'2026-09-30 08:13:31','2026-09-30 08:13:31'),(2,'Liputan Kegiatan Sekolah','Jurnalistik','Field Work','Tim jurnalistik mengumpulkan fakta, melakukan wawancara, dan menyusun cerita.','images/activity/journalism.jpg','cyan',1,1,'2026-09-30 08:13:31','2026-09-30 08:13:31'),(3,'Design Sprint','Desain Grafis','Creative Lab','Eksplorasi poster, identitas visual, komposisi, dan sistem desain sederhana.','images/activity/design-sprint.jpg','mint',2,1,'2026-09-30 08:13:31','2026-09-30 08:13:31'),(4,'Latihan Rutin','Kolaborasi','Administrator Smaga','Satu proyek dikerjakan bersama: informasi, visual, dan teknologi menyatu.','images/activity/collab.jpeg','blue',3,1,'2026-09-30 08:13:31','2026-09-30 08:13:31'),(5,'Documentation Day','Jurnalistik','Media Desk','Latihan mengambil momen kegiatan dengan framing yang kuat dan natural.','images/activity/documentation.jpg','cyan',4,1,'2026-09-30 08:13:31','2026-09-30 08:13:31'),(6,'UI/UX Practice','Desain Grafis','Creative Lab','Menyusun wireframe dan prototype untuk kebutuhan digital sekolah.','images/activity/uiux.jpg','mint',5,1,'2026-09-30 08:13:31','2026-09-30 08:13:31'),(7,'Build & Debug Night','Programming','Tech Lab','Sesi fokus mengembangkan fitur, menguji bug, dan merapikan kode.','images/activity/coding-night.jpg','lime',6,1,'2026-09-30 08:13:31','2026-09-30 08:13:31'),(8,'Pemilihan Ketua Umum','Kolaborasi','Pilketum','Dokumentasi proses di balik karya: riset, produksi, review, dan publikasi.','images/activity/pilketum.jpeg','blue',7,1,'2026-09-30 08:13:31','2026-09-30 08:13:31');
/*!40000 ALTER TABLE `gallery_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hero_photos`
--

DROP TABLE IF EXISTS `hero_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hero_photos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `src` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `badge` varchar(80) DEFAULT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hero_photos`
--

LOCK TABLES `hero_photos` WRITE;
/*!40000 ALTER TABLE `hero_photos` DISABLE KEYS */;
INSERT INTO `hero_photos` VALUES (1,'images/hero/mutta.jpeg','Foto bersama Angkatan 17','Angkatan 17',0,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(2,'images/hero/foto-bersama-2.jpg','Foto bersama Angkatan 18','Angkatan 18',1,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(3,'images/hero/foto-bersama-3.jpg','Foto bersama Angkatan 17 & 18','Angkatan 17 & 18',2,1,'2026-09-30 08:13:30','2026-09-30 08:13:30');
/*!40000 ALTER TABLE `hero_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `media_items`
--

DROP TABLE IF EXISTS `media_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `media_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `album_id` bigint(20) unsigned DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `media_items_album_id_foreign` (`album_id`),
  CONSTRAINT `media_items_album_id_foreign` FOREIGN KEY (`album_id`) REFERENCES `albums` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `media_items`
--

LOCK TABLES `media_items` WRITE;
/*!40000 ALTER TABLE `media_items` DISABLE KEYS */;
INSERT INTO `media_items` VALUES (1,'member5-1-2ztkiz5w.jpg','media/member5-1-2ztkiz5w.jpg','image/jpeg',245431,NULL,NULL,'2026-10-18 05:55:43','2026-10-18 05:55:43');
/*!40000 ALTER TABLE `media_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `role` varchar(60) NOT NULL DEFAULT 'Anggota',
  `bio` text DEFAULT NULL,
  `division` varchar(60) NOT NULL DEFAULT 'Jurnalistik',
  `image` varchar(255) DEFAULT NULL,
  `ig` varchar(60) DEFAULT NULL,
  `batch` varchar(10) NOT NULL DEFAULT '17',
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `focal_x` decimal(5,2) NOT NULL DEFAULT 50.00,
  `focal_y` decimal(5,2) NOT NULL DEFAULT 50.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members`
--

LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES (2,'Aswin Apta Ady Daniswara','Wakil Ketua Umum',NULL,'Programming','members/Yru2kOdZQ7GKZzJ03spuVMPzGSpq1ZmITxoYvMdd.png','pareudolya','17',1,1,'2026-09-30 08:13:30','2026-10-19 12:01:40',NULL,50.00,50.00),(3,'Sarifa Noor Asteri','Bendahara',NULL,'Jurnalistik','members/NDiSE3lRczo9TGjeh46uNIusjurKgdT3za4GZI7R.png','norra_veeza','17',2,1,'2026-09-30 08:13:30','2026-10-19 12:21:41',NULL,50.00,50.00),(4,'Ahmad Fahmi Shodiq','Bendahara','ini fahmi sangat wibu','Programming','members/C4WcThvNRYgiL17HrOe65IWh7Edp1o9CPsab9NUT.jpg','Pahmi_sekul','17',3,1,'2026-09-30 08:13:30','2026-10-19 13:12:15',NULL,50.00,50.00),(5,'Salsabila Putri Nania','Sekretaris',NULL,'Jurnalistik','members/cGbq7uXsgfPaHqfuHgSJXNlTUneNXsjzDhxesQfK.png','inanialsa_','17',4,1,'2026-09-30 08:13:30','2026-10-19 12:20:34',NULL,50.00,50.00),(6,'Daninggar Madi Putri','Sekretaris',NULL,'Desain Grafis','members/N4xi0WXX8oJGcPaALoDtJevgik006Zsr5i2a8Bjc.png','itsmedyxra','17',5,1,'2026-09-30 08:13:30','2026-10-19 12:11:42',NULL,50.00,50.00),(7,'Adelia Callysta Putri','Penanggung Jawab',NULL,'Jurnalistik','members/VvtPA1EeQPCx7tGKYb7pCN96gXYR1SLEAi5TGlUv.png','caallysstta','17',6,1,'2026-09-30 08:13:30','2026-10-19 12:09:57',NULL,50.00,50.00),(8,'Habibi Muhammad Yunanto','Penanggung Jawab','Aku sayang Agnes Tachyon','Programming','members/UK4wgWix9CFWsfxd7yB9VvKRW0p13icd8SVRch7H.png','koomet_ch','17',7,1,'2026-09-30 08:13:30','2026-10-22 06:58:25',NULL,50.00,50.00),(9,'Davin Arya Ramadhan','Penanggung Jawab',NULL,'Desain Grafis','members/Nzc6fCnVIvD6qZn3XDjaiIOBuAZMqwwIOgzV8Pxn.png','__davyyzz','17',8,1,'2026-09-30 08:13:30','2026-10-22 13:29:17',NULL,50.00,50.00),(10,'Angga Pratama','Anggota',NULL,'Jurnalistik','members/RqoY5VjX3UBFcga59X1YVSWJwTWnhtWjsLaRhgTO.png','angga_pp10','17',9,1,'2026-09-30 08:13:30','2026-10-19 11:59:47',NULL,50.00,50.00),(11,'Djangkep Geraldo Sahadi','Anggota',NULL,'Jurnalistik','members/eEinvtDVt3MhwTgqeDBe09o4kPEogSvhpxh1Qw4n.png','djangkepgerardo2','17',10,1,'2026-09-30 08:13:30','2026-10-19 12:40:10',NULL,50.00,50.00),(12,'Aqila Putri Ricona','Anggota',NULL,'Jurnalistik','members/sWriFoR7Olr3wTyGIcaFrTMD4goM2owKNobcBi0n.png','aquamarine._.','17',11,1,'2026-09-30 08:13:30','2026-10-19 12:18:08',NULL,50.00,50.00),(13,'Aurello Orlin Gaviota','Anggota',NULL,'Jurnalistik','members/tndHQqvRc1JGuR9xjlM2933NXo3b8sKaqQI7qncI.png','aurello_ell','17',12,1,'2026-09-30 08:13:30','2026-10-19 12:37:12',NULL,50.00,50.00),(14,'Albert Anastasius Sugiarto','Anggota',NULL,'Jurnalistik','members/stprSzZmi7IcbrxXY7TAyhL5YCNkrJ6mSMuaHobH.png','al_bertzzz','17',13,1,'2026-09-30 08:13:30','2026-10-19 12:22:21',NULL,50.00,50.00),(15,'Dhafino Satria Pradana','Anggota',NULL,'Programming','members/4eijl3it4iyJJki2vlmHuZot8uJwMTY9sNJLtFIn.png','dhfino_sp','17',24,1,'2026-09-30 08:13:30','2026-10-19 22:41:56',NULL,50.00,50.00),(16,'Yuma Asyhari','Anggota',NULL,'Programming','members/TmalbsFaHp1UFDMkUWTdCUFo3R4lbov6qFSBocvN.png','yuma.asyhari','17',15,1,'2026-09-30 08:13:30','2026-10-19 12:03:30',NULL,50.00,50.00),(17,'Arva Al Ghifari Prabowo','Anggota',NULL,'Programming','members/aOyM9VeE3gfx8TFdazMP6S2SMFfQkaKSWVtHjfal.png','arpapengenmartabak','17',16,1,'2026-09-30 08:13:30','2026-10-19 22:39:15',NULL,50.00,50.00),(18,'Amira Qonita Safaraz','Anggota',NULL,'Programming','members/jmYUTpW39pvBEOWktXBt8nB1sZBHAqb8bDYGBTYr.png','winniethepink_','17',17,1,'2026-09-30 08:13:30','2026-10-19 12:12:42',NULL,50.00,50.00),(19,'Keisha Abelia Putri','Anggota',NULL,'Programming','members/8n0TOJeWD0rPV5SYL8teruxnYiTed74zXtxz9Nam.png','keishabiela','17',18,1,'2026-09-30 08:13:30','2026-10-19 12:24:02',NULL,50.00,50.00),(20,'Naufal Nizaar Saputra','Anggota',NULL,'Programming','members/uiRwsiYEQDMqm4saJCFR2T4NU8lOky82Qvl3g98H.png','nopal.nizar','17',19,1,'2026-09-30 08:13:30','2026-10-19 12:13:31',NULL,50.00,50.00),(21,'Deni Putra Tiksa','Anggota',NULL,'Desain Grafis','members/4ImbKi04jjzuKDinov1UhRxvNf208eWxfr321qEP.png','deniputratiksa','17',20,1,'2026-09-30 08:13:30','2026-10-19 12:24:36',NULL,50.00,50.00),(22,'Fauzan Ahnaf Ma’rufi','Anggota',NULL,'Desain Grafis','members/4FTvjPX7GD4BhBv76AglXFxOvZOXzHpfsfhD9ilO.png','re_kyz7','17',21,1,'2026-09-30 08:13:30','2026-10-19 12:02:27',NULL,50.00,50.00),(23,'Gilang Rivalinov Tri Cahyo','Anggota',NULL,'Desain Grafis','members/rgTSpxANPf9ncuTI7sJpLaaatOclP8dvPyGe0gJj.png','gilangggrivaltc','17',22,1,'2026-09-30 08:13:30','2026-10-19 12:07:14',NULL,50.00,50.00),(24,'Muhammad Justin Bintang Kahuripan','Anggota',NULL,'Desain Grafis','members/JDEFFmOC3ANRMTC4ML9OZzmoNARFJCE0oZoMC0yk.png','justinbkahuripan','17',23,1,'2026-09-30 08:13:30','2026-10-19 12:26:21',NULL,50.00,50.00),(25,'Adriel Brian Bagustama','Anggota',NULL,'Jurnalistik','members/K4GSrXPA7ZFMbzuGuGAB8wkwYsBPBiKQQwQjMhYq.png','brianta_86','17',16,1,'2026-09-30 08:13:30','2026-10-19 22:42:09',NULL,50.00,50.00),(26,'Muhammad Farras','Ketua Umum',NULL,'Jurnalistik','members/Ig8QwDh510xAymrgSa9Sm7CkieaNUMNuBaqFC6qO.png','not.ryland_grace','17',0,1,'2026-10-09 06:35:24','2026-10-19 12:47:07',NULL,50.00,50.00);
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_09_29_000001_create_aspirations_table',1),(5,'2026_09_29_000002_create_service_requests_table',1),(6,'2026_09_29_000003_create_roles_table',1),(7,'2026_09_29_000004_create_permissions_table',1),(8,'2026_09_29_000005_create_permission_role_table',1),(9,'2026_09_29_000006_add_role_columns_to_users_table',1),(10,'2026_09_29_000007_add_status_to_service_requests_table',1),(11,'2026_09_29_000008_create_articles_table',1),(12,'2026_09_29_000009_create_albums_table',1),(13,'2026_09_29_000010_create_media_items_table',1),(14,'2026_09_29_000011_create_events_table',1),(15,'2026_09_29_000012_create_page_sections_table',1),(16,'2026_09_29_000013_create_navigations_table',1),(17,'2026_09_29_000014_create_divisions_table',1),(18,'2026_09_29_000015_create_settings_table',1),(19,'2026_09_29_000016_create_activity_logs_table',1),(20,'2026_09_29_000017_create_game_items_table',1),(21,'2026_09_29_000018_create_roms_table',1),(22,'2026_09_29_000019_create_members_table',1),(23,'2026_09_29_000020_create_works_table',1),(24,'2026_09_29_000021_create_gallery_items_table',1),(25,'2026_09_29_000022_create_faqs_table',1),(26,'2026_09_29_000023_create_socials_table',1),(27,'2026_09_29_000024_create_testimonials_table',1),(28,'2026_09_29_000025_create_hero_photos_table',1),(29,'2026_10_03_000001_fase1_level_auth',1),(30,'2026_10_03_000002_drop_game_tables',1),(31,'2026_10_04_000001_create_announcements_table',1),(32,'2026_10_05_000001_create_attendance_tables',1),(33,'2026_10_06_000001_drop_service_requests_table',1),(34,'2026_10_07_000001_add_must_change_password',1),(35,'2026_10_08_000001_add_slug_to_roles',1),(36,'2026_10_08_000002_permission_matrix_21',1),(37,'2026_10_09_000001_create_vision_tables',1),(38,'2026_10_09_000002_create_site_media',1),(39,'2026_10_09_000003_create_recruitment_tables',1),(40,'2026_10_09_000004_drop_must_change_password',1),(41,'2026_10_12_000001_username_bin_collation',1),(42,'2026_10_25_000001_add_content_editor_metadata_and_permissions',2),(43,'2026_11_03_000001_add_focal_zoom_to_works_table',2),(44,'2026_12_07_000001_ensure_media_metadata_columns',2);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `navigations`
--

DROP TABLE IF EXISTS `navigations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `navigations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(80) NOT NULL,
  `route_name` varchar(80) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `navigations`
--

LOCK TABLES `navigations` WRITE;
/*!40000 ALTER TABLE `navigations` DISABLE KEYS */;
INSERT INTO `navigations` VALUES (1,'Beranda','home',NULL,0,1,'2026-09-30 08:13:30','2026-10-04 09:29:11'),(2,'Visi & Misia','vision',NULL,1,1,'2026-09-30 08:13:30','2026-10-04 09:29:21'),(3,'Anggota','members',NULL,2,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(4,'FAQ & Aspirasi','faq',NULL,3,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(5,'Karya','works',NULL,4,1,'2026-09-30 08:13:30','2026-09-30 08:13:30');
/*!40000 ALTER TABLE `navigations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `page_sections`
--

DROP TABLE IF EXISTS `page_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `page_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(80) NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`content`)),
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `page_sections_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `page_sections`
--

LOCK TABLES `page_sections` WRITE;
/*!40000 ALTER TABLE `page_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `page_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permission_role`
--

DROP TABLE IF EXISTS `permission_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permission_role` (
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_role_permission_id_foreign` (`permission_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permission_role`
--

LOCK TABLES `permission_role` WRITE;
/*!40000 ALTER TABLE `permission_role` DISABLE KEYS */;
INSERT INTO `permission_role` VALUES (1,1),(1,7),(1,8),(1,9),(1,13),(1,14),(1,15),(1,16),(1,17),(1,18),(1,19),(1,20),(1,22),(1,23),(2,1),(2,7),(2,8),(2,9),(2,13),(2,14),(2,15),(2,16),(2,17),(2,18),(2,19),(2,20),(2,22),(2,23),(3,1),(3,7),(3,8),(3,9),(3,13),(3,19),(3,22),(4,1),(5,1),(5,2),(5,3),(5,4),(5,5),(5,6),(5,7),(5,8),(5,9),(5,10),(5,11),(5,12),(5,13),(5,14),(5,15),(5,16),(5,17),(5,18),(5,19),(5,20),(5,21),(5,22),(5,23),(5,24),(5,25),(5,26),(5,27),(5,28),(5,31),(5,32),(5,33),(5,34),(5,35),(6,1),(6,2),(6,3),(6,4),(6,5),(6,6),(6,7),(6,8),(6,9),(6,10),(6,11),(6,12),(6,13),(6,14),(6,15),(6,19),(6,20),(6,24),(6,25),(7,1),(7,2),(7,4),(7,8),(7,11),(7,13);
/*!40000 ALTER TABLE `permission_role` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `label` varchar(120) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'dashboard.view','Melihat dashboard','2026-10-14 21:33:53','2026-10-14 21:33:53'),(2,'members.view','Melihat anggota','2026-10-14 21:33:53','2026-10-14 21:33:53'),(3,'members.manage','Mengelola anggota','2026-10-14 21:33:53','2026-10-14 21:33:53'),(4,'works.view','Melihat karya','2026-10-14 21:33:53','2026-10-14 21:33:53'),(5,'works.manage','Mengelola karya','2026-10-14 21:33:53','2026-10-14 21:33:53'),(6,'faq.manage','Mengelola FAQ','2026-10-14 21:33:53','2026-10-14 21:33:53'),(7,'announcements.manage','Mengelola pengumuman','2026-10-14 21:33:53','2026-10-14 21:33:53'),(8,'gallery.view','Melihat galeri','2026-10-14 21:33:53','2026-10-14 21:33:53'),(9,'gallery.manage','Mengelola galeri','2026-10-14 21:33:53','2026-10-14 21:33:53'),(10,'vision.manage','Mengelola Visi & Misi','2026-10-14 21:33:53','2026-10-14 21:33:53'),(11,'recruitment.view','Melihat pendaftaran','2026-10-14 21:33:53','2026-10-14 21:33:53'),(12,'recruitment.manage','Mengelola pendaftaran','2026-10-14 21:33:53','2026-10-14 21:33:53'),(13,'inbox.view','Melihat inbox aspirasi','2026-10-14 21:33:53','2026-10-14 21:33:53'),(14,'inbox.manage','Mengelola inbox aspirasi','2026-10-14 21:33:53','2026-10-14 21:33:53'),(15,'logs.view','Melihat log aktivitas','2026-10-14 21:33:53','2026-10-14 21:33:53'),(16,'users.view','Melihat akun','2026-10-14 21:33:53','2026-10-14 21:33:53'),(17,'users.manage','Mengelola akun','2026-10-14 21:33:53','2026-10-14 21:33:53'),(18,'roles.view','Melihat hak akses','2026-10-14 21:33:53','2026-10-14 21:33:53'),(19,'roles.manage','Mengelola hak akses','2026-10-14 21:33:53','2026-10-14 21:33:53'),(20,'settings.manage','Mengelola pengaturan','2026-10-14 21:33:53','2026-10-14 21:33:53'),(21,'backup.manage','Mengelola backup','2026-10-14 21:33:53','2026-10-14 21:33:53'),(22,'gallery.upload','Mengunggah media','2026-09-30 08:13:29','2026-09-30 08:13:29'),(23,'gallery.delete','Menghapus media','2026-09-30 08:13:29','2026-09-30 08:13:29'),(24,'articles.view','Melihat artikel','2026-12-07 14:36:47','2026-12-07 14:36:47'),(25,'articles.manage','Mengelola artikel','2026-12-07 14:36:47','2026-12-07 14:36:47');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recruitment_applications`
--

DROP TABLE IF EXISTS `recruitment_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recruitment_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`answers`)),
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recruitment_applications`
--

LOCK TABLES `recruitment_applications` WRITE;
/*!40000 ALTER TABLE `recruitment_applications` DISABLE KEYS */;
INSERT INTO `recruitment_applications` VALUES (1,'[{\"question_id\":1,\"label\":\"Nama\",\"type\":\"text\",\"answer\":\"Test\"},{\"question_id\":2,\"label\":\"Kelas\",\"type\":\"text\",\"answer\":\"10\"},{\"question_id\":3,\"label\":\"Divisi yang ingin dipilih\",\"type\":\"select\",\"answer\":\"Programming\"},{\"question_id\":5,\"label\":\"Modal peralatan yang dapat membantu pekerjaan\",\"type\":\"textarea\",\"answer\":\".\"},{\"question_id\":6,\"label\":\"Alasan memilih Administrator\",\"type\":\"textarea\",\"answer\":\".\"},{\"question_id\":7,\"label\":\"Motto hidup\",\"type\":\"text\",\"answer\":\".\"}]','2026-10-20 10:32:43','2026-10-20 10:32:17');
/*!40000 ALTER TABLE `recruitment_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recruitment_questions`
--

DROP TABLE IF EXISTS `recruitment_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recruitment_questions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(200) NOT NULL,
  `type` varchar(20) NOT NULL,
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `required` tinyint(1) NOT NULL DEFAULT 0,
  `help_text` varchar(200) DEFAULT NULL,
  `max_length` int(10) unsigned DEFAULT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recruitment_questions`
--

LOCK TABLES `recruitment_questions` WRITE;
/*!40000 ALTER TABLE `recruitment_questions` DISABLE KEYS */;
INSERT INTO `recruitment_questions` VALUES (1,'Nama','text',NULL,1,NULL,120,0,1,'2026-10-09 06:14:17','2026-10-09 06:14:17'),(2,'Kelas','text',NULL,1,NULL,20,1,1,'2026-10-09 06:14:17','2026-10-09 06:14:17'),(3,'Divisi yang ingin dipilih','select','[\"Jurnalistik\",\"Desain Grafis\",\"Programming\"]',1,NULL,NULL,2,1,'2026-10-09 06:14:17','2026-10-09 06:14:17'),(5,'Modal peralatan yang dapat membantu pekerjaan','textarea',NULL,0,NULL,1000,4,1,'2026-10-09 06:14:17','2026-10-09 06:14:17'),(6,'Alasan memilih Administrator','textarea',NULL,1,NULL,1000,5,1,'2026-10-09 06:14:17','2026-10-09 06:14:17'),(7,'Motto hidup','text',NULL,0,NULL,200,6,1,'2026-10-09 06:14:17','2026-10-09 06:14:17');
/*!40000 ALTER TABLE `recruitment_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) DEFAULT NULL,
  `label` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin','super-admin','Akses penuh, tidak boleh dihapus',NULL,'2026-09-30 08:13:29','2026-09-30 08:13:29'),(2,'Admin','admin','Akses penuh kecuali kelola peran',NULL,'2026-09-30 08:13:29','2026-09-30 08:13:29'),(3,'Editor','editor','Kelola konten',NULL,'2026-09-30 08:13:29','2026-09-30 08:13:29'),(4,'Viewer','viewer','Lihat dashboard saja',NULL,'2026-09-30 08:13:29','2026-09-30 08:13:29'),(5,'Developer','developer','Akses penuh 21 izin, tidak boleh dikurangi','$2y$12$s/36ikBJZlbrPMrd7oiPguGq2zbVt0C6Y1zLXMDK2TBbb0Sp/4sNm','2026-10-02 04:07:29','2026-10-09 06:35:23'),(6,'Penanggung Jawab','penanggung-jawab','Penanggung Jawab Divisi (13 izin)','$2y$12$YjmvU98OyimeuHM6zEv6LOpQ.3hzs8WtIdb5n43aCJn3fOnrmXVum','2026-10-02 04:07:30','2026-10-09 06:35:24'),(7,'Member','member','Anggota (7 izin)','$2y$12$tfTvLKBz43bWFJ2sVVNtpulxzU6SRmgCQ1AjUZjg.cAuuqpaLgDsm','2026-10-02 04:07:30','2026-10-09 06:35:24');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('3MZ3dRwXh2Za4wqTg4EsqGjYqciAEBDVydOzIOWQ',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) OpenCode/2.3.0 Chrome/152.0.7977.167 Electron/44.9.1 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiRml3dE14ckhBaEhoaWRmekt6R1FmNW9hZ3BKQVJvc0piOHVXVHlSMSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1798374173),('DzE6xeodbvGDeoyJaLq6nXsdjxK2VDyfAMurF3OZ',11,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTo3OntzOjY6Il90b2tlbiI7czo0MDoiN1pDa01OVTVNYUJ0Z01wQlViWFBaN1lZOG5KYUNaTlJiU3U0akFvQSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kYXNoYm9hcmQvYXJ0aWNsZXMvMi9lZGl0IjtzOjU6InJvdXRlIjtzOjIzOiJkYXNoYm9hcmQuYXJ0aWNsZXMuZWRpdCI7fXM6MzoidXJsIjthOjA6e31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxMTtzOjEyOiJkaXNwbGF5X25hbWUiO3M6NjoiSGFiaWJpIjtzOjEyOiJhY2Nlc3NfbGV2ZWwiO3M6OToiRGV2ZWxvcGVyIjt9',1798029788),('FVc5riM38gcdz13s4JZl1Iy0FGqvZqCOgqAMqWMU',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiVmoyZzI5WlRDWUlpMzU0SFhJQk5tUUlIM0EyYzNuZHZhNkkwOGF1VSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1798510449),('kuMsHZLR9RhzyQA8dNQOTzhTq8isoBEunqKZamK9',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoieWNBUTJwSVVreUd3dlZWWTZDQXozZHJGYU9ETFhlWTc0SE5OZTAzdCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1798333261),('mra6QDyyI9yAjcT9G7nxgaAqvQuyEOisDQABjBmp',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiVnl6ajBERDZaY3hLVTNiMmFsZjNrSEg2MlNGd05hWGxzNEFNNjB5ciI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1798372789),('SEmy6frJWboHFOmbEpzRl6t5z1SD3YwIV5p45auN',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiUUtKOUtDSUt4YXNOakNqQjAxaXVYM2FvemhXaUpjTXg3WHAzOUNONyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1798372787),('U9jicK2eX9zRznZdeCKFpV08YOIh4973w78wDXID',11,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTo3OntzOjY6Il90b2tlbiI7czo0MDoic0R1OWVuUUFnbDFNeXNsTUNRc0t0Q1RqSVEwU3k2TzI4S2dlRllmZCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6ODc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kYXNoYm9hcmQvbXVzaWMvdHJhY2tzL2Q1OGFhZmM4LWRjZDYtNGEzZC1hMTU0LTE5ZjVkYmI4NTI1OC9hdWRpbyI7czo1OiJyb3V0ZSI7czoyMToiZGFzaGJvYXJkLm11c2ljLmF1ZGlvIjt9czozOiJ1cmwiO2E6MDp7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjExO3M6MTI6ImRpc3BsYXlfbmFtZSI7czo2OiJIYWJpYmkiO3M6MTI6ImFjY2Vzc19sZXZlbCI7czo5OiJEZXZlbG9wZXIiO30=',1798511465),('Ub3hnoHkI4FOHR0nFotWKf9XRjkr0WXsAELIgA2F',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiR3U5Uk10UlJ5RHVpOHhlUGNUUzZOdWlYcmozVzNnc3p4Y2pPdUphbCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1798375129),('vqvF7hGatfhyRSm7JgPUZrY3to9dMtxVGEQiD6AY',11,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTo3OntzOjY6Il90b2tlbiI7czo0MDoiMnV3eHlOcHI2Nm9PSDNTV1UxS1RHQnRWTkFuaWF5NnVkd2xIZHNPciI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6MzoidXJsIjthOjA6e31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxMTtzOjEyOiJkaXNwbGF5X25hbWUiO3M6NjoiSGFiaWJpIjtzOjEyOiJhY2Nlc3NfbGV2ZWwiO3M6OToiRGV2ZWxvcGVyIjt9',1798510491),('XxJx2Jiz4SyCKxkShJmFP7M1KoskYy7DkX20vKLJ',11,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTo3OntzOjY6Il90b2tlbiI7czo0MDoielowVkd3ZTJRcEc1R2tDc2lZT0ZrWmM1SnhTSHlMdmVUN2wxbmFYQiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6MzoidXJsIjthOjA6e31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxMTtzOjEyOiJkaXNwbGF5X25hbWUiO3M6NjoiSGFiaWJpIjtzOjEyOiJhY2Nlc3NfbGV2ZWwiO3M6OToiRGV2ZWxvcGVyIjt9',1798029504);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(80) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'site_name','Administrator Smaga',NULL,NULL),(2,'recruitment_status','closed',NULL,NULL),(3,'recruitment_opens',NULL,NULL,NULL),(4,'recruitment_deadline',NULL,NULL,NULL),(5,'recruitment_link','#',NULL,NULL),(6,'recruitment_steps','[]',NULL,NULL),(7,'recruitment_open','0',NULL,NULL),(8,'recruitment_starts_at',NULL,NULL,NULL),(9,'recruitment_ends_at',NULL,NULL,NULL),(10,'public_maintenance_enabled','0',NULL,NULL);
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_media`
--

DROP TABLE IF EXISTS `site_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_media` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(60) DEFAULT NULL,
  `label` varchar(100) DEFAULT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `focal_x` decimal(5,2) NOT NULL DEFAULT 50.00,
  `focal_y` decimal(5,2) NOT NULL DEFAULT 50.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_media`
--

LOCK TABLES `site_media` WRITE;
/*!40000 ALTER TABLE `site_media` DISABLE KEYS */;
INSERT INTO `site_media` VALUES (3,'hero','site-media/HHPgifTuN017Hy0feiTLBN4Xo5eSkxzOs7IApH5l.jpg',NULL,'Foto Bersama 1',NULL,'Foto Bersama',2,1,'2026-10-09 05:41:26','2026-10-22 12:59:34',NULL,50.00,50.00),(4,'gallery','images/activity/sounkard.jpeg','Persiapan Live Streaming','Sesi belajar membangun interface web, struktur halaman, dan dasar deployment.','Programming','Pengecekan',0,1,'2026-10-09 05:41:26','2026-10-10 01:40:19',NULL,50.00,50.00),(5,'gallery','site-media/TZfHTMnw6ixU2wlrcDG3U2E5HjWDY8OyfxPctCol.jpg','Dokumentasi Kegiatan Sekolah','Administrator Jurnalistik sedang mendokumentasikan salah satu kegiatan di Smaga','Jurnalistik','Parade Subsie',1,1,'2026-10-09 05:41:26','2026-10-09 15:54:13',NULL,50.00,50.00),(6,'gallery','site-media/uywCe8INcpQFIDyybrLpBbcGxXT6VO15865Uohq3.jpg','Pembuatan Poster','Pembuatan poster setiap hari  nasional oleh desain grafis','Desain Grafis','Hari Nasional',2,1,'2026-10-09 05:41:27','2026-10-23 02:04:31',NULL,50.00,50.00),(7,'gallery','images/activity/collab.jpeg','Latihan Rutin','Satu proyek dikerjakan bersama: informasi, visual, dan teknologi menyatu.','Kolaborasi','Larut',3,1,'2026-10-09 05:41:27','2026-10-10 01:39:59',NULL,50.00,50.00),(8,'gallery','images/activity/documentation.jpg','Documentation Day','Latihan mengambil momen kegiatan dengan framing yang kuat dan natural.','Jurnalistik','Media Desk',4,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(9,'gallery','site-media/t66itXfkHXpLPuUAKrAFREN9CZ46EJSaHnNoZto3.jpg','Streaming','Siaran langsung','Kolaborasi','Streaming',5,1,'2026-10-09 05:41:27','2026-10-20 06:48:58',NULL,50.00,50.00),(10,'gallery','images/activity/coding-night.jpg','Build & Debug Night','Sesi fokus mengembangkan fitur, menguji bug, dan merapikan kode.','Programming','Tech Lab',6,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(11,'gallery','images/activity/pilketum.jpeg','Pemilihan Ketua Umum','Dokumentasi proses di balik karya: riset, produksi, review, dan publikasi.','Kolaborasi','Pilketum',7,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(12,'spotlight','images/karya/karya-dg.jpg','Desain Grafis',NULL,NULL,'Administrator Smaga',0,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(13,'spotlight','images/karya/karya-dg2.jpg','Desain Grafis',NULL,NULL,'Administrator Smaga',1,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(14,'spotlight','images/karya/karya-jn.jpg','Jurnalistik',NULL,NULL,'Administrator Smaga',2,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(15,'spotlight','images/karya/karya-jn2.jpg','Jurnalistik',NULL,NULL,'Administrator Smaga',3,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(16,'spotlight','images/karya/karya-pg.jpg','Programming',NULL,NULL,'Administrator Smaga',4,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(17,'spotlight','images/karya/karya-pg2.jpg','Programming',NULL,NULL,'Administrator Smaga',5,1,'2026-10-09 05:41:27','2026-10-09 05:41:27',NULL,50.00,50.00),(18,'hero','site-media/nQwg56gqSCWZSp0LBKkPK5qOyIwb2DDW15P4dkBz.jpg',NULL,'Foto Bersama 2',NULL,'Foto Bersama',1,1,'2026-10-22 13:00:36','2026-10-22 13:00:36',NULL,50.00,50.00);
/*!40000 ALTER TABLE `site_media` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `socials`
--

DROP TABLE IF EXISTS `socials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `socials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(60) NOT NULL,
  `url` varchar(255) NOT NULL DEFAULT '#',
  `icon` varchar(30) NOT NULL DEFAULT 'instagram',
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `socials`
--

LOCK TABLES `socials` WRITE;
/*!40000 ALTER TABLE `socials` DISABLE KEYS */;
INSERT INTO `socials` VALUES (1,'Instagram','https://www.instagram.com/adminsmaga/','instagram',0,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(2,'TikTok','https://www.tiktok.com/@administratorsmaga','tiktok',1,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(3,'WhatsApp','https://wa.me/6285869021765','whatsapp',2,1,'2026-09-30 08:13:30','2026-09-30 08:13:30'),(4,'GitHub','https://github.com/arpaawasheree/Administrator-17-Programming','github',3,1,'2026-09-30 08:13:30','2026-09-30 08:13:30');
/*!40000 ALTER TABLE `socials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `testimonials`
--

DROP TABLE IF EXISTS `testimonials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `testimonials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `text` text NOT NULL,
  `name` varchar(120) NOT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `testimonials`
--

LOCK TABLES `testimonials` WRITE;
/*!40000 ALTER TABLE `testimonials` DISABLE KEYS */;
/*!40000 ALTER TABLE `testimonials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `division` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `remember_token` varchar(100) DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_role_id_foreign` (`role_id`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Super Admin',NULL,NULL,1,'admin@smaga.local',NULL,'$2y$12$3KcHCxo.jyHQBd.7T/5NyuU81sbylhcfRgs/671.1KxoyzTNHi.CC',1,'active',NULL,'2026-10-02 01:15:36','2026-09-30 08:13:30','2026-10-02 01:15:36'),(2,'Budi Bebas',NULL,NULL,1,'pengelola@smaga.local',NULL,'$2y$12$uti34Q8wgpKA.6WzN7R6A.Erf8Ba9uH67LHmnnnQp0zfDfoUghk3G',1,'active',NULL,'2026-10-02 02:51:08','2026-10-02 01:48:49','2026-10-02 02:51:08'),(3,'Tes A3',NULL,NULL,1,'administrator@smaga.local',NULL,'$2y$12$c9CjATDmvGM4W0wOq8InA.dPu79BHlnTL.aOydNH8g5Yb8h3ibuaC',3,'active',NULL,'2026-10-02 02:15:11','2026-10-02 02:12:29','2026-10-02 02:15:11'),(4,'Dev Utama Contoh','dev.utama','Jurnalistik',1,'dev.utama@accounts.local',NULL,'$2y$12$YooRE5dP6E6P6vnS.HDPkO0bvOABqGq8iwDzryBfqRT3noq2OCqCu',5,'active',NULL,'2026-10-07 14:11:40','2026-10-02 04:07:31','2026-10-07 14:12:45'),(5,'PJ Jurnalistik Contoh','pj.jurnalistik','Jurnalistik',1,'pj.jurnalistik@accounts.local',NULL,'$2y$12$OiEYgrfX7TQ9S12MAr3HcuA0FQxbhJqaYxMfW5/cKtfJgcCg0nWJS',6,'active',NULL,NULL,'2026-10-02 04:07:31','2026-10-03 02:17:34'),(6,'PJ Desain Contoh','pj.desain','Desain Grafis',1,'pj.desain@accounts.local',NULL,'$2y$12$sps4QWjZqaDqT02XYfpAPOghiuIOO7THGBrU2RtzJM/AhBFQgo5vy',6,'active',NULL,NULL,'2026-10-02 04:07:31','2026-10-03 02:17:34'),(7,'PJ Programming Contoh','pj.programming','Programming',1,'pj.programming@accounts.local',NULL,'$2y$12$/aoVOjPmhg8fBHLtR4wqyunIbZSKSTXyEI07le2aMmuZfiVfLO4Py',6,'active',NULL,NULL,'2026-10-02 04:07:32','2026-10-20 12:11:11'),(8,'Anggota Satu Contoh','anggota.satu','Programming',1,'anggota.satu@accounts.local',NULL,'$2y$12$Lb2GOu5RaCJ5pguVVZw1TOD1fFoXI.Gofppqx7T.NMy/PEQl31VKy',7,'active',NULL,NULL,'2026-10-02 04:07:32','2026-10-03 02:17:35'),(9,'Anggota Dua Contoh','anggota.dua','Desain Grafis',1,'anggota.dua@accounts.local',NULL,'$2y$12$acRSMrVv7ViLEkKDX54hnuIBu7UladqhbEVelDOMRIqgvAkDie9MS',7,'active',NULL,NULL,'2026-10-02 04:07:32','2026-10-03 02:17:35'),(10,'Arpaa','arpaa','Programming',1,'arpaa@accounts.local',NULL,'$2y$12$fcDvnV/JagswPxX7FBpgUu2J1KaL.lwxrV5jxa.TZFDiTMyWECdoG',5,'active',NULL,'2026-11-13 10:12:12','2026-10-03 02:17:34','2026-11-13 10:12:12'),(11,'Habibi','horazonka','Programming',1,'koomet@accounts.local',NULL,'$2y$12$IeNDmvVOz8LBYpnEAsAJWuYlBnkfphe6CE5TpOVyWPrWCRDejzLj.',5,'active','htzXnl1aAXXB8IBbBAFfZAlywh4jyRD4GwFu4U1i4B8LieN2dcGHtoIxNFaP','2026-12-29 02:15:57','2026-10-03 04:16:09','2026-12-29 02:15:57'),(12,'Adel','adel','Jurnalistik',1,'adel@accounts.local',NULL,'$2y$12$sES9qOM.E0SKOU3e23415OBTu.lxWtbbs9P22BHqpmlmnFS8ildb6',6,'active',NULL,NULL,'2026-10-03 04:16:10','2026-10-03 04:17:38'),(13,'Davin','davin','Desain Grafis',1,'davin@accounts.local',NULL,'$2y$12$SWUGDvAPsdi22ciyeaFgZuPJIICTEQ7.9CTNKj8fyv.YLI9TcyWjS',6,'active',NULL,NULL,'2026-10-03 04:16:10','2026-10-03 04:17:39'),(14,'Angga','angga','Programming',1,'angga@accounts.local',NULL,'$2y$12$V.zjVN0ZPKQMss/btuvoJ.1lCSv6CedylpI5zkQebwdGRiewWo4BS',7,'active',NULL,NULL,'2026-10-03 04:16:10','2026-10-03 04:17:40'),(15,'Djangkep','djangkep','Desain Grafis',1,'djangkep@accounts.local',NULL,'$2y$12$ZGykNlV9rBOsRjIvWba4uuYxcZVvc9A3/emgLNAf3JeAfr9k0kx.e',7,'active',NULL,NULL,'2026-10-03 04:16:10','2026-10-03 04:17:40'),(16,'Aqila','aqilla','Programming',1,'aqilla@accounts.local',NULL,'$2y$12$N9582DyzTBaGnVAqY/0LVerL0YoP.yE6UIB0ClxGqJ7eK5iOH/ra2',7,'active',NULL,NULL,'2026-10-03 04:16:11','2026-10-03 04:17:40'),(17,'Sarifa','sarifa','Desain Grafis',1,'sarifa@accounts.local',NULL,'$2y$12$UZQ6wChxXrLoSx7d5hQupeyyW4YgWeYi63icHV2aEkdWYnM/5alsa',7,'active',NULL,NULL,'2026-10-03 04:16:11','2026-10-03 04:17:40'),(18,'Aurello','ello','Programming',1,'ello@accounts.local',NULL,'$2y$12$QBEEGlu3Du15otd2KZLEluLg/DEguMntke7BK7/tQpagNXDDavriu',7,'active',NULL,'2026-10-03 04:18:18','2026-10-03 04:16:11','2026-10-03 04:18:18'),(19,'Albert','albert','Desain Grafis',1,'albert@accounts.local',NULL,'$2y$12$KdwqmTkZDeRo0bOwdwpvg.j3RTk.hPfKZLi.qY5NJX9fc.rTt3gga',7,'active',NULL,NULL,'2026-10-03 04:16:12','2026-10-03 04:17:41'),(20,'Dhafino','dhafino','Programming',1,'dhafino@accounts.local',NULL,'$2y$12$/8OabyxSaGR2YAHmzXFnfOjR565xmj7dMCcvvSxn5FbaZNld6fSUq',7,'active',NULL,NULL,'2026-10-03 04:16:12','2026-10-03 04:17:41'),(21,'Yuma','yuma','Desain Grafis',1,'yuma@accounts.local',NULL,'$2y$12$EJZ9Zllp6aKWsFVDKUezMeKS9Z9GUQX.fX3DfWly5zh7lQLWCvfa6',7,'active',NULL,NULL,'2026-10-03 04:16:12','2026-10-03 04:17:42'),(22,'Amira','amira','Programming',1,'amira@accounts.local',NULL,'$2y$12$Gq9KiKhbVqhBm3NPF4uvueL3KksmQ9xmLrZwhER//eqXxnKvTWPH.',7,'active',NULL,NULL,'2026-10-03 04:16:12','2026-10-03 04:17:42'),(23,'Keisha','kella','Desain Grafis',1,'kella@accounts.local',NULL,'$2y$12$Zm6rlPTAu8z53TjS2RYge.JZPX7C5AlgO8oL5Pu84DdOgEWtmMmeu',7,'active',NULL,NULL,'2026-10-03 04:16:13','2026-10-03 04:17:42'),(24,'Deni','deni','Programming',1,'deni@accounts.local',NULL,'$2y$12$guRts9BfQ4POSbTc48Uak.ZcMUFOwsj4Ezi3a1WGe8iv65GM2Ru/C',7,'active',NULL,NULL,'2026-10-03 04:16:13','2026-10-03 04:17:43'),(25,'Fauzan','fauzan','Desain Grafis',1,'fauzan@accounts.local',NULL,'$2y$12$zkG7MfyddRmm84A3tGkJ5eMDuENyXF3Rrticx/lfT9oyId34rxuC2',7,'active',NULL,'2026-11-08 13:54:33','2026-10-03 04:16:13','2026-11-08 13:54:33'),(26,'Daninggar','daninggar','Programming',1,'daninggar@accounts.local',NULL,'$2y$12$nRSSWXHtw2oPmYwcLi0XjeOkb4N5Kfpgz89e5LVlCh9Y7j2agmRYK',7,'active',NULL,NULL,'2026-10-03 04:16:14','2026-10-03 04:17:43'),(27,'Gilang','gilang','Desain Grafis',1,'gilang@accounts.local',NULL,'$2y$12$Bqo0CelDMcjEdkz5C.sl/.HLhWK8ULQv.VNGr0PddxFKNdCuNQZC2',7,'active',NULL,NULL,'2026-10-03 04:16:14','2026-10-03 04:17:43'),(28,'Justin','justin','Programming',1,'justin@accounts.local',NULL,'$2y$12$G7eJwH/4qk6Phht1QP9bHuZzSGVmLs8KUOHu9scEr3EfJBAMyE.ZG',7,'active',NULL,NULL,'2026-10-03 04:16:14','2026-10-03 04:17:44'),(29,'Fahmi','kleevon','Programming',1,'fahmi@accounts.local',NULL,'$2y$12$pMRrL7I0y5nP/L6jXHuZhOoQw/olm/3LJKQt2lMHN0l0rxReOdzTi',7,'active',NULL,'2026-10-19 01:55:38','2026-10-03 04:16:14','2026-10-19 01:55:38'),(30,'Naufal','naufal','Programming',1,'naufal@accounts.local',NULL,'$2y$12$3dqcblteECCh5cUvTEb8JOnq7B.2faM.Xk.YSJv1Rwtutxs7jCvze',7,'active',NULL,NULL,'2026-10-03 04:16:15','2026-10-03 04:17:44'),(31,'Salsabila','salsabila','Programming',1,'salsabila@accounts.local',NULL,'$2y$12$UqYRhVNvN/eeuW1MIIIK3eJMQ4ZDdHcWDRMkhX/rCzwMLsZOe.3HK',7,'active',NULL,NULL,'2026-10-03 04:16:15','2026-10-03 04:17:45'),(32,'Farras','farras','Jurnalistik',1,'farras@accounts.local',NULL,'$2y$12$oX91PQ4JcTqOR5WuuAAEROlNE3sqpdG3f6qZVzasF20iOc7Nbojz6',6,'active',NULL,'2026-10-09 17:09:13','2026-10-03 04:17:39','2026-10-09 17:09:13'),(33,'Aswin','aswin','Programming',1,'aswin@accounts.local',NULL,'$2y$12$a.CGfj2S/m9klBBC3LhWM.IwOd9qFopLSDEXL8509v4Hzn2G.hJbW',6,'active',NULL,NULL,'2026-10-03 04:17:39','2026-10-03 04:17:39'),(34,'Nabil','nabil',NULL,1,'nabil@accounts.local',NULL,'$2y$12$bslxjIaGHSbE03FF6oPote.kat9mB0lYCe/.PQUYRkv7f/dVO3fYy',6,'active',NULL,'2026-10-19 11:58:07','2026-10-19 11:56:44','2026-10-21 07:49:33');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vision_items`
--

DROP TABLE IF EXISTS `vision_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vision_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(10) NOT NULL,
  `headline` varchar(100) NOT NULL,
  `body` varchar(240) NOT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vision_items`
--

LOCK TABLES `vision_items` WRITE;
/*!40000 ALTER TABLE `vision_items` DISABLE KEYS */;
INSERT INTO `vision_items` VALUES (1,'visi','Menjadi ruang tumbuh kreatif yang adaptif dan berdampak.','Membangun generasi yang mampu menyampaikan gagasan dengan jernih, menciptakan karya yang relevan, dan menggunakan teknologi untuk menjawab kebutuhan nyata di lingkungan sekolah.',0,1,'2026-10-09 06:35:24','2026-10-09 06:35:24'),(2,'misi','Belajar, berproses, lalu membagikan dampak.','Mengembangkan kemampuan jurnalistik, desain grafis, programming, dan dokumentasi melalui praktik; membiasakan kolaborasi lintas divisi; serta menjaga integritas dalam setiap karya.',0,1,'2026-10-09 06:35:24','2026-10-09 06:35:24');
/*!40000 ALTER TABLE `vision_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `works`
--

DROP TABLE IF EXISTS `works`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `works` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(30) NOT NULL DEFAULT 'article',
  `label` varchar(30) NOT NULL DEFAULT 'ARTICLE',
  `division` varchar(30) NOT NULL DEFAULT 'jurnalistik',
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `desc` text DEFAULT NULL,
  `tone` varchar(20) NOT NULL DEFAULT 'blue',
  `link` varchar(255) NOT NULL DEFAULT '#',
  `image` varchar(255) DEFAULT NULL,
  `stack` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`stack`)),
  `demo` varchar(255) NOT NULL DEFAULT '#',
  `repo` varchar(255) NOT NULL DEFAULT '#',
  `year` varchar(10) DEFAULT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `focal_x` decimal(5,2) NOT NULL DEFAULT 50.00,
  `focal_y` decimal(5,2) NOT NULL DEFAULT 50.00,
  `focal_zoom` decimal(4,2) NOT NULL DEFAULT 1.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `works_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `works`
--

LOCK TABLES `works` WRITE;
/*!40000 ALTER TABLE `works` DISABLE KEYS */;
INSERT INTO `works` VALUES (1,'Dokumentasi','Dokumentasi','jurnalistik','TTK (Threebute to Kartini) 2026','ttk-threebute-to-kartini-2026','Dokumentasi Peringatan Hari Kartini','cyan','https://drive.google.com/drive/folders/1wRf0cVZxNzIjwssFGStpApoDMDZkdh6H','works/lGRAp6cSqqXgXnyHmRNwCFvEcWI0D9JnObRswnEc.jpg','[]','#','#','2026',0,1,'2026-09-30 08:13:30','2026-12-09 03:44:25',NULL,50.00,50.00,1.00),(3,'article','Dokumentasi','jurnalistik','Pagelaran Tari 16 Mei 2026','pagelaran-tari-16-mei-2026','pagelaran tari','cyan','https://drive.google.com/drive/folders/1JJytwzvbSVlgDckMy8yIb0s0DaCeZoll','works/O58tQ1U3wcCD0ELQ9U6sIwsIyW8A2tUOsgdIofqo.jpg','[]','#','#','2026',2,1,'2026-09-30 08:13:30','2026-12-09 03:47:23',NULL,50.00,50.00,1.00),(4,'article','Dokumentasi','jurnalistik','Parade Subsie','parade-subsie','parsub','cyan','https://drive.google.com/drive/folders/1kwACnPsP5qdBXygSkJw-xQnpqRcB7Lj2','works/8ynUmOdqmcpWET8jqG1ykyR36y2Kx1qPTy7hV1qO.jpg','[]','#','#','2026',3,1,'2026-09-30 08:13:31','2026-12-09 03:47:32',NULL,50.00,50.00,1.00),(5,'article','Dokumentasi','jurnalistik','Sarasehan Pasukan 17','sarasehan-pasukan-17','masukkan teks','cyan','https://drive.google.com/drive/folders/16tHTyGjaH2sp1tw2MVkO9WZglbO6qNoo','works/TbrGhJn8ySIqQkyWJUU7MAermRB44oolmCuIFLey.jpg','[]','#','#','2026',4,1,'2026-09-30 08:13:31','2026-10-13 10:42:46',NULL,50.00,50.00,1.00),(6,'article','Dokumentasi','jurnalistik','Upacara Hari Kemerdekaan','upacara-hari-kemerdekaan','17 Agustus 1945','cyan','https://drive.google.com/drive/folders/1u9gT_DiRFZm7GLRZ6fg74q44kBemp7yS','works/4323OGWfgXKFFkQX2NjOehhOy1OFPxcoPFEY2tpp.jpg','[]','#','#','2026',5,1,'2026-09-30 08:13:31','2026-12-09 03:48:19',NULL,50.00,50.00,1.00),(7,'article','Dokumentasi','jurnalistik','Penerimaan Tamu Ambalan','penerimaan-tamu-ambalan',NULL,'cyan','https://drive.google.com/drive/folders/166hdISggtxrewUFKlDrI8AndLZAbKFxk','works/ScrUL5qC0iKYTlbaktEbByHniF2ZSOWElFf8BSk4.jpg','[]','#','#','2026',6,0,'2026-09-30 08:13:31','2026-12-09 03:48:43',NULL,50.00,50.00,1.00),(8,'article','Dokumentasi','jurnalistik','Maulid Nabi','maulid-nabi',NULL,'cyan','https://drive.google.com/drive/folders/1AZP5FcIizlsFflA3Mcpxzf-Ht-0O9vbd','works/bRc9kCj0OnmG6V0kQk3Md2JFvfeqvPo42ZrgPqbm.jpg','[]','#','#','2026',7,1,'2026-09-30 08:13:31','2026-10-22 13:52:21',NULL,50.00,50.00,1.00),(9,'article','Dokumentasi','jurnalistik','RoadShow DBL','roadshow-dbl',NULL,'cyan','https://drive.google.com/drive/folders/1pExJ2hNeLzndGKWBi70UJ7Eo03KnvFoP','works/LOzywcwt3vtm10yg42fL2v5sZPduWJ8nuWzSuegp.jpg','[]','#','#','2026',8,1,'2026-09-30 08:13:31','2026-10-22 13:49:18',NULL,50.00,50.00,1.00),(10,'article','Dokumentasi','jurnalistik','Magnetto 2026','magnetto-2026','masukkan teks','cyan','TTK(Threebute to Kartini) 2026 https://drive.google.com/drive/folders/1wRf0cVZxNzIjwssFGStpApoDMDZkdh6H  Pagelaran Tari 25 April 2026 https://drive.google.com/drive/folders/1qT4ZGeCaYP9NWyQNGX15Yq4Q0zB5n12R?usp=sharing  Pagelaran Tari 16 Mei 2026 https://','works/N7HHqblWIXdBRJW24q1R1dn8KKDtEv9j5IRSfmYx.jpg','[]','#','#','2026',9,1,'2026-09-30 08:13:31','2026-10-13 10:44:02',NULL,50.00,50.00,1.00),(11,'article','Dokumentasi','jurnalistik','Talk Show HAM','talk-show-ham',NULL,'cyan','https://drive.google.com/drive/folders/19BaBkeSPYgg_ZwdI0w5aSbwXWQqSMEED','works/tFjMHjeNeVWrqKCHOPMUyVcUpZkP4tD4TcBZ3X2Y.jpg','[]','#','#','2026',10,1,'2026-09-30 08:13:31','2026-10-22 13:49:49',NULL,50.00,50.00,1.00),(12,'article','Dokumentasi','jurnalistik','Pelepasan Kelas XII','pelepasan-kelas-xii',NULL,'cyan','https://drive.google.com/drive/folders/1CsJuCt41sIUCAELWDIRVz3ruF904CMry','works/gNb4IluHi1Y8L0sIQXgEBVEqbkuHuUX8SfT9IxjF.jpg','[]','#','#','2026',11,1,'2026-09-30 08:13:31','2026-10-22 13:50:10',NULL,50.00,50.00,1.00),(13,'article','Dokumentasi','jurnalistik','SMECOMP 2026','smecomp-2026',NULL,'cyan','https://drive.google.com/drive/folders/14Oojh7288V19XwTyyDVHfQGdt71kMAsL','works/xD3q0IKr0iRirx4sEqEntaR8YGsxcDCeMexW39mT.jpg','[]','#','#','2026',12,1,'2026-09-30 08:13:31','2026-10-22 13:49:58',NULL,50.00,50.00,1.00),(14,'article','Dokumentasi','jurnalistik','Merah Putih Smaga 2026','merah-putih-smaga-2026',NULL,'cyan','https://drive.google.com/drive/folders/1rxth2j4pIiEFprdJfHj40FlQcp1sjMkW','works/9gACeLFwWHvZMwl8iWeqiSPB2l62tZqn1jZt0uHP.jpg','[]','#','#','2026',13,1,'2026-09-30 08:13:31','2026-10-22 13:50:29',NULL,50.00,50.00,1.00),(15,'coding','CODING','programming','Presensi  Admin ver.A17','presensi-admin-vera17','absensi admin pas kalau ada Larut ( latihan rutin)','lime','https://github.com/Koomet/presensi','works/YDlbnajlzXhOaMJzUu1NxfMzMEi0nCQhjrbuQ51T.png','[]','#','#','2026',6,1,'2026-09-30 08:13:31','2026-12-09 03:45:29','absensi',50.00,50.00,1.00),(16,'coding','CODING','programming','Library Borrowing App','library-borrowing-app','Eksperimen aplikasi peminjaman dan katalog buku sekolah.','lime','#',NULL,'[]','#','#',NULL,15,0,'2026-09-30 08:13:31','2026-10-19 13:04:50',NULL,50.00,50.00,1.00),(17,'design','DESIGN','desain','Event Identity System','event-identity-system','Poster, feed, banner, dan komponen visual yang konsisten.','mint','#',NULL,'[]','#','#',NULL,16,0,'2026-09-30 08:13:31','2026-10-19 12:35:43',NULL,50.00,50.00,1.00),(18,'design','DESIGN','desain','Social Media Kit','social-media-kit','Sistem template untuk konten sekolah yang mudah dipakai tim.','mint','#',NULL,'[]','#','#',NULL,17,0,'2026-09-30 08:13:31','2026-10-19 12:35:32',NULL,50.00,50.00,1.00),(19,'design','DESIGN','desain','Poster Pentas Seni','poster-pentas-seni','Desain poster acara pentas seni sekolah.','mint','#',NULL,'[]','#','#',NULL,18,0,'2026-09-30 08:13:31','2026-10-19 12:35:23',NULL,50.00,50.00,1.00),(20,'design','DESIGN','desain','Feed Instagram PPDB','feed-instagram-ppdb','Rangkaian feed promosi PPDB sekolah.','mint','#',NULL,'[]','#','#',NULL,19,0,'2026-09-30 08:13:31','2026-10-19 12:35:13',NULL,50.00,50.00,1.00),(21,'design','DESIGN','desain','Spanduk Wisuda','spanduk-wisuda','Desain spanduk wisuda purna siswa.','mint','#',NULL,'[]','#','#',NULL,20,0,'2026-09-30 08:13:31','2026-10-19 12:34:54',NULL,50.00,50.00,1.00),(22,'design','DESIGN','desain','Maskot Administrator','maskot-administrator','Maskot resmi subsie Administrator Smaga.','mint','#',NULL,'[]','#','#',NULL,21,0,'2026-09-30 08:13:31','2026-10-19 12:34:45',NULL,50.00,50.00,1.00),(23,'article','Dokumentasi','jurnalistik','Pagelaran Tari 25 April 2026','pagelaran-tari-25-april-2026','pagelaran tari','cyan','https://drive.google.com/drive/folders/1qT4ZGeCaYP9NWyQNGX15Yq4Q0zB5n12R','works/53Sbkzjr1TlequBnn4GBdszoUoVi1F6gwIhFJohM.jpg','[]','#','#','2026',1,1,'2026-10-02 05:55:40','2026-12-09 03:47:12',NULL,50.00,50.00,1.00),(24,'article','Dokumentasi','jurnalistik','DBL 2026','dbl-2026','Dokumentasi DBL 2026','blue','https://drive.google.com/drive/folders/1EJdE1Nw15ml7xcjv80CKj62WDqWlzqEk','works/wjunplK3EcM9HqjMzVWcqABJaV0suPevoSg3SHIL.jpg',NULL,'#','#','2026',0,1,'2026-10-11 12:28:02','2026-12-09 03:43:55',NULL,50.00,50.00,1.00),(25,'design','DESIGN','desain','LOGO ADMINISTRATOR ANGKATAN 18','logo-administrator-angkatan-18','Sebuah logo angkatan 18 yang bertemakan cyberpunk\r\n\r\ncek tautan karya untuk desain opsi prototipe','blue','https://drive.google.com/file/d/1tGOr_J9uxXf40O2c0lgeAaBNrH8he00a/view?usp=drive_link','works/5dnMCcWxVUwET4aa28QnG140j0nJrRHOm7Df9JQj.png',NULL,'#','#','2026',15,1,'2026-10-19 12:49:56','2026-10-19 13:10:04',NULL,50.00,50.00,1.00);
/*!40000 ALTER TABLE `works` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'administrator_sman3_slo_sch_id'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-30 11:58:31

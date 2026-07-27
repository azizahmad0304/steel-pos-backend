-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: steel_pos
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
  `user_id` bigint(20) unsigned NOT NULL,
  `action` varchar(255) NOT NULL,
  `model_type` varchar(255) DEFAULT NULL,
  `model_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(255) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_index` (`user_id`),
  KEY `activity_logs_action_index` (`action`),
  KEY `activity_logs_model_type_model_id_index` (`model_type`,`model_id`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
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
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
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
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`),
  KEY `categories_status_index` (`status`),
  KEY `categories_sort_order_index` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Round Bar','round-bar','Circular cross-section steel bars used in construction and manufacturing.',NULL,'active',0,'2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(2,'Hexa Bar','hexa-bar','Hexagonal cross-section steel bars ideal for machining and fasteners.',NULL,'active',0,'2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(3,'Square Bar','square-bar','Square cross-section steel bars used in structural and decorative applications.',NULL,'active',0,'2026-07-13 07:15:47','2026-07-13 07:15:47',NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `company` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `whatsapp` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `current_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `credit_limit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_customer_id_unique` (`customer_id`),
  KEY `customers_customer_id_index` (`customer_id`),
  KEY `customers_name_index` (`name`),
  KEY `customers_status_index` (`status`),
  KEY `customers_phone_index` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'CUST-0001','Updated Customer',NULL,'03001234567',NULL,'ahmed@construction.com','Saddar, Karachi',50000.00,50000.00,50000.00,'active','2026-07-13 07:15:47','2026-07-14 01:43:36',NULL),(2,'CUST-0002','Khan Builders',NULL,'+92 321 2345678',NULL,'info@khanbuilders.com','Gulshan-e-Iqbal, Karachi',0.00,0.00,999999999.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(3,'CUST-0003','Steel Works Engineering',NULL,'+92 333 3456789',NULL,'contact@steelworks.pk','SITE Area, Karachi',0.00,0.00,999999999.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(4,'CUST-0004','National Fabricators',NULL,'+92 345 4567890',NULL,'sales@nfab.com','North Nazimabad, Karachi',0.00,0.00,999999999.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(5,'CUST-0005','Premier Steel Traders',NULL,'+92 300 5678901',NULL,'premier@traders.com','Lyari, Karachi',0.00,0.00,999999999.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(6,'CUST-0006','Bhutto Engineering Works',NULL,'+92 312 6789012',NULL,'bhutto@engineering.pk','Korangi, Karachi',100000.00,100000.00,999999999.00,'active','2026-07-13 07:15:47','2026-07-14 02:17:24',NULL),(7,'CUST-0007','Hussain Metal Works',NULL,'+92 345 7890123',NULL,'hussain@metalworks.com','Orangi Town, Karachi',0.00,0.00,999999999.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(8,'CUST-0000','Test Customer',NULL,'03991234567',NULL,NULL,NULL,0.00,0.00,999999999.00,'active','2026-07-14 00:40:11','2026-07-14 00:40:11',NULL);
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `held_invoices`
--

DROP TABLE IF EXISTS `held_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `held_invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`invoice_data`)),
  `held_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `held_invoices_held_by_index` (`held_by`),
  CONSTRAINT `held_invoices_held_by_foreign` FOREIGN KEY (`held_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `held_invoices`
--

LOCK TABLES `held_invoices` WRITE;
/*!40000 ALTER TABLE `held_invoices` DISABLE KEYS */;
INSERT INTO `held_invoices` VALUES (1,'{\"items\":[{\"product\":{\"id\":1,\"name\":\"Test\"},\"quantity\":1,\"unit\":\"KG\",\"unit_price\":150,\"cutting_charges\":0,\"total_price\":150}],\"customer\":null,\"cutting_charges\":0,\"loading_charges\":0,\"discount_type\":\"fixed\",\"discount_value\":0,\"notes\":null}',1,'2026-07-14 00:56:18','2026-07-14 00:56:18'),(2,'{\"items\":[{\"product_id\":1,\"quantity\":1,\"unit\":\"kg\",\"unit_price\":150,\"cutting_charges\":0}],\"subtotal\":150,\"total\":150,\"paid_amount\":0}',1,'2026-07-14 01:03:09','2026-07-14 01:03:09');
/*!40000 ALTER TABLE `held_invoices` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2024_01_01_000001_create_users_table',1),(2,'2024_01_01_000002_create_categories_table',1),(3,'2024_01_01_000003_create_suppliers_table',1),(4,'2024_01_01_000004_create_customers_table',1),(5,'2024_01_01_000005_create_products_table',1),(6,'2024_01_01_000006_create_purchases_table',1),(7,'2024_01_01_000007_create_purchase_items_table',1),(8,'2024_01_01_000008_create_sales_table',1),(9,'2024_01_01_000009_create_sale_items_table',1),(10,'2024_01_01_000010_create_payments_table',1),(11,'2024_01_01_000011_create_stock_adjustments_table',1),(12,'2024_01_01_000012_create_returns_table',1),(13,'2024_01_01_000013_create_return_items_table',1),(14,'2024_01_01_000014_create_activity_logs_table',1),(15,'2024_01_01_000015_create_settings_table',1),(16,'2024_01_01_000016_create_notifications_table',1),(17,'2024_01_01_000017_create_held_invoices_table',1),(18,'2026_07_13_120455_create_permission_tables',1),(19,'2019_12_14_000001_create_personal_access_tokens_table',2),(20,'2026_07_14_053848_create_cache_table',3);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_permissions`
--

DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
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
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_roles`
--

LOCK TABLES `model_has_roles` WRITE;
/*!40000 ALTER TABLE `model_has_roles` DISABLE KEYS */;
INSERT INTO `model_has_roles` VALUES (1,'App\\Models\\User',1),(2,'App\\Models\\User',2),(3,'App\\Models\\User',3);
/*!40000 ALTER TABLE `model_has_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `type` enum('alert','info','warning') NOT NULL DEFAULT 'info',
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_type_index` (`type`),
  KEY `notifications_read_at_index` (`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `paymentable_type` varchar(255) NOT NULL,
  `paymentable_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_type` enum('receive','pay') NOT NULL,
  `payment_method` enum('cash','bank','cheque','upi') NOT NULL DEFAULT 'cash',
  `reference_number` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `payment_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_paymentable_type_paymentable_id_index` (`paymentable_type`,`paymentable_id`),
  KEY `payments_payment_type_index` (`payment_type`),
  KEY `payments_payment_method_index` (`payment_method`),
  KEY `payments_payment_date_index` (`payment_date`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,'App\\Models\\Customer',1,1430.00,'receive','cash','INV-20260714-00001','POS Sale Payment','2026-07-14','2026-07-14 00:16:51','2026-07-14 00:16:51',NULL),(2,'App\\Models\\Customer',1,4000.00,'receive','cash','INV-20260714-20260717','POS Sale Payment','2026-07-14','2026-07-14 00:57:20','2026-07-14 00:57:20',NULL),(3,'App\\Models\\Customer',1,4000.00,'receive','cash','INV-20260714-20260718','POS Sale Payment','2026-07-14','2026-07-14 00:57:32','2026-07-14 00:57:32',NULL),(4,'App\\Models\\Customer',1,430.00,'receive','cash','INV-20260714-20260721','POS Sale Payment','2026-07-14','2026-07-14 02:00:24','2026-07-14 02:00:24',NULL),(5,'App\\Models\\Customer',1,430.00,'receive','cash','INV-20260714-20260722','POS Sale Payment','2026-07-14','2026-07-14 02:04:04','2026-07-14 02:04:04',NULL),(6,'App\\Models\\Customer',1,430.00,'receive','cash','INV-20260714-20260723','POS Sale Payment','2026-07-14','2026-07-14 02:06:21','2026-07-14 02:06:21',NULL),(7,'App\\Models\\Customer',1,430.00,'receive','cash','INV-20260714-20260724','POS Sale Payment','2026-07-14','2026-07-14 02:08:42','2026-07-14 02:08:42',NULL),(8,'App\\Models\\Customer',1,430.00,'receive','cash','INV-20260714-20260725','POS Sale Payment','2026-07-14','2026-07-14 02:09:57','2026-07-14 02:09:57',NULL);
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'manage products','web','2026-07-13 07:15:46','2026-07-13 07:15:46'),(2,'manage categories','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(3,'manage customers','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(4,'manage suppliers','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(5,'manage sales','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(6,'manage purchases','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(7,'manage returns','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(8,'manage stock','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(9,'view reports','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(10,'manage users','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(11,'manage roles','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(12,'manage settings','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(13,'manage backups','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(14,'pos access','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(15,'view dashboard','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(16,'view customers','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(17,'view products','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(18,'view sales','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(19,'view purchases','web','2026-07-13 07:15:47','2026-07-13 07:15:47');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
INSERT INTO `personal_access_tokens` VALUES (1,'App\\Models\\User',1,'auth-token','d5a61d8dde3d146677e71e26d030793185e9d5f5480961e0774a46822192a3d2','[\"*\"]',NULL,NULL,'2026-07-13 12:40:58','2026-07-13 12:40:58'),(2,'App\\Models\\User',1,'auth-token','8d8d332ed827bb9eb01e33af8293de96bce9c2a61bd6f5aa590ec498e53d6e38','[\"*\"]',NULL,NULL,'2026-07-13 12:42:25','2026-07-13 12:42:25'),(3,'App\\Models\\User',1,'auth-token','ca0f561f54bd8517941468453e0a740999729a6ef40cb23a01e4fe00f679d237','[\"*\"]','2026-07-14 02:29:34',NULL,'2026-07-13 12:44:12','2026-07-14 02:29:34'),(4,'App\\Models\\User',1,'auth-token','c66714c8918ed38dee2deb82b2b04d52179715af274658c105cc0e5a09b00b69','[\"*\"]','2026-07-13 22:55:59',NULL,'2026-07-13 22:55:50','2026-07-13 22:55:59'),(5,'App\\Models\\User',1,'auth-token','9b6f04a3fe93d9c25d818b8f95bcb43dd22bc8d60622efb6fb5b2ae4d53cd227','[\"*\"]','2026-07-13 23:00:47',NULL,'2026-07-13 23:00:46','2026-07-13 23:00:47'),(6,'App\\Models\\User',1,'auth-token','7e83e2f6eee5ba67262ce91152e745717dc4c9cca650f07c905ace0936d28232','[\"*\"]','2026-07-13 23:01:12',NULL,'2026-07-13 23:01:12','2026-07-13 23:01:12'),(7,'App\\Models\\User',1,'auth-token','4d2d56357bf02bbba7ef0140f20ca1e5ad6fda1ef542a353d5e71505b788a97e','[\"*\"]','2026-07-13 23:09:28',NULL,'2026-07-13 23:09:28','2026-07-13 23:09:28'),(8,'App\\Models\\User',1,'auth-token','606fc3b6d6dbf2a885192a734ef46d4a0fd7a61ff12a7e30b998dfc2586db638','[\"*\"]','2026-07-13 23:16:19',NULL,'2026-07-13 23:16:19','2026-07-13 23:16:19'),(9,'App\\Models\\User',1,'auth-token','6011ad27a05ae64bbb1eb6c83e2ef3419f2f95a546a626032cdf3bb86d9c7ee6','[\"*\"]','2026-07-13 23:26:27',NULL,'2026-07-13 23:26:26','2026-07-13 23:26:27'),(10,'App\\Models\\User',1,'auth-token','dae896c482413312f42651de503dd1485967053087941b18e0bf7b307a2b5a13','[\"*\"]','2026-07-13 23:27:20',NULL,'2026-07-13 23:27:20','2026-07-13 23:27:20'),(11,'App\\Models\\User',1,'auth-token','7e9fe5355d8cab7ec140c76e30105209ef3130a9a2621ad6112289938c96622b','[\"*\"]','2026-07-13 23:31:20',NULL,'2026-07-13 23:31:19','2026-07-13 23:31:20'),(12,'App\\Models\\User',1,'auth-token','46b01b86673fa84ac0d940d4a919d1aaa596f9639c3f1049d982d60b538d0ec6','[\"*\"]','2026-07-13 23:31:32',NULL,'2026-07-13 23:31:32','2026-07-13 23:31:32'),(13,'App\\Models\\User',1,'auth-token','169c90f47b6eedf24db7115b27aa0d41fd76b42864cb75c677aa59cfc7f7875f','[\"*\"]','2026-07-13 23:32:50',NULL,'2026-07-13 23:32:49','2026-07-13 23:32:50'),(14,'App\\Models\\User',1,'auth-token','8f4f41546c59ea7ca5963249d54489f23e98827859b970d98e5a8bc066b38f42','[\"*\"]','2026-07-13 23:33:55',NULL,'2026-07-13 23:33:54','2026-07-13 23:33:55'),(15,'App\\Models\\User',1,'auth-token','1f0b2d90b8e0d7015524e6a7b3043e1fd6de8ded330dfbe61b5072132cea0ceb','[\"*\"]','2026-07-14 00:02:42',NULL,'2026-07-14 00:02:42','2026-07-14 00:02:42'),(16,'App\\Models\\User',1,'auth-token','4be3b880866acd2d2243b9bf24b0034d359597f721901118a2b909acf29165a2','[\"*\"]',NULL,NULL,'2026-07-14 00:09:24','2026-07-14 00:09:24'),(17,'App\\Models\\User',1,'auth-token','eb47e3cc50ded28338f264feb9b83f9969506b3ffba39e03db0cea29acccab4d','[\"*\"]','2026-07-14 00:09:36',NULL,'2026-07-14 00:09:36','2026-07-14 00:09:36'),(18,'App\\Models\\User',1,'auth-token','67da30a910111658ea0b1b1e416a59e1dbf63057fc8de983599c5393362e83a3','[\"*\"]','2026-07-14 00:09:49',NULL,'2026-07-14 00:09:48','2026-07-14 00:09:49'),(19,'App\\Models\\User',1,'auth-token','b9cbf7fd21fa2f17d1d668394e20b73c1cf944917d6bdd10b1a09130914cb677','[\"*\"]','2026-07-14 00:10:44',NULL,'2026-07-14 00:10:43','2026-07-14 00:10:44'),(20,'App\\Models\\User',1,'auth-token','c8e47feba81794f0c18b302e1331d24036eecf1ddf5a6a5cd981577e731c9adc','[\"*\"]',NULL,NULL,'2026-07-14 00:11:21','2026-07-14 00:11:21'),(21,'App\\Models\\User',1,'auth-token','5c2b65b3c8e9083f3380b784f3b1d457934153e02b0e1b33a2978591a1271e82','[\"*\"]',NULL,NULL,'2026-07-14 00:11:35','2026-07-14 00:11:35'),(22,'App\\Models\\User',1,'auth-token','62c32fcd721f2332fe502e6e45849988998854f3761b86656ea05d3144059175','[\"*\"]','2026-07-14 00:11:57',NULL,'2026-07-14 00:11:57','2026-07-14 00:11:57'),(23,'App\\Models\\User',1,'auth-token','8e58cddf5d7c1f5e2b43a6120317d57d6f7f6bc577dad20523d2ff230365a2ea','[\"*\"]','2026-07-14 00:13:08',NULL,'2026-07-14 00:13:08','2026-07-14 00:13:08'),(24,'App\\Models\\User',1,'auth-token','07531c7adbb7ca8feae02a186a698bcbdbbcadf169240010f981a94f11574568','[\"*\"]','2026-07-14 00:16:51',NULL,'2026-07-14 00:16:51','2026-07-14 00:16:51'),(25,'App\\Models\\User',1,'auth-token','c54713c312ab2ea25214829cc30fc0918efa02b0764ef8094f46844dd7e3ce45','[\"*\"]','2026-07-14 00:17:04',NULL,'2026-07-14 00:17:03','2026-07-14 00:17:04'),(26,'App\\Models\\User',1,'auth-token','f97b23b6d5fb98e97125c5ce1d7a97c01bf0c6b3bbb3ffc2c443bccb01c7eff1','[\"*\"]','2026-07-14 00:20:35',NULL,'2026-07-14 00:20:35','2026-07-14 00:20:35'),(27,'App\\Models\\User',1,'auth-token','cbcf9b91c81e9f4c78c22e53bd9ff2128c2d1fe7f8d81ecba4f516b3d588c387','[\"*\"]','2026-07-14 00:21:11',NULL,'2026-07-14 00:21:00','2026-07-14 00:21:11'),(28,'App\\Models\\User',1,'auth-token','51041a571da18edee38574bdfedd230b0edd87790980e148257894b5c2661632','[\"*\"]','2026-07-14 00:21:34',NULL,'2026-07-14 00:21:24','2026-07-14 00:21:34'),(29,'App\\Models\\User',1,'auth-token','4b8179165ac3b2b7f24db4b9b756b7a022241d2630cd7b70b70ab53777a84a8c','[\"*\"]','2026-07-14 00:22:14',NULL,'2026-07-14 00:22:04','2026-07-14 00:22:14'),(30,'App\\Models\\User',1,'auth-token','faa7f469a2776a538a77df3c06da9e3c1ab70b2661d4e845aaba710739139cee','[\"*\"]',NULL,NULL,'2026-07-14 00:22:32','2026-07-14 00:22:32'),(31,'App\\Models\\User',1,'auth-token','503288eed3a88f049f52a40c1a743518718c8e8f01e8210f4ea6cbda2b0ca839','[\"*\"]',NULL,NULL,'2026-07-14 00:22:52','2026-07-14 00:22:52'),(32,'App\\Models\\User',1,'auth-token','14bea452a8c687e2229fa64f78944fb5e0721699eb1ee09f9ff64f9897a5680b','[\"*\"]',NULL,NULL,'2026-07-14 00:23:25','2026-07-14 00:23:25'),(33,'App\\Models\\User',1,'auth-token','7c995d6675561b2d270f799c2e0f16ca88c65aebd831191a98088ef93a4bf966','[\"*\"]','2026-07-14 00:23:50',NULL,'2026-07-14 00:23:38','2026-07-14 00:23:50'),(34,'App\\Models\\User',1,'auth-token','abc2e0dd59900cec4db71a66c8a84f71882c563ef0ee242529b33f34c9392663','[\"*\"]','2026-07-14 00:24:13',NULL,'2026-07-14 00:24:02','2026-07-14 00:24:13'),(35,'App\\Models\\User',1,'auth-token','6f047bca23a65a6cb6a1533b560d32c0a682bb1fe80960cbda670dc15333f821','[\"*\"]','2026-07-14 00:24:49',NULL,'2026-07-14 00:24:49','2026-07-14 00:24:49'),(36,'App\\Models\\User',1,'auth-token','8d623ce771ee8b5a16cd1bd0831efb83678e1ed7c69c06b75e32bea636bfe735','[\"*\"]','2026-07-14 00:25:03',NULL,'2026-07-14 00:25:03','2026-07-14 00:25:03'),(37,'App\\Models\\User',1,'auth-token','8ccb93bd4a89715c2b101b9ea0a68f1798bcf8937671cbc111b1d4fc33f6b090','[\"*\"]','2026-07-14 00:26:25',NULL,'2026-07-14 00:26:23','2026-07-14 00:26:25'),(38,'App\\Models\\User',1,'auth-token','b9f776cf110e89456169bd3318afda12eeae9f0b7547964b9072de438ddf19bd','[\"*\"]','2026-07-14 00:26:49',NULL,'2026-07-14 00:26:48','2026-07-14 00:26:49'),(39,'App\\Models\\User',1,'auth-token','f8eb1834f55892de0197b3d00b7c63ad25ff94a95166d603620404d3009b071b','[\"*\"]','2026-07-14 00:27:24',NULL,'2026-07-14 00:27:23','2026-07-14 00:27:24'),(40,'App\\Models\\User',1,'auth-token','547458b3ab41f300057369a004dd52efc3186901a9b9395ae632f1cb8ff4d605','[\"*\"]','2026-07-14 00:27:42',NULL,'2026-07-14 00:27:41','2026-07-14 00:27:42'),(41,'App\\Models\\User',1,'auth-token','657915598e980b63283cf38c9f867f0935fbbdfb8abcafc9d8ba2ae18861736b','[\"*\"]','2026-07-14 00:27:56',NULL,'2026-07-14 00:27:56','2026-07-14 00:27:56'),(42,'App\\Models\\User',1,'auth-token','850b53dad91b1ad40372b4d0b068ed0c6a28f793a4681e678f6fb60e6cf9071c','[\"*\"]','2026-07-14 00:28:46',NULL,'2026-07-14 00:28:26','2026-07-14 00:28:46'),(43,'App\\Models\\User',1,'auth-token','dd4c32ea6168be06b96b745677f34770c08d8b78c977b290a6cba25a88ea37b2','[\"*\"]','2026-07-14 00:29:04',NULL,'2026-07-14 00:29:03','2026-07-14 00:29:04'),(44,'App\\Models\\User',1,'auth-token','06c674182548dc86d74c20a9b0c112d18138dee2c868d0df1674d383e947f1cb','[\"*\"]','2026-07-14 00:30:48',NULL,'2026-07-14 00:30:39','2026-07-14 00:30:48'),(45,'App\\Models\\User',1,'auth-token','4aac3ab5fb0faea98b2c68303d8e1ee979d455d20869ade4015f931017194a33','[\"*\"]','2026-07-14 00:31:46',NULL,'2026-07-14 00:31:45','2026-07-14 00:31:46'),(46,'App\\Models\\User',1,'auth-token','61e2d680903fa2953db3db023467d81b9a5fe80b24d1f03f59cf6b42254b8715','[\"*\"]','2026-07-14 00:32:24',NULL,'2026-07-14 00:32:24','2026-07-14 00:32:24'),(47,'App\\Models\\User',1,'auth-token','53da5ea3f5e0124431b2c742aa4f3f7e9ef7bf1c8950d41a50e8e49180368078','[\"*\"]','2026-07-14 00:39:59',NULL,'2026-07-14 00:39:58','2026-07-14 00:39:59'),(48,'App\\Models\\User',1,'auth-token','500acc28a68dbdfd7c5018c6143b8176f96c3dcdd44700ed339bc03aa05cebb2','[\"*\"]','2026-07-14 00:40:11',NULL,'2026-07-14 00:40:11','2026-07-14 00:40:11'),(49,'App\\Models\\User',1,'auth-token','44c2a50ce49c3b53467bf942f92077fad6e4c89ed6fe690d25290de3bf9c67d5','[\"*\"]','2026-07-14 00:40:23',NULL,'2026-07-14 00:40:22','2026-07-14 00:40:23'),(50,'App\\Models\\User',1,'auth-token','9c0db9529fcfcfc84a89647c70fab21c087a2456f271fc5c83d44dec5cae117a','[\"*\"]','2026-07-14 00:49:56',NULL,'2026-07-14 00:49:55','2026-07-14 00:49:56'),(51,'App\\Models\\User',1,'auth-token','6aefdf267144f401e0365316b092a7874ad878db62fc6d80a965c6b929d8d990','[\"*\"]','2026-07-14 00:56:18',NULL,'2026-07-14 00:56:18','2026-07-14 00:56:18'),(52,'App\\Models\\User',1,'auth-token','11ea9a75e5596296a7afb9faed047802bc048ad05d2611841744bc7e51d520c9','[\"*\"]','2026-07-14 00:57:20',NULL,'2026-07-14 00:57:19','2026-07-14 00:57:20'),(53,'App\\Models\\User',1,'auth-token','bfa9ea880778556c1e5175352127890bedf59c31077699466d7bd2b85c12158d','[\"*\"]','2026-07-14 00:57:32',NULL,'2026-07-14 00:57:32','2026-07-14 00:57:32'),(54,'App\\Models\\User',1,'auth-token','4aa1797d724ed2dd20c45699845888b2212927be94862c861e0bace5d0cdaa47','[\"*\"]','2026-07-14 00:59:46',NULL,'2026-07-14 00:59:46','2026-07-14 00:59:46'),(55,'App\\Models\\User',1,'auth-token','e71e4e1862555ecf3810f15c8d39c0c447f1f263c2a6c03500f70293946e2298','[\"*\"]','2026-07-14 01:02:53',NULL,'2026-07-14 01:02:53','2026-07-14 01:02:53'),(56,'App\\Models\\User',1,'auth-token','4c978813d5b0090c5edcb40aae808cc635cf83769df468f1756fde44e476abbe','[\"*\"]','2026-07-14 01:02:56',NULL,'2026-07-14 01:02:56','2026-07-14 01:02:56'),(57,'App\\Models\\User',1,'auth-token','93edce62f3758813c9630f07f966314a7a67b9e114dcb4cbfa74b23c84a42b95','[\"*\"]','2026-07-14 01:03:09',NULL,'2026-07-14 01:03:09','2026-07-14 01:03:09'),(58,'App\\Models\\User',1,'auth-token','87d00b7d3d549a91187a5f07e3bfcafab502b596494718ee6133a8fecc53dc23','[\"*\"]','2026-07-14 01:07:42',NULL,'2026-07-14 01:07:42','2026-07-14 01:07:42'),(59,'App\\Models\\User',1,'auth-token','09c3fc54fcda8ef1acadeece6035c325b436616cff809681a6de031985a1506b','[\"*\"]','2026-07-14 01:07:52',NULL,'2026-07-14 01:07:52','2026-07-14 01:07:52'),(60,'App\\Models\\User',1,'auth-token','ee98d80f8565ebedd9b65b9c91e0c2285e0d540bda4ff5ba9a74120c5ddf4e5d','[\"*\"]','2026-07-14 01:08:11',NULL,'2026-07-14 01:08:11','2026-07-14 01:08:11'),(61,'App\\Models\\User',1,'auth-token','6f966feb59b129aac8fa90461c79a538c099107ca843b84ba4f0b9f65feec9fe','[\"*\"]','2026-07-14 01:08:51',NULL,'2026-07-14 01:08:51','2026-07-14 01:08:51'),(62,'App\\Models\\User',1,'auth-token','a71199152b59a7431b46f46bdf1e79c4703d8827a160812a39434a6f7af75b78','[\"*\"]','2026-07-14 01:09:00',NULL,'2026-07-14 01:09:00','2026-07-14 01:09:00'),(63,'App\\Models\\User',1,'auth-token','e57ae1ccf8117176bf089111f8d70de4cb681271aae29be63484ae392d69b9ff','[\"*\"]','2026-07-14 01:09:26',NULL,'2026-07-14 01:09:26','2026-07-14 01:09:26'),(64,'App\\Models\\User',1,'auth-token','ec8597f77f39d9745a4876f2f74230e003d6e4e7bd723c590273132fe1407cae','[\"*\"]','2026-07-14 01:10:22',NULL,'2026-07-14 01:10:21','2026-07-14 01:10:22'),(65,'App\\Models\\User',1,'auth-token','a64b9b7b7b07ed0a84e0a8bd5de9ce481ed6f058e5f1ceae4f7c0f48c0424883','[\"*\"]','2026-07-14 01:28:56',NULL,'2026-07-14 01:28:56','2026-07-14 01:28:56'),(66,'App\\Models\\User',1,'auth-token','cb05fe6ee7fba744ef0e3a26951943da9967cd949c46c12575ea1fdc08677eee','[\"*\"]','2026-07-14 01:29:06',NULL,'2026-07-14 01:29:06','2026-07-14 01:29:06'),(67,'App\\Models\\User',1,'auth-token','706fec63e5b4f1821dc84e6b391da8be629de56275e9e46dc231fd65c8f9e2d8','[\"*\"]','2026-07-14 01:38:49',NULL,'2026-07-14 01:38:48','2026-07-14 01:38:49'),(68,'App\\Models\\User',1,'auth-token','86333b87302b55dce64e097cb2701f86be3ca92aca71264efc357bc8c75a4a10','[\"*\"]','2026-07-14 01:39:32',NULL,'2026-07-14 01:39:32','2026-07-14 01:39:32'),(69,'App\\Models\\User',1,'auth-token','edae8b1eb9c314b7b982850d5800aba6c17fc80da93f2a40ebc27de65e98c314','[\"*\"]',NULL,NULL,'2026-07-14 01:40:14','2026-07-14 01:40:14'),(70,'App\\Models\\User',1,'auth-token','e8c32aa1fa120990b09a51a74a10a0915005e7b64fee80fb264715aed03fadff','[\"*\"]','2026-07-14 01:42:50',NULL,'2026-07-14 01:42:49','2026-07-14 01:42:50'),(71,'App\\Models\\User',1,'auth-token','8c52c2d462bc99093f561cbfba07a7139693c0ff5bcf4cf3543ea60af7dc5430','[\"*\"]','2026-07-14 01:43:04',NULL,'2026-07-14 01:43:04','2026-07-14 01:43:04'),(72,'App\\Models\\User',1,'auth-token','64f6eee4bc05cf25edbd187ad1030c9b2e057561fb5cea706b0c7566caf51104','[\"*\"]','2026-07-14 01:43:36',NULL,'2026-07-14 01:43:36','2026-07-14 01:43:36'),(73,'App\\Models\\User',1,'auth-token','890daa357e862966d9183f44f67bcb0d6d09c69aaab951d66e742995fb8708b9','[\"*\"]','2026-07-14 01:43:46',NULL,'2026-07-14 01:43:45','2026-07-14 01:43:46'),(74,'App\\Models\\User',1,'auth-token','266de07e48d9a8012c095cdf92fb4840b7f051ba9780c90ca31e9ff87f26699f','[\"*\"]','2026-07-14 01:44:24',NULL,'2026-07-14 01:44:24','2026-07-14 01:44:24'),(75,'App\\Models\\User',1,'auth-token','e16022031d59bac7ad34f0ff25317c90ac36a7c3fe601a59e659b6e76af56694','[\"*\"]','2026-07-14 01:44:41',NULL,'2026-07-14 01:44:41','2026-07-14 01:44:41'),(76,'App\\Models\\User',1,'auth-token','6b3ba0e4029d8b0824e509c4b4c5a4ca60e64db43085093cec64097ee8155d87','[\"*\"]','2026-07-14 01:45:41',NULL,'2026-07-14 01:45:41','2026-07-14 01:45:41'),(77,'App\\Models\\User',1,'auth-token','ad45bae3ef0273e69bd6f2000c7cc3ea8ce46ca65e47d7431ee8cef357e5c999','[\"*\"]','2026-07-14 01:45:52',NULL,'2026-07-14 01:45:52','2026-07-14 01:45:52'),(78,'App\\Models\\User',1,'auth-token','4111054f2d035ad769661ec5395b769342271832736ec1fe872d3b311b5cc353','[\"*\"]','2026-07-14 01:48:45',NULL,'2026-07-14 01:48:45','2026-07-14 01:48:45'),(79,'App\\Models\\User',1,'auth-token','d488f62f26cf66abb4aeaa82fac470c2bf756085440433bb950f93b443edf860','[\"*\"]','2026-07-14 01:48:57',NULL,'2026-07-14 01:48:57','2026-07-14 01:48:57'),(80,'App\\Models\\User',1,'auth-token','eb41a74851cb92dbc780be06b0b843e64bb5797615c0f9bad027678f2cd07b85','[\"*\"]','2026-07-14 01:49:57',NULL,'2026-07-14 01:49:57','2026-07-14 01:49:57'),(81,'App\\Models\\User',1,'auth-token','246a67d1d0d1afb7c4f8d35a8e38ae126f81e22c92521b7b48332b86fe780896','[\"*\"]','2026-07-14 01:50:06',NULL,'2026-07-14 01:50:06','2026-07-14 01:50:06'),(82,'App\\Models\\User',1,'auth-token','48c845823813024ad81f7bb79e008605f2751439e33207496c4e153b1ae65046','[\"*\"]','2026-07-14 01:55:45',NULL,'2026-07-14 01:55:45','2026-07-14 01:55:45'),(83,'App\\Models\\User',1,'auth-token','7632b28235aae7c561dc8cff06a29b16cd82fa8221117acb446f4f6fdf64ce63','[\"*\"]','2026-07-14 01:55:57',NULL,'2026-07-14 01:55:57','2026-07-14 01:55:57'),(84,'App\\Models\\User',1,'auth-token','75699f4c25a40738b1626ea5601d2371908bbf4ce9053c79f5d7c58303bf73e8','[\"*\"]',NULL,NULL,'2026-07-14 02:00:01','2026-07-14 02:00:01'),(85,'App\\Models\\User',1,'auth-token','5ef7c6f190dfd73ceff8f76a679bf9b6cd8dd08e0b400a18506bb12a892baf21','[\"*\"]','2026-07-14 02:00:13',NULL,'2026-07-14 02:00:13','2026-07-14 02:00:13'),(86,'App\\Models\\User',1,'auth-token','248daa0f4a6d1b391a82abdddff0f95fd904337ff1db3a9242862cf9f01d48f4','[\"*\"]','2026-07-14 02:00:24',NULL,'2026-07-14 02:00:24','2026-07-14 02:00:24'),(87,'App\\Models\\User',1,'auth-token','fbb5d22754d608b5b0ca14509c277ba9c5bdeeed87caaff4fff955e13f9a7631','[\"*\"]','2026-07-14 02:04:04',NULL,'2026-07-14 02:04:04','2026-07-14 02:04:04'),(88,'App\\Models\\User',1,'auth-token','453f687112e52284f9c6efafc40513a1f4f46acef351153d5814a919aed01592','[\"*\"]',NULL,NULL,'2026-07-14 02:05:06','2026-07-14 02:05:06'),(89,'App\\Models\\User',1,'auth-token','1dbbb8415bd6e7b004946aa8fbe9ce79992293289e8381d6d1cc5de5e211b855','[\"*\"]','2026-07-14 02:06:21',NULL,'2026-07-14 02:06:21','2026-07-14 02:06:21'),(90,'App\\Models\\User',1,'auth-token','e3364037a845f4ffd77b1f6670093eb35257f581edd8d50c3fb32563bf8f0117','[\"*\"]','2026-07-14 02:08:42',NULL,'2026-07-14 02:08:35','2026-07-14 02:08:42'),(91,'App\\Models\\User',1,'auth-token','d8f758ba580131fa07c800b227972d150315a43d872d6f882a932afb2054c70d','[\"*\"]','2026-07-14 02:08:55',NULL,'2026-07-14 02:08:55','2026-07-14 02:08:55'),(92,'App\\Models\\User',1,'auth-token','08db5eb604a119bdc705c3d69ec8cf0cd8aafb770f3b4f9f8a2b960ef5295a1e','[\"*\"]','2026-07-14 02:09:58',NULL,'2026-07-14 02:09:57','2026-07-14 02:09:58'),(93,'App\\Models\\User',1,'auth-token','91910557389df3bf433010e8db78c1992e4df77d958e3fe057a2999827b6c372','[\"*\"]','2026-07-14 02:20:01',NULL,'2026-07-14 02:20:00','2026-07-14 02:20:01'),(94,'App\\Models\\User',1,'auth-token','f6f564a1c41cbad00ac500e188ae76c9110ab2fa9f14b77474270b12fc8d962e','[\"*\"]',NULL,NULL,'2026-07-14 02:22:59','2026-07-14 02:22:59'),(95,'App\\Models\\User',1,'auth-token','1a6371ce2a3ff91c892dd4d01936563f938d75cd0e2a61ae2ce87bd654495fdc','[\"*\"]','2026-07-14 02:23:18',NULL,'2026-07-14 02:23:18','2026-07-14 02:23:18'),(96,'App\\Models\\User',1,'auth-token','bbf609e951de5aad008b9313ff2938bcb6ab7b413d467e59fdf21c743ddc2d7a','[\"*\"]','2026-07-14 02:23:47',NULL,'2026-07-14 02:23:46','2026-07-14 02:23:47'),(97,'App\\Models\\User',1,'auth-token','4b34b941ead30d250bcc29343305da2d95f020ad96a875945fa6f73de62a50f0','[\"*\"]','2026-07-14 02:24:15',NULL,'2026-07-14 02:24:15','2026-07-14 02:24:15'),(98,'App\\Models\\User',1,'auth-token','421a535fe973543d14d7a501b75b92a84d41eef40b75b007a3819fd449a077a2','[\"*\"]','2026-07-14 02:24:48',NULL,'2026-07-14 02:24:47','2026-07-14 02:24:48'),(99,'App\\Models\\User',1,'auth-token','c1bb84ea7e9e6bb8789abd1140d6560f1d989865aac028095163aad1056ab34e','[\"*\"]','2026-07-14 02:25:02',NULL,'2026-07-14 02:25:02','2026-07-14 02:25:02'),(100,'App\\Models\\User',1,'auth-token','bfbb2b09843c7fe5de62ab571d26e8e4383d2a2b9260960ab336b04c91fc4d68','[\"*\"]','2026-07-14 02:27:25',NULL,'2026-07-14 02:27:25','2026-07-14 02:27:25'),(101,'App\\Models\\User',1,'auth-token','c5642d6df49032052eefea76dea19482bed1c4ee87748fe4fb1756c3629dd2d6','[\"*\"]','2026-07-14 02:37:20',NULL,'2026-07-14 02:37:20','2026-07-14 02:37:20'),(102,'App\\Models\\User',1,'auth-token','dff1b03a5f7f3143a0fc73a188fbe826bef4025d0d7047c0e0829106a13867d0','[\"*\"]','2026-07-14 02:38:31',NULL,'2026-07-14 02:38:31','2026-07-14 02:38:31');
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_code` varchar(255) NOT NULL,
  `barcode` varchar(255) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  `size` varchar(255) DEFAULT NULL,
  `unit` enum('kg','pieces') NOT NULL DEFAULT 'kg',
  `purchase_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `current_stock` decimal(10,3) NOT NULL DEFAULT 0.000,
  `minimum_stock` decimal(10,3) NOT NULL DEFAULT 0.000,
  `supplier_id` bigint(20) unsigned DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_product_code_unique` (`product_code`),
  UNIQUE KEY `products_barcode_unique` (`barcode`),
  KEY `products_product_code_index` (`product_code`),
  KEY `products_barcode_index` (`barcode`),
  KEY `products_category_id_index` (`category_id`),
  KEY `products_supplier_id_index` (`supplier_id`),
  KEY `products_name_index` (`name`),
  KEY `products_status_index` (`status`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `products_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'RB-006',NULL,'Round Bar 6mm',1,'6mm','kg',120.00,140.00,4977.000,500.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-14 02:37:20',NULL),(2,'RB-008',NULL,'Round Bar 8mm',1,'8mm','kg',115.00,135.00,4500.000,500.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(3,'RB-010',NULL,'Round Bar 10mm',1,'10mm','kg',110.00,130.00,4000.000,500.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(4,'RB-012',NULL,'Round Bar 12mm',1,'12mm','kg',108.00,128.00,6000.000,500.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(5,'RB-016',NULL,'Round Bar 16mm',1,'16mm','kg',105.00,125.00,5500.000,500.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(6,'RB-020',NULL,'Round Bar 20mm',1,'20mm','kg',102.00,122.00,3000.000,400.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(7,'RB-025',NULL,'Round Bar 25mm',1,'25mm','kg',100.00,120.00,2500.000,400.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(8,'HB-008',NULL,'Hexa Bar 8mm',2,'8mm','kg',125.00,148.00,3000.000,400.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(9,'HB-010',NULL,'Hexa Bar 10mm',2,'10mm','kg',120.00,143.00,3490.000,400.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-14 00:16:51',NULL),(10,'HB-012',NULL,'Hexa Bar 12mm',2,'12mm','kg',118.00,140.00,2800.000,400.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(11,'HB-014',NULL,'Hexa Bar 14mm',2,'14mm','kg',115.00,138.00,2199.000,300.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-14 02:18:16',NULL),(12,'HB-016',NULL,'Hexa Bar 16mm',2,'16mm','kg',112.00,135.00,2000.000,300.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(13,'SB-008',NULL,'Square Bar 8mm',3,'8mm','kg',122.00,145.00,3200.000,400.000,NULL,NULL,NULL,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(14,'SB-010',NULL,'Square Bar 10mm',3,'10mm','kg',118.00,140.00,2800.000,400.000,NULL,NULL,NULL,'active','2026-07-13 07:15:48','2026-07-13 07:15:48',NULL),(15,'SB-012',NULL,'Square Bar 12mm',3,'12mm','kg',115.00,138.00,3500.000,400.000,NULL,NULL,NULL,'active','2026-07-13 07:15:48','2026-07-13 07:15:48',NULL),(16,'SB-016',NULL,'Square Bar 16mm',3,'16mm','kg',110.00,132.00,2500.000,300.000,NULL,NULL,NULL,'active','2026-07-13 07:15:48','2026-07-13 07:15:48',NULL),(17,'SB-020',NULL,'Square Bar 20mm',3,'20mm','kg',107.00,128.00,2000.000,300.000,NULL,NULL,NULL,'active','2026-07-13 07:15:48','2026-07-13 07:15:48',NULL),(18,'PRD00021','8141530264388','Test Product',1,NULL,'kg',100.00,150.00,50.000,10.000,NULL,NULL,NULL,'active','2026-07-14 00:49:56','2026-07-14 00:49:56',NULL),(19,'PRD00022','8038055682740','goj gtej',1,NULL,'kg',300.00,400.00,5000.000,1.000,NULL,NULL,NULL,'active','2026-07-14 00:51:04','2026-07-14 00:51:04',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_items`
--

DROP TABLE IF EXISTS `purchase_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `purchase_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` decimal(10,3) NOT NULL DEFAULT 0.000,
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_items_purchase_id_index` (`purchase_id`),
  KEY `purchase_items_product_id_index` (`product_id`),
  CONSTRAINT `purchase_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_items_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_items`
--

LOCK TABLES `purchase_items` WRITE;
/*!40000 ALTER TABLE `purchase_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchases`
--

DROP TABLE IF EXISTS `purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `purchase_number` varchar(255) NOT NULL,
  `supplier_id` bigint(20) unsigned NOT NULL,
  `purchase_date` date NOT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('paid','unpaid','partial') NOT NULL DEFAULT 'unpaid',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchases_purchase_number_unique` (`purchase_number`),
  KEY `purchases_purchase_number_index` (`purchase_number`),
  KEY `purchases_supplier_id_index` (`supplier_id`),
  KEY `purchases_purchase_date_index` (`purchase_date`),
  KEY `purchases_payment_status_index` (`payment_status`),
  KEY `purchases_created_by_index` (`created_by`),
  CONSTRAINT `purchases_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchases_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchases`
--

LOCK TABLES `purchases` WRITE;
/*!40000 ALTER TABLE `purchases` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `return_items`
--

DROP TABLE IF EXISTS `return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` decimal(10,3) NOT NULL DEFAULT 0.000,
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `return_items_return_id_index` (`return_id`),
  KEY `return_items_product_id_index` (`product_id`),
  CONSTRAINT `return_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `return_items_return_id_foreign` FOREIGN KEY (`return_id`) REFERENCES `returns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `return_items`
--

LOCK TABLES `return_items` WRITE;
/*!40000 ALTER TABLE `return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `returns`
--

DROP TABLE IF EXISTS `returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_number` varchar(255) NOT NULL,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `purchase_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `supplier_id` bigint(20) unsigned DEFAULT NULL,
  `return_type` enum('sale_return','purchase_return') NOT NULL,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `returns_return_number_unique` (`return_number`),
  KEY `returns_return_number_index` (`return_number`),
  KEY `returns_sale_id_index` (`sale_id`),
  KEY `returns_purchase_id_index` (`purchase_id`),
  KEY `returns_customer_id_index` (`customer_id`),
  KEY `returns_supplier_id_index` (`supplier_id`),
  KEY `returns_return_type_index` (`return_type`),
  KEY `returns_status_index` (`status`),
  KEY `returns_created_by_index` (`created_by`),
  CONSTRAINT `returns_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `returns_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `returns_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `returns_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `returns_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `returns`
--

LOCK TABLES `returns` WRITE;
/*!40000 ALTER TABLE `returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_has_permissions`
--

DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_has_permissions`
--

LOCK TABLES `role_has_permissions` WRITE;
/*!40000 ALTER TABLE `role_has_permissions` DISABLE KEYS */;
INSERT INTO `role_has_permissions` VALUES (1,1),(1,2),(2,1),(2,2),(3,1),(3,2),(3,3),(4,1),(4,2),(5,1),(5,2),(5,3),(6,1),(6,2),(7,1),(7,2),(8,1),(8,2),(9,1),(9,2),(10,1),(11,1),(12,1),(13,1),(14,1),(14,2),(14,3),(15,1),(15,2),(15,3),(16,1),(16,3),(17,1),(18,1),(19,1);
/*!40000 ALTER TABLE `role_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'admin','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(2,'manager','web','2026-07-13 07:15:47','2026-07-13 07:15:47'),(3,'salesman','web','2026-07-13 07:15:47','2026-07-13 07:15:47');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_items`
--

DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sale_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` decimal(10,3) NOT NULL DEFAULT 0.000,
  `unit` enum('kg','pieces') NOT NULL DEFAULT 'kg',
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cutting_charges` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_items_sale_id_index` (`sale_id`),
  KEY `sale_items_product_id_index` (`product_id`),
  CONSTRAINT `sale_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_items`
--

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES (2,2,9,10.000,'kg',143.00,0.00,1430.00,'2026-07-14 00:16:51','2026-07-14 00:16:51'),(4,4,1,2.000,'kg',150.00,0.00,300.00,'2026-07-14 00:39:59','2026-07-14 00:39:59'),(5,7,1,1.000,'kg',150.00,0.00,150.00,'2026-07-14 00:56:18','2026-07-14 00:56:18'),(6,8,1,2.000,'kg',150.00,0.00,300.00,'2026-07-14 00:57:20','2026-07-14 00:57:20'),(7,9,1,2.000,'kg',150.00,0.00,300.00,'2026-07-14 00:57:32','2026-07-14 00:57:32'),(8,10,1,2.000,'kg',150.00,0.00,300.00,'2026-07-14 00:59:46','2026-07-14 00:59:46'),(9,11,1,2.000,'kg',150.00,0.00,300.00,'2026-07-14 01:02:56','2026-07-14 01:02:56'),(10,12,1,1.000,'kg',430.00,0.00,430.00,'2026-07-14 02:00:24','2026-07-14 02:00:24'),(11,13,1,1.000,'kg',430.00,0.00,430.00,'2026-07-14 02:04:04','2026-07-14 02:04:04'),(12,14,1,1.000,'kg',430.00,0.00,430.00,'2026-07-14 02:06:21','2026-07-14 02:06:21'),(13,15,1,1.000,'kg',430.00,0.00,430.00,'2026-07-14 02:08:42','2026-07-14 02:08:42'),(14,16,1,1.000,'kg',430.00,0.00,430.00,'2026-07-14 02:09:57','2026-07-14 02:09:57'),(15,17,11,1.000,'kg',138.00,0.00,138.00,'2026-07-14 02:18:16','2026-07-14 02:18:16'),(16,18,1,2.000,'kg',430.00,0.00,860.00,'2026-07-14 02:20:01','2026-07-14 02:20:01'),(17,19,1,2.000,'kg',430.00,0.00,860.00,'2026-07-14 02:24:48','2026-07-14 02:24:48'),(18,20,1,2.000,'kg',430.00,0.00,860.00,'2026-07-14 02:27:25','2026-07-14 02:27:25'),(19,21,1,1.000,'kg',430.00,0.00,430.00,'2026-07-14 02:37:20','2026-07-14 02:37:20');
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(255) NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `sale_date` date NOT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cutting_charges` decimal(15,2) NOT NULL DEFAULT 0.00,
  `loading_charges` decimal(15,2) NOT NULL DEFAULT 0.00,
  `discount_type` enum('amount','percentage') DEFAULT NULL,
  `discount_value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_type` enum('cash','credit','split') NOT NULL DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `status` enum('completed','returned','partial') NOT NULL DEFAULT 'completed',
  `is_hold` tinyint(1) NOT NULL DEFAULT 0,
  `held_by` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_invoice_number_unique` (`invoice_number`),
  KEY `sales_invoice_number_index` (`invoice_number`),
  KEY `sales_customer_id_index` (`customer_id`),
  KEY `sales_sale_date_index` (`sale_date`),
  KEY `sales_payment_type_index` (`payment_type`),
  KEY `sales_status_index` (`status`),
  KEY `sales_is_hold_index` (`is_hold`),
  KEY `sales_held_by_index` (`held_by`),
  KEY `sales_created_by_index` (`created_by`),
  CONSTRAINT `sales_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_held_by_foreign` FOREIGN KEY (`held_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (2,'INV-20260714-00001',1,'2026-07-14',1430.00,0.00,0.00,'amount',0.00,0.00,0.00,1430.00,1430.00,0.00,'cash','Test sale','completed',0,NULL,1,'2026-07-14 00:16:51','2026-07-14 00:16:51',NULL),(4,'INV-20260714-20260715',NULL,'2026-07-14',300.00,0.00,0.00,'amount',0.00,0.00,0.00,300.00,300.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 00:39:59','2026-07-14 00:39:59',NULL),(7,'INV-20260714-20260716',NULL,'2026-07-14',150.00,0.00,0.00,'amount',0.00,0.00,0.00,150.00,150.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 00:56:18','2026-07-14 00:56:18',NULL),(8,'INV-20260714-20260717',1,'2026-07-14',300.00,0.00,1000.00,'amount',0.00,0.00,0.00,1300.00,4000.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 00:57:20','2026-07-14 00:57:20',NULL),(9,'INV-20260714-20260718',1,'2026-07-14',300.00,0.00,1000.00,'amount',0.00,0.00,0.00,1300.00,4000.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 00:57:32','2026-07-14 00:57:32',NULL),(10,'INV-20260714-20260719',NULL,'2026-07-14',300.00,0.00,0.00,'amount',0.00,0.00,0.00,300.00,300.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 00:59:46','2026-07-14 00:59:46',NULL),(11,'INV-20260714-20260720',NULL,'2026-07-14',300.00,0.00,0.00,'percentage',0.00,0.00,0.00,300.00,300.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 01:02:56','2026-07-14 01:02:56',NULL),(12,'INV-20260714-20260721',1,'2026-07-14',430.00,0.00,0.00,'amount',0.00,0.00,0.00,430.00,430.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 02:00:24','2026-07-14 02:00:24',NULL),(13,'INV-20260714-20260722',1,'2026-07-14',430.00,0.00,0.00,'amount',0.00,0.00,0.00,430.00,430.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 02:04:04','2026-07-14 02:04:04',NULL),(14,'INV-20260714-20260723',1,'2026-07-14',430.00,0.00,0.00,'amount',0.00,0.00,0.00,430.00,430.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 02:06:21','2026-07-14 02:06:21',NULL),(15,'INV-20260714-20260724',1,'2026-07-14',430.00,0.00,0.00,'amount',0.00,0.00,0.00,430.00,430.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 02:08:42','2026-07-14 02:08:42',NULL),(16,'INV-20260714-20260725',1,'2026-07-14',430.00,0.00,0.00,'amount',0.00,0.00,0.00,430.00,430.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 02:09:57','2026-07-14 02:09:57',NULL),(17,'INV-20260714-20260726',NULL,'2026-07-14',138.00,100000.00,0.00,'amount',0.00,0.00,0.00,100138.00,100138.00,0.00,'cash',NULL,'completed',0,NULL,1,'2026-07-14 02:18:16','2026-07-14 02:18:16',NULL),(18,'INV-20260714-20260727',1,'2026-07-14',860.00,0.00,0.00,'amount',0.00,0.00,0.00,860.00,0.00,860.00,'credit',NULL,'completed',0,NULL,1,'2026-07-14 02:20:01','2026-07-14 02:20:01',NULL),(19,'INV-20260714-20260728',1,'2026-07-14',860.00,0.00,0.00,'amount',0.00,0.00,0.00,860.00,0.00,860.00,'credit',NULL,'completed',0,NULL,1,'2026-07-14 02:24:48','2026-07-14 02:24:48',NULL),(20,'INV-20260714-20260729',1,'2026-07-14',860.00,0.00,0.00,'amount',0.00,0.00,0.00,860.00,0.00,860.00,'credit',NULL,'completed',0,NULL,1,'2026-07-14 02:27:25','2026-07-14 02:27:25',NULL),(21,'INV-20260714-20260730',1,'2026-07-14',430.00,0.00,0.00,'amount',0.00,0.00,0.00,430.00,0.00,430.00,'credit',NULL,'completed',0,NULL,1,'2026-07-14 02:37:20','2026-07-14 02:37:20',NULL);
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(255) NOT NULL,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `type` enum('text','number','boolean','json','file') NOT NULL DEFAULT 'text',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_group_key_unique` (`group`,`key`),
  KEY `settings_group_index` (`group`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'business','company_name','Steel POS','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(2,'business','address','Industrial Area, Karachi, Pakistan','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(3,'business','phone','+92 21 12345678','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(4,'business','email','info@steelpos.com','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(5,'business','logo',NULL,'text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(6,'receipt','invoice_size','A4','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(7,'receipt','footer_text','Thank you for your business!','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(8,'receipt','show_logo','1','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(9,'receipt','show_signature','1','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(10,'tax','default_tax_rate','17','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(11,'currency','symbol','PKR','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(12,'currency','position','before','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(13,'system','date_format','Y-m-d','text','2026-07-13 07:15:48','2026-07-13 07:15:48'),(14,'system','time_zone','Asia/Karachi','text','2026-07-13 07:15:48','2026-07-13 07:15:48');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_adjustments`
--

DROP TABLE IF EXISTS `stock_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_adjustments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `type` enum('in','out','adjustment','transfer') NOT NULL,
  `quantity` decimal(10,3) NOT NULL DEFAULT 0.000,
  `previous_stock` decimal(10,3) NOT NULL DEFAULT 0.000,
  `new_stock` decimal(10,3) NOT NULL DEFAULT 0.000,
  `reason` text DEFAULT NULL,
  `adjusted_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_adjustments_product_id_index` (`product_id`),
  KEY `stock_adjustments_type_index` (`type`),
  KEY `stock_adjustments_adjusted_by_index` (`adjusted_by`),
  CONSTRAINT `stock_adjustments_adjusted_by_foreign` FOREIGN KEY (`adjusted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_adjustments_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_adjustments`
--

LOCK TABLES `stock_adjustments` WRITE;
/*!40000 ALTER TABLE `stock_adjustments` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `suppliers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `company` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `whatsapp` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `payment_due` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `suppliers_status_index` (`status`),
  KEY `suppliers_name_index` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'Pakistan Steel Mills','Pakistan Steel Mills','+92 21 99261111',NULL,'sales@paksteel.com','Bin Qasim, Karachi',0.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(2,'Amreli Steels','Amreli Steels','+92 21 111111111',NULL,'info@amreli.com','SITE Area, Karachi',0.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(3,'Aga Steel Industries','Aga Steel Industries','+92 21 34567890',NULL,'sales@agasteel.com','Hub Balochistan',0.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(4,'ISL Steel','ISL Steel','+92 21 23456789',NULL,'contact@islsteel.com','Port Qasim, Karachi',0.00,'active','2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(5,'Uzair',NULL,'03225555766',NULL,'kharedloopk@gmail.com','SHOP# 23 OPPOSITE UET GATE# 2 MAIN GT ROAD LAHORE',0.00,'active','2026-07-14 00:30:03','2026-07-14 00:30:03',NULL),(6,'lmgblmgm',NULL,'03059419273',NULL,NULL,NULL,0.00,'active','2026-07-14 01:23:02','2026-07-14 01:23:02',NULL);
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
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
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','manager','salesman') NOT NULL DEFAULT 'salesman',
  `phone` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`),
  KEY `users_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin','admin@steelpos.com','$2y$12$eQ6Q3hh25dmLdn1jN6Y/p.iDgrnuXu/0lWoWU143hmFW/ebuwkASO','salesman',NULL,NULL,'active',NULL,NULL,'2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(2,'Manager','manager@steelpos.com','$2y$12$G4kOWv3J5zsffZYEg7H2iOMblZffMoFHszl5dSdIrkvzT1lzrLLim','salesman',NULL,NULL,'active',NULL,NULL,'2026-07-13 07:15:47','2026-07-13 07:15:47',NULL),(3,'Salesman','salesman@steelpos.com','$2y$12$MstM.I0u8.MnkcDbM0FVieDgMtLHBLFPppLoiXM4xXbsO8QLSZmg.','salesman',NULL,NULL,'active',NULL,NULL,'2026-07-13 07:15:47','2026-07-13 07:15:47',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'steel_pos'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-07-14  7:38:32

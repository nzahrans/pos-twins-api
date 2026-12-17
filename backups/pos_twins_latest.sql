-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for osx10.10 (x86_64)
--
-- Host: 127.0.0.1    Database: pos_twins
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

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
-- Current Database: `pos_twins`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `pos_twins` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `pos_twins`;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Sembako'),(2,'Makanan & Snack'),(3,'Minuman'),(4,'Sabun & Kebutuhan Mandi'),(5,'Bumbu & Bahan Dapur'),(6,'Lain-lain'),(7,'rokok');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `operational_cost_entries`
--

DROP TABLE IF EXISTS `operational_cost_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `operational_cost_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `amount` double NOT NULL,
  `expense_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `operational_cost_entries`
--

LOCK TABLES `operational_cost_entries` WRITE;
/*!40000 ALTER TABLE `operational_cost_entries` DISABLE KEYS */;
INSERT INTO `operational_cost_entries` VALUES (1,'plastik 24',15000,'2026-12-17',NULL,'2026-12-17 11:06:01');
/*!40000 ALTER TABLE `operational_cost_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `operational_cost_fixed`
--

DROP TABLE IF EXISTS `operational_cost_fixed`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `operational_cost_fixed` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `amount` double NOT NULL,
  `billing_day` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `operational_cost_fixed`
--

LOCK TABLES `operational_cost_fixed` WRITE;
/*!40000 ALTER TABLE `operational_cost_fixed` DISABLE KEYS */;
/*!40000 ALTER TABLE `operational_cost_fixed` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_sell_units`
--

DROP TABLE IF EXISTS `product_sell_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_sell_units` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `barcode` varchar(255) DEFAULT NULL,
  `conversion_to_base` double NOT NULL DEFAULT 1,
  `price` double NOT NULL,
  `hpp` double NOT NULL,
  `is_default` tinyint(4) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sell_unit_barcode` (`barcode`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `product_sell_units_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_sell_units`
--

LOCK TABLES `product_sell_units` WRITE;
/*!40000 ALTER TABLE `product_sell_units` DISABLE KEYS */;
INSERT INTO `product_sell_units` VALUES (1,1,'pcs','8998866200225',1,3500,2800,1,0),(2,2,'pcs','8998866200218',1,3500,2800,1,0),(3,3,'pcs','8990001103212',1,3500,2200,1,0),(4,4,'pcs','8990001301229',1,5500,4200,1,0),(5,5,'pcs','8992696404458',1,4000,2500,1,0),(6,6,'pack','8991234567890',1,74500,67000,1,0),(7,7,'liter','8990002234123',1,19500,16500,1,0),(8,8,'kg','8993214567890',1,17000,14800,1,0),(9,9,'pack','8999999001234',1,21000,17800,1,0),(10,10,'pcs','8999999002345',1,13500,11200,1,0),(11,11,'pcs','8999999003456',1,4500,3200,1,0),(12,12,'pack','8990003345123',1,15000,12500,1,0),(13,13,'pcs','8992741987654',1,24500,21000,1,0),(14,14,'pcs','8992741987600',1,2500,1500,1,0),(15,15,'kg',NULL,1,26000,23500,1,0),(16,16,'tabung',NULL,1,22000,18000,1,0),(33,17,'batangan',NULL,1,2000,1250,1,0),(34,17,'1/2 bungkus',NULL,6,10000,7500,0,1),(35,18,'pcs','9556174802236',1,10000,8750,1,0);
/*!40000 ALTER TABLE `product_sell_units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sku` varchar(255) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `hpp` double NOT NULL,
  `price` double NOT NULL,
  `stock` int(11) NOT NULL,
  `alert_stock` int(11) NOT NULL DEFAULT 5,
  `category_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `unit` varchar(50) NOT NULL DEFAULT 'pcs',
  `base_unit` varchar(50) NOT NULL DEFAULT 'pcs',
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'8998866200225','Indomie Goreng Spesial',2800,3500,49,5,2,NULL,'pcs','pcs'),(2,'8998866200218','Indomie Rasa Ayam Bawang',2800,3500,44,5,2,NULL,'pcs','pcs'),(3,'8990001103212','Aqua Botol Air Mineral 600ml',2200,3500,21,5,3,NULL,'pcs','pcs'),(4,'8990001301229','Coca-Cola 390ml',4200,5500,11,5,3,NULL,'pcs','pcs'),(5,'8992696404458','Teh Botol Sosro Sosro 350ml',2500,4000,3,5,3,NULL,'pcs','pcs'),(6,'8991234567890','Beras Pandan Wangi Super 5kg',67000,74500,8,5,1,NULL,'pack','pack'),(7,'8990002234123','Minyak Goreng Bimoli 1L',16500,19500,13,5,1,NULL,'liter','ml'),(8,'8993214567890','Gula Pasir Gulaku Premium 1kg',14800,17000,12,5,1,NULL,'kg','gram'),(9,'8999999001234','Rinso Bubuk Anti Noda 800g',17800,21000,6,5,4,NULL,'pack','pack'),(10,'8999999002345','Pepsodent Pencegah Gigi Berlubang 190g',11200,13500,2,5,4,NULL,'pcs','pcs'),(11,'8999999003456','Lifebuoy Sabun Mandi Lemon Fresh 110g',3200,4500,18,5,4,NULL,'pcs','pcs'),(12,'8990003345123','Kopi Kapal Api Mix Renteng',12500,15000,10,5,2,NULL,'pack','pack'),(13,'8992741987654','Kecap Manis Bango 550ml',21000,24500,-15,5,5,NULL,'pcs','pcs'),(14,'8992741987600','Garam Dapur Cap Kapal 250g',1500,2500,9,5,5,NULL,'pcs','pcs'),(15,NULL,'Telur Ayam Negeri',23500,26000,8,5,1,NULL,'kg','gram'),(16,NULL,'Gas Elpiji 3kg (Isi Ulang)',18000,22000,4,5,6,NULL,'tabung','tabung'),(17,NULL,'Djarum coklat',1250,2000,113,5,7,NULL,'batangan','batang'),(18,'9556174802236','Quaker Queker oat 200g',8750,10000,5,5,1,NULL,'pcs','pcs');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `key_name` varchar(255) NOT NULL,
  `key_value` text DEFAULT NULL,
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('cash_rounding_type','00 - Ratusan'),('cash_rounding_value','60'),('currency','Rp'),('is_cash_rounding_enabled','1'),('is_tax_enabled','0'),('logo_path',''),('payment_method_cash','1'),('payment_method_debit','0'),('payment_method_qris','1'),('payment_method_transfer','0'),('printer_bt_address','66:32:56:A8:5D:FB'),('printer_bt_name','RPP02N'),('printer_lan_ip','192.168.1.100'),('printer_lan_port','9100'),('printer_type','bluetooth'),('store_address','Jl. Raya Kebon Jeruk No. 12, Jakarta'),('store_name','Warung Twins'),('store_phone','081234567890'),('tax_rate','11.0');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaction_details`
--

DROP TABLE IF EXISTS `transaction_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaction_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `sell_unit_id` int(11) DEFAULT NULL,
  `sell_unit_name` varchar(100) DEFAULT NULL,
  `conversion_to_base` double NOT NULL DEFAULT 1,
  `product_name` varchar(255) NOT NULL,
  `hpp` double NOT NULL,
  `price` double NOT NULL,
  `qty` int(11) NOT NULL,
  `total` double NOT NULL,
  PRIMARY KEY (`id`),
  KEY `transaction_id` (`transaction_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `transaction_details_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transaction_details_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=88 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaction_details`
--

LOCK TABLES `transaction_details` WRITE;
/*!40000 ALTER TABLE `transaction_details` DISABLE KEYS */;
INSERT INTO `transaction_details` VALUES (1,1,7,NULL,NULL,1,'Minyak Goreng Bimoli 1L',16500,19500,1,19500),(2,1,15,NULL,NULL,1,'Telur Ayam Negeri',23500,26000,2,52000),(3,2,5,NULL,NULL,1,'Teh Botol Sosro Sosro 350ml',2500,4000,6,24000),(4,2,16,NULL,NULL,1,'Gas Elpiji 3kg (Isi Ulang)',18000,22000,2,44000),(5,3,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,4,14000),(6,4,5,NULL,NULL,1,'Teh Botol Sosro Sosro 350ml',2500,4000,4,16000),(7,4,9,NULL,NULL,1,'Rinso Bubuk Anti Noda 800g',17800,21000,1,21000),(8,4,13,NULL,NULL,1,'Kecap Manis Bango 550ml',21000,24500,6,147000),(9,5,4,NULL,NULL,1,'Coca-Cola 390ml',4200,5500,3,16500),(10,5,5,NULL,NULL,1,'Teh Botol Sosro Sosro 350ml',2500,4000,4,16000),(11,5,6,NULL,NULL,1,'Beras Pandan Wangi Super 5kg',67000,74500,2,149000),(12,5,11,NULL,NULL,1,'Lifebuoy Sabun Mandi Lemon Fresh 110g',3200,4500,4,18000),(13,6,3,NULL,NULL,1,'Aqua Botol Air Mineral 600ml',2200,3500,1,3500),(14,6,8,NULL,NULL,1,'Gula Pasir Gulaku Premium 1kg',14800,17000,2,34000),(15,7,16,NULL,NULL,1,'Gas Elpiji 3kg (Isi Ulang)',18000,22000,1,22000),(16,8,15,NULL,NULL,1,'Telur Ayam Negeri',23500,26000,2,52000),(17,9,2,NULL,NULL,1,'Indomie Rasa Ayam Bawang',2800,3500,2,7000),(18,9,5,NULL,NULL,1,'Teh Botol Sosro Sosro 350ml',2500,4000,6,24000),(19,9,13,NULL,NULL,1,'Kecap Manis Bango 550ml',21000,24500,4,98000),(20,10,7,NULL,NULL,1,'Minyak Goreng Bimoli 1L',16500,19500,1,19500),(21,11,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,2,7000),(22,11,13,NULL,NULL,1,'Kecap Manis Bango 550ml',21000,24500,5,122500),(23,11,15,NULL,NULL,1,'Telur Ayam Negeri',23500,26000,1,26000),(24,12,4,NULL,NULL,1,'Coca-Cola 390ml',4200,5500,3,16500),(25,12,11,NULL,NULL,1,'Lifebuoy Sabun Mandi Lemon Fresh 110g',3200,4500,5,22500),(26,13,11,NULL,NULL,1,'Lifebuoy Sabun Mandi Lemon Fresh 110g',3200,4500,3,13500),(27,14,3,NULL,NULL,1,'Aqua Botol Air Mineral 600ml',2200,3500,3,10500),(28,14,7,NULL,NULL,1,'Minyak Goreng Bimoli 1L',16500,19500,1,19500),(29,15,4,NULL,NULL,1,'Coca-Cola 390ml',4200,5500,4,22000),(30,15,9,NULL,NULL,1,'Rinso Bubuk Anti Noda 800g',17800,21000,1,21000),(31,15,10,NULL,NULL,1,'Pepsodent Pencegah Gigi Berlubang 190g',11200,13500,1,13500),(32,15,12,NULL,NULL,1,'Kopi Kapal Api Mix Renteng',12500,15000,1,15000),(33,16,16,NULL,NULL,1,'Gas Elpiji 3kg (Isi Ulang)',18000,22000,2,44000),(34,17,13,NULL,NULL,1,'Kecap Manis Bango 550ml',21000,24500,3,73500),(35,18,3,NULL,NULL,1,'Aqua Botol Air Mineral 600ml',2200,3500,4,14000),(36,19,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,3,10500),(37,19,13,NULL,NULL,1,'Kecap Manis Bango 550ml',21000,24500,3,73500),(38,19,15,NULL,NULL,1,'Telur Ayam Negeri',23500,26000,3,78000),(39,19,16,NULL,NULL,1,'Gas Elpiji 3kg (Isi Ulang)',18000,22000,1,22000),(40,20,3,NULL,NULL,1,'Aqua Botol Air Mineral 600ml',2200,3500,6,21000),(41,20,8,NULL,NULL,1,'Gula Pasir Gulaku Premium 1kg',14800,17000,1,17000),(42,21,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,6,21000),(43,21,11,NULL,NULL,1,'Lifebuoy Sabun Mandi Lemon Fresh 110g',3200,4500,4,18000),(44,21,12,NULL,NULL,1,'Kopi Kapal Api Mix Renteng',12500,15000,2,30000),(45,21,14,NULL,NULL,1,'Garam Dapur Cap Kapal 250g',1500,2500,3,7500),(46,22,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,2,7000),(47,22,10,NULL,NULL,1,'Pepsodent Pencegah Gigi Berlubang 190g',11200,13500,3,40500),(48,22,14,NULL,NULL,1,'Garam Dapur Cap Kapal 250g',1500,2500,6,15000),(49,22,15,NULL,NULL,1,'Telur Ayam Negeri',23500,26000,2,52000),(50,23,2,NULL,NULL,1,'Indomie Rasa Ayam Bawang',2800,3500,1,3500),(51,23,10,NULL,NULL,1,'Pepsodent Pencegah Gigi Berlubang 190g',11200,13500,1,13500),(52,23,11,NULL,NULL,1,'Lifebuoy Sabun Mandi Lemon Fresh 110g',3200,4500,6,27000),(53,23,15,NULL,NULL,1,'Telur Ayam Negeri',23500,26000,1,26000),(54,24,7,NULL,NULL,1,'Minyak Goreng Bimoli 1L',16500,19500,2,39000),(55,24,8,NULL,NULL,1,'Gula Pasir Gulaku Premium 1kg',14800,17000,3,51000),(56,24,14,NULL,NULL,1,'Garam Dapur Cap Kapal 250g',1500,2500,6,15000),(57,25,7,NULL,NULL,1,'Minyak Goreng Bimoli 1L',16500,19500,2,39000),(58,25,8,NULL,NULL,1,'Gula Pasir Gulaku Premium 1kg',14800,17000,2,34000),(59,26,4,NULL,NULL,1,'Coca-Cola 390ml',4200,5500,3,16500),(60,26,10,NULL,NULL,1,'Pepsodent Pencegah Gigi Berlubang 190g',11200,13500,5,67500),(61,27,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,2,7000),(62,28,2,NULL,NULL,1,'Indomie Rasa Ayam Bawang',2800,3500,1,3500),(63,28,8,NULL,NULL,1,'Gula Pasir Gulaku Premium 1kg',14800,17000,1,17000),(64,28,10,NULL,NULL,1,'Pepsodent Pencegah Gigi Berlubang 190g',11200,13500,3,40500),(65,29,2,NULL,NULL,1,'Indomie Rasa Ayam Bawang',2800,3500,3,10500),(66,29,12,NULL,NULL,1,'Kopi Kapal Api Mix Renteng',12500,15000,2,30000),(67,30,5,NULL,NULL,1,'Teh Botol Sosro Sosro 350ml',2500,4000,5,20000),(68,31,3,NULL,NULL,1,'Aqua Botol Air Mineral 600ml',2200,3500,6,21000),(69,31,5,NULL,NULL,1,'Teh Botol Sosro Sosro 350ml',2500,4000,2,8000),(70,32,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,6,21000),(71,32,8,NULL,NULL,1,'Gula Pasir Gulaku Premium 1kg',14800,17000,3,51000),(72,32,13,NULL,NULL,1,'Kecap Manis Bango 550ml',21000,24500,2,49000),(73,32,14,NULL,NULL,1,'Garam Dapur Cap Kapal 250g',1500,2500,2,5000),(74,33,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,3,10500),(75,33,2,NULL,NULL,1,'Indomie Rasa Ayam Bawang',2800,3500,3,10500),(76,33,3,NULL,NULL,1,'Aqua Botol Air Mineral 600ml',2200,3500,1,3500),(77,33,6,NULL,NULL,1,'Beras Pandan Wangi Super 5kg',67000,74500,2,149000),(78,34,2,NULL,NULL,1,'Indomie Rasa Ayam Bawang',2800,3500,6,21000),(79,34,3,NULL,NULL,1,'Aqua Botol Air Mineral 600ml',2200,3500,6,21000),(80,34,8,NULL,NULL,1,'Gula Pasir Gulaku Premium 1kg',14800,17000,1,17000),(81,34,14,NULL,NULL,1,'Garam Dapur Cap Kapal 250g',1500,2500,4,10000),(82,35,5,NULL,NULL,1,'Teh Botol Sosro Sosro 350ml',2500,4000,6,24000),(83,35,9,NULL,NULL,1,'Rinso Bubuk Anti Noda 800g',17800,21000,2,42000),(84,35,15,NULL,NULL,1,'Telur Ayam Negeri',23500,26000,1,26000),(85,36,1,NULL,NULL,1,'Indomie Goreng Spesial',2800,3500,3,10500),(86,37,17,34,'1/2 bungkus',6,'Djarum coklat',7500,10000,1,10000),(87,37,17,33,'batangan',1,'Djarum coklat',1250,2000,1,2000);
/*!40000 ALTER TABLE `transaction_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(255) NOT NULL,
  `subtotal` double NOT NULL,
  `discount` double NOT NULL,
  `tax` double NOT NULL DEFAULT 0,
  `rounding` double NOT NULL DEFAULT 0,
  `total` double NOT NULL,
  `paid_amount` double NOT NULL,
  `change_amount` double NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash',
  `status` int(11) NOT NULL DEFAULT 2,
  `customer_name` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `payment_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,'TRX-20261211-001',71500,5000,0,0,66500,100000,33500,'Tunai',2,NULL,'2026-12-11 21:19:44',NULL),(2,'TRX-20261211-002',68000,0,0,0,68000,100000,32000,'Tunai',2,NULL,'2026-12-11 16:05:41',NULL),(3,'TRX-20261211-003',14000,1000,0,0,13000,13000,0,'QRIS',2,NULL,'2026-12-11 20:47:09',NULL),(4,'TRX-20261211-004',184000,0,0,0,184000,184000,0,'QRIS',2,NULL,'2026-12-11 19:38:31',NULL),(5,'TRX-20261211-005',199500,0,0,0,199500,200000,500,'Tunai',2,NULL,'2026-12-11 16:43:58',NULL),(6,'TRX-20261211-006',37500,0,0,0,37500,50000,12500,'Tunai',2,NULL,'2026-12-11 15:16:05',NULL),(7,'TRX-20261212-001',22000,0,0,0,22000,100000,78000,'Tunai',2,NULL,'2026-12-12 09:49:09',NULL),(8,'TRX-20261212-002',52000,0,0,0,52000,52000,0,'QRIS',2,NULL,'2026-12-12 21:04:03',NULL),(9,'TRX-20261212-003',129000,0,0,0,129000,150000,21000,'Tunai',2,NULL,'2026-12-12 17:42:26',NULL),(10,'TRX-20261212-004',19500,0,0,0,19500,19500,0,'QRIS',2,NULL,'2026-12-12 09:53:44',NULL),(11,'TRX-20261213-001',155500,0,0,0,155500,200000,44500,'Tunai',2,NULL,'2026-12-13 14:43:01',NULL),(12,'TRX-20261213-002',39000,0,0,0,39000,39000,0,'QRIS',2,NULL,'2026-12-13 09:00:29',NULL),(13,'TRX-20261213-003',13500,0,0,0,13500,13500,0,'QRIS',2,NULL,'2026-12-13 15:11:53',NULL),(14,'TRX-20261213-004',30000,0,0,0,30000,50000,20000,'Tunai',2,NULL,'2026-12-13 16:38:44',NULL),(15,'TRX-20261213-005',71500,0,0,0,71500,100000,28500,'Tunai',2,NULL,'2026-12-13 08:03:44',NULL),(16,'TRX-20261213-006',44000,0,0,0,44000,50000,6000,'Tunai',2,NULL,'2026-12-13 08:51:44',NULL),(17,'TRX-20261214-001',73500,0,0,0,73500,73500,0,'QRIS',2,NULL,'2026-12-14 15:15:42',NULL),(18,'TRX-20261214-002',14000,0,0,0,14000,14000,0,'QRIS',2,NULL,'2026-12-14 20:52:32',NULL),(19,'TRX-20261214-003',184000,0,0,0,184000,200000,16000,'Tunai',2,NULL,'2026-12-14 18:56:55',NULL),(20,'TRX-20261215-001',38000,0,0,0,38000,38000,0,'QRIS',2,NULL,'2026-12-15 09:18:00',NULL),(21,'TRX-20261215-002',76500,0,0,0,76500,100000,23500,'Tunai',2,NULL,'2026-12-15 15:26:56',NULL),(22,'TRX-20261215-003',114500,0,0,0,114500,114500,0,'QRIS',2,NULL,'2026-12-15 09:36:32',NULL),(23,'TRX-20261215-004',70000,0,0,0,70000,100000,30000,'Tunai',2,NULL,'2026-12-15 16:42:37',NULL),(24,'TRX-20261216-001',105000,0,0,0,105000,150000,45000,'Tunai',2,NULL,'2026-12-16 10:41:52',NULL),(25,'TRX-20261216-002',73000,0,0,0,73000,100000,27000,'Tunai',2,NULL,'2026-12-16 11:06:06',NULL),(26,'TRX-20261216-003',84000,0,0,0,84000,100000,16000,'Tunai',2,NULL,'2026-12-16 12:47:01',NULL),(27,'TRX-20261216-004',7000,0,0,0,7000,20000,13000,'Tunai',2,NULL,'2026-12-16 16:08:21',NULL),(28,'TRX-20261216-005',61000,0,0,0,61000,100000,39000,'Tunai',2,NULL,'2026-12-16 14:29:48',NULL),(29,'TRX-20261216-006',40500,0,0,0,40500,100000,59500,'Tunai',2,NULL,'2026-12-16 14:43:52',NULL),(30,'TRX-20261217-001',20000,0,0,0,20000,20000,0,'QRIS',2,NULL,'2026-12-17 11:46:32',NULL),(31,'TRX-20261217-002',29000,0,0,0,29000,29000,0,'QRIS',2,NULL,'2026-12-17 19:02:43',NULL),(32,'TRX-20261217-003',126000,0,0,0,126000,150000,24000,'Tunai',2,NULL,'2026-12-17 18:35:44',NULL),(33,'TRX-20261217-004',173500,0,0,0,173500,200000,26500,'Tunai',2,NULL,'2026-12-17 21:11:22',NULL),(34,'TRX-20261217-005',69000,0,0,0,69000,100000,31000,'Tunai',2,NULL,'2026-12-17 08:30:38',NULL),(35,'TRX-20261217-006',92000,0,0,0,92000,92000,0,'QRIS',2,NULL,'2026-12-17 18:42:47',NULL),(36,'TRX-20261217-007',10500,0,0,0,10500,50000,39500,'Tunai',2,NULL,'2026-12-17 10:21:29',NULL),(37,'TRX-20261217-008',12000,0,1320,0,13320,13320,0,'Tunai',2,NULL,'2026-12-17 10:05:50','2026-12-17 10:05:50');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-17 11:41:45

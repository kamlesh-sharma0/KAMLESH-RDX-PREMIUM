/*M!999999\- enable the sandbox mode */ 

SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT;
SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS;
SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION;
SET NAMES utf8mb4;
SET @OLD_TIME_ZONE=@@TIME_ZONE;
SET TIME_ZONE='+00:00';
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `Feature`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Feature` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ESP` varchar(10) DEFAULT 'on',
  `SilentAim` varchar(10) DEFAULT 'on',
  `AIM` varchar(10) DEFAULT 'on',
  `Item` varchar(10) DEFAULT 'on',
  `Memory` varchar(10) DEFAULT 'on',
  `BulletTrack` varchar(10) DEFAULT 'on',
  `Floating` varchar(10) DEFAULT 'on',
  `Setting` varchar(10) DEFAULT 'on',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Feature` WRITE;
ALTER TABLE `Feature` DISABLE KEYS;
INSERT INTO `Feature` VALUES
(1,'on','on','on','on','on','on','on','on');
ALTER TABLE `Feature` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `_ftext`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `_ftext` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `_status` varchar(20) DEFAULT 'Safe',
  `_ftext` varchar(255) DEFAULT 'KAMLESH RDX PREMIUM LOADER',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `_ftext` WRITE;
ALTER TABLE `_ftext` DISABLE KEYS;
INSERT INTO `_ftext` VALUES
(1,'Safe','KAMLESH RDX PREMIUM LOADER');
ALTER TABLE `_ftext` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `credit`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `credit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `credits` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `credit` WRITE;
ALTER TABLE `credit` DISABLE KEYS;
INSERT INTO `credit` VALUES
(1,100,'2026-12-13 11:28:48','2026-12-13 11:28:48');
ALTER TABLE `credit` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `history`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `history` (
  `id_history` int(11) NOT NULL AUTO_INCREMENT,
  `keys_id` int(11) DEFAULT NULL,
  `user_do` varchar(25) DEFAULT NULL,
  `info` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_history`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `history` WRITE;
ALTER TABLE `history` DISABLE KEYS;
INSERT INTO `history` VALUES
(1,1,'admin','Generated|RDX-8F2K-9QX4-7T1M|30|3','2026-12-13 11:28:48','2026-12-13 11:28:48'),
(2,2,'admin','Generated|RDX-4H7L-2W9C-6R3P|7|1','2026-12-13 11:28:48','2026-12-13 11:28:48'),
(3,9,'srcwala1','Generated|RDX-2026-VIP1-0001|30|3','2026-12-13 11:34:25','2026-12-13 11:34:25');
ALTER TABLE `history` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `keys_code`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `keys_code` (
  `id_keys` int(11) NOT NULL AUTO_INCREMENT,
  `game` varchar(100) DEFAULT NULL,
  `user_key` varchar(100) NOT NULL,
  `duration` int(11) NOT NULL DEFAULT 1,
  `expired_date` datetime DEFAULT NULL,
  `max_devices` int(11) NOT NULL DEFAULT 1,
  `devices` text DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `registrator` varchar(25) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_keys`),
  UNIQUE KEY `user_key` (`user_key`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `keys_code` WRITE;
ALTER TABLE `keys_code` DISABLE KEYS;
INSERT INTO `keys_code` VALUES
(1,'BGMI','RDX-8F2K-9QX4-7T1M',30,NULL,3,NULL,1,'admin','2026-12-13 11:28:48','2026-12-13 11:28:48'),
(2,'BGMI','RDX-4H7L-2W9C-6R3P',7,'2027-01-10 23:59:59',1,'device-pixel7',1,'admin','2026-12-13 11:28:48','2026-12-13 11:28:48'),
(3,'BGMI','RDX-1A5N-8V2Z-4K9D',30,'2026-12-20 23:59:59',2,'device-old',0,'admin','2026-12-13 11:28:48','2026-12-13 11:28:48'),
(4,'BGMI','RDX-7K2M-4Q8X-9W1L',30,'2027-01-12 23:59:59',3,'pixel7-a1b2,galaxy-s21-f6g7',1,'admin','2026-12-13 11:34:02','2026-12-13 11:34:02'),
(5,'BGMI','RDX-3R9T-6Y2U-8I4O',15,'2026-12-28 23:59:59',2,'oneplus-9a-77cc',1,'reseller','2026-12-13 11:34:02','2026-12-13 11:34:02'),
(6,'BGMI','RDX-5P1S-7D3F-9G2H',7,NULL,1,NULL,1,'reseller','2026-12-13 11:34:02','2026-12-13 11:34:02'),
(7,'BGMI','RDX-2L6K-8J4H-1N7B',30,NULL,5,NULL,1,'admin','2026-12-13 11:34:02','2026-12-13 11:34:02'),
(8,'BGMI','RDX-9Z3X-5C1V-7B2N',1,'2026-12-10 23:59:59',1,'old-device-xx',0,'admin','2026-12-13 11:34:02','2026-12-13 11:34:02'),
(9,'BGMI','RDX-2026-VIP1-0001',30,NULL,3,NULL,1,'srcwala1','2026-12-13 11:34:25','2026-12-13 11:34:25');
ALTER TABLE `keys_code` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `lib`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `lib` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file` varchar(255) DEFAULT NULL,
  `file_type` varchar(100) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `time` datetime DEFAULT NULL,
  `token` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `lib` WRITE;
ALTER TABLE `lib` DISABLE KEYS;
INSERT INTO `lib` VALUES
(1,NULL,NULL,NULL,NULL,'3c44cd40bf74f63c03ff53d83179ab93235');
ALTER TABLE `lib` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `modname`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `modname` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `modname` varchar(100) DEFAULT 'KAMLESH RDX PREMIUM LOADER',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `modname` WRITE;
ALTER TABLE `modname` DISABLE KEYS;
INSERT INTO `modname` VALUES
(1,'KAMLESH RDX PREMIUM LOADER');
ALTER TABLE `modname` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `onoff`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `onoff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `status` varchar(10) DEFAULT 'off',
  `myinput` varchar(255) DEFAULT 'Server is Under Maintenance',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `onoff` WRITE;
ALTER TABLE `onoff` DISABLE KEYS;
INSERT INTO `onoff` VALUES
(1,'off','Server is Under Maintenance');
ALTER TABLE `onoff` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `referral_code`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `referral_code` (
  `id_reff` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(255) NOT NULL,
  `Referral` varchar(50) NOT NULL,
  `set_saldo` int(11) NOT NULL DEFAULT 0,
  `level` int(11) NOT NULL DEFAULT 3,
  `unlimited` tinyint(1) NOT NULL DEFAULT 0,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `used_by` varchar(25) DEFAULT NULL,
  `created_by` varchar(25) DEFAULT NULL,
  `acc_expiration` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_reff`),
  UNIQUE KEY `Referral` (`Referral`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `referral_code` WRITE;
ALTER TABLE `referral_code` DISABLE KEYS;
INSERT INTO `referral_code` VALUES
(1,'480d13190847f7f0386f1dd49917ff60','REF2026',0,3,0,0,NULL,'admin','2027-12-31 23:59:59','2026-12-13 11:28:48','2026-12-13 11:28:48'),
(3,'398d8ff1fb1d83acdc233107d9809fa0','@KAMLESHMODZZ',2147483647,3,1,0,NULL,'srcwala1','2099-12-31 23:59:59','2026-12-13 12:35:14','2026-12-13 12:40:16');
ALTER TABLE `referral_code` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `users`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `users` (
  `id_users` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(25) NOT NULL,
  `fullname` varchar(25) NOT NULL,
  `saldo` int(11) NOT NULL DEFAULT 0,
  `level` int(11) NOT NULL DEFAULT 3,
  `status` int(11) NOT NULL DEFAULT 1,
  `uplink` varchar(25) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `user_ip` varchar(45) DEFAULT NULL,
  `expiration_date` datetime DEFAULT NULL,
  `email` varchar(40) DEFAULT NULL,
  `reset_link_token` varchar(255) DEFAULT NULL,
  `exp_date` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_users`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `fullname` (`fullname`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
ALTER TABLE `users` DISABLE KEYS;
INSERT INTO `users` VALUES
(1,'admin','Admin',500,1,1,NULL,'$2y$08$sHgPYMYO4P93rZe.k7/zp.MammwKSC15GWuU0.KLaVpOCe1/8kteS','127.0.0.1','2027-12-31 23:59:59','admin@example.com',NULL,NULL,'2026-12-13 11:28:48','2026-12-13 11:28:48'),
(2,'demo','Demo User',0,3,1,'admin','$2y$08$yDmdSoa7PVdIXt69M64/xOrxjJeLmJo8AJN1bUfGO62Xt0FAawBOq','127.0.0.1','2027-06-30 23:59:59','demo@example.com',NULL,NULL,'2026-12-13 11:34:02','2026-12-13 11:34:02'),
(3,'reseller','Reseller One',250,2,1,'admin','$2y$08$cpl0fYuWiVnu7UpZYCGLauCDSJxVk5/GK4imkbPtJP33BxH/nXajO','127.0.0.1','2027-09-30 23:59:59','reseller@example.com',NULL,NULL,'2026-12-13 11:34:02','2026-12-13 11:34:02'),
(4,'srcwala1','Srcwala1',100,1,1,NULL,'$2y$08$8bdqswtDnn6vD1Yw6eE8/eswj8Xgb/lbJdm79fpVaiPpjBBj8GVFO','127.0.0.1','2028-01-01 23:59:59','srcwala1@example.com',NULL,NULL,'2026-12-13 11:34:25','2026-12-13 11:34:25');
ALTER TABLE `users` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

DROP TABLE IF EXISTS `telegram_links`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `telegram_links` (
  `telegram_id` bigint(20) NOT NULL,
  `id_users` int(11) DEFAULT NULL,
  `username` varchar(25) DEFAULT NULL,
  `linked_at` datetime DEFAULT NULL,
  `fail_count` int(11) NOT NULL DEFAULT 0,
  `last_fail_at` datetime DEFAULT NULL,
  `last_command_at` datetime DEFAULT NULL,
  `last_text` varchar(64) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`telegram_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

DROP TABLE IF EXISTS `telegram_link_codes`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `telegram_link_codes` (
  `code` varchar(12) NOT NULL,
  `id_users` int(11) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

SET TIME_ZONE=@OLD_TIME_ZONE;

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT;
SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS;
SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;


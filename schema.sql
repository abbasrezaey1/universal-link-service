-- Run in phpMyAdmin after selecting your database (or: mysql -u USER -p DBNAME < schema.sql)

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `links` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `link` varchar(2048) NOT NULL,
  `code` varchar(16) NOT NULL,
  `short_link` varchar(512) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_code` (`code`),
  UNIQUE KEY `uq_link` (`link`(191)),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

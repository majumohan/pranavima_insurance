-- Pranavima Insurance Advisor Contact Form Schema
-- Run this in phpMyAdmin or via mysql CLI in XAMPP.

CREATE DATABASE IF NOT EXISTS `pranavima`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pranavima`;

CREATE TABLE IF NOT EXISTS `advisor_contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `mobile_number` VARCHAR(15) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `source` VARCHAR(30) NOT NULL DEFAULT 'advisor_contact',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_mobile_created` (`mobile_number`, `created_at`),
  INDEX `idx_city` (`city`),
  INDEX `idx_source` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

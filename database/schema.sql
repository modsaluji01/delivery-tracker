-- Delivery Tracker Database Schema
-- Compatible with MySQL 5.7+ / MariaDB 10.2+

CREATE DATABASE IF NOT EXISTS `delivery_tracker` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `delivery_tracker`;

-- 1. Table for Daily Delivery Runs / Excel Upload Days
CREATE TABLE IF NOT EXISTS `delivery_days` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `delivery_date` DATE NOT NULL,
    `filename` VARCHAR(255) NOT NULL,
    `total_wards` INT NOT NULL DEFAULT 0,
    `total_cards` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_delivery_date` (`delivery_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table for Ward Data belonging to a specific Delivery Day
CREATE TABLE IF NOT EXISTS `wards` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `delivery_day_id` INT NOT NULL,
    `ward_name` VARCHAR(100) NOT NULL,
    `total_cards` INT NOT NULL DEFAULT 0,
    `reg_from` VARCHAR(100) NULL,
    `reg_to` VARCHAR(100) NULL,
    `pkg_from` VARCHAR(100) NULL,
    `pkg_to` VARCHAR(100) NULL,
    `departed` TINYINT(1) NOT NULL DEFAULT 0,
    `departed_at` DATETIME NULL,
    `delivered` INT NOT NULL DEFAULT 0,
    `completed` TINYINT(1) NOT NULL DEFAULT 0,
    `completed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`delivery_day_id`) REFERENCES `delivery_days`(`id`) ON DELETE CASCADE,
    KEY `idx_day_ward` (`delivery_day_id`, `ward_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Table for Real-time Activity Logs
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `delivery_day_id` INT NOT NULL,
    `ward_id` INT NULL,
    `ward_name` VARCHAR(100) NOT NULL,
    `action_type` VARCHAR(50) NOT NULL, -- 'uploaded', 'departed', 'delivered_update', 'completed'
    `old_value` VARCHAR(100) NULL,
    `new_value` VARCHAR(100) NULL,
    `message` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`delivery_day_id`) REFERENCES `delivery_days`(`id`) ON DELETE CASCADE,
    KEY `idx_day_activity` (`delivery_day_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

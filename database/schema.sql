-- database/schema.sql
-- Delivery Operations Tracker Database Schema

CREATE DATABASE IF NOT EXISTS `delivery_tracker` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `delivery_tracker`;

-- Table 1: Delivery Days (Runs)
CREATE TABLE IF NOT EXISTS `delivery_days` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `delivery_date` DATE NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `total_cards` INT NOT NULL DEFAULT 0,
    `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 2: Wards
CREATE TABLE IF NOT EXISTS `wards` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `delivery_day_id` INT NOT NULL,
    `ward_name` VARCHAR(150) NOT NULL,
    `reg_info` VARCHAR(255) DEFAULT NULL,
    `pkg_info` VARCHAR(255) DEFAULT NULL,
    `total_cards` INT NOT NULL DEFAULT 0,
    `departed` TINYINT(1) NOT NULL DEFAULT 0,
    `departed_at` DATETIME DEFAULT NULL,
    `delivered` INT NOT NULL DEFAULT 0,
    `completed` TINYINT(1) NOT NULL DEFAULT 0,
    `completed_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`delivery_day_id`) REFERENCES `delivery_days`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 3: Delivery Updates History
CREATE TABLE IF NOT EXISTS `delivery_updates` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ward_id` INT NOT NULL,
    `previous_count` INT NOT NULL DEFAULT 0,
    `new_count` INT NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ward_id`) REFERENCES `wards`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 4: Activity Logs
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `delivery_day_id` INT NOT NULL,
    `ward_name` VARCHAR(150) DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`delivery_day_id`) REFERENCES `delivery_days`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 5: Daily Report Logs
CREATE TABLE IF NOT EXISTS `daily_report_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `delivery_day_id` INT NOT NULL,
    `report_date` DATE NOT NULL,
    `recipients` TEXT NOT NULL,
    `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_day_report` (`delivery_day_id`, `report_date`),
    FOREIGN KEY (`delivery_day_id`) REFERENCES `delivery_days`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

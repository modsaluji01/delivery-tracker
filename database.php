<?php
// database.php - XAMPP MySQL Database Connection Handler
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'delivery_tracker');
define('DB_USER', 'delivery_user');
define('DB_PASS', 'delivery123');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns PDO Database Instance
 * Automatically creates database, tables, and missing columns if needed.
 */
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        // Connect to MySQL server first
        $dsnNoDb = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        $tempPdo = new PDO($dsnNoDb, DB_USER, DB_PASS, $options);
        
        // Ensure Database Exists
        $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        $tempPdo->exec("USE `" . DB_NAME . "`;");

        // Connect specifically to the database
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

        // Ensure Tables & Columns Exist
        ensureTablesExist($pdo);

        return $pdo;
    } catch (PDOException $e) {
        error_log("Database Connection Error: " . $e->getMessage());
        throw new Exception("Database Connection Error (User: " . DB_USER . ", Host: " . DB_HOST . ", Port: " . DB_PORT . "): " . $e->getMessage());
    }
}

/**
 * Ensures required database tables and columns are initialized
 */
function ensureTablesExist($pdo) {
    // 1. Create delivery_days table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `delivery_days` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `delivery_date` DATE NOT NULL,
        `file_name` VARCHAR(255) DEFAULT NULL,
        `filename` VARCHAR(255) DEFAULT NULL,
        `total_wards` INT NOT NULL DEFAULT 0,
        `total_cards` INT NOT NULL DEFAULT 0,
        `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Create wards table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `wards` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `delivery_day_id` INT NOT NULL,
        `ward_name` VARCHAR(150) NOT NULL,
        `reg_info` VARCHAR(255) DEFAULT NULL,
        `pkg_info` VARCHAR(255) DEFAULT NULL,
        `reg_from` VARCHAR(255) DEFAULT NULL,
        `reg_to` VARCHAR(255) DEFAULT NULL,
        `pkg_from` VARCHAR(255) DEFAULT NULL,
        `pkg_to` VARCHAR(255) DEFAULT NULL,
        `total_cards` INT NOT NULL DEFAULT 0,
        `departed` TINYINT(1) NOT NULL DEFAULT 0,
        `departed_at` DATETIME DEFAULT NULL,
        `delivered` INT NOT NULL DEFAULT 0,
        `completed` TINYINT(1) NOT NULL DEFAULT 0,
        `completed_at` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`delivery_day_id`) REFERENCES `delivery_days`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. Create delivery_updates table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `delivery_updates` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `ward_id` INT NOT NULL,
        `previous_count` INT NOT NULL DEFAULT 0,
        `new_count` INT NOT NULL DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`ward_id`) REFERENCES `wards`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 4. Create activity_logs table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `activity_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `delivery_day_id` INT NOT NULL,
        `ward_name` VARCHAR(150) DEFAULT NULL,
        `action` VARCHAR(100) DEFAULT NULL,
        `action_type` VARCHAR(100) DEFAULT NULL,
        `details` TEXT DEFAULT NULL,
        `message` TEXT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`delivery_day_id`) REFERENCES `delivery_days`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 5. Create daily_report_logs table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `daily_report_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `delivery_day_id` INT NOT NULL,
        `report_date` DATE NOT NULL,
        `recipients` TEXT NOT NULL,
        `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `unique_day_report` (`delivery_day_id`, `report_date`),
        FOREIGN KEY (`delivery_day_id`) REFERENCES `delivery_days`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Dynamic Column Migration Helper
    $addColIfMissing = function($table, $column, $definition) use ($pdo) {
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
            if (!$cols || $cols->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition};");
            }
        } catch (Exception $e) {
            // Ignore column already exists
        }
    };

    // Ensure wards table has all columns
    $addColIfMissing('wards', 'reg_info', 'VARCHAR(255) DEFAULT NULL');
    $addColIfMissing('wards', 'pkg_info', 'VARCHAR(255) DEFAULT NULL');
    $addColIfMissing('wards', 'reg_from', 'VARCHAR(255) DEFAULT NULL');
    $addColIfMissing('wards', 'reg_to', 'VARCHAR(255) DEFAULT NULL');
    $addColIfMissing('wards', 'pkg_from', 'VARCHAR(255) DEFAULT NULL');
    $addColIfMissing('wards', 'pkg_to', 'VARCHAR(255) DEFAULT NULL');
    $addColIfMissing('wards', 'total_cards', 'INT NOT NULL DEFAULT 0');
    $addColIfMissing('wards', 'departed', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColIfMissing('wards', 'departed_at', 'DATETIME DEFAULT NULL');
    $addColIfMissing('wards', 'delivered', 'INT NOT NULL DEFAULT 0');
    $addColIfMissing('wards', 'completed', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColIfMissing('wards', 'completed_at', 'DATETIME DEFAULT NULL');

    // Ensure delivery_days table has all columns
    $addColIfMissing('delivery_days', 'file_name', 'VARCHAR(255) DEFAULT NULL');
    $addColIfMissing('delivery_days', 'filename', 'VARCHAR(255) DEFAULT NULL');
    $addColIfMissing('delivery_days', 'total_wards', 'INT NOT NULL DEFAULT 0');
    $addColIfMissing('delivery_days', 'total_cards', 'INT NOT NULL DEFAULT 0');
    $addColIfMissing('delivery_days', 'status', "ENUM('active', 'archived') NOT NULL DEFAULT 'active'");

    // Ensure activity_logs table has all columns
    $addColIfMissing('activity_logs', 'action', 'VARCHAR(100) DEFAULT NULL');
    $addColIfMissing('activity_logs', 'action_type', 'VARCHAR(100) DEFAULT NULL');
    $addColIfMissing('activity_logs', 'details', 'TEXT DEFAULT NULL');
    $addColIfMissing('activity_logs', 'message', 'TEXT DEFAULT NULL');

    // Ensure nullability for ward_name across tables
    try {
        $pdo->exec("ALTER TABLE `wards` MODIFY COLUMN `ward_name` VARCHAR(150) NOT NULL DEFAULT 'Unknown Ward';");
        $pdo->exec("ALTER TABLE `activity_logs` MODIFY COLUMN `ward_name` VARCHAR(150) DEFAULT NULL;");
    } catch (Exception $e) {}
}

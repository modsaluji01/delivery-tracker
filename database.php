<?php
// database.php - XAMPP MySQL Database Connection Handler

define('DB_HOST', 'localhost');
define('DB_NAME', 'delivery_tracker');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns PDO Database Instance
 * Automatically creates database and tables if missing.
 */
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        // Connect to MySQL server first
        $dsnNoDb = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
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
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

        // Ensure Tables Exist
        ensureTablesExist($pdo);

        return $pdo;
    } catch (PDOException $e) {
        error_log("Database Connection Error: " . $e->getMessage());
        throw new Exception("Database Connection Error: " . $e->getMessage());
    }
}

/**
 * Ensures required database tables are initialized
 */
function ensureTablesExist($pdo) {
    $schemaFile = __DIR__ . '/database/schema.sql';
    if (file_exists($schemaFile)) {
        $sql = file_get_contents($schemaFile);
        if ($sql) {
            $pdo->exec($sql);
        }
    }
}

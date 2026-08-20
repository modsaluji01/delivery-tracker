<?php
// api/reset_all_data.php
header('Content-Type: application/json');
require_once __DIR__ . '/../functions.php';

try {
    $pdo = getDBConnection();

    // Disable foreign key checks for clean table truncation
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE daily_report_logs;");
    $pdo->exec("TRUNCATE TABLE activity_logs;");
    $pdo->exec("TRUNCATE TABLE delivery_updates;");
    $pdo->exec("TRUNCATE TABLE wards;");
    $pdo->exec("TRUNCATE TABLE delivery_days;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    echo json_encode([
        'success' => true,
        'message' => 'All delivery tracker data has been reset successfully.'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Failed to reset database: ' . $e->getMessage()
    ]);
}

<?php
// api/dashboard_data.php
header('Content-Type: application/json');
require_once __DIR__ . '/../functions.php';

try {
    $dayId = isset($_GET['dayId']) && !empty($_GET['dayId']) ? (int)$_GET['dayId'] : null;
    $data = getDashboardData($dayId);
    echo json_encode(array_merge(['success' => true], $data));
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

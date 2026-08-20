<?php
// api/update_departure.php
header('Content-Type: application/json');
require_once __DIR__ . '/../functions.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $wardId = isset($input['wardId']) ? (int)$input['wardId'] : 0;
    $value = isset($input['value']) ? (bool)$input['value'] : false;

    if (!$wardId) {
        echo json_encode(['success' => false, 'error' => 'Invalid ward ID']);
        exit;
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM wards WHERE id = ?");
    $stmt->execute([$wardId]);
    $ward = $stmt->fetch();

    if (!$ward) {
        echo json_encode(['success' => false, 'error' => 'Ward not found']);
        exit;
    }

    $departedAt = $value ? date('Y-m-d H:i:s') : null;
    $completed = $value ? $ward['completed'] : 0; // If un-departing, preserve or reset completion
    $completedAt = $value ? $ward['completed_at'] : null;

    $updateStmt = $pdo->prepare("UPDATE wards SET departed = ?, departed_at = ?, completed = ?, completed_at = ? WHERE id = ?");
    $updateStmt->execute([$value ? 1 : 0, $departedAt, $completed, $completedAt, $wardId]);

    $action = $value ? 'departed_office' : 'canceled_departure';
    $details = $value 
        ? "Ward '{$ward['ward_name']}' marked as Departed from Office" 
        : "Ward '{$ward['ward_name']}' departure status reset to Not Departed";

    logActivity($pdo, $ward['delivery_day_id'], $ward['ward_name'], $action, $details);

    echo json_encode([
        'success' => true,
        'message' => $value ? "Departed from Office recorded for {$ward['ward_name']}" : "Departure reset for {$ward['ward_name']}"
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

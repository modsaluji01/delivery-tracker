<?php
// api/update_completion.php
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

    if ((int)$ward['departed'] === 0) {
        echo json_encode(['success' => false, 'error' => 'Ward must be marked as "Departed from Office" before marking Delivery Completed.']);
        exit;
    }

    $completedAt = $value ? date('Y-m-d H:i:s') : null;

    $updateStmt = $pdo->prepare("UPDATE wards SET completed = ?, completed_at = ? WHERE id = ?");
    $updateStmt->execute([$value ? 1 : 0, $completedAt, $wardId]);

    $action = $value ? 'completed_delivery' : 'reopened_delivery';
    $details = $value 
        ? "Ward '{$ward['ward_name']}' delivery marked as COMPLETED" 
        : "Ward '{$ward['ward_name']}' delivery reopened";

    logActivity($pdo, $ward['delivery_day_id'], $ward['ward_name'], $action, $details);

    echo json_encode([
        'success' => true,
        'message' => $value ? "Delivery Completed for {$ward['ward_name']}." : "Delivery reopened for {$ward['ward_name']}."
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

<?php
// api/update_delivery.php
header('Content-Type: application/json');
require_once __DIR__ . '/../functions.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $wardId = isset($input['wardId']) ? (int)$input['wardId'] : 0;
    $count = isset($input['value']) ? (int)$input['value'] : 0;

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
        echo json_encode(['success' => false, 'error' => 'Ward must be marked as "Departed from Office" before updating delivered count.']);
        exit;
    }

    if ($count < 0) {
        echo json_encode(['success' => false, 'error' => 'Delivered count cannot be negative']);
        exit;
    }

    if ($count > (int)$ward['total_cards']) {
        echo json_encode(['success' => false, 'error' => "Delivered count ($count) cannot exceed total cards ({$ward['total_cards']})."]);
        exit;
    }

    $prevCount = (int)$ward['delivered'];

    // Update Ward
    $updateStmt = $pdo->prepare("UPDATE wards SET delivered = ? WHERE id = ?");
    $updateStmt->execute([$count, $wardId]);

    // Record Delivery Update History
    $historyStmt = $pdo->prepare("INSERT INTO delivery_updates (ward_id, previous_count, new_count) VALUES (?, ?, ?)");
    $historyStmt->execute([$wardId, $prevCount, $count]);

    // Log Activity
    $action = 'updated_delivered';
    $details = "Ward '{$ward['ward_name']}' delivered count updated: {$prevCount} -> {$count} (Total: {$ward['total_cards']})";
    logActivity($pdo, $ward['delivery_day_id'], $ward['ward_name'], $action, $details);

    echo json_encode([
        'success' => true,
        'message' => "Delivered count for {$ward['ward_name']} updated to {$count}."
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

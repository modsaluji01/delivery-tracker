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

    $totalCards = (int)$ward['total_cards'];
    if ($count > $totalCards) {
        echo json_encode(['success' => false, 'error' => "Delivered count ($count) cannot exceed total cards ({$totalCards})."]);
        exit;
    }

    $prevCount = (int)$ward['delivered'];
    $isNowComplete = ($count === $totalCards);
    $completedAt = $isNowComplete ? date('Y-m-d H:i:s') : null;

    // Update Ward
    $updateStmt = $pdo->prepare("UPDATE wards SET delivered = ?, completed = ?, completed_at = ? WHERE id = ?");
    $updateStmt->execute([$count, $isNowComplete ? 1 : 0, $completedAt, $wardId]);

    // Record Delivery Update History
    $historyStmt = $pdo->prepare("INSERT INTO delivery_updates (ward_id, previous_count, new_count) VALUES (?, ?, ?)");
    $historyStmt->execute([$wardId, $prevCount, $count]);

    // Log Activity
    $action = $isNowComplete ? 'completed_delivery' : 'updated_delivered';
    $details = "Ward '{$ward['ward_name']}' delivered count updated: {$prevCount} -> {$count} (Total: {$totalCards})";
    logActivity($pdo, $ward['delivery_day_id'], $ward['ward_name'], $action, $details);

    echo json_encode([
        'success' => true,
        'message' => "Delivered count for {$ward['ward_name']} updated to {$count}."
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

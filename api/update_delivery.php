<?php
// api/update_delivery.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Invalid request method'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$wardId    = isset($input['ward_id'])   ? intval($input['ward_id'])   : 0;
$delivered = isset($input['delivered']) ? intval($input['delivered']) : -1;

if (!$wardId || $delivered < 0) {
    json_response(['success' => false, 'error' => 'Valid Ward ID and Delivered count (>= 0) are required.'], 400);
}

$pdo = get_db_connection();

$stmt = $pdo->prepare("SELECT * FROM wards WHERE id = ?");
$stmt->execute([$wardId]);
$ward = $stmt->fetch();

if (!$ward) {
    json_response(['success' => false, 'error' => 'Ward not found'], 404);
}

// Sequential Workflow Enforcement: Ward MUST be marked as Departed before updating delivered count!
if (!$ward['departed']) {
    json_response([
        'success' => false,
        'error'   => "Sequential Workflow Error: Cannot update delivered count for '{$ward['ward_name']}' before marking 'Departed from Office'."
    ], 400);
}

$totalCards = (int)$ward['total_cards'];
$oldDelivered = (int)$ward['delivered'];

// Validation: Delivered <= Total Cards
if ($delivered > $totalCards) {
    json_response([
        'success' => false,
        'error'   => "Delivered count ({$delivered}) cannot exceed Total Cards ({$totalCards}) for {$ward['ward_name']}."
    ], 400);
}

$updateStmt = $pdo->prepare("UPDATE wards SET delivered = ? WHERE id = ?");
$updateStmt->execute([$delivered, $wardId]);

$pending  = max(0, $totalCards - $delivered);
$progress = $totalCards > 0 ? round(($delivered / $totalCards) * 100, 1) : 0;
$readyForCompletion = ($delivered === $totalCards && !$ward['completed']);

log_activity(
    $pdo,
    $ward['delivery_day_id'],
    $ward['id'],
    $ward['ward_name'],
    'delivered_update',
    (string)$oldDelivered,
    (string)$delivered,
    "{$ward['ward_name']} Delivered count changed {$oldDelivered} → {$delivered}"
);

json_response([
    'success'              => true,
    'ward_id'              => $wardId,
    'delivered'            => $delivered,
    'pending'              => $pending,
    'progress'             => min(100, $progress),
    'ready_for_completion' => $readyForCompletion,
    'message'              => "Updated delivered count to {$delivered} for {$ward['ward_name']}."
]);

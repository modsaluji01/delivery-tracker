<?php
// api/update_completion.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Invalid request method'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$wardId    = isset($input['ward_id'])   ? intval($input['ward_id'])   : 0;
$completed = isset($input['completed']) ? ($input['completed'] ? 1 : 0) : 0;

if (!$wardId) {
    json_response(['success' => false, 'error' => 'Ward ID is required'], 400);
}

$pdo = get_db_connection();

$stmt = $pdo->prepare("SELECT * FROM wards WHERE id = ?");
$stmt->execute([$wardId]);
$ward = $stmt->fetch();

if (!$ward) {
    json_response(['success' => false, 'error' => 'Ward not found'], 404);
}

// Sequential Workflow Enforcement: Ward MUST be marked as Departed before marking completion!
if ($completed && !$ward['departed']) {
    json_response([
        'success' => false,
        'error'   => "Sequential Workflow Error: Cannot mark delivery completed for '{$ward['ward_name']}' before marking 'Departed from Office'."
    ], 400);
}

$completedAt = $completed ? date('Y-m-d H:i:s') : null;

$updateStmt = $pdo->prepare("UPDATE wards SET completed = ?, completed_at = ? WHERE id = ?");
$updateStmt->execute([$completed, $completedAt, $wardId]);

$statusText = $completed ? "Delivery Completed" : "Delivery Marked Incomplete";
log_activity(
    $pdo,
    $ward['delivery_day_id'],
    $ward['id'],
    $ward['ward_name'],
    'completed',
    $ward['completed'] ? 'Completed' : 'Pending',
    $completed ? 'Completed' : 'Pending',
    "{$ward['ward_name']} - {$statusText}"
);

json_response([
    'success'      => true,
    'ward_id'      => $wardId,
    'completed'    => $completed,
    'completed_at' => $completedAt ? date('h:i A', strtotime($completedAt)) : null,
    'message'      => "{$ward['ward_name']} {$statusText}."
]);

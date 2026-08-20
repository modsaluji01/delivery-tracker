<?php
// api/update_departure.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Invalid request method'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$wardId   = isset($input['ward_id'])  ? intval($input['ward_id'])  : 0;
$departed = isset($input['departed']) ? ($input['departed'] ? 1 : 0) : 0;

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

$departedAt = $departed ? date('Y-m-d H:i:s') : null;

$updateStmt = $pdo->prepare("UPDATE wards SET departed = ?, departed_at = ? WHERE id = ?");
$updateStmt->execute([$departed, $departedAt, $wardId]);

$statusText = $departed ? "Departed from Office" : "Marked Not Departed";
log_activity(
    $pdo,
    $ward['delivery_day_id'],
    $ward['id'],
    $ward['ward_name'],
    'departed',
    $ward['departed'] ? 'Departed' : 'Not Departed',
    $departed ? 'Departed' : 'Not Departed',
    "{$ward['ward_name']} - {$statusText}"
);

json_response([
    'success'     => true,
    'ward_id'     => $wardId,
    'departed'    => $departed,
    'departed_at' => $departedAt ? date('h:i A', strtotime($departedAt)) : null,
    'message'     => "{$ward['ward_name']} status updated to {$statusText}."
]);

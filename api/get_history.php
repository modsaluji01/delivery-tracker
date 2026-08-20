<?php
// api/get_history.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = get_db_connection();

$stmt = $pdo->query("
    SELECT id, delivery_date, filename, total_wards, total_cards, created_at 
    FROM delivery_days 
    ORDER BY delivery_date DESC, id DESC
");
$days = $stmt->fetchAll();

$formattedDays = [];
foreach ($days as $d) {
    $formattedDays[] = [
        'id'            => (int)$d['id'],
        'delivery_date' => date('d M Y', strtotime($d['delivery_date'])),
        'raw_date'      => $d['delivery_date'],
        'filename'      => $d['filename'],
        'total_wards'   => (int)$d['total_wards'],
        'total_cards'   => (int)$d['total_cards'],
        'created_at'    => date('h:i A', strtotime($d['created_at']))
    ];
}

json_response([
    'success' => true,
    'days'    => $formattedDays
]);

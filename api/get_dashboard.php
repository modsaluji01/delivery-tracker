<?php
// api/get_dashboard.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = get_db_connection();

$dayId = isset($_GET['day_id']) ? intval($_GET['day_id']) : null;
$date  = isset($_GET['date'])   ? sanitize_input($_GET['date'])  : null;

// Find requested or latest delivery day
if ($dayId) {
    $stmt = $pdo->prepare("SELECT * FROM delivery_days WHERE id = ?");
    $stmt->execute([$dayId]);
    $deliveryDay = $stmt->fetch();
} elseif ($date) {
    $stmt = $pdo->prepare("SELECT * FROM delivery_days WHERE delivery_date = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$date]);
    $deliveryDay = $stmt->fetch();
} else {
    $stmt = $pdo->query("SELECT * FROM delivery_days ORDER BY id DESC LIMIT 1");
    $deliveryDay = $stmt->fetch();
}

// Fetch all available delivery days for dropdown date selection
$daysStmt = $pdo->query("SELECT id, delivery_date, filename, created_at FROM delivery_days ORDER BY id DESC");
$availableDays = $daysStmt->fetchAll();

if (!$deliveryDay) {
    json_response([
        'success' => true,
        'has_data' => false,
        'available_days' => $availableDays,
        'message' => 'No delivery tracking data uploaded yet.'
    ]);
}

$currentDayId = $deliveryDay['id'];

// Fetch Wards
$wardStmt = $pdo->prepare("SELECT * FROM wards WHERE delivery_day_id = ? ORDER BY id ASC");
$wardStmt->execute([$currentDayId]);
$rawWards = $wardStmt->fetchAll();

$wards = [];
$departedCount = 0;
$completedCount = 0;
$totalDelivered = 0;

foreach ($rawWards as $w) {
    $totalCards = (int)$w['total_cards'];
    $delivered  = (int)$w['delivered'];
    $pending    = max(0, $totalCards - $delivered);
    $progress   = $totalCards > 0 ? round(($delivered / $totalCards) * 100, 1) : 0;
    
    if ($w['departed'])  $departedCount++;
    if ($w['completed']) $completedCount++;
    $totalDelivered += $delivered;

    $wards[] = [
        'id'                   => (int)$w['id'],
        'ward_name'            => $w['ward_name'],
        'total_cards'          => $totalCards,
        'reg_from'             => $w['reg_from'],
        'reg_to'               => $w['reg_to'],
        'pkg_from'             => $w['pkg_from'],
        'pkg_to'               => $w['pkg_to'],
        'departed'             => (int)$w['departed'],
        'departed_at'          => $w['departed_at'] ? date('h:i A', strtotime($w['departed_at'])) : null,
        'delivered'            => $delivered,
        'pending'              => $pending,
        'progress'             => min(100, $progress),
        'completed'            => (int)$w['completed'],
        'completed_at'         => $w['completed_at'] ? date('h:i A', strtotime($w['completed_at'])) : null,
        'ready_for_completion' => ($delivered === $totalCards && !$w['completed']),
        'updated_at'           => $w['updated_at']
    ];
}

$totalWards = count($wards);
$totalCards = (int)$deliveryDay['total_cards'];
$totalPending = max(0, $totalCards - $totalDelivered);
$overallProgress = $totalCards > 0 ? round(($totalDelivered / $totalCards) * 100, 1) : 0;

// Fetch Recent Activity Logs
$logStmt = $pdo->prepare("SELECT * FROM activity_logs WHERE delivery_day_id = ? ORDER BY id DESC LIMIT 20");
$logStmt->execute([$currentDayId]);
$rawLogs = $logStmt->fetchAll();

$activityLogs = [];
foreach ($rawLogs as $l) {
    $activityLogs[] = [
        'id'          => (int)$l['id'],
        'ward_name'   => $l['ward_name'],
        'action_type' => $l['action_type'],
        'message'     => $l['message'],
        'time'        => date('h:i A', strtotime($l['created_at']))
    ];
}

json_response([
    'success'  => true,
    'has_data' => true,
    'delivery_day' => [
        'id'            => (int)$deliveryDay['id'],
        'delivery_date' => date('d M Y', strtotime($deliveryDay['delivery_date'])),
        'raw_date'      => $deliveryDay['delivery_date'],
        'filename'      => $deliveryDay['filename'],
        'created_at'    => date('h:i A', strtotime($deliveryDay['created_at']))
    ],
    'summary' => [
        'total_wards'      => $totalWards,
        'total_cards'      => $totalCards,
        'departed'         => $departedCount,
        'completed'        => $completedCount,
        'delivered'        => $totalDelivered,
        'pending'          => $totalPending,
        'overall_progress' => min(100, $overallProgress)
    ],
    'wards'          => $wards,
    'activity_logs'  => $activityLogs,
    'available_days' => $availableDays
]);

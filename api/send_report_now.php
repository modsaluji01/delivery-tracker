<?php
// api/send_report_now.php
// Endpoint for sending on-demand delivery report to a custom recipient email address

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$customEmail = isset($input['recipient_email']) ? trim($input['recipient_email']) : '';

if (!empty($customEmail)) {
    $_GET['custom_email'] = $customEmail;
}

// Execute report generation and mail dispatch
require_once __DIR__ . '/../cron/send_daily_report.php';

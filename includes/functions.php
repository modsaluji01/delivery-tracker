<?php
// includes/functions.php

function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function sanitize_input($data) {
    if (is_string($data)) {
        return trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
    }
    return $data;
}

function log_activity($pdo, $delivery_day_id, $ward_id, $ward_name, $action_type, $old_val = null, $new_val = null, $message = '') {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (delivery_day_id, ward_id, ward_name, action_type, old_value, new_value, message, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $delivery_day_id,
            $ward_id,
            $ward_name,
            $action_type,
            $old_val,
            $new_val,
            $message
        ]);
    } catch (Exception $e) {
        // Silently handle log errors to avoid blocking main workflow
    }
}

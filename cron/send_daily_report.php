<?php
// cron/send_daily_report.php
// On-Demand & EOD Operations Email Report System

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/SMTPMailer.php';
$emailConfig = require __DIR__ . '/../config/email.php';

$pdo = get_db_connection();

// Fetch latest delivery day (or specific day if passed)
$dayIdParam = isset($_GET['day_id']) ? intval($_GET['day_id']) : 0;
if ($dayIdParam > 0) {
    $stmt = $pdo->prepare("SELECT * FROM delivery_days WHERE id = ?");
    $stmt->execute([$dayIdParam]);
    $deliveryDay = $stmt->fetch();
} else {
    $stmt = $pdo->query("SELECT * FROM delivery_days ORDER BY id DESC LIMIT 1");
    $deliveryDay = $stmt->fetch();
}

if (!$deliveryDay) {
    if (php_sapi_name() === 'cli') {
        echo "NO_DATA: No delivery tracking day found for report.\n";
        exit;
    } else {
        json_response(['success' => false, 'error' => 'No delivery tracking data found.'], 404);
    }
}

$dayId = $deliveryDay['id'];
$dateFormatted = date('d M Y', strtotime($deliveryDay['delivery_date']));

// Fetch Ward Data
$wardStmt = $pdo->prepare("SELECT * FROM wards WHERE delivery_day_id = ? ORDER BY id ASC");
$wardStmt->execute([$dayId]);
$wards = $wardStmt->fetchAll();

$totalWards     = count($wards);
$totalCards     = (int)$deliveryDay['total_cards'];
$departedWards  = 0;
$completedWards = 0;
$totalDelivered = 0;

$wardRowsHtml = '';

foreach ($wards as $w) {
    $cards     = (int)$w['total_cards'];
    $delivered = (int)$w['delivered'];
    $pending   = max(0, $cards - $delivered);
    $progress  = $cards > 0 ? round(($delivered / $cards) * 100, 1) : 0;

    if ($w['departed'])  $departedWards++;
    if ($w['completed']) $completedWards++;
    $totalDelivered += $delivered;

    $depStatus  = $w['departed']  ? "☑ Departed (" . ($w['departed_at']  ? date('h:i A', strtotime($w['departed_at']))  : '') . ")" : "☐ Not Departed";
    $compStatus = $w['completed'] ? "☑ Completed (" . ($w['completed_at'] ? date('h:i A', strtotime($w['completed_at'])) : '') . ")" : "☐ Pending";

    $rowBg = $w['completed'] ? '#ecfdf5' : ($w['departed'] ? '#ffffff' : '#f8fafc');

    $wardRowsHtml .= "
    <tr style='background-color: {$rowBg}; border-bottom: 1px solid #e2e8f0;'>
        <td style='padding: 10px; font-weight: bold; color: #0f172a;'>{$w['ward_name']}</td>
        <td style='padding: 10px; text-align: center;'>{$cards}</td>
        <td style='padding: 10px; text-align: center; color: #047857;'>{$depStatus}</td>
        <td style='padding: 10px; text-align: center; font-weight: bold;'>{$delivered}</td>
        <td style='padding: 10px; text-align: center; color: #b45309;'>{$pending}</td>
        <td style='padding: 10px; text-align: center; font-weight: bold;'>{$progress}%</td>
        <td style='padding: 10px; text-align: center; color: #047857;'>{$compStatus}</td>
    </tr>";
}

$totalPending = max(0, $totalCards - $totalDelivered);
$overallProgress = $totalCards > 0 ? round(($totalDelivered / $totalCards) * 100, 1) : 0;

// Build Professional HTML Email Body
$htmlBody = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='utf-8'>
    <title>Delivery Operations Report - {$dateFormatted}</title>
</head>
<body style='font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 20px;'>
    <div style='max-width: 800px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);'>
        
        <!-- Header -->
        <div style='border-bottom: 2px solid #2563eb; padding-bottom: 15px; margin-bottom: 25px;'>
            <h1 style='margin: 0; color: #0f172a; font-size: 24px;'>Delivery Operations Report</h1>
            <div style='font-size: 14px; color: #64748b; margin-top: 5px;'>Operations Summary &bull; <strong>{$dateFormatted}</strong></div>
        </div>

        <!-- Summary Metrics Table -->
        <table style='width: 100%; border-collapse: collapse; margin-bottom: 30px; background-color: #f1f5f9; border-radius: 8px;'>
            <tr>
                <td style='padding: 15px; text-align: center; width: 25%;'>
                    <div style='font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;'>Total Wards</div>
                    <div style='font-size: 22px; font-weight: bold; color: #0f172a; margin-top: 4px;'>{$totalWards}</div>
                </td>
                <td style='padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;'>
                    <div style='font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;'>Total Cards</div>
                    <div style='font-size: 22px; font-weight: bold; color: #0f172a; margin-top: 4px;'>{$totalCards}</div>
                </td>
                <td style='padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;'>
                    <div style='font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;'>Departed Wards</div>
                    <div style='font-size: 22px; font-weight: bold; color: #2563eb; margin-top: 4px;'>{$departedWards}</div>
                </td>
                <td style='padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;'>
                    <div style='font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;'>Completed Wards</div>
                    <div style='font-size: 22px; font-weight: bold; color: #10b981; margin-top: 4px;'>{$completedWards}</div>
                </td>
            </tr>
            <tr style='border-top: 1px solid #cbd5e1;'>
                <td style='padding: 15px; text-align: center;'>
                    <div style='font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;'>Total Delivered</div>
                    <div style='font-size: 22px; font-weight: bold; color: #10b981; margin-top: 4px;'>{$totalDelivered}</div>
                </td>
                <td style='padding: 15px; text-align: center; border-left: 1px solid #cbd5e1;'>
                    <div style='font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;'>Total Pending</div>
                    <div style='font-size: 22px; font-weight: bold; color: #b45309; margin-top: 4px;'>{$totalPending}</div>
                </td>
                <td colspan='2' style='padding: 15px; text-align: center; border-left: 1px solid #cbd5e1;'>
                    <div style='font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;'>Overall Progress</div>
                    <div style='font-size: 24px; font-weight: bold; color: #2563eb; margin-top: 4px;'>{$overallProgress}%</div>
                </td>
            </tr>
        </table>

        <!-- Ward-wise Detail Table -->
        <h3 style='margin-bottom: 12px; color: #0f172a;'>Ward-Wise Delivery Breakdown</h3>
        <table style='width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 25px;'>
            <thead>
                <tr style='background-color: #0f172a; color: #ffffff;'>
                    <th style='padding: 10px; text-align: left;'>WARD</th>
                    <th style='padding: 10px; text-align: center;'>CARDS</th>
                    <th style='padding: 10px; text-align: center;'>DEPARTED</th>
                    <th style='padding: 10px; text-align: center;'>DELIVERED</th>
                    <th style='padding: 10px; text-align: center;'>PENDING</th>
                    <th style='padding: 10px; text-align: center;'>PROGRESS</th>
                    <th style='padding: 10px; text-align: center;'>STATUS</th>
                </tr>
            </thead>
            <tbody>
                {$wardRowsHtml}
            </tbody>
        </table>

        <!-- Footer -->
        <div style='border-top: 1px solid #e2e8f0; padding-top: 15px; font-size: 12px; color: #94a3b8; text-align: center;'>
            Delivery Operations Report generated by <strong>Delivery Tracker</strong>.
        </div>
    </div>
</body>
</html>
";

// Save a copy of the report locally in reports/ folder
$reportsDir = __DIR__ . '/../reports/';
if (!is_dir($reportsDir)) {
    mkdir($reportsDir, 0755, true);
}
$reportFileName = "Daily_Report_" . date('Y-m-d') . ".html";
file_put_contents($reportsDir . $reportFileName, $htmlBody);

// Determine Recipient Email Addresses
$customEmail = isset($_GET['custom_email']) ? trim($_GET['custom_email']) : '';
if (!empty($customEmail)) {
    $recipients = array_map('trim', preg_split('/[,;]+/', $customEmail));
    $recipients = array_filter($recipients, function($e) { return filter_var($e, FILTER_VALIDATE_EMAIL); });
}

if (empty($recipients)) {
    $recipients = $emailConfig['recipients'];
}

$subject   = "Delivery Operations Report - {$dateFormatted}";
$fromEmail = $emailConfig['from_email'];
$fromName  = $emailConfig['from_name'];

$emailsSent = 0;
$smtpError = null;

if (!empty($emailConfig['mode']) && $emailConfig['mode'] === 'smtp' && !empty($emailConfig['smtp']['host'])) {
    $smtp = $emailConfig['smtp'];
    $mailer = new SMTPMailer($smtp['host'], $smtp['port'], $smtp['username'], $smtp['password'], $smtp['encryption']);
    foreach ($recipients as $recipient) {
        $result = $mailer->send($fromEmail, $fromName, $recipient, $subject, $htmlBody);
        if ($result['success']) {
            $emailsSent++;
        } else {
            $smtpError = $result['error'];
        }
    }
} else {
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$fromName} <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$fromEmail}\r\n";
    $headers .= "X-Mailer: DeliveryTracker-PHP/" . phpversion() . "\r\n";

    foreach ($recipients as $recipient) {
        if (@mail($recipient, $subject, $htmlBody, $headers)) {
            $emailsSent++;
        }
    }
}

// Log activity in database
log_activity(
    $pdo,
    $dayId,
    null,
    'SYSTEM',
    'email_report',
    null,
    $reportFileName,
    "Operations Report trigger for " . implode(', ', $recipients) . " (Sent: {$emailsSent})"
);

if ($emailsSent > 0) {
    $outputMessage = "Operations report successfully sent to " . implode(', ', $recipients) . ".";
    if (php_sapi_name() === 'cli') {
        echo "SUCCESS: " . $outputMessage . "\n";
    } else {
        json_response([
            'success'     => true,
            'message'     => $outputMessage,
            'recipients'  => $recipients,
            'report_file' => $reportFileName,
            'emails_sent' => $emailsSent,
            'summary'     => [
                'total_wards'      => $totalWards,
                'completed_wards'  => $completedWards,
                'total_cards'      => $totalCards,
                'total_delivered'  => $totalDelivered,
                'overall_progress' => $overallProgress
            ]
        ]);
    }
} else {
    $failMsg = "Email sending failed! " . ($smtpError ?: "Make sure PHP mail or SMTP credentials are properly configured.");
    if (php_sapi_name() === 'cli') {
        echo "ERROR: " . $failMsg . "\n";
    } else {
        json_response([
            'success'     => false,
            'error'       => $failMsg,
            'smtp_notice' => $smtpError,
            'recipients'  => $recipients
        ], 500);
    }
}

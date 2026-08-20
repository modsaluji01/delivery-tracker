<?php
// cron/daily_report.php - 10:00 PM Automated Daily Delivery Operations Email Report

require_once __DIR__ . '/../functions.php';

// Email Configuration
define('LEADER_EMAIL', 'mohammed.saluji24@sakec.ac.in');
define('FOUNDER_EMAIL', 'mohammed.saluji24@sakec.ac.in');
define('FROM_EMAIL', 'reports@deliverytracker.com');

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();
    
    // Get specified day or today's active delivery day
    $dayId = isset($_GET['dayId']) ? (int)$_GET['dayId'] : null;
    $data = getDashboardData($dayId);

    if (!$data['hasData'] || !$data['deliveryDay']) {
        echo json_encode(['success' => false, 'error' => 'No active delivery run data available for report dispatch.']);
        exit;
    }

    $day = $data['deliveryDay'];
    $summary = $data['summary'];
    $wards = $data['wards'];
    $todayDate = date('Y-m-d');

    // Duplicate Check
    $checkStmt = $pdo->prepare("SELECT id FROM daily_report_logs WHERE delivery_day_id = ? AND report_date = ?");
    $checkStmt->execute([$day['id'], $todayDate]);
    if ($checkStmt->fetch() && !isset($_GET['force'])) {
        echo json_encode(['success' => false, 'error' => 'Automated report has already been sent for today.']);
        exit;
    }

    $formattedDate = date('d F Y', strtotime($day['delivery_date']));
    $recipients = LEADER_EMAIL . ', ' . FOUNDER_EMAIL;

    // Generate HTML Report
    $htmlContent = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <title>DAILY DELIVERY REPORT - {$formattedDate}</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; background: #f8fafc; margin: 0; padding: 20px; }
            .container { max-width: 680px; margin: 0 auto; background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; padding: 30px; }
            .header { border-bottom: 2px solid #2563eb; padding-bottom: 15px; margin-bottom: 20px; }
            .header h2 { margin: 0; color: #0f172a; font-size: 20px; }
            .header p { margin: 5px 0 0 0; color: #64748b; font-size: 13px; }
            .summary-box { background: #f1f5f9; border-radius: 6px; padding: 15px; margin-bottom: 25px; }
            .metric-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 14px; border-bottom: 1px dashed #cbd5e1; }
            .metric-row:last-child { border-bottom: none; font-weight: bold; }
            table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 13px; }
            th { background: #0f172a; color: #ffffff; text-align: left; padding: 10px; }
            td { padding: 9px 10px; border-bottom: 1px solid #e2e8f0; }
            .status-completed { color: #15803d; font-weight: bold; }
            .status-progress { color: #b45309; font-weight: bold; }
            .footer { margin-top: 25px; font-size: 11px; color: #94a3b8; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 15px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>DAILY DELIVERY OPERATIONS REPORT</h2>
                <p>Date: <strong>{$formattedDate}</strong> | File: <strong>{$day['file_name']}</strong></p>
            </div>

            <div class='summary-box'>
                <div class='metric-row'><span>Total Wards:</span> <span>{$summary['totalWards']}</span></div>
                <div class='metric-row'><span>Total Cards:</span> <span>{$summary['totalCards']}</span></div>
                <div class='metric-row'><span>Departed Wards:</span> <span>{$summary['departedWards']}</span></div>
                <div class='metric-row'><span>Completed Wards:</span> <span>{$summary['completedWards']}</span></div>
                <div class='metric-row'><span>Delivered Cards:</span> <span style='color: #2563eb;'>{$summary['totalDelivered']}</span></div>
                <div class='metric-row'><span>Pending Cards:</span> <span style='color: #b45309;'>{$summary['totalPending']}</span></div>
                <div class='metric-row'><span>Overall Progress:</span> <span style='color: #2563eb;'>{$summary['overallProgress']}%</span></div>
            </div>

            <h3>Ward Operations Summary</h3>
            <table>
                <thead>
                    <tr>
                        <th>WARD</th>
                        <th>CARDS</th>
                        <th>DELIVERED</th>
                        <th>PENDING</th>
                        <th>PROGRESS</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>";

    foreach ($wards as $w) {
        $p = (int)$w['total_cards'] - (int)$w['delivered'];
        $prog = (int)$w['total_cards'] > 0 ? round(((int)$w['delivered'] / (int)$w['total_cards']) * 100, 1) : 0;
        $status = (int)$w['completed'] === 1 ? "<span class='status-completed'>Completed</span>" : ((int)$w['departed'] === 1 ? "<span class='status-progress'>In Progress</span>" : "Not Departed");

        $htmlContent .= "
                    <tr>
                        <td><strong>{$w['ward_name']}</strong></td>
                        <td>{$w['total_cards']}</td>
                        <td>{$w['delivered']}</td>
                        <td>{$p}</td>
                        <td>{$prog}%</td>
                        <td>{$status}</td>
                    </tr>";
    }

    $htmlContent .= "
                </tbody>
            </table>

            <div class='footer'>
                Delivery Tracker &bull; Automated End-of-Day Report Generated at 10:00 PM IST
            </div>
        </div>
    </body>
    </html>";

    // Send Email via PHP mail()
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Delivery Tracker <" . FROM_EMAIL . ">" . "\r\n";

    $subject = "DAILY DELIVERY REPORT - " . $formattedDate . " (" . $summary['overallProgress'] . "% Completed)";
    
    // Attempt sending
    @mail(LEADER_EMAIL, $subject, $htmlContent, $headers);
    @mail(FOUNDER_EMAIL, $subject, $htmlContent, $headers);

    // Record Report Log
    $logStmt = $pdo->prepare("INSERT INTO daily_report_logs (delivery_day_id, report_date, recipients, status) VALUES (?, ?, ?, 'sent') ON DUPLICATE KEY UPDATE sent_at = CURRENT_TIMESTAMP");
    $logStmt->execute([$day['id'], $todayDate, $recipients]);

    // Log Activity
    logActivity($pdo, $day['id'], null, 'daily_report_sent', "Daily delivery report sent to {$recipients}");

    echo json_encode([
        'success' => true,
        'message' => "Daily delivery report successfully generated and sent to {$recipients}."
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

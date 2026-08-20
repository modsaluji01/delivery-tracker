<?php
// functions.php - Core Delivery Tracker Helper Functions

require_once __DIR__ . '/database.php';

/**
 * Gets Active or Specified Delivery Day Data with Summary Metrics
 */
function getDashboardData($dayId = null) {
    $pdo = getDBConnection();

    // Get selected day or active day
    if ($dayId) {
        $stmt = $pdo->prepare("SELECT * FROM delivery_days WHERE id = ?");
        $stmt->execute([$dayId]);
        $day = $stmt->fetch();
    } else {
        $stmt = $pdo->query("SELECT * FROM delivery_days WHERE status = 'active' ORDER BY id DESC LIMIT 1");
        $day = $stmt->fetch();
        
        // Fallback to most recent day if no active status
        if (!$day) {
            $stmt = $pdo->query("SELECT * FROM delivery_days ORDER BY id DESC LIMIT 1");
            $day = $stmt->fetch();
        }
    }

    $availableRuns = $pdo->query("SELECT id, delivery_date, file_name, status FROM delivery_days ORDER BY id DESC")->fetchAll();

    if (!$day) {
        return [
            'hasData' => false,
            'deliveryDay' => null,
            'summary' => [
                'totalWards' => 0,
                'totalCards' => 0,
                'departedWards' => 0,
                'inProgressWards' => 0,
                'completedWards' => 0,
                'totalDelivered' => 0,
                'totalPending' => 0,
                'overallProgress' => 0
            ],
            'wards' => [],
            'logs' => [],
            'availableRuns' => $availableRuns
        ];
    }

    // Fetch wards for the day
    $stmtWards = $pdo->prepare("SELECT * FROM wards WHERE delivery_day_id = ? ORDER BY id ASC");
    $stmtWards->execute([$day['id']]);
    $wards = $stmtWards->fetchAll();

    // Fetch activity logs
    $stmtLogs = $pdo->prepare("SELECT * FROM activity_logs WHERE delivery_day_id = ? ORDER BY id DESC LIMIT 50");
    $stmtLogs->execute([$day['id']]);
    $logs = $stmtLogs->fetchAll();

    // Calculate Summary Metrics
    $totalWards = count($wards);
    $totalCards = 0;
    $departedWards = 0;
    $inProgressWards = 0;
    $completedWards = 0;
    $totalDelivered = 0;

    foreach ($wards as $ward) {
        $totalCards += (int)$ward['total_cards'];
        $totalDelivered += (int)$ward['delivered'];

        if ((int)$ward['completed'] === 1) {
            $completedWards++;
        } elseif ((int)$ward['departed'] === 1 && (int)$ward['delivered'] > 0) {
            $inProgressWards++;
        } elseif ((int)$ward['departed'] === 1) {
            $departedWards++;
        }
    }

    $totalPending = max(0, $totalCards - $totalDelivered);
    $overallProgress = $totalCards > 0 ? round(($totalDelivered / $totalCards) * 100, 1) : 0;

    return [
        'hasData' => true,
        'deliveryDay' => $day,
        'summary' => [
            'totalWards' => $totalWards,
            'totalCards' => $totalCards,
            'departedWards' => $departedWards,
            'inProgressWards' => $inProgressWards,
            'completedWards' => $completedWards,
            'totalDelivered' => $totalDelivered,
            'totalPending' => $totalPending,
            'overallProgress' => $overallProgress
        ],
        'wards' => $wards,
        'logs' => $logs,
        'availableRuns' => $availableRuns
    ];
}

/**
 * Log action into activity_logs table
 */
function logActivity($pdo, $deliveryDayId, $wardName, $action, $details) {
    $stmt = $pdo->prepare("INSERT INTO activity_logs (delivery_day_id, ward_name, action, details) VALUES (?, ?, ?, ?)");
    $stmt->execute([$deliveryDayId, $wardName, $action, $details]);
}

/**
 * Pure PHP Excel Parser for .xlsx files (ZipArchive + XML parser)
 */
function parseExcelFilePHP($filePath) {
    $rows = [];
    $zip = new ZipArchive();

    if ($zip->open($filePath) !== TRUE) {
        return false;
    }

    // Shared Strings
    $sharedStrings = [];
    $sharedStringXML = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedStringXML) {
        $xml = simplexml_load_string($sharedStringXML);
        if ($xml) {
            foreach ($xml->si as $val) {
                if (isset($val->t)) {
                    $sharedStrings[] = (string)$val->t;
                } else {
                    $text = '';
                    foreach ($val->r as $r) {
                        $text .= (string)$r->t;
                    }
                    $sharedStrings[] = $text;
                }
            }
        }
    }

    // Sheet 1
    $sheetXML = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();

    if (!$sheetXML) {
        return false;
    }

    $xml = simplexml_load_string($sheetXML);
    if (!$xml) {
        return false;
    }

    foreach ($xml->sheetData->row as $row) {
        $rowCells = [];
        foreach ($row->c as $cell) {
            $attr = $cell->attributes();
            $cellType = (string)$attr['t'];
            $cellValue = (string)$cell->v;

            if ($cellType === 's' && isset($sharedStrings[(int)$cellValue])) {
                $rowCells[] = $sharedStrings[(int)$cellValue];
            } else {
                $rowCells[] = $cellValue;
            }
        }
        if (!empty($rowCells)) {
            $rows[] = $rowCells;
        }
    }

    return $rows;
}

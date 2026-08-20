<?php
// upload.php - Excel Upload & Ward Aggregation Processor

require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
    header('Location: index.php?error=' . urlencode('Please select a valid Excel file to upload.'));
    exit;
}

$file = $_FILES['excel_file'];
$fileName = basename($file['name']);
$tmpPath = $file['tmp_name'];
$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

if ($ext !== 'xlsx' && $ext !== 'xls' && $ext !== 'csv') {
    header('Location: index.php?error=' . urlencode('Unsupported file format. Please upload an Excel (.xlsx or .xls) file.'));
    exit;
}

// Target directory
$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$destPath = $uploadDir . time() . '_' . $fileName;
if (!move_uploaded_file($tmpPath, $destPath)) {
    header('Location: index.php?error=' . urlencode('Failed to save uploaded file.'));
    exit;
}

// Parse Excel rows
$rows = parseExcelFilePHP($destPath);

if (!$rows || count($rows) < 2) {
    header('Location: index.php?error=' . urlencode('Uploaded Excel file is empty or missing data headers.'));
    exit;
}

// Determine Header Column Indices
$headers = array_map(function($h) {
    return strtolower(trim((string)$h));
}, $rows[0]);

$wardColIdx = -1;
$cardColIdx = -1;
$regColIdx = -1;
$pkgColIdx = -1;

foreach ($headers as $idx => $header) {
    if (strpos($header, 'ward') !== false) $wardColIdx = $idx;
    if (strpos($header, 'card') !== false || strpos($header, 'count') !== false || strpos($header, 'total') !== false) $cardColIdx = $idx;
    if (strpos($header, 'reg') !== false) $regColIdx = $idx;
    if (strpos($header, 'pkg') !== false || strpos($header, 'package') !== false || strpos($header, 'box') !== false) $pkgColIdx = $idx;
}

if ($wardColIdx === -1) $wardColIdx = 0;
if ($cardColIdx === -1) $cardColIdx = 1;

$mergedWards = [];
$totalCardsSum = 0;

for ($i = 1; $i < count($rows); $i++) {
    $row = $rows[$i];
    if (empty($row)) continue;

    $rawWardName = isset($row[$wardColIdx]) ? trim((string)$row[$wardColIdx]) : '';
    $rawCardCount = isset($row[$cardColIdx]) ? (int)$row[$cardColIdx] : 0;

    // Ignore empty rows or Total summary rows
    if (empty($rawWardName) || strtolower($rawWardName) === 'total' || strpos(strtolower($rawWardName), 'grand total') !== false) {
        continue;
    }

    $cardCount = max(0, $rawCardCount);
    $regInfo = ($regColIdx !== -1 && isset($row[$regColIdx])) ? trim((string)$row[$regColIdx]) : '';
    $pkgInfo = ($pkgColIdx !== -1 && isset($row[$pkgColIdx])) ? trim((string)$row[$pkgColIdx]) : '';

    $wardKey = strtolower($rawWardName);

    if (isset($mergedWards[$wardKey])) {
        $mergedWards[$wardKey]['total_cards'] += $cardCount;
        if (!empty($regInfo) && strpos($mergedWards[$wardKey]['reg_info'], $regInfo) === false) {
            $mergedWards[$wardKey]['reg_info'] .= ($mergedWards[$wardKey]['reg_info'] ? ' | ' : '') . $regInfo;
        }
        if (!empty($pkgInfo) && strpos($mergedWards[$wardKey]['pkg_info'], $pkgInfo) === false) {
            $mergedWards[$wardKey]['pkg_info'] .= ($mergedWards[$wardKey]['pkg_info'] ? ' | ' : '') . $pkgInfo;
        }
    } else {
        $mergedWards[$wardKey] = [
            'ward_name' => $rawWardName,
            'reg_info' => $regInfo,
            'pkg_info' => $pkgInfo,
            'total_cards' => $cardCount
        ];
    }

    $totalCardsSum += $cardCount;
}

if (empty($mergedWards)) {
    header('Location: index.php?error=' . urlencode('Could not extract valid ward rows from uploaded Excel file.'));
    exit;
}

$pdo = getDBConnection();

try {
    $pdo->beginTransaction();

    // Archive old active runs
    $pdo->exec("UPDATE delivery_days SET status = 'archived' WHERE status = 'active'");

    // Create new Delivery Day
    $todayDate = date('Y-m-d');
    $stmtDay = $pdo->prepare("INSERT INTO delivery_days (delivery_date, file_name, total_cards, status) VALUES (?, ?, ?, 'active')");
    $stmtDay->execute([$todayDate, $fileName, $totalCardsSum]);
    $deliveryDayId = $pdo->lastInsertId();

    // Insert aggregated Wards
    $stmtWard = $pdo->prepare("INSERT INTO wards (delivery_day_id, ward_name, reg_info, pkg_info, total_cards, departed, delivered, completed) VALUES (?, ?, ?, ?, ?, 0, 0, 0)");
    
    foreach ($mergedWards as $ward) {
        $stmtWard->execute([
            $deliveryDayId,
            $ward['ward_name'],
            $ward['reg_info'],
            $ward['pkg_info'],
            $ward['total_cards']
        ]);
    }

    // Log Activity
    logActivity($pdo, $deliveryDayId, null, 'excel_upload', "Uploaded {$fileName} (" . count($mergedWards) . " wards, {$totalCardsSum} total cards)");

    $pdo->commit();

    header('Location: index.php?dayId=' . $deliveryDayId . '&success=' . urlencode("Successfully imported {$fileName} with " . count($mergedWards) . " wards."));
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: index.php?error=' . urlencode('Database error during import: ' . $e->getMessage()));
    exit;
}

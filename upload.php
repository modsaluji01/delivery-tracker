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

if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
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

// Parse Excel rows using SimpleXLSX
$rows = parseExcelFilePHP($destPath);

if (!$rows || count($rows) < 1) {
    header('Location: index.php?error=' . urlencode('Uploaded Excel file is empty or invalid.'));
    exit;
}

// 1. Dynamically locate header row & column indices
$headerRowIdx = -1;
$wardColIdx = -1;
$cardColIdx = -1;
$regFromColIdx = -1;
$regToColIdx = -1;
$pkgFromColIdx = -1;
$pkgToColIdx = -1;

foreach ($rows as $rIdx => $row) {
    if (!is_array($row)) continue;
    
    foreach ($row as $cIdx => $cellVal) {
        $clean = strtolower(trim((string)$cellVal));
        if ($wardColIdx === -1 && ($clean === 'ward' || $clean === 'ward name' || $clean === 'wards')) {
            $wardColIdx = $cIdx;
        }
        if ($cardColIdx === -1 && ($clean === 'cards' || $clean === 'card' || $clean === 'total cards' || $clean === 'cards count' || $clean === 'cards total')) {
            $cardColIdx = $cIdx;
        }
        if ($regFromColIdx === -1 && (str_contains($clean, 'from reg') || str_contains($clean, 'reg from'))) {
            $regFromColIdx = $cIdx;
        }
        if ($regToColIdx === -1 && (str_contains($clean, 'to reg') || str_contains($clean, 'reg to'))) {
            $regToColIdx = $cIdx;
        }
        if ($pkgFromColIdx === -1 && (str_contains($clean, 'from pkg') || str_contains($clean, 'pkg from'))) {
            $pkgFromColIdx = $cIdx;
        }
        if ($pkgToColIdx === -1 && (str_contains($clean, 'to pkg') || str_contains($clean, 'pkg to'))) {
            $pkgToColIdx = $cIdx;
        }
    }

    if ($wardColIdx !== -1 && $cardColIdx !== -1) {
        $headerRowIdx = $rIdx;
        break;
    }
}

// Fallback search if exact match wasn't found
if ($headerRowIdx === -1) {
    foreach ($rows as $rIdx => $row) {
        if (!is_array($row)) continue;
        foreach ($row as $cIdx => $cellVal) {
            $clean = strtolower(trim((string)$cellVal));
            if ($wardColIdx === -1 && str_contains($clean, 'ward') && !str_contains($clean, 'reg') && !str_contains($clean, 'pkg')) {
                $wardColIdx = $cIdx;
            }
            if ($cardColIdx === -1 && (str_contains($clean, 'card') || str_contains($clean, 'count') || str_contains($clean, 'total'))) {
                $cardColIdx = $cIdx;
            }
        }
        if ($wardColIdx !== -1 && $cardColIdx !== -1) {
            $headerRowIdx = $rIdx;
            break;
        }
    }
}

// Final fallback column positions
if ($headerRowIdx === -1) {
    $headerRowIdx = 0;
    if ($wardColIdx === -1) $wardColIdx = 1;
    if ($cardColIdx === -1) $cardColIdx = 6;
}

$mergedWards = [];
$totalCardsSum = 0;

// 2. Process data rows starting after header row
for ($i = $headerRowIdx + 1; $i < count($rows); $i++) {
    $row = $rows[$i];
    if (empty($row) || !is_array($row)) continue;

    $rawWardName = isset($row[$wardColIdx]) ? trim((string)$row[$wardColIdx]) : '';

    // Strict null & empty check
    if ($rawWardName === '' || $rawWardName === null) {
        continue;
    }

    $lowerWard = strtolower($rawWardName);

    // Ignore headers, totals, or summary labels
    if (in_array($lowerWard, ['total', 'grand total', 'summary', 'subtotal', 'ward', 'ward name', 'cards', 'sr', 'sr.']) || 
        str_starts_with($lowerWard, 'total') || str_starts_with($lowerWard, 'grand total')) {
        continue;
    }

    $rawCardVal = isset($row[$cardColIdx]) ? trim((string)$row[$cardColIdx]) : '0';
    $cardCount = max(0, (int)preg_replace('/[^0-9]/', '', $rawCardVal));

    // Construct Registration and Package range strings if available
    $regFrom = ($regFromColIdx !== -1 && isset($row[$regFromColIdx])) ? trim((string)$row[$regFromColIdx]) : '';
    $regTo = ($regToColIdx !== -1 && isset($row[$regToColIdx])) ? trim((string)$row[$regToColIdx]) : '';
    $pkgFrom = ($pkgFromColIdx !== -1 && isset($row[$pkgFromColIdx])) ? trim((string)$row[$pkgFromColIdx]) : '';
    $pkgTo = ($pkgToColIdx !== -1 && isset($row[$pkgToColIdx])) ? trim((string)$row[$pkgToColIdx]) : '';

    $regInfo = ($regFrom || $regTo) ? "Reg: {$regFrom} - {$regTo}" : '';
    $pkgInfo = ($pkgFrom || $pkgTo) ? "Pkg: {$pkgFrom} - {$pkgTo}" : '';

    $wardKey = $lowerWard;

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
    header('Location: index.php?error=' . urlencode('Could not extract valid ward rows from uploaded Excel file. Ensure file contains Ward and Card columns.'));
    exit;
}

$pdo = getDBConnection();

try {
    $pdo->beginTransaction();

    // Archive old active runs
    $pdo->exec("UPDATE delivery_days SET status = 'archived' WHERE status = 'active'");

    // Create new Delivery Day
    $todayDate = date('Y-m-d');
    $stmtDay = $pdo->prepare("INSERT INTO delivery_days (delivery_date, file_name, filename, total_cards, total_wards, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmtDay->execute([$todayDate, $fileName, $fileName, $totalCardsSum, count($mergedWards)]);
    $deliveryDayId = $pdo->lastInsertId();

    // Insert aggregated Wards with strict null checks
    $stmtWard = $pdo->prepare("INSERT INTO wards (delivery_day_id, ward_name, reg_info, pkg_info, total_cards, departed, delivered, completed) VALUES (?, ?, ?, ?, ?, 0, 0, 0)");
    
    $index = 1;
    foreach ($mergedWards as $ward) {
        $wName = isset($ward['ward_name']) ? trim((string)$ward['ward_name']) : '';
        if ($wName === '') {
            $wName = 'Ward ' . $index;
        }
        $stmtWard->execute([
            $deliveryDayId,
            $wName,
            $ward['reg_info'] ?? '',
            $ward['pkg_info'] ?? '',
            (int)$ward['total_cards']
        ]);
        $index++;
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

<?php
// api/upload_excel.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/SimpleXLSX.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Invalid request method'], 405);
}

if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
    json_response(['success' => false, 'error' => 'Please select a valid Excel file to upload.'], 400);
}

$file = $_FILES['excel_file'];
$fileName = basename($file['name']);
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

if (!in_array($fileExt, ['xlsx', 'xls'])) {
    json_response(['success' => false, 'error' => 'Invalid file extension. Please upload an Excel file (.xlsx or .xls).'], 400);
}

$uploadsDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

$storedFileName = date('Ymd_His_') . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $fileName);
$targetPath = $uploadsDir . $storedFileName;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    json_response(['success' => false, 'error' => 'Failed to save uploaded file on server.'], 500);
}

// Parse Excel file
$xlsx = SimpleXLSX::parse($targetPath);
if (!$xlsx) {
    json_response(['success' => false, 'error' => 'Invalid Excel file. ' . SimpleXLSX::parseError()], 400);
}

$rows = $xlsx->rows();
if (empty($rows)) {
    json_response(['success' => false, 'error' => 'The uploaded Excel file is empty.'], 400);
}

// Locate header row
$headerRowIndex = -1;
$wardCol = -1;
$cardsCol = -1;
$regFromCol = -1;
$regToCol = -1;
$pkgFromCol = -1;
$pkgToCol = -1;

foreach ($rows as $index => $row) {
    foreach ($row as $colIdx => $cellValue) {
        $cleanHeader = strtoupper(trim((string)$cellValue));
        if (in_array($cleanHeader, ['WARD', 'WARD NAME', 'WARDS'])) {
            $wardCol = $colIdx;
        }
        if (in_array($cleanHeader, ['CARDS', 'CARD', 'CARDS COUNT', 'TOTAL CARDS'])) {
            $cardsCol = $colIdx;
        }
        if (str_contains($cleanHeader, 'FROM REG') || str_contains($cleanHeader, 'REG FROM')) {
            $regFromCol = $colIdx;
        }
        if (str_contains($cleanHeader, 'TO REG') || str_contains($cleanHeader, 'REG TO')) {
            $regToCol = $colIdx;
        }
        if (str_contains($cleanHeader, 'FROM PKG') || str_contains($cleanHeader, 'PKG FROM')) {
            $pkgFromCol = $colIdx;
        }
        if (str_contains($cleanHeader, 'TO PKG') || str_contains($cleanHeader, 'PKG TO')) {
            $pkgToCol = $colIdx;
        }
    }

    if ($wardCol !== -1 && $cardsCol !== -1) {
        $headerRowIndex = $index;
        break;
    }
}

if ($headerRowIndex === -1 || $wardCol === -1 || $cardsCol === -1) {
    json_response(['success' => false, 'error' => 'Invalid Excel file format. Please upload a file containing WARD and Cards columns.'], 400);
}

// Parse and combine duplicate Wards
$wardsMap = [];
$totalRowsProcessed = 0;

for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
    $row = $rows[$i];
    $wardName = isset($row[$wardCol]) ? trim((string)$row[$wardCol]) : '';
    $cardsVal = isset($row[$cardsCol]) ? trim((string)$row[$cardsCol]) : '';

    // Ignore empty rows
    if ($wardName === '' && $cardsVal === '') {
        continue;
    }

    // Ignore Total summary rows
    $lowerWard = strtolower($wardName);
    if (str_starts_with($lowerWard, 'total') || str_starts_with($lowerWard, 'grand total') || $lowerWard === 'summary') {
        continue;
    }

    // Ignore invalid rows without ward
    if ($wardName === '') {
        continue;
    }

    $cards = intval(preg_replace('/[^0-9]/', '', $cardsVal));

    // Ignore rows where Cards is zero or empty
    if ($cards <= 0) {
        continue;
    }

    $regFrom = ($regFromCol !== -1 && isset($row[$regFromCol])) ? trim((string)$row[$regFromCol]) : null;
    $regTo   = ($regToCol !== -1 && isset($row[$regToCol]))     ? trim((string)$row[$regToCol])   : null;
    $pkgFrom = ($pkgFromCol !== -1 && isset($row[$pkgFromCol])) ? trim((string)$row[$pkgFromCol]) : null;
    $pkgTo   = ($pkgToCol !== -1 && isset($row[$pkgToCol]))     ? trim((string)$row[$pkgToCol])   : null;

    if (!isset($wardsMap[$wardName])) {
        $wardsMap[$wardName] = [
            'ward_name'   => $wardName,
            'total_cards' => 0,
            'reg_from'    => $regFrom,
            'reg_to'      => $regTo,
            'pkg_from'    => $pkgFrom,
            'pkg_to'      => $pkgTo,
        ];
    }

    // Combine cards count for duplicate ward rows
    $wardsMap[$wardName]['total_cards'] += $cards;
    $totalRowsProcessed++;
}

if (empty($wardsMap)) {
    json_response(['success' => false, 'error' => 'No valid ward data or cards found in the uploaded Excel file.'], 400);
}

// Detect delivery date from filename if present (e.g., Ward Wise Count_14082026.xlsx -> 2026-08-14)
$deliveryDate = date('Y-m-d');
if (preg_match('/(\d{2})(\d{2})(\d{4})/', $fileName, $matches)) {
    $day = $matches[1];
    $month = $matches[2];
    $year = $matches[3];
    if (checkdate((int)$month, (int)$day, (int)$year)) {
        $deliveryDate = "{$year}-{$month}-{$day}";
    }
}

$pdo = get_db_connection();
$pdo->beginTransaction();

try {
    $totalWardsCount = count($wardsMap);
    $totalCardsSum = array_sum(array_column($wardsMap, 'total_cards'));

    // Insert Delivery Day
    $stmt = $pdo->prepare("
        INSERT INTO delivery_days (delivery_date, filename, total_wards, total_cards, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$deliveryDate, $fileName, $totalWardsCount, $totalCardsSum]);
    $dayId = $pdo->lastInsertId();

    // Insert Wards
    $wardStmt = $pdo->prepare("
        INSERT INTO wards (delivery_day_id, ward_name, total_cards, reg_from, reg_to, pkg_from, pkg_to, departed, delivered, completed, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 0, NOW())
    ");

    $index = 1;
    foreach ($wardsMap as $ward) {
        $wName = isset($ward['ward_name']) ? trim((string)$ward['ward_name']) : '';
        if ($wName === '') {
            $wName = 'Ward ' . $index;
        }
        $wardStmt->execute([
            $dayId,
            $wName,
            (int)$ward['total_cards'],
            $ward['reg_from'] ?? '',
            $ward['reg_to'] ?? '',
            $ward['pkg_from'] ?? '',
            $ward['pkg_to'] ?? ''
        ]);
        $index++;
    }

    // Log Activity
    log_activity(
        $pdo,
        $dayId,
        null,
        'SYSTEM',
        'uploaded',
        null,
        $fileName,
        "Uploaded Excel file '{$fileName}' with {$totalWardsCount} wards and {$totalCardsSum} total cards."
    );

    $pdo->commit();

    json_response([
        'success' => true,
        'message' => 'Excel file uploaded and processed successfully!',
        'day_id'  => $dayId,
        'summary' => [
            'total_wards' => $totalWardsCount,
            'total_cards' => $totalCardsSum
        ]
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    json_response(['success' => false, 'error' => 'Database error during upload processing: ' . $e->getMessage()], 500);
}

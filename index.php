<?php
// index.php - Delivery Operations Tracker Dashboard
require_once __DIR__ . '/functions.php';

$dayId = isset($_GET['dayId']) && !empty($_GET['dayId']) ? (int)$_GET['dayId'] : null;
$data = getDashboardData($dayId);

$day = $data['deliveryDay'];
$summary = $data['summary'];
$wards = $data['wards'];
$logs = $data['logs'];
$availableRuns = $data['availableRuns'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Tracker - Operations Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- Header Bar -->
    <header class="header">
        <div class="header-inner">
            <div class="header-brand">
                <h1>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                        <rect x="1" y="3" width="15" height="13" rx="2"></rect>
                        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                        <circle cx="5.5" cy="18.5" r="2.5"></circle>
                        <circle cx="18.5" cy="18.5" r="2.5"></circle>
                    </svg>
                    Delivery Tracker
                </h1>
                <div class="subtitle">Delivery Operations Dashboard</div>
            </div>

            <div class="header-actions">
                <?php if (!empty($availableRuns)): ?>
                    <div class="date-selector-wrapper">
                        <label for="dateSelector">Run:</label>
                        <select id="dateSelector" class="date-selector">
                            <?php foreach ($availableRuns as $run): ?>
                                <option value="<?php echo $run['id']; ?>" <?php echo ($day && $day['id'] == $run['id']) ? 'selected' : ''; ?>>
                                    <?php echo date('d M Y', strtotime($run['delivery_date'])); ?> (<?php echo htmlspecialchars($run['file_name']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <button class="btn btn-report" onclick="openModal('reportModal')">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>
                    <span>Send Report</span>
                </button>

                <button class="btn btn-primary" onclick="openModal('uploadModal')">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span>Upload Excel</span>
                </button>

                <button class="btn" style="background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 0.5rem 0.85rem; border-radius: 6px; font-weight: 600; font-size: 0.85rem; display: flex; align-items: center; gap: 0.4rem; cursor: pointer;" onclick="openModal('resetModal')">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    <span>Reset All Data</span>
                </button>
            </div>
        </div>
    </header>

    <main class="container">

        <!-- Flash Alert Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div style="background: #f0fdf4; border: 1px solid #86efac; color: #166534; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.9rem; font-weight: 600;">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div style="background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.9rem; font-weight: 600;">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (!$data['hasData']): ?>
            <!-- Empty State when no Excel uploaded -->
            <div class="empty-state">
                <div class="empty-state-icon">📊</div>
                <h3>No Delivery Data Available</h3>
                <p>Upload a ward delivery Excel file (e.g. <code>Ward Wise Count_14082026.xlsx</code>) to automatically generate your operations dashboard.</p>
                <button class="btn btn-primary" onclick="openModal('uploadModal')">
                    Upload Excel File
                </button>
            </div>
        <?php else: ?>
            <!-- Active Operations Dashboard -->

            <!-- Sequential Workflow Instructions Banner -->
            <div class="workflow-banner">
                <div style="font-weight: 700; font-size: 0.9rem; color: #1e3a8a;">
                    Worker Workflow Guide:
                </div>
                <div class="workflow-steps">
                    <div class="step-item">
                        <span class="step-num">1</span> Check "Departed from Office" when leaving
                    </div>
                    <span class="step-arrow">&rarr;</span>
                    <div class="step-item">
                        <span class="step-num">2</span> Enter "Delivered" count directly
                    </div>
                    <span class="step-arrow">&rarr;</span>
                    <div class="step-item">
                        <span class="step-num">3</span> Check "Delivery Completed" when finished
                    </div>
                </div>
            </div>

            <!-- Summary Metrics Banner Grid -->
            <section class="summary-grid">
                <div class="summary-card">
                    <div class="label">Total Wards</div>
                    <div class="value" id="summaryTotalWards"><?php echo $summary['totalWards']; ?></div>
                </div>
                <div class="summary-card">
                    <div class="label">Total Cards</div>
                    <div class="value" id="summaryTotalCards"><?php echo $summary['totalCards']; ?></div>
                </div>
                <div class="summary-card">
                    <div class="label">Departed Wards</div>
                    <div class="value" id="summaryDepartedWards" style="color: #2563eb;"><?php echo $summary['departedWards']; ?></div>
                </div>
                <div class="summary-card">
                    <div class="label">In Progress Wards</div>
                    <div class="value" id="summaryInProgressWards" style="color: #b45309;"><?php echo $summary['inProgressWards']; ?></div>
                </div>
                <div class="summary-card highlight-completed">
                    <div class="label">Completed Wards</div>
                    <div class="value" id="summaryCompletedWards"><?php echo $summary['completedWards']; ?></div>
                </div>
                <div class="summary-card highlight-progress">
                    <div class="label">Delivered Cards</div>
                    <div class="value" id="summaryDeliveredCards"><?php echo $summary['totalDelivered']; ?></div>
                </div>
                <div class="summary-card highlight-pending">
                    <div class="label">Pending Cards</div>
                    <div class="value" id="summaryPendingCards"><?php echo $summary['totalPending']; ?></div>
                </div>
                <div class="summary-card highlight-progress">
                    <div class="label">Overall Progress</div>
                    <div class="value" id="summaryOverallProgress"><?php echo $summary['overallProgress']; ?>%</div>
                </div>
            </section>

            <!-- Ward Operations Overview Table -->
            <section class="dashboard-card">
                <div class="dashboard-card-header">
                    <h2>Ward Operations Overview</h2>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">
                        Sequential Workflow Enforced &bull; XAMPP MySQL Database
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="ops-table">
                        <thead>
                            <tr>
                                <th>WARD</th>
                                <th>CARDS</th>
                                <th>DEPARTED FROM OFFICE</th>
                                <th>DELIVERED</th>
                                <th>DELIVERY COMPLETED</th>
                                <th>PENDING</th>
                                <th>PROGRESS</th>
                                <th>WORKFLOW STATUS</th>
                            </tr>
                        </thead>
                        <tbody id="wardTableBody">
                            <?php foreach ($wards as $ward): ?>
                                <?php
                                    $cards = (int)$ward['total_cards'];
                                    $delivered = (int)$ward['delivered'];
                                    $pending = max(0, $cards - $delivered);
                                    $progress = $cards > 0 ? round(($delivered / $cards) * 100, 1) : 0;

                                    $isDeparted = (int)$ward['departed'] === 1;
                                    $isCompleted = (int)$ward['completed'] === 1;

                                    $rowClass = $isCompleted ? 'row-completed' : ($isDeparted ? 'row-ready' : 'row-locked');
                                ?>
                                <tr id="ward-row-<?php echo $ward['id']; ?>" class="<?php echo $rowClass; ?>">
                                    <td>
                                        <div class="ward-title"><?php echo htmlspecialchars($ward['ward_name']); ?></div>
                                        <?php if (!empty($ward['reg_info']) || !empty($ward['pkg_info'])): ?>
                                            <div class="ward-sub">
                                                <?php if (!empty($ward['reg_info'])): ?><span>REG: <?php echo htmlspecialchars($ward['reg_info']); ?></span><?php endif; ?>
                                                <?php if (!empty($ward['reg_info']) && !empty($ward['pkg_info'])): ?><span> | </span><?php endif; ?>
                                                <?php if (!empty($ward['pkg_info'])): ?><span>PKG: <?php echo htmlspecialchars($ward['pkg_info']); ?></span><?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight: 700; text-align: center;"><?php echo $cards; ?></td>
                                    <td>
                                        <label class="checkbox-label <?php echo $isDeparted ? 'is-departed' : ''; ?>">
                                            <input type="checkbox" <?php echo $isDeparted ? 'checked' : ''; ?> onchange="toggleDeparted(<?php echo $ward['id']; ?>, <?php echo $isDeparted ? 'true' : 'false'; ?>)">
                                            <span><?php echo $isDeparted ? '☑ Departed' : '☐ Not Departed'; ?></span>
                                        </label>
                                        <?php if ($ward['departed_at']): ?>
                                            <span class="timestamp"><?php echo date('h:i A', strtotime($ward['departed_at'])); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <input type="number" 
                                               min="0" 
                                               max="<?php echo $cards; ?>" 
                                               class="delivered-input"
                                               value="<?php echo $delivered; ?>"
                                               <?php echo !$isDeparted ? 'disabled' : ''; ?>
                                               onblur="submitDelivered(this, <?php echo $ward['id']; ?>, <?php echo $cards; ?>, <?php echo $isDeparted ? 'true' : 'false'; ?>)"
                                               onkeydown="if(event.key==='Enter'){ submitDelivered(this, <?php echo $ward['id']; ?>, <?php echo $cards; ?>, <?php echo $isDeparted ? 'true' : 'false'; ?>); this.blur(); }"
                                        >
                                        <?php if (!$isDeparted): ?>
                                            <span class="lock-hint">🔒 Depart First</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <label class="checkbox-label <?php echo $isCompleted ? 'is-completed' : (!$isDeparted ? 'is-disabled' : ''); ?>">
                                            <input type="checkbox" 
                                                   <?php echo !$isDeparted ? 'disabled' : ''; ?>
                                                   <?php echo $isCompleted ? 'checked' : ''; ?>
                                                   onchange="triggerCompletedToggle(<?php echo $ward['id']; ?>, '<?php echo htmlspecialchars($ward['ward_name'], ENT_QUOTES); ?>', <?php echo $isDeparted ? 'true' : 'false'; ?>, <?php echo $isCompleted ? 'true' : 'false'; ?>)"
                                            >
                                            <span><?php echo $isCompleted ? '☑ Completed' : '☐ Mark Complete'; ?></span>
                                        </label>
                                        <?php if ($ward['completed_at']): ?>
                                            <span class="timestamp"><?php echo date('h:i A', strtotime($ward['completed_at'])); ?></span>
                                        <?php endif; ?>
                                        <?php if (!$isDeparted): ?>
                                            <span class="lock-hint">🔒 Depart First</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight: 700; text-align: center; color: <?php echo $pending > 0 ? '#b45309' : '#15803d'; ?>;">
                                        <?php echo $pending; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; font-size: 0.85rem;"><?php echo $progress; ?>%</div>
                                        <div class="progress-bar-bg">
                                            <div class="progress-bar-fill <?php echo $progress >= 100 ? 'fill-complete' : ''; ?>" style="width: <?php echo min(100, $progress); ?>%;"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($isCompleted): ?>
                                            <span class="status-badge status-completed">Completed</span>
                                        <?php elseif ($isDeparted && $delivered > 0): ?>
                                            <span class="status-badge status-in-progress">In Progress</span>
                                        <?php elseif ($isDeparted): ?>
                                            <span class="status-badge status-departed">Departed</span>
                                        <?php else: ?>
                                            <span class="status-badge status-not-departed">Not Departed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Bottom Grid: Recent Activity Log & Run Summary -->
            <div class="bottom-grid">
                <section class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h2>Recent Activity Log</h2>
                    </div>
                    <ul class="log-list">
                        <?php if (empty($logs)): ?>
                            <li class="log-item"><span class="log-message">No activity recorded yet</span></li>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <li class="log-item">
                                    <span class="log-message"><?php echo htmlspecialchars($log['details'] ?? $log['message'] ?? ''); ?></span>
                                    <span class="log-time"><?php echo date('h:i A', strtotime($log['created_at'])); ?></span>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </section>

                <section class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h2>Delivery Run Summary</h2>
                        <span class="status-badge status-departed">Run #<?php echo $day['id']; ?></span>
                    </div>
                    <div class="daily-summary-box">
                        <div class="summary-row">
                            <span class="label">Total Wards</span>
                            <span class="val"><?php echo $summary['totalWards']; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Departed Wards</span>
                            <span class="val" style="color: #2563eb;"><?php echo $summary['departedWards']; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Completed Wards</span>
                            <span class="val" style="color: #15803d;"><?php echo $summary['completedWards']; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Total Cards</span>
                            <span class="val"><?php echo $summary['totalCards']; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Delivered Cards</span>
                            <span class="val" style="color: #2563eb;"><?php echo $summary['totalDelivered']; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Pending Cards</span>
                            <span class="val" style="color: #b45309;"><?php echo $summary['totalPending']; ?></span>
                        </div>
                        <div class="summary-row" style="padding-top: 0.85rem; border-top: 2px solid var(--border-color);">
                            <span class="label" style="font-size: 1rem; font-weight: 700;">Overall Progress</span>
                            <span class="val" style="font-size: 1.2rem; font-weight: 700; color: var(--primary);"><?php echo $summary['overallProgress']; ?>%</span>
                        </div>
                    </div>
                </section>
            </div>

        <?php endif; ?>

    </main>

    <!-- Upload Excel Modal -->
    <div id="uploadModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>Upload New Excel File</h3>
                <button class="modal-close" onclick="closeModal('uploadModal')">&times;</button>
            </div>
            <form action="upload.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <label class="dropzone" for="excelFileInput">
                        <div class="dropzone-icon">📁</div>
                        <p><strong>Click to select</strong> your Excel file</p>
                        <span class="hint">Supports .xlsx and .xls files (e.g., Ward Wise Count_14082026.xlsx)</span>
                        <input type="file" id="excelFileInput" name="excel_file" class="file-input" accept=".xlsx, .xls" required>
                    </label>
                    <div id="selectedFileInfo" class="selected-file-info"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('uploadModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Process & Load Dashboard</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Send Report Modal -->
    <div id="reportModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>Send Delivery Operations Report</h3>
                <button class="modal-close" onclick="closeModal('reportModal')">&times;</button>
            </div>
            <form id="sendReportForm">
                <div class="modal-body">
                    <p style="font-size: 0.9rem; color: var(--text-primary); margin-bottom: 1rem;">
                        This will generate and send today's delivery report HTML summary to configured Leader & Founder email addresses.
                    </p>
                    <div style="font-size: 0.8rem; color: var(--text-muted); background: #eff6ff; padding: 0.75rem; border-radius: 6px; border: 1px solid #bfdbfe;">
                        Recipients: <strong>mohammed.saluji24@sakec.ac.in</strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('reportModal')">Cancel</button>
                    <button type="submit" class="btn btn-report">Send Report Now</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Confirm Completion Modal -->
    <div id="confirmModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>Confirm Delivery Completion</h3>
                <button class="modal-close" onclick="closeModal('confirmModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p style="font-size: 0.95rem; color: var(--text-primary); margin-bottom: 1rem;">
                    Are you sure you want to mark delivery for <strong id="confirmWardName"></strong> as <strong>Completed</strong>?
                </p>
                <div style="font-size: 0.8rem; color: var(--text-muted); background: #eff6ff; padding: 0.75rem; border-radius: 6px; border: 1px solid #bfdbfe;">
                    This will record the official completion timestamp in MySQL database.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('confirmModal')">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="confirmCompletionAction()">Yes, Mark Completed</button>
            </div>
        </div>
    </div>

    <!-- Reset All Data Modal -->
    <div id="resetModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header" style="background: #fef2f2; border-bottom: 1px solid #fecaca;">
                <h3 style="color: #991b1b;">⚠️ Reset All Delivery Data</h3>
                <button class="modal-close" onclick="closeModal('resetModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p style="font-size: 0.95rem; color: #991b1b; font-weight: 600; margin-bottom: 0.75rem;">
                    Are you sure you want to permanently delete ALL uploaded Excel runs and delivery records?
                </p>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                    This will erase all past and active delivery runs, ward data, activity logs, and updates from the database so you can upload fresh Excel data from scratch.
                </p>
                <div style="font-size: 0.8rem; color: #991b1b; background: #fff5f5; padding: 0.75rem; border-radius: 6px; border: 1px solid #fca5a5;">
                    ⚠️ Permanent action: All database history will be wiped.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('resetModal')">Cancel</button>
                <button type="button" class="btn btn-danger" style="background: #dc2626; color: white; border: none; padding: 0.5rem 1rem; border-radius: 6px; font-weight: 600; cursor: pointer;" onclick="resetAllData()">Yes, Delete All Data</button>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>

    <script src="assets/js/app.js"></script>
</body>
</html>

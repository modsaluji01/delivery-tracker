<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Delivery Tracker - Operations Dashboard</title>
    <meta name="description" content="Production-ready internal delivery tracking operations tool for card distribution management.">
    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- Executive Header -->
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
                <div class="date-selector-wrapper">
                    <label for="dateSelector">Run:</label>
                    <select id="dateSelector" class="date-selector">
                        <option value="">Loading Dates...</option>
                    </select>
                </div>

                <button id="openReportModalBtn" class="btn btn-report" title="Send On-Demand Delivery Operations Email Report">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>
                    <span>Send Report</span>
                </button>

                <button id="uploadBtn" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span>Upload Excel</span>
                </button>
            </div>
        </div>
    </header>

    <main class="container">

        <!-- Empty State when no Excel uploaded -->
        <div id="emptyState" class="empty-state" style="display: none;">
            <div class="empty-state-icon">📊</div>
            <h3>No Delivery Data Available</h3>
            <p>Upload a delivery ward Excel file (e.g. <code>Ward Wise Count_14082026.xlsx</code>) to automatically generate your operations dashboard.</p>
            <button class="btn btn-primary" onclick="document.getElementById('uploadBtn').click()">
                Upload Excel File
            </button>
        </div>

        <!-- Active Operations Dashboard Container -->
        <div id="dashboardContent" style="display: none;">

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

            <!-- Top Summary Cards Grid -->
            <section class="summary-grid">
                <div class="summary-card">
                    <div class="label">Total Wards</div>
                    <div id="summaryTotalWards" class="value">0</div>
                </div>

                <div class="summary-card">
                    <div class="label">Total Cards</div>
                    <div id="summaryTotalCards" class="value">0</div>
                </div>

                <div class="summary-card">
                    <div class="label">Departed Wards</div>
                    <div id="summaryDeparted" class="value">0</div>
                </div>

                <div class="summary-card highlight-completed">
                    <div class="label">Completed Wards</div>
                    <div id="summaryCompleted" class="value">0</div>
                </div>

                <div class="summary-card highlight-progress">
                    <div class="label">Delivered Cards</div>
                    <div id="summaryDelivered" class="value">0</div>
                </div>

                <div class="summary-card highlight-pending">
                    <div class="label">Pending Cards</div>
                    <div id="summaryPending" class="value">0</div>
                </div>

                <div class="summary-card highlight-progress">
                    <div class="label">Overall Progress</div>
                    <div id="summaryProgress" class="value">0%</div>
                </div>
            </section>

            <!-- Main Ward Operations Table -->
            <section class="dashboard-card">
                <div class="dashboard-card-header">
                    <h2>Ward Operations Overview</h2>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">
                        Sequential Workflow Enforced &bull; Real-time Multi-User Sync
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="ops-table">
                        <thead>
                            <tr>
                                <th>WARD</th>
                                <th>TOTAL CARDS</th>
                                <th>DEPARTED FROM OFFICE</th>
                                <th>DELIVERY COMPLETED</th>
                                <th>DELIVERED</th>
                                <th>PENDING</th>
                                <th>PROGRESS</th>
                            </tr>
                        </thead>
                        <tbody id="wardTableBody">
                            <!-- Populated dynamically via Vanilla JS -->
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Bottom Grid: Activity Log & Daily Delivery Summary -->
            <div class="bottom-grid">
                <!-- Activity Logs Panel -->
                <section class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h2>Recent Activity Log</h2>
                    </div>
                    <ul id="activityLogList" class="log-list">
                        <!-- Populated dynamically -->
                    </ul>
                </section>

                <!-- End of Day Delivery Summary Panel -->
                <section class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h2>Delivery Run Summary</h2>
                        <span id="activeDateBadge" class="pending-badge">Current Run</span>
                    </div>
                    <div class="daily-summary-box">
                        <div class="summary-row">
                            <span class="label">Total Wards</span>
                            <span id="eodTotalWards" class="val">0</span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Completed Wards</span>
                            <span id="eodCompleted" class="val" style="color: var(--success-text);">0</span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Pending Wards</span>
                            <span id="eodPendingWards" class="val" style="color: var(--warning-text);">0</span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Total Cards</span>
                            <span id="eodTotalCards" class="val">0</span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Delivered Cards</span>
                            <span id="eodDelivered" class="val" style="color: var(--primary);">0</span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Pending Cards</span>
                            <span id="eodPendingCards" class="val" style="color: var(--warning-text);">0</span>
                        </div>
                        <div class="summary-row" style="padding-top: 1rem; border-top: 2px solid var(--border-color);">
                            <span class="label" style="font-size: 1rem; font-weight: 700;">Overall Progress</span>
                            <span id="eodProgress" class="val" style="font-size: 1.2rem; font-weight: 700; color: var(--primary);">0%</span>
                        </div>
                    </div>
                </section>
            </div>

        </div>

    </main>

    <!-- Upload Excel Modal -->
    <div id="uploadModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>Upload New Excel File</h3>
                <button id="modalClose" class="modal-close">&times;</button>
            </div>
            <form id="uploadForm">
                <div class="modal-body">
                    <div id="dropzone" class="dropzone">
                        <div class="dropzone-icon">📁</div>
                        <p><strong>Click to select</strong> or drag and drop your Excel file here</p>
                        <span class="hint">Supports .xlsx and .xls files (e.g., Ward Wise Count_14082026.xlsx)</span>
                        <input type="file" id="excelFileInput" class="file-input" accept=".xlsx, .xls" required>
                    </div>

                    <div id="selectedFileInfo" class="selected-file-info">
                        Selected: <span id="selectedFileName">file.xlsx</span>
                    </div>

                    <div style="margin-top: 1rem; padding: 0.75rem; background: var(--warning-bg); border: 1px solid #fde68a; border-radius: var(--radius-sm); font-size: 0.8rem; color: var(--warning-text);">
                        <strong>Note:</strong> Uploading a new Excel file creates a new delivery run. Previous records will be preserved in history.
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" id="cancelUploadBtn" class="btn btn-secondary">Cancel</button>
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
                <button id="reportModalClose" class="modal-close">&times;</button>
            </div>
            <form id="reportForm">
                <div class="modal-body">
                    <div style="margin-bottom: 1rem;">
                        <label for="recipientEmailInput" style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.4rem; color: var(--text-primary);">
                            Recipient Email Address
                        </label>
                        <input 
                            type="email" 
                            id="recipientEmailInput" 
                            class="form-control" 
                            placeholder="e.g. mohammed.saluji24@sakec.ac.in" 
                            value="mohammed.saluji24@sakec.ac.in" 
                            required 
                            style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 0.95rem;"
                        >
                        <span style="display: block; font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                            Enter the email address of the person who should receive this delivery run summary report.
                        </span>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" id="cancelReportBtn" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-report">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                        Send Report Now
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Notification Toast Container -->
    <div id="toastContainer" class="toast-container"></div>

    <script src="assets/js/app.js"></script>
</body>
</html>

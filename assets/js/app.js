/**
 * Delivery Tracker - Frontend Logic
 * Standard Vanilla Javascript Application
 */

document.addEventListener('DOMContentLoaded', () => {
    // State management
    let state = {
        currentDayId: null,
        days: [],
        wards: [],
        summary: {},
        logs: [],
        updateDebounceTimers: {}
    };

    // DOM Element References
    const elements = {
        dateSelector: document.getElementById('dateSelector'),
        emptyState: document.getElementById('emptyState'),
        dashboardContent: document.getElementById('dashboardContent'),
        wardTableBody: document.getElementById('wardTableBody'),
        
        // Summary Card Values
        summaryTotalWards: document.getElementById('summaryTotalWards'),
        summaryTotalCards: document.getElementById('summaryTotalCards'),
        summaryDeparted: document.getElementById('summaryDeparted'),
        summaryCompleted: document.getElementById('summaryCompleted'),
        summaryDelivered: document.getElementById('summaryDelivered'),
        summaryPending: document.getElementById('summaryPending'),
        summaryProgress: document.getElementById('summaryProgress'),

        // End-of-day Summary Values
        eodTotalWards: document.getElementById('eodTotalWards'),
        eodCompleted: document.getElementById('eodCompleted'),
        eodPendingWards: document.getElementById('eodPendingWards'),
        eodTotalCards: document.getElementById('eodTotalCards'),
        eodDelivered: document.getElementById('eodDelivered'),
        eodPendingCards: document.getElementById('eodPendingCards'),
        eodProgress: document.getElementById('eodProgress'),

        // Activity Logs
        activityLogList: document.getElementById('activityLogList'),

        // Upload Modal
        uploadBtn: document.getElementById('uploadBtn'),
        uploadModal: document.getElementById('uploadModal'),
        modalClose: document.getElementById('modalClose'),
        cancelUploadBtn: document.getElementById('cancelUploadBtn'),
        uploadForm: document.getElementById('uploadForm'),
        dropzone: document.getElementById('dropzone'),
        excelFileInput: document.getElementById('excelFileInput'),
        selectedFileInfo: document.getElementById('selectedFileInfo'),
        selectedFileName: document.getElementById('selectedFileName'),

        // Send Report Modal
        openReportModalBtn: document.getElementById('openReportModalBtn'),
        reportModal: document.getElementById('reportModal'),
        reportModalClose: document.getElementById('reportModalClose'),
        cancelReportBtn: document.getElementById('cancelReportBtn'),
        reportForm: document.getElementById('reportForm'),
        recipientEmailInput: document.getElementById('recipientEmailInput'),

        // Toast Container
        toastContainer: document.getElementById('toastContainer')
    };

    // Initialize Application
    initApp();

    function initApp() {
        loadDeliveryDays();
        setupEventListeners();
        startAutoRefresh();
    }

    // -------------------------------------------------------------
    // Data Loading & Synchronization
    // -------------------------------------------------------------
    async function loadDeliveryDays() {
        try {
            const response = await fetch('api/get_dashboard.php');
            const result = await response.json();

            if (result.success) {
                state.days = result.available_days || [];
                renderDateSelector();

                if (result.has_data && result.delivery_day) {
                    state.currentDayId = result.delivery_day.id;
                    elements.dateSelector.value = state.currentDayId;
                    
                    state.wards = result.wards || [];
                    state.summary = result.summary || {};
                    state.logs = result.activity_logs || [];

                    elements.emptyState.style.display = 'none';
                    elements.dashboardContent.style.display = 'block';

                    renderWardsTable();
                    renderSummaryCards();
                    renderActivityLogs();
                } else if (state.days.length > 0) {
                    state.currentDayId = state.days[0].id;
                    elements.dateSelector.value = state.currentDayId;
                    await loadDashboardData(state.currentDayId);
                } else {
                    showEmptyState();
                }
            } else {
                showToast(result.message || result.error || 'Failed to load delivery runs', 'error');
            }
        } catch (error) {
            console.error('Error fetching delivery days:', error);
            showToast('Error connecting to backend API', 'error');
        }
    }

    async function loadDashboardData(dayId) {
        try {
            const response = await fetch(`api/get_dashboard.php?day_id=${dayId}`);
            const result = await response.json();

            if (result.success) {
                state.days = result.available_days || state.days;
                renderDateSelector();

                if (result.has_data) {
                    state.wards = result.wards || [];
                    state.summary = result.summary || {};
                    state.logs = result.activity_logs || [];

                    elements.emptyState.style.display = 'none';
                    elements.dashboardContent.style.display = 'block';

                    renderWardsTable();
                    renderSummaryCards();
                    renderActivityLogs();
                } else {
                    showEmptyState();
                }
            } else {
                showToast(result.error || 'Failed to load dashboard data', 'error');
            }
        } catch (error) {
            console.error('Error fetching dashboard details:', error);
        }
    }

    function renderDateSelector() {
        elements.dateSelector.innerHTML = '';
        if (state.days.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No delivery dates available';
            elements.dateSelector.appendChild(opt);
            return;
        }

        state.days.forEach(day => {
            const opt = document.createElement('option');
            opt.value = day.id;
            const filename = day.filename || day.excel_filename || '';
            opt.textContent = `${formatDate(day.delivery_date)} ${filename ? '(' + filename + ')' : ''}`;
            elements.dateSelector.appendChild(opt);
        });

        if (state.currentDayId) {
            elements.dateSelector.value = state.currentDayId;
        }
    }

    function showEmptyState() {
        elements.emptyState.style.display = 'block';
        elements.dashboardContent.style.display = 'none';
    }

    // -------------------------------------------------------------
    // Rendering Logic
    // -------------------------------------------------------------
    function renderWardsTable() {
        elements.wardTableBody.innerHTML = '';

        if (state.wards.length === 0) {
            const tr = document.createElement('tr');
            tr.innerHTML = `<td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2rem;">No wards found for this date run.</td>`;
            elements.wardTableBody.appendChild(tr);
            return;
        }

        state.wards.forEach(ward => {
            const tr = document.createElement('tr');
            tr.id = `ward-row-${ward.id}`;
            
            // Set row status class
            if (ward.completed) {
                tr.className = 'completed-row';
            } else if (ward.departed) {
                tr.className = 'departed-row';
            } else {
                tr.className = 'locked-row';
            }

            const totalCards = parseInt(ward.total_cards, 10) || 0;
            const delivered  = parseInt(ward.delivered, 10) || 0;
            const pending    = Math.max(0, totalCards - delivered);
            const progress   = totalCards > 0 ? ((delivered / totalCards) * 100).toFixed(1) : 0;

            const isDeparted  = ward.departed == 1;
            const isCompleted = ward.completed == 1;

            // Range display string
            const regRange = (ward.reg_from && ward.reg_to) ? `${ward.reg_from} to ${ward.reg_to}` : (ward.reg_range || 'N/A');
            const pkgRange = (ward.pkg_from && ward.pkg_to) ? `${ward.pkg_from} to ${ward.pkg_to}` : (ward.pkg_range || 'N/A');

            // Sequential Workflow Lock Check
            const controlDisabledAttr = !isDeparted ? 'disabled' : '';
            const lockTagHtml = !isDeparted ? `<span class="lock-indicator">🔒 Depart First</span>` : '';

            tr.innerHTML = `
                <td class="ward-name-cell">
                    <strong>${escapeHtml(ward.ward_name)}</strong>
                    <div class="ward-meta">REG: ${escapeHtml(regRange)} | PKG: ${escapeHtml(pkgRange)}</div>
                </td>
                <td class="total-cards-cell">${totalCards}</td>
                <td>
                    <label class="checkbox-label">
                        <input type="checkbox" 
                               class="departed-checkbox" 
                               data-ward-id="${ward.id}" 
                               ${isDeparted ? 'checked' : ''}>
                        <span>${isDeparted ? '☑ Departed' : '☐ Not Departed'}</span>
                    </label>
                    ${ward.departed_at ? `<div class="status-timestamp">Left: ${ward.departed_at}</div>` : ''}
                </td>
                <td>
                    <label class="checkbox-label ${!isDeparted ? 'disabled-label' : ''}">
                        <input type="checkbox" 
                               class="completed-checkbox" 
                               data-ward-id="${ward.id}" 
                               ${isCompleted ? 'checked' : ''} 
                               ${controlDisabledAttr}>
                        <span>${isCompleted ? '☑ Completed' : '☐ Mark Complete'}</span>
                    </label>
                    ${!isDeparted ? lockTagHtml : ''}
                    ${ward.completed_at ? `<div class="status-timestamp">Done: ${ward.completed_at}</div>` : ''}
                </td>
                <td>
                    <input type="number" 
                           class="delivered-input" 
                           data-ward-id="${ward.id}" 
                           data-total-cards="${totalCards}" 
                           value="${delivered}" 
                           min="0" 
                           max="${totalCards}" 
                           ${controlDisabledAttr}>
                    ${!isDeparted ? lockTagHtml : ''}
                </td>
                <td class="pending-cell" id="pending-val-${ward.id}">${pending}</td>
                <td class="progress-cell">
                    <div style="font-weight: 600;" id="progress-text-${ward.id}">${progress}%</div>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" id="progress-bar-${ward.id}" style="width: ${Math.min(100, progress)}%;"></div>
                    </div>
                </td>
            `;

            elements.wardTableBody.appendChild(tr);
        });

        attachTableEvents();
    }

    function renderSummaryCards() {
        const s = state.summary;
        
        const totalWards     = s.total_wards || 0;
        const totalCards     = s.total_cards || 0;
        const departedWards  = s.departed !== undefined ? s.departed : (s.departed_wards || 0);
        const completedWards = s.completed !== undefined ? s.completed : (s.completed_wards || 0);
        const totalDelivered = s.delivered !== undefined ? s.delivered : (s.total_delivered || 0);
        const totalPending   = s.pending !== undefined ? s.pending : (s.total_pending || 0);
        const progressVal    = s.overall_progress || 0;

        elements.summaryTotalWards.textContent = totalWards;
        elements.summaryTotalCards.textContent = totalCards.toLocaleString();
        elements.summaryDeparted.textContent  = departedWards;
        elements.summaryCompleted.textContent = completedWards;
        elements.summaryDelivered.textContent = totalDelivered.toLocaleString();
        elements.summaryPending.textContent   = totalPending.toLocaleString();
        elements.summaryProgress.textContent  = progressVal + '%';

        // End-of-Day Summary Panel
        elements.eodTotalWards.textContent     = totalWards;
        elements.eodCompleted.textContent      = completedWards;
        elements.eodPendingWards.textContent   = Math.max(0, totalWards - completedWards);
        elements.eodTotalCards.textContent     = totalCards.toLocaleString();
        elements.eodDelivered.textContent      = totalDelivered.toLocaleString();
        elements.eodPendingCards.textContent   = totalPending.toLocaleString();
        elements.eodProgress.textContent       = progressVal + '%';
    }

    function renderActivityLogs() {
        elements.activityLogList.innerHTML = '';
        if (state.logs.length === 0) {
            elements.activityLogList.innerHTML = '<li class="log-item" style="color: var(--text-muted);">No activity recorded yet for this run.</li>';
            return;
        }

        state.logs.slice(0, 8).forEach(log => {
            const li = document.createElement('li');
            li.className = 'log-item';
            const msg = log.message || log.details || log.action || '';
            const logTime = log.time || formatTime(log.created_at);
            li.innerHTML = `
                <span>${escapeHtml(msg)}</span>
                <span class="log-time">${logTime}</span>
            `;
            elements.activityLogList.appendChild(li);
        });
    }

    // -------------------------------------------------------------
    // Interactive Event Handlers
    // -------------------------------------------------------------
    function attachTableEvents() {
        // Departed from Office Checkbox
        document.querySelectorAll('.departed-checkbox').forEach(chk => {
            chk.addEventListener('change', async (e) => {
                const wardId = e.target.getAttribute('data-ward-id');
                const isChecked = e.target.checked ? 1 : 0;
                await updateDepartedStatus(wardId, isChecked);
            });
        });

        // Delivery Completed Checkbox
        document.querySelectorAll('.completed-checkbox').forEach(chk => {
            chk.addEventListener('change', async (e) => {
                const wardId = e.target.getAttribute('data-ward-id');
                const isChecked = e.target.checked ? 1 : 0;
                await updateCompletionStatus(wardId, isChecked);
            });
        });

        // Delivered Input (Real-time auto-calculation & debounced save)
        document.querySelectorAll('.delivered-input').forEach(input => {
            input.addEventListener('input', (e) => {
                const wardId = e.target.getAttribute('data-ward-id');
                const totalCards = parseInt(e.target.getAttribute('data-total-cards'), 10) || 0;
                let val = parseInt(e.target.value, 10);

                if (isNaN(val) || val < 0) val = 0;
                if (val > totalCards) val = totalCards;

                // Auto-calculate pending and progress immediately on frontend
                const pending = Math.max(0, totalCards - val);
                const progress = totalCards > 0 ? ((val / totalCards) * 100).toFixed(1) : 0;

                document.getElementById(`pending-val-${wardId}`).textContent = pending;
                document.getElementById(`progress-text-${wardId}`).textContent = `${progress}%`;
                document.getElementById(`progress-bar-${wardId}`).style.width = `${Math.min(100, progress)}%`;

                // Recalculate summary metrics dynamically
                recalculateSummaryLocally();

                // Debounce backend API update (400ms)
                if (state.updateDebounceTimers[wardId]) {
                    clearTimeout(state.updateDebounceTimers[wardId]);
                }
                state.updateDebounceTimers[wardId] = setTimeout(() => {
                    updateDeliveredCount(wardId, val);
                }, 400);
            });
        });
    }

    async function updateDepartedStatus(wardId, departed) {
        try {
            const response = await fetch('api/update_departure.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ward_id: wardId, departed })
            });
            const result = await response.json();
            if (result.success) {
                showToast(result.message, 'success');
                await loadDashboardData(state.currentDayId);
            } else {
                showToast(result.error || 'Failed to update departure status', 'error');
                await loadDashboardData(state.currentDayId);
            }
        } catch (err) {
            console.error(err);
            showToast('Network error updating departure status', 'error');
        }
    }

    async function updateCompletionStatus(wardId, completed) {
        try {
            const response = await fetch('api/update_completion.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ward_id: wardId, completed })
            });
            const result = await response.json();
            if (result.success) {
                showToast(result.message, 'success');
                await loadDashboardData(state.currentDayId);
            } else {
                showToast(result.error || 'Failed to update completion status', 'error');
                await loadDashboardData(state.currentDayId);
            }
        } catch (err) {
            console.error(err);
            showToast('Network error updating completion status', 'error');
        }
    }

    async function updateDeliveredCount(wardId, delivered) {
        try {
            const response = await fetch('api/update_delivery.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ward_id: wardId, delivered })
            });
            const result = await response.json();
            if (result.success) {
                await loadDashboardData(state.currentDayId);
            } else {
                showToast(result.error || 'Sequential Workflow Locked! Mark Departed from Office first.', 'error');
                await loadDashboardData(state.currentDayId);
            }
        } catch (err) {
            console.error(err);
        }
    }

    function recalculateSummaryLocally() {
        let totalDelivered = 0;
        let totalCards = 0;

        document.querySelectorAll('.delivered-input').forEach(inp => {
            const val = parseInt(inp.value, 10) || 0;
            const maxCards = parseInt(inp.getAttribute('data-total-cards'), 10) || 0;
            totalDelivered += val;
            totalCards += maxCards;
        });

        const pendingCards = Math.max(0, totalCards - totalDelivered);
        const overallProgress = totalCards > 0 ? ((totalDelivered / totalCards) * 100).toFixed(1) : 0;

        elements.summaryDelivered.textContent = totalDelivered.toLocaleString();
        elements.summaryPending.textContent = pendingCards.toLocaleString();
        elements.summaryProgress.textContent = `${overallProgress}%`;

        elements.eodDelivered.textContent = totalDelivered.toLocaleString();
        elements.eodPendingCards.textContent = pendingCards.toLocaleString();
        elements.eodProgress.textContent = `${overallProgress}%`;
    }

    // -------------------------------------------------------------
    // Modal & Setup Events
    // -------------------------------------------------------------
    function setupEventListeners() {
        // Date Selector Change
        elements.dateSelector.addEventListener('change', (e) => {
            state.currentDayId = e.target.value;
            if (state.currentDayId) {
                loadDashboardData(state.currentDayId);
            }
        });

        // Upload Modal Open & Close
        elements.uploadBtn.addEventListener('click', () => openModal(elements.uploadModal));
        elements.modalClose.addEventListener('click', () => closeModal(elements.uploadModal));
        elements.cancelUploadBtn.addEventListener('click', () => closeModal(elements.uploadModal));

        // Send Report Modal Open & Close
        if (elements.openReportModalBtn) {
            elements.openReportModalBtn.addEventListener('click', () => openModal(elements.reportModal));
        }
        if (elements.reportModalClose) {
            elements.reportModalClose.addEventListener('click', () => closeModal(elements.reportModal));
        }
        if (elements.cancelReportBtn) {
            elements.cancelReportBtn.addEventListener('click', () => closeModal(elements.reportModal));
        }

        // Send Report Form Submit
        if (elements.reportForm) {
            elements.reportForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const recipientEmail = elements.recipientEmailInput.value.trim();
                if (!recipientEmail) {
                    showToast('Please enter a recipient email address.', 'error');
                    return;
                }

                closeModal(elements.reportModal);
                showToast(`Sending delivery operations report to ${recipientEmail}...`, 'info');

                try {
                    const response = await fetch('api/send_report_now.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            day_id: state.currentDayId,
                            recipient_email: recipientEmail
                        })
                    });
                    const result = await response.json();
                    if (result.success) {
                        showToast(`Report successfully sent to ${recipientEmail}!`, 'success');
                        await loadDashboardData(state.currentDayId);
                    } else {
                        showToast(result.error || 'Failed to send report email', 'error');
                    }
                } catch (err) {
                    console.error(err);
                    showToast('Error connecting to backend API', 'error');
                }
            });
        }

        // Drag & Drop File Upload
        const dropzone = elements.dropzone;
        const fileInput = elements.excelFileInput;

        dropzone.addEventListener('click', () => fileInput.click());

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                elements.selectedFileName.textContent = fileInput.files[0].name;
                elements.selectedFileInfo.style.display = 'block';
            }
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            }, false);
        });

        dropzone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files.length > 0) {
                fileInput.files = files;
                elements.selectedFileName.textContent = files[0].name;
                elements.selectedFileInfo.style.display = 'block';
            }
        });

        // Form Submit Upload
        elements.uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (fileInput.files.length === 0) {
                showToast('Please select an Excel file', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('excel_file', fileInput.files[0]);

            showToast('Reading Excel file and processing wards...', 'info');
            closeModal(elements.uploadModal);

            try {
                const response = await fetch('api/upload_excel.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'success');
                    state.currentDayId = result.day_id;
                    await loadDeliveryDays();
                } else {
                    showToast(result.error || 'Failed to process Excel file', 'error');
                }
            } catch (err) {
                console.error(err);
                showToast('Error uploading file to server', 'error');
            }
        });
    }

    function openModal(modalEl) {
        if (modalEl) modalEl.classList.add('active');
    }

    function closeModal(modalEl) {
        if (modalEl) modalEl.classList.remove('active');
    }

    function startAutoRefresh() {
        // Auto-sync dashboard data every 10 seconds in case another worker updates
        setInterval(() => {
            if (state.currentDayId && document.querySelectorAll('.delivered-input:focus').length === 0) {
                loadDashboardData(state.currentDayId);
            }
        }, 10000);
    }

    // -------------------------------------------------------------
    // Helper Functions
    // -------------------------------------------------------------
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        
        let icon = 'ℹ️';
        if (type === 'success') icon = '✅';
        if (type === 'error')   icon = '⚠️';

        toast.innerHTML = `<span>${icon}</span> <span>${escapeHtml(message)}</span>`;
        elements.toastContainer.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px)';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDate(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function formatTime(dateTimeStr) {
        if (!dateTimeStr) return '';
        const d = new Date(dateTimeStr.replace(/-/g, '/'));
        return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
    }
});

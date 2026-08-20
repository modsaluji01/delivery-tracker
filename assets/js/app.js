/* assets/js/app.js - Delivery Tracker Dashboard Interactivity & Dynamic UI Sync */

document.addEventListener('DOMContentLoaded', () => {
  // Global State
  let currentDayId = document.getElementById('dateSelector') ? document.getElementById('dateSelector').value : '';
  let confirmWardData = null;

  // Toast Notifier
  window.showToast = function(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast ${type === 'error' ? 'toast-error' : (type === 'success' ? 'toast-success' : '')}`;
    toast.innerHTML = `<span>${message}</span>`;
    
    container.appendChild(toast);
    setTimeout(() => {
      toast.remove();
    }, 4000);
  };

  // Run Selection Change
  const dateSelector = document.getElementById('dateSelector');
  if (dateSelector) {
    dateSelector.addEventListener('change', (e) => {
      currentDayId = e.target.value;
      fetchDashboardData(currentDayId);
    });
  }

  // Toggle Departed from Office
  window.toggleDeparted = async function(wardId, currentVal) {
    const newVal = !currentVal;
    try {
      const res = await fetch('api/update_departure.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ wardId, value: newVal })
      });
      const json = await res.json();
      if (json.success) {
        showToast(json.message, 'success');
        fetchDashboardData(currentDayId);
      } else {
        showToast(json.error || 'Failed to update departure status', 'error');
      }
    } catch (err) {
      showToast('Network error updating departure', 'error');
    }
  };

  // Submit Delivered Number Input
  window.submitDelivered = async function(inputElem, wardId, totalCards, isDeparted) {
    if (!isDeparted) {
      showToast('Ward must be marked as "Departed from Office" before editing delivered count.', 'error');
      return;
    }

    const val = parseInt(inputElem.value, 10);
    if (isNaN(val) || val < 0) {
      showToast('Delivered count cannot be negative.', 'error');
      fetchDashboardData(currentDayId);
      return;
    }

    if (val > totalCards) {
      showToast(`Delivered count (${val}) cannot exceed total cards (${totalCards}).`, 'error');
      fetchDashboardData(currentDayId);
      return;
    }

    try {
      const res = await fetch('api/update_delivery.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ wardId, value: val })
      });
      const json = await res.json();
      if (json.success) {
        showToast(json.message, 'success');
        fetchDashboardData(currentDayId);
      } else {
        showToast(json.error || 'Failed to update delivered count', 'error');
        fetchDashboardData(currentDayId);
      }
    } catch (err) {
      showToast('Network error updating delivered count', 'error');
    }
  };

  // Toggle Completion Confirmation Modal
  window.triggerCompletedToggle = function(wardId, wardName, isDeparted, currentCompleted) {
    if (!isDeparted) {
      showToast('Ward must be marked as "Departed from Office" before marking Delivery Completed.', 'error');
      return;
    }

    if (!currentCompleted) {
      confirmWardData = { wardId, wardName, targetVal: true };
      document.getElementById('confirmWardName').innerText = wardName;
      openModal('confirmModal');
    } else {
      executeCompletedToggle(wardId, false);
    }
  };

  window.confirmCompletionAction = function() {
    if (confirmWardData) {
      executeCompletedToggle(confirmWardData.wardId, confirmWardData.targetVal);
      closeModal('confirmModal');
    }
  };

  async function executeCompletedToggle(wardId, val) {
    try {
      const res = await fetch('api/update_completion.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ wardId, value: val })
      });
      const json = await res.json();
      if (json.success) {
        showToast(json.message, 'success');
        fetchDashboardData(currentDayId);
      } else {
        showToast(json.error || 'Failed to update completion status', 'error');
      }
    } catch (err) {
      showToast('Network error updating completion', 'error');
    }
  }

  // Fetch Dashboard Data for Live Polling & Instant UI Sync
  async function fetchDashboardData(dayId = '') {
    try {
      const url = dayId ? `api/dashboard_data.php?dayId=${dayId}` : 'api/dashboard_data.php';
      const res = await fetch(url);
      const json = await res.json();
      if (json.success && json.hasData) {
        updateUI(json);
      }
    } catch (err) {
      console.error('Polling error:', err);
    }
  }

  // Update Dynamic DOM Elements (Summary Cards, Wards Table, Activity Logs)
  function updateUI(data) {
    const summary = data.summary;
    if (document.getElementById('summaryTotalWards')) document.getElementById('summaryTotalWards').innerText = summary.totalWards;
    if (document.getElementById('summaryTotalCards')) document.getElementById('summaryTotalCards').innerText = summary.totalCards;
    if (document.getElementById('summaryDepartedWards')) document.getElementById('summaryDepartedWards').innerText = summary.departedWards;
    if (document.getElementById('summaryInProgressWards')) document.getElementById('summaryInProgressWards').innerText = summary.inProgressWards;
    if (document.getElementById('summaryCompletedWards')) document.getElementById('summaryCompletedWards').innerText = summary.completedWards;
    if (document.getElementById('summaryDeliveredCards')) document.getElementById('summaryDeliveredCards').innerText = summary.totalDelivered;
    if (document.getElementById('summaryPendingCards')) document.getElementById('summaryPendingCards').innerText = summary.totalPending;
    if (document.getElementById('summaryOverallProgress')) document.getElementById('summaryOverallProgress').innerText = `${summary.overallProgress}%`;

    // Render Ward Table Rows
    const tbody = document.getElementById('wardTableBody');
    if (tbody && data.wards) {
      let rowsHtml = '';
      data.wards.forEach(w => {
        const cards = parseInt(w.total_cards, 10) || 0;
        const delivered = parseInt(w.delivered, 10) || 0;
        const pending = Math.max(0, cards - delivered);
        const progress = cards > 0 ? Math.round((delivered / cards) * 1000) / 10 : 0;
        const isDeparted = parseInt(w.departed, 10) === 1;
        const isCompleted = parseInt(w.completed, 10) === 1;

        const rowClass = isCompleted ? 'row-completed' : (isDeparted ? 'row-ready' : 'row-locked');
        
        let statusBadge = '<span class="status-badge status-not-departed">Not Departed</span>';
        if (isCompleted) {
          statusBadge = '<span class="status-badge status-completed">Completed</span>';
        } else if (isDeparted && delivered > 0) {
          statusBadge = '<span class="status-badge status-in-progress">In Progress</span>';
        } else if (isDeparted) {
          statusBadge = '<span class="status-badge status-departed">Departed</span>';
        }

        let regPkgSub = '';
        if (w.reg_info || w.pkg_info) {
          regPkgSub = `<div class="ward-sub">${w.reg_info ? 'REG: ' + escapeHtml(w.reg_info) : ''}${w.reg_info && w.pkg_info ? ' | ' : ''}${w.pkg_info ? 'PKG: ' + escapeHtml(w.pkg_info) : ''}</div>`;
        }

        const departedTime = w.departed_at ? `<span class="timestamp">${formatTime(w.departed_at)}</span>` : '';
        const completedTime = w.completed_at ? `<span class="timestamp">${formatTime(w.completed_at)}</span>` : '';

        rowsHtml += `
          <tr id="ward-row-${w.id}" class="${rowClass}">
            <td>
              <div class="ward-title">${escapeHtml(w.ward_name)}</div>
              ${regPkgSub}
            </td>
            <td style="font-weight: 700; text-align: center;">${cards}</td>
            <td>
              <label class="checkbox-label ${isDeparted ? 'is-departed' : ''}">
                <input type="checkbox" ${isDeparted ? 'checked' : ''} onchange="toggleDeparted(${w.id}, ${isDeparted})">
                <span>${isDeparted ? '☑ Departed' : '☐ Not Departed'}</span>
              </label>
              ${departedTime}
            </td>
            <td>
              <input type="number" 
                     min="0" 
                     max="${cards}" 
                     class="delivered-input"
                     value="${delivered}"
                     ${!isDeparted ? 'disabled' : ''}
                     onblur="submitDelivered(this, ${w.id}, ${cards}, ${isDeparted})"
                     onkeydown="if(event.key==='Enter'){ submitDelivered(this, ${w.id}, ${cards}, ${isDeparted}); this.blur(); }"
              >
              ${!isDeparted ? '<span class="lock-hint">🔒 Depart First</span>' : ''}
            </td>
            <td>
              <label class="checkbox-label ${isCompleted ? 'is-completed' : (!isDeparted ? 'is-disabled' : '')}">
                <input type="checkbox" 
                       ${!isDeparted ? 'disabled' : ''}
                       ${isCompleted ? 'checked' : ''}
                       onchange="triggerCompletedToggle(${w.id}, '${escapeHtml(w.ward_name)}', ${isDeparted}, ${isCompleted})"
                >
                <span>${isCompleted ? '☑ Completed' : '☐ Mark Complete'}</span>
              </label>
              ${completedTime}
              ${!isDeparted ? '<span class="lock-hint">🔒 Depart First</span>' : ''}
            </td>
            <td style="font-weight: 700; text-align: center; color: ${pending > 0 ? '#b45309' : '#15803d'};">
              ${pending}
            </td>
            <td>
              <div style="font-weight: 700; font-size: 0.85rem;">${progress}%</div>
              <div class="progress-bar-bg">
                <div class="progress-bar-fill ${progress >= 100 ? 'fill-complete' : ''}" style="width: ${Math.min(100, progress)}%;"></div>
              </div>
            </td>
            <td>
              ${statusBadge}
            </td>
          </tr>
        `;
      });
      tbody.innerHTML = rowsHtml;
    }

    // Render Recent Activity Logs
    const logList = document.querySelector('.log-list');
    if (logList && data.logs) {
      if (data.logs.length === 0) {
        logList.innerHTML = '<li class="log-item"><span class="log-message">No activity recorded yet</span></li>';
      } else {
        let logsHtml = '';
        data.logs.forEach(l => {
          const msg = l.details || l.message || '';
          const time = l.created_at ? formatTime(l.created_at) : '';
          logsHtml += `
            <li class="log-item">
              <span class="log-message">${escapeHtml(msg)}</span>
              <span class="log-time">${time}</span>
            </li>
          `;
        });
        logList.innerHTML = logsHtml;
      }
    }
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

  function formatTime(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    if (isNaN(d.getTime())) return dateStr;
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  // Auto Polling Every 4 Seconds
  setInterval(() => {
    fetchDashboardData(currentDayId);
  }, 4000);

  // Modal Control Functions
  window.openModal = function(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.add('active');
  };

  window.closeModal = function(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.remove('active');
  };

  // Excel File Input Label Handler
  const excelInput = document.getElementById('excelFileInput');
  if (excelInput) {
    excelInput.addEventListener('change', (e) => {
      const infoBox = document.getElementById('selectedFileInfo');
      if (e.target.files.length > 0) {
        const f = e.target.files[0];
        infoBox.innerHTML = `Selected: <strong>${f.name}</strong> (${(f.size / 1024).toFixed(1)} KB)`;
        infoBox.style.display = 'block';
      }
    });
  }

  // Manual Email Report Dispatch
  const reportForm = document.getElementById('sendReportForm');
  if (reportForm) {
    reportForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      showToast('Sending daily delivery report...', 'info');
      try {
        const url = `cron/daily_report.php?force=1${currentDayId ? '&dayId=' + currentDayId : ''}`;
        const res = await fetch(url);
        const json = await res.json();
        if (json.success) {
          showToast(`Report Sent: ${json.message}`, 'success');
          closeModal('reportModal');
        } else {
          showToast(`Report Error: ${json.error}`, 'error');
        }
      } catch (err) {
        showToast('Failed to trigger daily report email', 'error');
      }
    });
  }

  // Reset All Tracker Data
  window.resetAllData = async function() {
    try {
      showToast('Clearing all tracker data...', 'info');
      const res = await fetch('api/reset_all_data.php', { method: 'POST' });
      const json = await res.json();
      if (json.success) {
        showToast(json.message, 'success');
        closeModal('resetModal');
        setTimeout(() => {
          window.location.href = 'index.php?success=' + encodeURIComponent(json.message);
        }, 600);
      } else {
        showToast(json.error || 'Failed to reset data', 'error');
      }
    } catch (err) {
      showToast('Network error resetting data', 'error');
    }
  };
});

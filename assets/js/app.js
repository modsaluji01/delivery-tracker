/* assets/js/app.js - Delivery Tracker Dashboard Interactivity & AJAX Polling */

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

  // Fetch Dashboard Data for Live Polling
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

  // Update Dynamic DOM Elements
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
});

// app/page.js
'use client';

import { useState, useEffect, useRef } from 'react';

export default function Dashboard() {
  const [data, setData] = useState({
    hasData: false,
    deliveryDay: null,
    summary: {
      totalWards: 0,
      totalCards: 0,
      departedWards: 0,
      inProgressWards: 0,
      completedWards: 0,
      totalDelivered: 0,
      totalPending: 0,
      overallProgress: 0
    },
    wards: [],
    logs: [],
    availableRuns: []
  });

  const [selectedDayId, setSelectedDayId] = useState('');
  const [isUploading, setIsUploading] = useState(false);
  const [showUploadModal, setShowUploadModal] = useState(false);
  const [showReportModal, setShowReportModal] = useState(false);
  const [selectedFile, setSelectedFile] = useState(null);
  const [recipientEmail, setRecipientEmail] = useState('mohammed.saluji24@sakec.ac.in');
  const [isSendingReport, setIsSendingReport] = useState(false);

  // Confirmation Modal State for Delivery Completed
  const [confirmModal, setConfirmModal] = useState({
    isOpen: false,
    wardId: null,
    wardName: '',
    targetValue: false
  });

  // Local state for inline editable delivered inputs
  const [localDeliveredMap, setLocalDeliveredMap] = useState({});

  // Toast notification state
  const [toasts, setToasts] = useState([]);

  const addToast = (message, type = 'info') => {
    const id = Date.now() + Math.random();
    setToasts((prev) => [...prev, { id, message, type }]);
    setTimeout(() => {
      setToasts((prev) => prev.filter((t) => t.id !== id));
    }, 4000);
  };

  // Fetch Dashboard Data
  const fetchDashboardData = async (dayId = selectedDayId) => {
    try {
      const url = dayId ? `/api/dashboard?dayId=${dayId}` : '/api/dashboard';
      const res = await fetch(url);
      const json = await res.json();

      if (json.success) {
        setData(json);
        if (json.deliveryDay && !selectedDayId) {
          setSelectedDayId(String(json.deliveryDay.id));
        }

        // Synchronize local editable delivered inputs
        const initialMap = {};
        (json.wards || []).forEach((w) => {
          initialMap[w.id] = String(w.delivered);
        });
        setLocalDeliveredMap(initialMap);
      }
    } catch (err) {
      console.error('Error loading dashboard:', err);
    }
  };

  // Auto Polling Interval for Live Updates
  useEffect(() => {
    fetchDashboardData();
    const interval = setInterval(() => {
      fetchDashboardData(selectedDayId);
    }, 3000);
    return () => clearInterval(interval);
  }, [selectedDayId]);

  // Handle Delivery Run Dropdown Selection
  const handleDaySelectChange = (e) => {
    const id = e.target.value;
    setSelectedDayId(id);
    fetchDashboardData(id);
  };

  // Handle Departed Checkbox Toggle
  const handleDepartedToggle = async (wardId, currentDeparted) => {
    const newDeparted = !currentDeparted;
    try {
      const res = await fetch('/api/delivery/update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          wardId,
          action: 'update_departed',
          value: newDeparted
        })
      });
      const json = await res.json();
      if (json.success) {
        addToast(json.message, 'success');
        fetchDashboardData(selectedDayId);
      } else {
        addToast(json.error || 'Failed to update departure status', 'error');
      }
    } catch (err) {
      addToast('Network error updating departure', 'error');
    }
  };

  // Handle Delivered Number Input Change
  const handleDeliveredInputChange = (wardId, value) => {
    setLocalDeliveredMap((prev) => ({
      ...prev,
      [wardId]: value
    }));
  };

  // Handle Delivered Input Blur / Submit
  const handleDeliveredSubmit = async (ward, value) => {
    if (!ward.departed) {
      addToast('Ward must be marked as "Departed from Office" before editing delivered count.', 'error');
      return;
    }

    const count = parseInt(value, 10);
    if (isNaN(count) || count < 0) {
      addToast('Delivered count cannot be negative.', 'error');
      setLocalDeliveredMap((prev) => ({ ...prev, [ward.id]: String(ward.delivered) }));
      return;
    }

    if (count > ward.totalCards) {
      addToast(`Delivered count (${count}) cannot exceed total cards (${ward.totalCards}).`, 'error');
      setLocalDeliveredMap((prev) => ({ ...prev, [ward.id]: String(ward.delivered) }));
      return;
    }

    try {
      const res = await fetch('/api/delivery/update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          wardId: ward.id,
          action: 'update_delivered',
          value: count
        })
      });
      const json = await res.json();
      if (json.success) {
        addToast(json.message, 'success');
        fetchDashboardData(selectedDayId);
      } else {
        addToast(json.error || 'Failed to update delivered count', 'error');
        setLocalDeliveredMap((prev) => ({ ...prev, [ward.id]: String(ward.delivered) }));
      }
    } catch (err) {
      addToast('Network error updating delivered count', 'error');
    }
  };

  // Trigger Confirmation Modal for Delivery Completed
  const triggerCompletedToggle = (ward, currentCompleted) => {
    if (!ward.departed) {
      addToast('Ward must be marked as "Departed from Office" before marking Delivery Completed.', 'error');
      return;
    }

    const targetVal = !currentCompleted;
    if (targetVal) {
      setConfirmModal({
        isOpen: true,
        wardId: ward.id,
        wardName: ward.wardName,
        targetValue: true
      });
    } else {
      // Reverting completion does not require confirmation modal
      executeCompletedToggle(ward.id, false);
    }
  };

  const executeCompletedToggle = async (wardId, value) => {
    try {
      const res = await fetch('/api/delivery/update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          wardId,
          action: 'update_completed',
          value
        })
      });
      const json = await res.json();
      if (json.success) {
        addToast(json.message, 'success');
        fetchDashboardData(selectedDayId);
      } else {
        addToast(json.error || 'Failed to update completion status', 'error');
      }
    } catch (err) {
      addToast('Network error updating completion', 'error');
    } finally {
      setConfirmModal({ isOpen: false, wardId: null, wardName: '', targetValue: false });
    }
  };

  // Handle Excel Upload
  const handleFileUpload = async (e) => {
    e.preventDefault();
    if (!selectedFile) {
      addToast('Please select an Excel file to upload', 'error');
      return;
    }

    setIsUploading(true);
    const formData = new FormData();
    formData.append('file', selectedFile);

    try {
      const res = await fetch('/api/upload', {
        method: 'POST',
        body: formData
      });
      const json = await res.json();

      if (json.success) {
        addToast(`✅ ${json.message}`, 'success');
        setShowUploadModal(false);
        setSelectedFile(null);
        setSelectedDayId(String(json.deliveryDayId));
        fetchDashboardData(json.deliveryDayId);
      } else {
        addToast(`❌ ${json.error || 'Failed to upload Excel'}`, 'error');
      }
    } catch (err) {
      addToast('Upload error occurred', 'error');
    } finally {
      setIsUploading(false);
    }
  };

  // Handle Send Email Report
  const handleSendReport = async (e) => {
    e.preventDefault();
    if (!recipientEmail) {
      addToast('Please enter a recipient email address', 'error');
      return;
    }

    setIsSendingReport(true);
    addToast(`Sending delivery operations report to ${recipientEmail}...`, 'info');

    try {
      const res = await fetch('/api/send-report', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          recipientEmail,
          dayId: selectedDayId
        })
      });
      const json = await res.json();

      if (json.success) {
        addToast(`✅ ${json.message}`, 'success');
        setShowReportModal(false);
      } else {
        addToast(`❌ ${json.error}`, 'error');
      }
    } catch (err) {
      addToast('Failed to send email report', 'error');
    } finally {
      setIsSendingReport(false);
    }
  };

  const formattedDate = data.deliveryDay?.deliveryDate
    ? new Date(data.deliveryDay.deliveryDate).toLocaleDateString('en-GB', {
        day: '2-digit', month: 'short', year: 'numeric'
      })
    : '';

  return (
    <>
      {/* Header Bar */}
      <header class="header">
        <div class="header-inner">
          <div class="header-brand">
            <h1>
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" style={{ color: 'var(--primary)' }}>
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
            {data.availableRuns.length > 0 && (
              <div class="date-selector-wrapper">
                <label htmlFor="dateSelector">Run:</label>
                <select id="dateSelector" class="date-selector" value={selectedDayId} onChange={handleDaySelectChange}>
                  {data.availableRuns.map((run) => (
                    <option key={run.id} value={run.id}>
                      {new Date(run.deliveryDate).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })} ({run.fileName})
                    </option>
                  ))}
                </select>
              </div>
            )}

            <button class="btn btn-report" onClick={() => setShowReportModal(true)}>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                <polyline points="22,6 12,13 2,6"></polyline>
              </svg>
              <span>Send Report</span>
            </button>

            <button class="btn btn-primary" onClick={() => setShowUploadModal(true)}>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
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
        {!data.hasData ? (
          /* Empty State when no Excel uploaded */
          <div class="empty-state">
            <div class="empty-state-icon">📊</div>
            <h3>No Delivery Data Available</h3>
            <p>Upload a delivery ward Excel file (e.g. <code>Ward Wise Count_14082026.xlsx</code>) to automatically generate your operations dashboard.</p>
            <button class="btn btn-primary" onClick={() => setShowUploadModal(true)}>
              Upload Excel File
            </button>
          </div>
        ) : (
          /* Active Operations Dashboard */
          <div>
            {/* Sequential Workflow Instructions Banner */}
            <div class="workflow-banner">
              <div style={{ fontWeight: 700, fontSize: '0.9rem', color: '#1e3a8a' }}>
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

            {/* Summary Metrics Banner Grid */}
            <section class="summary-grid">
              <div class="summary-card">
                <div class="label">Total Wards</div>
                <div class="value">{data.summary.totalWards}</div>
              </div>
              <div class="summary-card">
                <div class="label">Total Cards</div>
                <div class="value">{data.summary.totalCards}</div>
              </div>
              <div class="summary-card">
                <div class="label">Departed Wards</div>
                <div class="value" style={{ color: '#2563eb' }}>{data.summary.departedWards}</div>
              </div>
              <div class="summary-card">
                <div class="label">In Progress Wards</div>
                <div class="value" style={{ color: '#b45309' }}>{data.summary.inProgressWards}</div>
              </div>
              <div class="summary-card highlight-completed">
                <div class="label">Completed Wards</div>
                <div class="value">{data.summary.completedWards}</div>
              </div>
              <div class="summary-card highlight-progress">
                <div class="label">Delivered Cards</div>
                <div class="value">{data.summary.totalDelivered}</div>
              </div>
              <div class="summary-card highlight-pending">
                <div class="label">Pending Cards</div>
                <div class="value">{data.summary.totalPending}</div>
              </div>
              <div class="summary-card highlight-progress">
                <div class="label">Overall Progress</div>
                <div class="value">{data.summary.overallProgress}%</div>
              </div>
            </section>

            {/* Ward Operations Overview Table */}
            <section class="dashboard-card">
              <div class="dashboard-card-header">
                <h2>Ward Operations Overview</h2>
                <div style={{ fontSize: '0.8rem', color: 'var(--text-muted)' }}>
                  Sequential Workflow Enforced &bull; Real-Time Live Auto-Update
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
                  <tbody>
                    {data.wards.map((ward) => {
                      const cards = ward.totalCards;
                      const delivered = ward.delivered;
                      const pending = Math.max(0, cards - delivered);
                      const progress = cards > 0 ? Number(((delivered / cards) * 100).toFixed(1)) : 0;

                      // Workflow status badge
                      let statusBadge = <span class="status-badge status-not-departed">Not Departed</span>;
                      if (ward.completed) {
                        statusBadge = <span class="status-badge status-completed">Completed</span>;
                      } else if (ward.departed && delivered > 0) {
                        statusBadge = <span class="status-badge status-in-progress">In Progress</span>;
                      } else if (ward.departed) {
                        statusBadge = <span class="status-badge status-departed">Departed</span>;
                      }

                      const rowClass = ward.completed ? 'row-completed' : (ward.departed ? 'row-ready' : 'row-locked');

                      return (
                        <tr key={ward.id} class={rowClass}>
                          <td>
                            <div class="ward-title">{ward.wardName}</div>
                            {(ward.regInfo || ward.pkgInfo) && (
                              <div class="ward-sub">
                                {ward.regInfo && <span>REG: {ward.regInfo}</span>}
                                {ward.regInfo && ward.pkgInfo && <span> | </span>}
                                {ward.pkgInfo && <span>PKG: {ward.pkgInfo}</span>}
                              </div>
                            )}
                          </td>
                          <td style={{ fontWeight: 700, textAlign: 'center' }}>{cards}</td>
                          <td>
                            <label class={`checkbox-label ${ward.departed ? 'is-departed' : ''}`}>
                              <input
                                type="checkbox"
                                checked={ward.departed}
                                onChange={() => handleDepartedToggle(ward.id, ward.departed)}
                              />
                              <span>{ward.departed ? '☑ Departed' : '☐ Not Departed'}</span>
                            </label>
                            {ward.departedAt && (
                              <span class="timestamp">
                                {new Date(ward.departedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                              </span>
                            )}
                          </td>
                          <td>
                            <input
                              type="number"
                              min="0"
                              max={cards}
                              disabled={!ward.departed}
                              class="delivered-input"
                              value={localDeliveredMap[ward.id] !== undefined ? localDeliveredMap[ward.id] : String(delivered)}
                              onChange={(e) => handleDeliveredInputChange(ward.id, e.target.value)}
                              onBlur={(e) => handleDeliveredSubmit(ward, e.target.value)}
                              onKeyDown={(e) => {
                                if (e.key === 'Enter') {
                                  handleDeliveredSubmit(ward, e.target.value);
                                  e.target.blur();
                                }
                              }}
                            />
                            {!ward.departed && <span class="lock-hint">🔒 Depart First</span>}
                          </td>
                          <td>
                            <label class={`checkbox-label ${ward.completed ? 'is-completed' : (!ward.departed ? 'is-disabled' : '')}`}>
                              <input
                                type="checkbox"
                                disabled={!ward.departed}
                                checked={ward.completed}
                                onChange={() => triggerCompletedToggle(ward, ward.completed)}
                              />
                              <span>{ward.completed ? '☑ Completed' : '☐ Mark Complete'}</span>
                            </label>
                            {ward.completedAt && (
                              <span class="timestamp">
                                {new Date(ward.completedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                              </span>
                            )}
                            {!ward.departed && <span class="lock-hint">🔒 Depart First</span>}
                          </td>
                          <td style={{ fontWeight: 700, textAlign: 'center', color: pending > 0 ? '#b45309' : '#15803d' }}>
                            {pending}
                          </td>
                          <td>
                            <div style={{ fontWeight: 700, fontSize: '0.85rem' }}>{progress}%</div>
                            <div class="progress-bar-bg">
                              <div
                                class={`progress-bar-fill ${progress >= 100 ? 'fill-complete' : ''}`}
                                style={{ width: `${Math.min(100, progress)}%` }}
                              ></div>
                            </div>
                          </td>
                          <td>{statusBadge}</td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            </section>

            {/* Bottom Grid: Recent Activity Log & Delivery Run Summary */}
            <div class="bottom-grid">
              <section class="dashboard-card">
                <div class="dashboard-card-header">
                  <h2>Recent Activity Log</h2>
                </div>
                <ul class="log-list">
                  {data.logs.length === 0 ? (
                    <li class="log-item"><span class="log-message">No activity recorded yet</span></li>
                  ) : (
                    data.logs.map((log) => (
                      <li key={log.id} class="log-item">
                        <span class="log-message">{log.details || log.action}</span>
                        <span class="log-time">
                          {new Date(log.createdAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                        </span>
                      </li>
                    ))
                  )}
                </ul>
              </section>

              <section class="dashboard-card">
                <div class="dashboard-card-header">
                  <h2>Delivery Run Summary</h2>
                  <span class="status-badge status-departed">Run #{data.deliveryDay.id}</span>
                </div>
                <div class="daily-summary-box">
                  <div class="summary-row">
                    <span class="label">Total Wards</span>
                    <span class="val">{data.summary.totalWards}</span>
                  </div>
                  <div class="summary-row">
                    <span class="label">Departed Wards</span>
                    <span class="val" style={{ color: '#2563eb' }}>{data.summary.departedWards}</span>
                  </div>
                  <div class="summary-row">
                    <span class="label">Completed Wards</span>
                    <span class="val" style={{ color: '#15803d' }}>{data.summary.completedWards}</span>
                  </div>
                  <div class="summary-row">
                    <span class="label">Total Cards</span>
                    <span class="val">{data.summary.totalCards}</span>
                  </div>
                  <div class="summary-row">
                    <span class="label">Delivered Cards</span>
                    <span class="val" style={{ color: '#2563eb' }}>{data.summary.totalDelivered}</span>
                  </div>
                  <div class="summary-row">
                    <span class="label">Pending Cards</span>
                    <span class="val" style={{ color: '#b45309' }}>{data.summary.totalPending}</span>
                  </div>
                  <div class="summary-row" style={{ paddingTop: '0.85rem', borderTop: '2px solid var(--border-color)' }}>
                    <span class="label" style={{ fontSize: '1rem', fontWeight: 700 }}>Overall Progress</span>
                    <span class="val" style={{ fontSize: '1.2rem', fontWeight: 700, color: 'var(--primary)' }}>
                      {data.summary.overallProgress}%
                    </span>
                  </div>
                </div>
              </section>
            </div>
          </div>
        )}
      </main>

      {/* Confirmation Modal for Delivery Completed */}
      {confirmModal.isOpen && (
        <div class="modal-overlay active">
          <div class="modal">
            <div class="modal-header">
              <h3>Confirm Delivery Completion</h3>
              <button class="modal-close" onClick={() => setConfirmModal({ isOpen: false, wardId: null, wardName: '', targetValue: false })}>&times;</button>
            </div>
            <div class="modal-body">
              <p style={{ fontSize: '0.95rem', color: 'var(--text-primary)', marginBottom: '1rem' }}>
                Are you sure you want to mark delivery for <strong>{confirmModal.wardName}</strong> as <strong>Completed</strong>?
              </p>
              <div style={{ fontSize: '0.8rem', color: 'var(--text-muted)', background: '#eff6ff', padding: '0.75rem', borderRadius: '6px', border: '1px solid #bfdbfe' }}>
                This will record the official completion timestamp for this ward.
              </div>
            </div>
            <div class="modal-footer">
              <button class="btn btn-secondary" onClick={() => setConfirmModal({ isOpen: false, wardId: null, wardName: '', targetValue: false })}>
                Cancel
              </button>
              <button class="btn btn-primary" onClick={() => executeCompletedToggle(confirmModal.wardId, true)}>
                Yes, Mark Completed
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Excel Upload Modal */}
      {showUploadModal && (
        <div class="modal-overlay active">
          <div class="modal">
            <div class="modal-header">
              <h3>Upload New Excel File</h3>
              <button class="modal-close" onClick={() => setShowUploadModal(false)}>&times;</button>
            </div>
            <form onSubmit={handleFileUpload}>
              <div class="modal-body">
                <label class="dropzone" htmlFor="excelFileInput">
                  <div class="dropzone-icon">📁</div>
                  <p><strong>Click to select</strong> your Excel file</p>
                  <span class="hint">Supports .xlsx and .xls files (e.g., Ward Wise Count_14082026.xlsx)</span>
                  <input
                    type="file"
                    id="excelFileInput"
                    class="file-input"
                    accept=".xlsx, .xls"
                    required
                    onChange={(e) => setSelectedFile(e.target.files[0])}
                  />
                </label>

                {selectedFile && (
                  <div class="selected-file-info" style={{ display: 'block' }}>
                    Selected: <strong>{selectedFile.name}</strong> ({(selectedFile.size / 1024).toFixed(1)} KB)
                  </div>
                )}
              </div>

              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onClick={() => setShowUploadModal(false)}>
                  Cancel
                </button>
                <button type="submit" class="btn btn-primary" disabled={isUploading}>
                  {isUploading ? 'Processing...' : 'Process & Load Dashboard'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Send Report Modal */}
      {showReportModal && (
        <div class="modal-overlay active">
          <div class="modal">
            <div class="modal-header">
              <h3>Send Delivery Operations Report</h3>
              <button class="modal-close" onClick={() => setShowReportModal(false)}>&times;</button>
            </div>
            <form onSubmit={handleSendReport}>
              <div class="modal-body">
                <label htmlFor="recipientEmailInput" style={{ display: 'block', fontWeight: 600, fontSize: '0.875rem', marginBottom: '0.4rem' }}>
                  Recipient Email Address
                </label>
                <input
                  type="email"
                  id="recipientEmailInput"
                  required
                  value={recipientEmail}
                  onChange={(e) => setRecipientEmail(e.target.value)}
                  style={{ width: '100%', padding: '0.65rem 0.85rem', border: '1px solid var(--border-color)', borderRadius: '6px', fontSize: '0.95rem' }}
                  placeholder="e.g. mohammed.saluji24@sakec.ac.in"
                />
              </div>

              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onClick={() => setShowReportModal(false)}>
                  Cancel
                </button>
                <button type="submit" class="btn btn-report" disabled={isSendingReport}>
                  {isSendingReport ? 'Sending...' : 'Send Report Now'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Toast Notifications */}
      <div class="toast-container">
        {toasts.map((t) => (
          <div key={t.id} class={`toast ${t.type === 'error' ? 'toast-error' : (t.type === 'success' ? 'toast-success' : '')}`}>
            <span>{t.message}</span>
          </div>
        ))}
      </div>
    </>
  );
}

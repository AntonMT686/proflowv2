/* ProFlow JS - Main Application Logic */

document.addEventListener('DOMContentLoaded', () => {

    /* ============================================================
       SIDEBAR TOGGLE
       ============================================================ */
    const sidebar       = document.getElementById('sidebar');
    const mainWrapper   = document.getElementById('mainWrapper');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const topbarToggle  = document.getElementById('topbarToggle');

    const isMobile = () => window.innerWidth <= 768;

    function toggleSidebar() {
        if (isMobile()) {
            sidebar?.classList.toggle('mobile-open');
        } else {
            sidebar?.classList.toggle('collapsed');
            localStorage.setItem('sidebar_collapsed', sidebar?.classList.contains('collapsed') ? '1' : '0');
        }
    }

    sidebarToggle?.addEventListener('click', toggleSidebar);
    topbarToggle?.addEventListener('click', toggleSidebar);

    // Restore sidebar state on desktop
    if (!isMobile() && localStorage.getItem('sidebar_collapsed') === '1') {
        sidebar?.classList.add('collapsed');
    }

    // Close sidebar on mobile when clicking outside
    document.addEventListener('click', (e) => {
        if (isMobile() && sidebar?.classList.contains('mobile-open')) {
            if (!sidebar.contains(e.target) && !topbarToggle?.contains(e.target)) {
                sidebar.classList.remove('mobile-open');
            }
        }
    });

    /* ============================================================
       AUTO-DISMISS FLASH MESSAGES
       ============================================================ */
    document.querySelectorAll('.flash-alert').forEach(alert => {
        setTimeout(() => {
            alert.classList.remove('show');
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    /* ============================================================
       CSRF TOKEN FOR AJAX
       ============================================================ */
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    window.pfFetch = async (url, method = 'GET', data = null) => {
        const opts = {
            method,
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
        };
        if (data) opts.body = JSON.stringify(data);
        const res = await fetch(url, opts);
        return res.json();
    };

    /* ============================================================
       TASK CHECKLIST
       ============================================================ */
    const checklistContainer = document.querySelector('.checklist-wrapper');
    if (checklistContainer) {
        checklistContainer.addEventListener('change', async (e) => {
            if (e.target.classList.contains('checklist-check')) {
                const item = e.target.closest('.checklist-item');
                item.classList.toggle('done', e.target.checked);
                await saveChecklist();
                updateChecklistProgress();
            }
        });

        async function saveChecklist() {
            const taskId   = checklistContainer.dataset.taskId;
            const items    = [];
            checklistContainer.querySelectorAll('.checklist-item').forEach(el => {
                items.push({
                    text: el.querySelector('.checklist-label').textContent.trim(),
                    done: el.querySelector('.checklist-check').checked,
                });
            });
            await pfFetch(`/task/update-checklist/${taskId}`, 'POST', { checklist: items });
        }

        function updateChecklistProgress() {
            const total = checklistContainer.querySelectorAll('.checklist-item').length;
            const done  = checklistContainer.querySelectorAll('.checklist-item.done').length;
            const pct   = total > 0 ? Math.round((done / total) * 100) : 0;
            const bar   = document.querySelector('.checklist-progress-bar');
            const label = document.querySelector('.checklist-progress-label');
            if (bar)   bar.style.width = pct + '%';
            if (label) label.textContent = `${done}/${total} completed`;
        }
        updateChecklistProgress();
    }

    /* ============================================================
       TASK STATUS UPDATE (Inline)
       ============================================================ */
    document.querySelectorAll('[data-status-update]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const taskId = btn.dataset.taskId;
            const status = btn.dataset.status;
            const res = await pfFetch(`/task/update-status/${taskId}`, 'POST', { status });
            if (res.success) {
                showToast('Status updated!', 'success');
                setTimeout(() => location.reload(), 800);
            }
        });
    });

    /* ============================================================
       GLOBAL SEARCH
       ============================================================ */
    const searchInput = document.getElementById('globalSearch');
    if (searchInput) {
        let debounce;
        searchInput.addEventListener('input', () => {
            clearTimeout(debounce);
            debounce = setTimeout(() => {
                const q = searchInput.value.trim();
                if (q.length >= 2) {
                    window.location.href = `/task/index?search=${encodeURIComponent(q)}`;
                }
            }, 500);
        });
    }

    /* ============================================================
       CONFIRM DELETE
       ============================================================ */
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', (e) => {
            if (!confirm(el.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    /* ============================================================
       CHART.JS HELPERS
       ============================================================ */
    window.PfCharts = {
        donut(id, labels, data, colors) {
            const ctx = document.getElementById(id);
            if (!ctx) return null;
            return new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{ data, backgroundColor: colors, borderWidth: 2, borderColor: '#fff', hoverOffset: 4 }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 16, font: { size: 12 } } },
                        tooltip: { callbacks: {
                            label: ctx => ` ${ctx.label}: ${ctx.raw} (${((ctx.raw / data.reduce((a,b)=>a+b,0))*100).toFixed(1)}%)`
                        }}
                    },
                    cutout: '65%',
                }
            });
        },

        bar(id, labels, datasets, opts = {}) {
            const ctx = document.getElementById(id);
            if (!ctx) return null;
            return new Chart(ctx, {
                type: 'bar',
                data: { labels, datasets },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'top' } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                        x: { grid: { display: false } },
                        ...opts.scales
                    },
                    ...opts
                }
            });
        },

        line(id, labels, datasets, opts = {}) {
            const ctx = document.getElementById(id);
            if (!ctx) return null;
            return new Chart(ctx, {
                type: 'line',
                data: { labels, datasets: datasets.map(d => ({ ...d, fill: d.fill ?? false, tension: 0.4 })) },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'top' } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                        x: { grid: { display: false } },
                    },
                    ...opts
                }
            });
        },

        horizontalBar(id, labels, data, colors) {
            const ctx = document.getElementById(id);
            if (!ctx) return null;
            return new Chart(ctx, {
                type: 'bar',
                data: { labels, datasets: [{ data, backgroundColor: colors, borderRadius: 4 }] },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, max: 100 } }
                }
            });
        }
    };

    /* ============================================================
       TOAST NOTIFICATIONS
       ============================================================ */
    window.showToast = (message, type = 'info') => {
        const toastEl = document.createElement('div');
        const icons   = { success: 'check-circle', danger: 'exclamation-triangle', warning: 'exclamation-circle', info: 'info-circle' };
        toastEl.className = `alert alert-${type} alert-dismissible fade show flash-alert`;
        toastEl.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;min-width:280px;box-shadow:0 4px 12px rgba(0,0,0,.15);';
        toastEl.innerHTML = `<i class="fas fa-${icons[type]||'info-circle'} me-2"></i>${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
        document.body.appendChild(toastEl);
        setTimeout(() => { toastEl.classList.remove('show'); setTimeout(() => toastEl.remove(), 300); }, 3500);
    };

    /* ============================================================
       DATE PICKERS ENHANCEMENT
       ============================================================ */
    document.querySelectorAll('input[type="date"]').forEach(input => {
        input.style.colorScheme = 'light';
    });

    /* ============================================================
       MODAL FORM SUBMIT (AJAX)
       ============================================================ */
    document.querySelectorAll('[data-ajax-form]').forEach(form => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const url    = form.action;
            const method = form.method.toUpperCase();
            const data   = Object.fromEntries(new FormData(form));
            const res    = await pfFetch(url, method, data);
            if (res.success) {
                showToast(res.message || 'Saved successfully!', 'success');
                if (res.redirect) setTimeout(() => location.href = res.redirect, 800);
                else setTimeout(() => location.reload(), 800);
            } else {
                showToast(res.message || 'An error occurred.', 'danger');
            }
        });
    });

    /* ============================================================
       PROGRESS RING ANIMATION
       ============================================================ */
    document.querySelectorAll('.progress-ring').forEach(ring => {
        const pct = parseFloat(ring.dataset.progress || 0);
        const circle = ring.querySelector('.progress-ring-fill');
        if (circle) {
            const r = parseFloat(circle.getAttribute('r'));
            const c = 2 * Math.PI * r;
            circle.style.strokeDasharray = c;
            circle.style.strokeDashoffset = c - (pct / 100) * c;
        }
    });

    /* ============================================================
        NOTIFICATION MARK AS READ
        ============================================================ */
    document.querySelectorAll('.notif-item').forEach(item => {
        item.addEventListener('click', async (e) => {
            e.preventDefault();
            const notifId = item.dataset.notifId;
            const target = item.getAttribute('href');
            if (notifId) {
                try {
                    const data = await pfFetch(`/notification/read/${notifId}`, 'POST');
                    // Navigate to the record that needs attention (action URL)
                    if (data && data.action_url) { window.location.href = data.action_url; return; }
                } catch (err) {}
                item.classList.remove('unread');
                const badge = document.querySelector('.badge-dot');
                if (badge) {
                    const count = parseInt(badge.textContent) - 1;
                    badge.textContent = count;
                    if (count <= 0) badge.remove();
                }
                if (target && target !== '#') window.location.href = target;
            }
        });
    });

    /* Unread badge auto-refresh (lightweight poll, 60s) */
    setInterval(async () => {
        const badgeHost = document.querySelector('.topbar-btn .fa-bell')?.parentElement;
        if (!badgeHost) return;
        try {
            const data = await pfFetch('/notification/unread-count', 'GET');
            if (!data || data.count === undefined) return;
            let badge = badgeHost.querySelector('.badge-dot');
            if (data.count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'badge-dot';
                    badgeHost.appendChild(badge);
                }
                badge.textContent = data.count;
            } else if (badge) {
                badge.remove();
            }
        } catch (err) {}
    }, 60000);

    /* Mark All Read */
    const markAllBtn = document.getElementById('markAllRead');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            await pfFetch('/notification/mark-all-read', 'POST');
            document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
            const badge = document.querySelector('.badge-dot');
            if (badge) badge.remove();
            showToast('All notifications marked as read', 'success');
        });
    }

    /* ============================================================
       PHASE COLOR INDICATORS
       ============================================================ */
    document.querySelectorAll('[data-phase-color]').forEach(el => {
        el.style.borderLeftColor = el.dataset.phaseColor;
    });

    console.log('%c ProFlow v2.0 Ready ', 'background:#3B4FE8;color:white;font-weight:bold;padding:4px 8px;border-radius:4px;');
});

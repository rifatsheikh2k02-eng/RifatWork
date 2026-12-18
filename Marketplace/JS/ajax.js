/**
 * ajax.js - shared AJAX helper + global UI behaviour.
 * Loaded first on every page. Exposes window.App.
 */
(function () {
    'use strict';

    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content || '';
    const BASE = meta('base-url');

    const App = {
        base: BASE,
        role: meta('user-role'),
        csrf: meta('csrf-token'),

        /** Build an ajax/*.php URL with query params. */
        endpoint(file, params = {}) {
            const url = new URL(`${BASE}/ajax/${file}`, window.location.origin);
            Object.entries(params).forEach(([k, v]) => {
                if (Array.isArray(v)) v.forEach((x) => url.searchParams.append(`${k}[]`, x));
                else if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
            });
            return url.toString();
        },

        /**
         * Fetch wrapper: sends the CSRF token, parses JSON and throws a readable Error on failure.
         * Usage: const data = await App.request('cart.php', { method: 'POST', data: {action: 'add', product_id: 3} });
         */
        async request(file, { method = 'GET', data = null, params = {} } = {}) {
            const opts = { method, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' };
            if (method !== 'GET') {
                const body = data instanceof FormData ? data : new FormData();
                if (!(data instanceof FormData) && data) Object.entries(data).forEach(([k, v]) => body.append(k, v));
                body.set('_csrf', App.csrf);
                opts.headers['X-CSRF-Token'] = App.csrf;
                opts.body = body;
            }
            let res;
            try {
                res = await fetch(App.endpoint(file, params), opts);
            } catch (e) {
                throw new Error('Network error. Check your connection and try again.');
            }
            let json;
            try {
                json = await res.json();
            } catch (e) {
                throw new Error(`Unexpected server response (HTTP ${res.status}).`);
            }
            if (res.status === 401 && json.redirect) {
                App.toast(json.message || 'Please log in first.', 'warning');
                setTimeout(() => { window.location.href = json.redirect; }, 900);
                const err = new Error(json.message); err.handled = true; throw err;
            }
            if (!res.ok || json.success === false) {
                const err = new Error(json.message || `Request failed (HTTP ${res.status}).`);
                err.data = json;
                throw err;
            }
            return json;
        },

        /** Small toast notification. type: success | error | warning | info */
        toast(message, type = 'success', timeout = 3800) {
            const box = document.getElementById('toast-container');
            if (!box) return alert(message);
            const el = document.createElement('div');
            el.className = `toast toast-${type}`;
            el.setAttribute('role', 'status');
            el.textContent = message;
            const close = document.createElement('button');
            close.type = 'button';
            close.className = 'toast-close';
            close.setAttribute('aria-label', 'Close');
            close.innerHTML = '&times;';
            close.addEventListener('click', () => el.remove());
            el.appendChild(close);
            box.appendChild(el);
            requestAnimationFrame(() => el.classList.add('show'));
            setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 300); }, timeout);
        },

        /** Escape text before inserting it into HTML (XSS protection in JS). */
        escape(str) {
            return String(str ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        },

        setLoading(button, loading) {
            if (!button) return;
            button.disabled = loading;
            button.classList.toggle('is-loading', loading);
        },

        debounce(fn, wait = 300) {
            let t;
            return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), wait); };
        },
    };
    window.App = App;

    // ---------------------------------------------------------------
    // Flash messages -> auto-hide
    // ---------------------------------------------------------------
    document.querySelectorAll('[data-dismiss]').forEach((btn) => btn.addEventListener('click', () => btn.closest('.alert')?.remove()));
    setTimeout(() => document.querySelectorAll('#flash-stack .alert-success, #flash-stack .alert-info').forEach((a) => a.classList.add('fade-out')), 5000);

    // ---------------------------------------------------------------
    // Dropdowns, mobile nav and dashboard sidebar
    // ---------------------------------------------------------------
    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-dropdown-toggle]');
        document.querySelectorAll('[data-dropdown].open').forEach((d) => {
            if (!toggle || d !== toggle.closest('[data-dropdown]')) d.classList.remove('open');
        });
        if (toggle) {
            const dd = toggle.closest('[data-dropdown]');
            dd.classList.toggle('open');
        } else if (!e.target.closest('.dropdown-menu')) {
            document.querySelectorAll('[data-dropdown].open').forEach((d) => d.classList.remove('open'));
        }
    });
    document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => document.body.classList.toggle('nav-open'));
    document.querySelector('[data-sidebar-open]')?.addEventListener('click', () => document.body.classList.add('sidebar-open'));
    document.querySelectorAll('[data-sidebar-close]').forEach((b) => b.addEventListener('click', () => document.body.classList.remove('sidebar-open')));

    // ---------------------------------------------------------------
    // Confirm dialogs, auto-submit selects, tabs, password toggle, demo login
    // ---------------------------------------------------------------
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-confirm]');
        if (btn && !window.confirm(btn.dataset.confirm)) e.preventDefault();
    });
    document.querySelectorAll('[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

    document.querySelectorAll('[data-tabs]').forEach((tabs) => {
        tabs.addEventListener('click', (e) => {
            const tab = e.target.closest('[data-tab]');
            if (!tab) return;
            tabs.querySelectorAll('[data-tab]').forEach((t) => t.classList.toggle('active', t === tab));
            document.querySelectorAll('[data-tab-panel]').forEach((p) => { p.hidden = p.dataset.tabPanel !== tab.dataset.tab; });
        });
    });

    document.querySelectorAll('[data-toggle-password]').forEach((btn) => btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.togglePassword);
        input.type = input.type === 'password' ? 'text' : 'password';
        btn.textContent = input.type === 'password' ? 'Show' : 'Hide';
    }));

    document.querySelectorAll('[data-demo-login]').forEach((btn) => btn.addEventListener('click', () => {
        const [email, pass] = btn.dataset.demoLogin.split('|');
        document.getElementById('email').value = email;
        document.getElementById('password').value = pass;
    }));

    // ---------------------------------------------------------------
    // Client-side table filter (instant search in admin/seller tables)
    // ---------------------------------------------------------------
    document.querySelectorAll('[data-table-filter]').forEach((input) => {
        const table = document.querySelector(input.dataset.tableFilter);
        if (!table) return;
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            table.querySelectorAll('tbody tr').forEach((tr) => { tr.hidden = q !== '' && !tr.textContent.toLowerCase().includes(q); });
        });
    });

    // ---------------------------------------------------------------
    // Notifications (AJAX, polled every 30 seconds)
    // ---------------------------------------------------------------
    const notifList = document.querySelector('[data-notif-list]');
    const notifCount = document.querySelector('[data-notif-count]');

    function renderNotifications(data) {
        if (notifCount) {
            notifCount.textContent = data.unread > 9 ? '9+' : data.unread;
            notifCount.hidden = data.unread === 0;
        }
        if (!notifList) return;
        if (!data.items.length) {
            notifList.innerHTML = '<div class="notif-empty">You have no notifications.</div>';
            return;
        }
        notifList.innerHTML = data.items.map((n) => `
            <a class="notif-item ${n.is_read ? '' : 'unread'}" href="${n.link ? App.escape(n.link) : '#'}" data-notif-id="${n.id}">
                <span class="notif-dot notif-${App.escape(n.type)}"></span>
                <span><span class="notif-msg">${App.escape(n.message)}</span><small>${App.escape(n.time)}</small></span>
            </a>`).join('');
    }

    async function loadNotifications() {
        try {
            renderNotifications(await App.request('notifications.php'));
        } catch (e) {
            if (notifList) notifList.innerHTML = `<div class="notif-empty">${App.escape(e.message)}</div>`;
        }
    }

    if (notifList) {
        loadNotifications();
        setInterval(() => { if (!document.hidden) loadNotifications(); }, 30000);
        notifList.addEventListener('click', async (e) => {
            const item = e.target.closest('[data-notif-id]');
            if (!item) return;
            e.preventDefault();
            try { await App.request('notifications.php', { method: 'POST', data: { id: item.dataset.notifId } }); } catch (err) { /* ignore */ }
            if (item.getAttribute('href') !== '#') window.location.href = item.getAttribute('href');
            else loadNotifications();
        });
        document.querySelector('[data-notif-readall]')?.addEventListener('click', async () => {
            try { renderNotifications(await App.request('notifications.php', { method: 'POST' })); App.toast('All notifications marked as read.', 'info'); }
            catch (err) { App.toast(err.message, 'error'); }
        });
    }

    // ---------------------------------------------------------------
    // Live dashboard statistics (AJAX, refreshed every 60 seconds)
    // ---------------------------------------------------------------
    function renderSalesChart(sales) {
        const chart = document.querySelector('[data-sales-chart]');
        if (!chart || !Array.isArray(sales)) return;
        const max = Math.max(1, ...sales.map((d) => d.amount));
        const cur = chart.dataset.currency || '';
        chart.innerHTML = sales.map((d) => `
            <div class="bar-col" title="${App.escape(d.date)}: ${d.orders} orders, ${App.escape(cur)} ${d.amount.toFixed(2)}">
                <span class="bar-value">${d.amount > 0 ? Math.round(d.amount).toLocaleString() : ''}</span>
                <div class="bar-track"><div class="bar-fill" style="height:${Math.round(d.amount / max * 100)}%"></div></div>
                <span class="bar-label">${App.escape(d.label)}</span>
            </div>`).join('');
    }

    async function loadStats() {
        const box = document.querySelector('[data-live-stats]');
        if (!box) return;
        try {
            const data = await App.request('stats.php');
            Object.entries(data.stats).forEach(([key, val]) => {
                const el = box.querySelector(`[data-stat="${key}"]`);
                if (el && el.textContent !== String(val)) {
                    el.textContent = val;
                    el.classList.add('flash-update');
                    setTimeout(() => el.classList.remove('flash-update'), 1200);
                }
            });
            renderSalesChart(data.stats.sales);
            const upd = document.querySelector('[data-stats-updated]');
            if (upd) upd.textContent = `updated ${data.updated}`;
        } catch (e) {
            if (!e.handled) console.warn('Stats:', e.message);
        }
    }
    if (document.querySelector('[data-live-stats]')) {
        loadStats();
        setInterval(() => { if (!document.hidden) loadStats(); }, 60000);
    }

    // ---------------------------------------------------------------
    // Order status updates (AJAX) - detail page form + inline table selects
    // ---------------------------------------------------------------
    document.querySelectorAll('[data-order-status-form]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            App.setLoading(btn, true);
            try {
                const data = await App.request('order_status.php', { method: 'POST', data: new FormData(form) });
                App.toast(data.message, 'success');
                setTimeout(() => window.location.reload(), 700);  // reload to refresh the tracker & history
            } catch (err) {
                if (!err.handled) App.toast(err.message, 'error');
                App.setLoading(btn, false);
            }
        });
    });

    document.querySelectorAll('[data-inline-status]').forEach((select) => {
        select.addEventListener('change', async () => {
            const status = select.value;
            if (!status) return;
            if (status === 'Cancelled' && !confirm('Cancel this order? Stock will be returned.')) { select.value = ''; return; }
            const row = select.closest('tr');
            select.disabled = true;
            try {
                const data = await App.request('order_status.php', { method: 'POST', data: { order_id: select.dataset.inlineStatus, status } });
                const badge = row.querySelector('[data-status-badge]');
                badge.className = `status ${data.status_class}`;
                badge.textContent = data.status;
                if (data.next.length) {
                    select.innerHTML = '<option value="">Move to…</option>' + data.next.map((s) => `<option value="${App.escape(s)}">${App.escape(s)}</option>`).join('');
                    select.disabled = false;
                } else {
                    select.replaceWith(Object.assign(document.createElement('span'), { className: 'muted small', textContent: 'Final' }));
                }
                App.toast(data.message, 'success');
            } catch (err) {
                if (!err.handled) App.toast(err.message, 'error');
                select.value = '';
                select.disabled = false;
            }
        });
    });

    // ---------------------------------------------------------------
    // Admin product approval (AJAX)
    // ---------------------------------------------------------------
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-approve]');
        if (!btn) return;
        const decision = btn.dataset.decision;
        let reason = '';
        if (decision === 'rejected') {
            reason = prompt('Reason for rejecting this listing (shown to the seller):', 'Listing does not follow the marketplace rules.');
            if (reason === null) return;
        }
        App.setLoading(btn, true);
        try {
            const data = await App.request('product_approval.php', { method: 'POST', data: { id: btn.dataset.approve, decision, reason } });
            App.toast(data.message, decision === 'approved' ? 'success' : 'warning');
            const row = btn.closest('[data-approval-row]');
            const badge = row?.querySelector('[data-approval-badge]');
            if (badge) {
                badge.className = `status status-${decision}`;
                badge.textContent = decision.charAt(0).toUpperCase() + decision.slice(1);
                const reasonEl = row.querySelector('[data-approval-reason]');
                if (reasonEl) reasonEl.textContent = decision === 'rejected' ? reason : '';
                row.querySelectorAll('[data-approve]').forEach((b) => { b.hidden = b.dataset.decision === decision; App.setLoading(b, false); });
                Object.entries(data.counts || {}).forEach(([k, v]) => { const c = document.querySelector(`[data-count="${k}"]`); if (c) c.textContent = v; });
            } else if (row) {
                row.remove();   // dashboard mini list
            }
            loadStats();
        } catch (err) {
            if (!err.handled) App.toast(err.message, 'error');
            App.setLoading(btn, false);
        }
    });

    // Ask for an optional reason when an admin removes a product
    document.querySelectorAll('[data-remove-product-form]').forEach((form) => form.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const reason = prompt('Optional: reason for removing (sent to the seller)', '');
        if (reason === null) { e.preventDefault(); return; }
        form.querySelector('[name="reason"]').value = reason;
    }));
})();

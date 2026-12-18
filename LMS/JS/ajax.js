/* =====================================================================
   EduSphere LMS - AJAX helpers and AJAX-driven features
   - LMS.request(): fetch wrapper (JSON, CSRF header, error handling)
   - LMS.toast(), LMS.confirm(), LMS.escape()
   - Course catalog: live search, category filter, sort (ajax/courses.php)
   - Enrollment without page reload (ajax/enroll.php)
   - Notifications dropdown and badge polling (ajax/notifications.php)
   ===================================================================== */
(function () {
    'use strict';

    const meta = (name) => (document.querySelector(`meta[name="${name}"]`) || {}).content || '';

    const LMS = window.LMS = window.LMS || {};
    LMS.base = meta('base-url');
    LMS.csrf = meta('csrf-token');

    /** Escape text before inserting it into HTML (XSS protection on the client). */
    LMS.escape = function (value) {
        return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    };

    LMS.debounce = function (fn, wait) {
        let t;
        return function (...args) {
            clearTimeout(t);
            t = setTimeout(() => fn.apply(this, args), wait);
        };
    };

    /**
     * Send an AJAX request and return the parsed JSON.
     * options: { method: 'GET'|'POST', params: {}, data: {} | FormData }
     * Rejects with an Error whose message is safe to show to the user.
     */
    LMS.request = async function (path, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        // Absolute URLs and root-relative paths are used as-is; anything else is relative to the LMS folder.
        const url = new URL(/^(https?:)?\//.test(path) ? path : LMS.base + '/' + path, window.location.origin);
        Object.entries(options.params || {}).forEach(([k, v]) => {
            if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
        });
        const init = {
            method,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': LMS.csrf, 'Accept': 'application/json' },
        };
        if (method !== 'GET' && options.data) {
            if (options.data instanceof FormData) {
                init.body = options.data;
            } else {
                const fd = new FormData();
                Object.entries(options.data).forEach(([k, v]) => fd.append(k, v));
                init.body = fd;
            }
        }
        let response;
        try {
            response = await fetch(url, init);
        } catch (e) {
            throw new Error('Network error. Check your connection and try again.');
        }
        let json = null;
        try {
            json = await response.json();
        } catch (e) {
            throw new Error('The server returned an invalid response (HTTP ' + response.status + ').');
        }
        if (response.status === 401) {
            LMS.toast(json.message || 'Your session has ended. Please sign in again.', 'warning');
            setTimeout(() => { window.location.href = LMS.base + '/index.php?r=auth/login'; }, 1500);
        }
        if (!response.ok || json.success === false) {
            const err = new Error(json.message || 'Request failed.');
            err.data = json;
            err.status = response.status;
            throw err;
        }
        return json;
    };

    /** Small notification in the bottom-right corner. */
    LMS.toast = function (message, type = 'info', timeout = 4000) {
        let box = document.getElementById('toast-container');
        if (!box) {
            box = document.createElement('div');
            box.id = 'toast-container';
            box.className = 'toast-container';
            document.body.appendChild(box);
        }
        const el = document.createElement('div');
        el.className = 'toast ' + type;
        el.setAttribute('role', 'status');
        el.textContent = message;
        box.appendChild(el);
        setTimeout(() => {
            el.classList.add('is-hiding');
            setTimeout(() => el.remove(), 300);
        }, timeout);
    };

    /** Promise-based confirmation dialog (falls back to window.confirm). */
    LMS.confirm = function (message, okLabel = 'Confirm') {
        const modal = document.getElementById('confirm-modal');
        if (!modal) return Promise.resolve(window.confirm(message));
        return new Promise((resolve) => {
            modal.querySelector('#confirm-text').textContent = message;
            const ok = modal.querySelector('[data-confirm-ok]');
            const cancel = modal.querySelector('[data-confirm-cancel]');
            ok.textContent = okLabel;
            modal.hidden = false;
            ok.focus();
            const close = (result) => {
                modal.hidden = true;
                ok.removeEventListener('click', onOk);
                cancel.removeEventListener('click', onCancel);
                modal.removeEventListener('click', onBackdrop);
                document.removeEventListener('keydown', onKey);
                resolve(result);
            };
            const onOk = () => close(true);
            const onCancel = () => close(false);
            const onBackdrop = (e) => { if (e.target === modal) close(false); };
            const onKey = (e) => { if (e.key === 'Escape') close(false); };
            ok.addEventListener('click', onOk);
            cancel.addEventListener('click', onCancel);
            modal.addEventListener('click', onBackdrop);
            document.addEventListener('keydown', onKey);
        });
    };

    LMS.setLoading = function (button, loading, label) {
        if (!button) return;
        if (loading) {
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.classList.add('is-loading');
            button.innerHTML = '<span class="spinner"></span> ' + LMS.escape(label || 'Please wait…');
        } else {
            button.disabled = false;
            button.classList.remove('is-loading');
            if (button.dataset.originalHtml) button.innerHTML = button.dataset.originalHtml;
        }
    };

    // ------------------------------------------------------------------
    // Course catalog: search + filter + sort without reloading the page
    // ------------------------------------------------------------------
    function initCatalog() {
        const grid = document.getElementById('catalog-grid');
        if (!grid) return;
        const role = grid.dataset.role;
        const q = document.getElementById('catalog-q');
        const category = document.getElementById('catalog-category');
        const sort = document.getElementById('catalog-sort');
        const scope = document.getElementById('catalog-scope');
        const empty = document.getElementById('catalog-empty');
        const count = document.querySelector('[data-catalog-count]');
        let controller = null;
        let requestNo = 0;

        const enrollButton = (c) => {
            if (role !== 'student') {
                return c.can_manage
                    ? `<a class="btn btn-sm btn-light" href="${LMS.escape(c.edit_url)}">Edit</a><a class="btn btn-sm btn-primary" href="${LMS.escape(c.url)}">Manage</a>`
                    : `<a class="btn btn-sm btn-light" href="${LMS.escape(c.url)}">View course</a>`;
            }
            if (c.enrollment_status === 'approved') return `<a class="btn btn-sm btn-primary" href="${LMS.escape(c.url)}">Open course</a>`;
            if (c.enrollment_status === 'pending') return `<button class="btn btn-sm btn-light" disabled>Awaiting approval</button>`;
            if (c.enrolled >= c.capacity) return `<button class="btn btn-sm btn-light" disabled>Course full</button>`;
            return `<a class="btn btn-sm btn-light" href="${LMS.escape(c.url)}">Details</a>
                    <button class="btn btn-sm btn-primary" data-enroll="${c.id}">${c.requires_approval ? 'Request' : 'Enroll'}</button>`;
        };

        const statusBadge = (c) => {
            if (c.status !== 'published') return `<span class="badge badge-neutral course-badge">${LMS.escape(c.status)}</span>`;
            if (c.enrollment_status === 'approved') return '<span class="badge badge-success course-badge">Enrolled</span>';
            if (c.enrollment_status === 'pending') return '<span class="badge badge-warning course-badge">Pending</span>';
            if (c.requires_approval) return '<span class="badge badge-info course-badge">Approval</span>';
            return '';
        };

        const card = (c) => `
            <div class="course-card" data-course-id="${c.id}">
                <a class="course-cover" href="${LMS.escape(c.url)}" style="background:${LMS.escape(c.gradient)}">
                    ${c.image ? `<img src="${LMS.escape(c.image)}" alt="" loading="lazy">` : `<span class="course-initials">${LMS.escape(c.initials)}</span>`}
                    <span class="course-code">${LMS.escape(c.code)}</span>
                    ${statusBadge(c)}
                </a>
                <div class="course-body">
                    <span class="course-category">${LMS.escape(c.category)}</span>
                    <h4><a href="${LMS.escape(c.url)}">${LMS.escape(c.title)}</a></h4>
                    <p class="course-desc">${LMS.escape(c.description)}</p>
                    <p class="course-teacher">${LMS.escape(c.teacher)} · ${LMS.escape(c.credit_hours)} credits</p>
                    <div class="course-meta">
                        <span data-seats>${c.enrolled} / ${c.capacity} students</span>
                        <span>${c.materials} files</span>
                    </div>
                    <div class="course-actions">${enrollButton(c)}</div>
                </div>
            </div>`;

        async function load() {
            const myNo = ++requestNo;
            if (controller) controller.abort?.();
            grid.setAttribute('aria-busy', 'true');
            grid.classList.add('is-loading');
            try {
                const data = await LMS.request('ajax/courses.php', {
                    params: { q: q.value.trim(), category: category.value, sort: sort.value, scope: scope ? scope.value : 'all' },
                });
                if (myNo !== requestNo) return; // a newer search finished first
                grid.innerHTML = data.courses.map(card).join('');
                empty.hidden = data.courses.length > 0;
                if (count) count.textContent = data.count + (data.count === 1 ? ' course found' : ' courses found');
            } catch (e) {
                grid.innerHTML = '';
                empty.hidden = false;
                LMS.toast(e.message, 'error');
            } finally {
                grid.removeAttribute('aria-busy');
                grid.classList.remove('is-loading');
            }
        }

        q.addEventListener('input', LMS.debounce(load, 300));
        [category, sort, scope].forEach((el) => el && el.addEventListener('change', load));
        // Keep the top-bar search in sync with the catalog search.
        const topSearch = document.querySelector('.topbar-search input[name="q"]');
        if (topSearch) {
            topSearch.closest('form').addEventListener('submit', (e) => {
                e.preventDefault();
                q.value = topSearch.value;
                load();
            });
        }

        grid.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-enroll]');
            if (!btn) return;
            const cardEl = btn.closest('.course-card');
            LMS.setLoading(btn, true, 'Enrolling…');
            try {
                const res = await LMS.request('ajax/enroll.php', { method: 'POST', data: { course_id: btn.dataset.enroll } });
                LMS.toast(res.message, 'success');
                const actions = cardEl.querySelector('.course-actions');
                const url = cardEl.querySelector('.course-cover').getAttribute('href');
                actions.innerHTML = res.status === 'approved'
                    ? `<a class="btn btn-sm btn-primary" href="${LMS.escape(url)}">Open course</a>`
                    : '<button class="btn btn-sm btn-light" disabled>Awaiting approval</button>';
                const seats = cardEl.querySelector('[data-seats]');
                if (seats && res.enrolled !== null) seats.textContent = seats.textContent.replace(/^\d+/, res.enrolled);
                const cover = cardEl.querySelector('.course-cover');
                cover.querySelector('.course-badge')?.remove();
                cover.insertAdjacentHTML('beforeend', res.status === 'approved'
                    ? '<span class="badge badge-success course-badge">Enrolled</span>'
                    : '<span class="badge badge-warning course-badge">Pending</span>');
            } catch (err) {
                LMS.toast(err.message, 'error');
                LMS.setLoading(btn, false);
            }
        });

        load();
    }

    // ------------------------------------------------------------------
    // Enroll button on the course page
    // ------------------------------------------------------------------
    function initCourseEnroll() {
        document.querySelectorAll('form[data-ajax-enroll]').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = form.querySelector('button');
                LMS.setLoading(btn, true, 'Enrolling…');
                try {
                    const res = await LMS.request('ajax/enroll.php', { method: 'POST', data: { course_id: form.dataset.ajaxEnroll } });
                    LMS.toast(res.message, 'success');
                    if (res.status === 'approved') {
                        // Reload so the materials, assignments and quizzes tabs appear.
                        setTimeout(() => window.location.reload(), 900);
                    } else {
                        form.outerHTML = '<span class="chip-light chip-lg">Waiting for approval</span>';
                    }
                } catch (err) {
                    LMS.toast(err.message, 'error');
                    LMS.setLoading(btn, false);
                }
            });
        });
    }

    // ------------------------------------------------------------------
    // Notifications
    // ------------------------------------------------------------------
    function initNotifications() {
        const dropdown = document.getElementById('notif-dropdown');
        if (!dropdown) return;
        const badge = document.getElementById('notif-count');
        const list = document.getElementById('notif-list');
        const readAll = document.getElementById('notif-read-all');

        const setCount = (n) => {
            badge.textContent = n > 9 ? '9+' : n;
            badge.hidden = n === 0;
        };

        async function load(renderList) {
            try {
                const data = await LMS.request('ajax/notifications.php');
                setCount(data.unread);
                if (!renderList) return;
                list.innerHTML = data.items.length
                    ? data.items.map((n) => `
                        <a class="notif-item${n.is_read ? '' : ' unread'}" href="${n.link ? LMS.escape(n.link) : '#'}" data-notif-id="${n.id}">
                            <span class="notif-dot"></span>
                            <span>${LMS.escape(n.message)}<small>${LMS.escape(n.time_ago)}</small></span>
                        </a>`).join('')
                    : '<div class="empty-mini">You are all caught up.</div>';
            } catch (e) {
                if (renderList) list.innerHTML = '<div class="empty-mini">Could not load notifications.</div>';
            }
        }

        dropdown.querySelector('[data-dropdown-toggle]').addEventListener('click', () => {
            if (!dropdown.classList.contains('open')) {
                list.innerHTML = '<div class="loader-row"><span class="spinner"></span></div>';
                load(true);
            }
        });

        list.addEventListener('click', async (e) => {
            const item = e.target.closest('[data-notif-id]');
            if (!item || !item.classList.contains('unread')) return;
            e.preventDefault();
            try {
                const res = await LMS.request('ajax/notifications.php', { method: 'POST', data: { id: item.dataset.notifId } });
                setCount(res.unread);
            } finally {
                if (item.getAttribute('href') !== '#') window.location.href = item.href;
            }
        });

        readAll.addEventListener('click', async () => {
            try {
                const res = await LMS.request('ajax/notifications.php', { method: 'POST', data: {} });
                setCount(res.unread);
                list.querySelectorAll('.unread').forEach((el) => el.classList.remove('unread'));
                LMS.toast('All notifications marked as read.', 'success', 2500);
            } catch (e) {
                LMS.toast(e.message, 'error');
            }
        });

        load(false);
        setInterval(() => { if (!document.hidden) load(false); }, 60000);
    }

    document.addEventListener('DOMContentLoaded', () => {
        initCatalog();
        initCourseEnroll();
        initNotifications();
    });
})();

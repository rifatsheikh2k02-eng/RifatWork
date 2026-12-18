/* =====================================================================
   EduSphere LMS - dashboard and UI behaviour
   Sidebar, dropdowns, alerts, confirm dialogs, table search/filter, tabs,
   charts, AJAX stats refresh, XML academic events widget, file inputs.
   ===================================================================== */
(function () {
    'use strict';
    const LMS = window.LMS;

    // ---------------- sidebar (mobile drawer) ----------------
    function initSidebar() {
        const body = document.body;
        document.querySelectorAll('[data-sidebar-toggle]').forEach((b) =>
            b.addEventListener('click', () => body.classList.toggle('sidebar-open')));
        document.querySelectorAll('[data-sidebar-close]').forEach((b) =>
            b.addEventListener('click', () => body.classList.remove('sidebar-open')));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') body.classList.remove('sidebar-open'); });
    }

    // ---------------- dropdowns ----------------
    function initDropdowns() {
        document.addEventListener('click', (e) => {
            const toggle = e.target.closest('[data-dropdown-toggle]');
            document.querySelectorAll('.dropdown.open').forEach((d) => {
                if (!d.contains(e.target) || (toggle && d !== toggle.closest('.dropdown'))) d.classList.remove('open');
            });
            if (toggle) toggle.closest('.dropdown').classList.toggle('open');
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') document.querySelectorAll('.dropdown.open').forEach((d) => d.classList.remove('open'));
        });
    }

    // ---------------- flash alerts ----------------
    function initAlerts() {
        const hide = (el) => { el.classList.add('is-hiding'); setTimeout(() => el.remove(), 300); };
        document.querySelectorAll('[data-dismiss-alert]').forEach((b) => b.addEventListener('click', () => hide(b.closest('.alert'))));
        document.querySelectorAll('.alert[data-autohide]').forEach((a) => {
            if (!a.classList.contains('alert-error')) setTimeout(() => hide(a), 6000);
        });
    }

    // ---------------- confirmation dialogs ----------------
    function initConfirm() {
        document.addEventListener('submit', async (e) => {
            const form = e.target;
            if (!form.dataset.confirm || form.dataset.confirmed) return;
            e.preventDefault();
            if (await LMS.confirm(form.dataset.confirm)) {
                form.dataset.confirmed = '1';
                LMS.setLoading(form.querySelector('button'), true, '');
                form.submit();
            }
        });
        document.addEventListener('click', async (e) => {
            const link = e.target.closest('a[data-confirm-link]');
            if (!link) return;
            e.preventDefault();
            if (await LMS.confirm(link.dataset.confirmLink, 'Continue')) window.location.href = link.href;
        });
    }

    // ---------------- table search & filter ----------------
    function initTables() {
        const apply = (table) => {
            const search = document.querySelector(`[data-table-search="#${table.id}"]`);
            const filters = document.querySelectorAll(`[data-table-filter="#${table.id}"]`);
            const term = search ? search.value.trim().toLowerCase() : '';
            let visible = 0;
            table.querySelectorAll('tbody tr:not(.empty-row)').forEach((row) => {
                if (row.querySelector('.empty-cell')) return;
                let show = !term || row.textContent.toLowerCase().includes(term);
                filters.forEach((f) => {
                    if (f.value && row.dataset[f.dataset.filterKey] !== f.value) show = false;
                });
                row.hidden = !show;
                if (show) visible++;
            });
            const empty = table.querySelector('.empty-row');
            const hasRows = table.querySelectorAll('tbody tr:not(.empty-row)').length > 0 && !table.querySelector('.empty-cell');
            if (empty) empty.hidden = !hasRows || visible > 0;
        };
        document.querySelectorAll('[data-table-search]').forEach((input) => {
            const table = document.querySelector(input.dataset.tableSearch);
            if (table) input.addEventListener('input', () => apply(table));
            // Do not submit GET filter forms when pressing Enter in the live search box.
            input.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
        });
        document.querySelectorAll('[data-table-filter]').forEach((select) => {
            const table = document.querySelector(select.dataset.tableFilter);
            if (table) select.addEventListener('change', () => apply(table));
        });
        // Simple list search (announcements)
        document.querySelectorAll('[data-list-search]').forEach((input) => {
            const list = document.querySelector(input.dataset.listSearch);
            input.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
            input.addEventListener('input', () => {
                const term = input.value.trim().toLowerCase();
                let visible = 0;
                list.querySelectorAll('[data-list-item]').forEach((item) => {
                    item.hidden = term && !item.textContent.toLowerCase().includes(term);
                    if (!item.hidden) visible++;
                });
                const empty = list.querySelector('[data-list-empty]');
                if (empty) empty.hidden = visible > 0 || !list.querySelector('[data-list-item]');
            });
        });
        // Selects that submit their GET form immediately
        document.querySelectorAll('select[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.submit()));
    }

    // ---------------- tabs ----------------
    function initTabs() {
        document.querySelectorAll('[data-tabs]').forEach((tabs) => {
            tabs.querySelectorAll('[data-tab]').forEach((tab) => {
                tab.addEventListener('click', () => {
                    tabs.querySelectorAll('[data-tab]').forEach((t) => t.classList.toggle('active', t === tab));
                    tabs.querySelectorAll('[data-pane]').forEach((p) => p.classList.toggle('active', p.dataset.pane === tab.dataset.tab));
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tab.dataset.tab);
                    history.replaceState(null, '', url);
                });
            });
        });
    }

    // ---------------- charts ----------------
    function initCharts() {
        const charts = document.querySelectorAll('.bar-chart');
        if (!charts.length) return;
        requestAnimationFrame(() => setTimeout(() => charts.forEach((c) => c.classList.add('animated')), 80));
    }

    // ---------------- dashboard stats refresh (AJAX) ----------------
    function initStats() {
        const buttons = document.querySelectorAll('[data-refresh-stats]');
        if (!buttons.length) return;
        const updated = document.querySelectorAll('[data-stats-updated]');

        async function refresh(button, silent) {
            if (button) LMS.setLoading(button, true, 'Refreshing…');
            try {
                const data = await LMS.request('ajax/dashboard.php');
                Object.entries(data.stats).forEach(([key, value]) => {
                    document.querySelectorAll(`[data-stat="${key}"]`).forEach((el) => {
                        let text = value === null ? '—' : String(value);
                        if (key === 'average' && value !== null) text += '%';
                        if (el.textContent !== text) {
                            el.textContent = text;
                            el.classList.remove('bump');
                            void el.offsetWidth;
                            el.classList.add('bump');
                        }
                    });
                });
                updated.forEach((u) => { u.textContent = 'Updated ' + data.updated_at; });
                const activity = document.querySelector('[data-activity-list]');
                if (activity && data.activity) {
                    activity.innerHTML = data.activity.map((a) => `
                        <li><span class="timeline-dot"></span><div><strong>${LMS.escape(a.user)}</strong>
                        <span class="muted">${LMS.escape(a.details || a.action)}</span>
                        <small class="muted d-block">${LMS.escape(a.time_ago)}</small></div></li>`).join('');
                }
                if (!silent) LMS.toast('Dashboard updated.', 'success', 2000);
            } catch (e) {
                if (!silent) LMS.toast(e.message, 'error');
            } finally {
                if (button) LMS.setLoading(button, false);
            }
        }

        buttons.forEach((b) => b.addEventListener('click', () => refresh(b, false)));
        // Refresh silently every 2 minutes while the tab is visible.
        setInterval(() => { if (!document.hidden) refresh(null, true); }, 120000);
    }

    // ---------------- academic events from events.xml (AJAX) ----------------
    function initEvents() {
        document.querySelectorAll('[data-events-widget]').forEach((widget) => {
            const list = widget.querySelector('[data-events-list]');
            const filter = widget.querySelector('[data-events-filter]');
            const semester = widget.querySelector('[data-events-semester]');
            const limit = widget.dataset.limit || 5;

            async function load() {
                list.innerHTML = '<div class="loader-row"><span class="spinner"></span> Loading events…</div>';
                try {
                    const data = await LMS.request('ajax/events.php', { params: { type: filter.value, upcoming: 1, limit } });
                    if (semester && data.semester) semester.textContent = data.semester + ' · loaded from events.xml';
                    list.innerHTML = data.events.length ? data.events.map((ev) => `
                        <div class="event-item event-type-${LMS.escape(ev.type)}">
                            <div class="event-date"><strong>${LMS.escape(ev.day)}</strong><span>${LMS.escape(ev.month)}</span></div>
                            <div>
                                <h5>${LMS.escape(ev.title)}</h5>
                                <p><span class="badge badge-type-${LMS.escape(ev.type)}">${LMS.escape(ev.type_label)}</span>
                                   ${ev.time_label ? LMS.escape(ev.time_label) + ' · ' : ''}${LMS.escape(ev.location)}${ev.course ? ' · ' + LMS.escape(ev.course) : ''}</p>
                                <p>${ev.days_left === 0 ? '<strong>Today</strong>' : 'In ' + ev.days_left + ' day' + (ev.days_left === 1 ? '' : 's')}</p>
                            </div>
                        </div>`).join('')
                        : '<p class="empty-mini">No upcoming events of this type.</p>';
                } catch (e) {
                    list.innerHTML = `<p class="empty-mini">${LMS.escape(e.message)}</p>`;
                }
            }
            filter.addEventListener('change', load);
            load();
        });
    }

    // ---------------- file inputs ----------------
    function initFiles() {
        document.querySelectorAll('[data-dropzone]').forEach((zone) => {
            const input = zone.querySelector('input[type="file"]');
            const label = zone.querySelector('[data-dropzone-file]');
            ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.add('is-dragover')));
            ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.remove('is-dragover')));
            input.addEventListener('change', () => {
                const f = input.files[0];
                label.textContent = f ? f.name : '';
                zone.classList.toggle('has-file', !!f);
            });
        });
        document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
            const box = document.querySelector(input.dataset.preview);
            input.addEventListener('change', () => {
                const f = input.files[0];
                if (!f || !f.type.startsWith('image/')) return;
                const img = document.createElement('img');
                img.alt = 'Preview';
                img.src = URL.createObjectURL(f);
                box.replaceChildren(img);
            });
        });
    }

    // ---------------- misc ----------------
    function initMisc() {
        document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));

        // Live countdown for assignment deadlines
        document.querySelectorAll('[data-countdown]').forEach((el) => {
            const due = new Date(el.dataset.countdown).getTime();
            const tick = () => {
                const s = Math.floor((due - Date.now()) / 1000);
                if (s <= 0) { el.textContent = 'Closed'; el.classList.add('text-danger'); return; }
                const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), sec = s % 60;
                el.textContent = (d ? d + 'd ' : '') + h + 'h ' + m + 'm ' + (d ? '' : sec + 's');
                setTimeout(tick, 1000);
            };
            tick();
        });

        // Character counter for long text areas
        document.querySelectorAll('textarea[data-counter]').forEach((ta) => {
            const counter = document.createElement('small');
            counter.className = 'muted d-block text-right';
            ta.insertAdjacentElement('afterend', counter);
            const update = () => { counter.textContent = ta.value.length + ' / ' + ta.maxLength; };
            ta.addEventListener('input', update);
            update();
        });

        // Announcement form: audience only applies to global announcements
        const courseSelect = document.querySelector('[data-toggle-audience]');
        const audience = document.querySelector('[data-audience-group]');
        if (courseSelect && audience) {
            const apply = () => { audience.hidden = courseSelect.value !== ''; };
            courseSelect.addEventListener('change', apply);
            apply();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSidebar();
        initDropdowns();
        initAlerts();
        initConfirm();
        initTables();
        initTabs();
        initCharts();
        initStats();
        initEvents();
        initFiles();
        initMisc();
    });
})();

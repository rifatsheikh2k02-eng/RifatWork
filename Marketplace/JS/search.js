/**
 * search.js - live search suggestions + AJAX product filtering.
 * Endpoint: ajax/search.php  (returns JSON products)
 */
(function () {
    'use strict';
    const App = window.App;

    /** Build a product card (same markup as View/layouts/product_card.php). All text is escaped. */
    function renderCard(p, canBuy) {
        const esc = App.escape;
        const rating = p.reviews > 0
            ? `<span class="stars">${'★'.repeat(Math.round(p.rating))}<span class="star-empty">${'★'.repeat(5 - Math.round(p.rating))}</span></span> <span class="muted">(${p.reviews})</span>`
            : '<span class="muted">No reviews yet</span>';
        const heart = '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>';
        const cart = '<svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>';
        const user = '<svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
        return `
        <article class="product-card fade-in">
            <a href="${esc(p.url)}" class="product-thumb">
                <img src="${esc(p.image)}" alt="${esc(p.name)}" loading="lazy">
                <span class="badge ${esc(p.condition_class)}">${esc(p.condition)}</span>
                ${p.stock === 0 ? '<span class="badge badge-soldout">Sold out</span>' : ''}
            </a>
            ${canBuy ? `<button type="button" class="wish-btn ${p.wishlisted ? 'saved' : ''}" data-wishlist="${p.id}" aria-label="Save to wishlist" title="Save to wishlist">${heart}</button>` : ''}
            <div class="product-body">
                <div class="product-cat">${esc(p.category)}</div>
                <h3 class="product-name"><a href="${esc(p.url)}">${esc(p.name)}</a></h3>
                <div class="product-meta">${rating}</div>
                <div class="product-seller">${user} ${esc(p.seller)}</div>
                <div class="product-foot">
                    <span class="price">${esc(p.price_label)}</span>
                    ${canBuy && p.stock > 0 ? `<button type="button" class="btn btn-primary btn-sm btn-icon" data-add-to-cart="${p.id}" title="Add to cart">${cart}<span>Add</span></button>` : ''}
                </div>
            </div>
        </article>`;
    }
    window.renderProductCard = renderCard;

    // ------------------------------------------------------------------
    // 1) Autocomplete suggestions in the header and hero search boxes
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-live-search]').forEach((form) => {
        const input = form.querySelector('[data-suggest-input]');
        const box = form.querySelector('[data-suggest-box]');
        if (!input || !box) return;
        let active = -1;
        let controller = null;

        const close = () => { box.hidden = true; active = -1; };

        const fetchSuggestions = App.debounce(async () => {
            const q = input.value.trim();
            if (q.length < 2) return close();
            controller?.abort?.();
            box.hidden = false;
            box.innerHTML = '<div class="suggest-empty"><span class="spinner spinner-sm"></span> Searching…</div>';
            try {
                const data = await App.request('search.php', { params: { mode: 'suggest', q } });
                if (input.value.trim() !== q) return;    // user kept typing
                if (!data.items.length) {
                    box.innerHTML = `<div class="suggest-empty">No products found for "<strong>${App.escape(q)}</strong>"</div>`;
                    return;
                }
                box.innerHTML = data.items.map((p) => `
                    <a href="${App.escape(p.url)}" class="suggest-item">
                        <img src="${App.escape(p.image)}" alt="">
                        <span><strong>${App.escape(p.name)}</strong><small>${App.escape(p.category)} · ${App.escape(p.condition)}</small></span>
                        <em>${App.escape(p.price_label)}</em>
                    </a>`).join('') +
                    `<button type="submit" class="suggest-all">See all results for "${App.escape(q)}"</button>`;
            } catch (e) {
                box.innerHTML = `<div class="suggest-empty">${App.escape(e.message)}</div>`;
            }
        }, 250);

        input.addEventListener('input', fetchSuggestions);
        input.addEventListener('focus', () => { if (input.value.trim().length >= 2) fetchSuggestions(); });
        input.addEventListener('keydown', (e) => {
            const items = [...box.querySelectorAll('.suggest-item')];
            if (box.hidden || !items.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
                items.forEach((it, i) => it.classList.toggle('active', i === active));
            } else if (e.key === 'Enter' && active >= 0) {
                e.preventDefault();
                window.location.href = items[active].href;
            } else if (e.key === 'Escape') {
                close();
            }
        });
        document.addEventListener('click', (e) => { if (!form.contains(e.target)) close(); });
    });

    // ------------------------------------------------------------------
    // 2) AJAX filtering on the product listing page
    // ------------------------------------------------------------------
    const filterForm = document.querySelector('[data-ajax-filter]');
    if (!filterForm) return;

    const grid = document.querySelector('[data-product-results]');
    const empty = document.querySelector('[data-empty-results]');
    const countEl = document.querySelector('[data-results-count]');
    const loading = document.querySelector('[data-loading]');
    const pager = document.querySelector('[data-pagination]');
    const priceError = filterForm.querySelector('[data-price-error]');
    let currentPage = Number(new URLSearchParams(location.search).get('p') || 1);
    let requestId = 0;

    function collectParams(page = 1) {
        const fd = new FormData(filterForm);
        const params = {};
        for (const [k, v] of fd.entries()) {
            if (k === 'page' || v === '') continue;
            if (k === 'condition[]') (params.condition = params.condition || []).push(v);
            else params[k] = v;
        }
        if (page > 1) params.p = page;
        return params;
    }

    function updateUrl(params) {
        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('page', 'products');
        Object.entries(params).forEach(([k, v]) => Array.isArray(v) ? v.forEach((x) => url.searchParams.append(`${k}[]`, x)) : url.searchParams.set(k, v));
        history.replaceState(null, '', url);
    }

    function renderPagination(page, pages) {
        if (pages <= 1) { pager.innerHTML = ''; return; }
        let html = '<nav class="pagination" aria-label="Pages">';
        for (let i = 1; i <= pages; i++) html += `<a href="#" class="${i === page ? 'active' : ''}" data-page-link="${i}">${i}</a>`;
        pager.innerHTML = html + '</nav>';
    }

    async function runSearch(page = 1) {
        const min = Number(filterForm.min.value), max = Number(filterForm.max.value);
        const badRange = filterForm.min.value !== '' && filterForm.max.value !== '' && min > max;
        priceError.hidden = !badRange;
        if (badRange) return;

        const params = collectParams(page);
        const id = ++requestId;
        loading.hidden = false;
        try {
            const data = await App.request('search.php', { params });
            if (id !== requestId) return;     // a newer search finished first
            currentPage = data.page;
            grid.innerHTML = data.items.map((p) => renderCard(p, data.can_buy)).join('');
            empty.hidden = data.items.length > 0;
            countEl.innerHTML = `<strong>${data.total}</strong> product${data.total === 1 ? '' : 's'} found`;
            renderPagination(data.page, data.pages);
            updateUrl(params);
        } catch (e) {
            if (!e.handled) App.toast(e.message, 'error');
        } finally {
            if (id === requestId) loading.hidden = true;
        }
    }

    const debouncedSearch = App.debounce(() => runSearch(1), 350);
    filterForm.addEventListener('input', (e) => { if (e.target.matches('input[type="search"], input[type="number"]')) debouncedSearch(); });
    filterForm.addEventListener('change', (e) => { if (!e.target.matches('input[type="search"], input[type="number"]')) runSearch(1); });
    document.querySelector('[data-sort-select]')?.addEventListener('change', () => runSearch(1));
    filterForm.addEventListener('submit', (e) => { e.preventDefault(); runSearch(1); document.body.classList.remove('filters-open'); });
    filterForm.querySelector('[data-reset-filters]')?.addEventListener('click', (e) => {
        e.preventDefault();
        filterForm.reset();
        filterForm.querySelectorAll('input[type="search"], input[type="number"]').forEach((i) => { i.value = ''; });
        filterForm.querySelectorAll('input[type="checkbox"]').forEach((i) => { i.checked = false; });
        filterForm.querySelector('select[name="category"]').value = '';
        const sort = document.querySelector('[data-sort-select]');
        if (sort) sort.value = 'newest';
        runSearch(1);
    });
    pager.addEventListener('click', (e) => {
        const link = e.target.closest('[data-page-link]');
        if (!link) return;
        e.preventDefault();
        runSearch(Number(link.dataset.pageLink));
        document.querySelector('.listing-main').scrollIntoView({ behavior: 'smooth' });
    });

    // Mobile filter drawer
    document.querySelector('[data-filters-open]')?.addEventListener('click', () => document.body.classList.add('filters-open'));
    document.querySelector('[data-filters-close]')?.addEventListener('click', () => document.body.classList.remove('filters-open'));
})();

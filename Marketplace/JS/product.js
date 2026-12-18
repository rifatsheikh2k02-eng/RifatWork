/**
 * product.js - product gallery, image upload preview, seller availability toggle
 * and the XML category features (client-side DOMParser + server-side parsed JSON).
 */
(function () {
    'use strict';
    const App = window.App;

    // ------------------------------------------------------------------
    // Product image gallery
    // ------------------------------------------------------------------
    const mainImg = document.querySelector('[data-gallery-main]');
    document.querySelectorAll('[data-gallery-thumb]').forEach((thumb) => thumb.addEventListener('click', () => {
        mainImg.src = thumb.dataset.galleryThumb;
        document.querySelectorAll('[data-gallery-thumb]').forEach((t) => t.classList.toggle('active', t === thumb));
    }));

    // ------------------------------------------------------------------
    // Image upload: client-side type/size check + preview
    // ------------------------------------------------------------------
    const fileInput = document.querySelector('[data-image-input]');
    if (fileInput) {
        const preview = document.querySelector('[data-image-preview]');
        const dropzone = document.querySelector('[data-dropzone]');
        const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        const maxBytes = Number(fileInput.dataset.maxBytes);
        const maxFiles = Number(fileInput.dataset.maxFiles);

        fileInput.addEventListener('change', () => {
            preview.innerHTML = '';
            const files = [...fileInput.files];
            let error = '';
            if (files.length > maxFiles) error = `You can add at most ${maxFiles} more photo(s).`;
            files.forEach((f) => {
                if (!allowed.includes(f.type)) error = `"${f.name}" is not a JPG, PNG, WEBP or GIF image.`;
                else if (f.size > maxBytes) error = `"${f.name}" is larger than ${(maxBytes / 1048576).toFixed(0)} MB.`;
            });
            if (error) {
                App.toast(error, 'error');
                fileInput.value = '';
                return;
            }
            files.forEach((f) => {
                const tile = document.createElement('div');
                tile.className = 'image-tile';
                const img = document.createElement('img');
                img.alt = f.name;
                img.src = URL.createObjectURL(f);
                img.onload = () => URL.revokeObjectURL(img.src);
                const cap = document.createElement('small');
                cap.textContent = `${(f.size / 1024).toFixed(0)} KB`;
                tile.append(img, cap);
                preview.appendChild(tile);
            });
        });
        ['dragenter', 'dragover'].forEach((ev) => dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.add('dragging'); }));
        ['dragleave', 'drop'].forEach((ev) => dropzone.addEventListener(ev, () => dropzone.classList.remove('dragging')));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change'));
        });
    }

    // ------------------------------------------------------------------
    // Seller: show / hide a listing (AJAX)
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-availability-toggle]').forEach((toggle) => toggle.addEventListener('change', async () => {
        toggle.disabled = true;
        try {
            const data = await App.request('product_availability.php', { method: 'POST', data: { product_id: toggle.dataset.availabilityToggle, available: toggle.checked ? 1 : 0 } });
            App.toast(data.message, data.available ? 'success' : 'info');
        } catch (err) {
            toggle.checked = !toggle.checked;
            if (!err.handled) App.toast(err.message, 'error');
        } finally {
            toggle.disabled = false;
        }
    }));

    // ------------------------------------------------------------------
    // XML feature 1: category strip in the header.
    // JavaScript downloads categories.xml and reads it with DOMParser.
    // ------------------------------------------------------------------
    const strip = document.querySelector('[data-xml-category-strip]');
    async function loadXmlCategoryStrip() {
        if (!strip) return;
        try {
            const res = await fetch(`${App.base}/categories.xml`, { cache: 'no-cache' });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const xml = new DOMParser().parseFromString(await res.text(), 'application/xml');
            if (xml.querySelector('parsererror')) throw new Error('Invalid XML');
            const current = new URLSearchParams(location.search).get('slug');
            const items = [...xml.querySelectorAll('category')]
                .filter((c) => c.getAttribute('status') === 'active')
                .map((c) => {
                    const text = (tag) => c.querySelector(tag)?.textContent.trim() || '';
                    const slug = text('slug');
                    const a = document.createElement('a');
                    a.className = 'chip' + (slug === current ? ' chip-active' : '');
                    a.href = `${App.base}/index.php?page=category&slug=${encodeURIComponent(slug)}`;
                    a.title = text('description');
                    a.textContent = `${text('icon')} ${text('name')}`.trim();
                    return a;
                });
            items.forEach((a) => strip.appendChild(a));
        } catch (e) {
            console.warn('Could not load categories.xml:', e.message);
        }
    }
    loadXmlCategoryStrip();

    // ------------------------------------------------------------------
    // XML feature 2: admin preview loaded from ajax/categories.php
    // (PHP parses the XML with SimpleXML and returns JSON).
    // ------------------------------------------------------------------
    const xmlPreview = document.querySelector('[data-xml-preview]');
    async function loadXmlPreview() {
        if (!xmlPreview) return;
        xmlPreview.innerHTML = '<div class="muted small"><span class="spinner spinner-sm"></span> Reading categories.xml…</div>';
        try {
            const data = await App.request('categories.php', { params: { all: 1 } });
            const rows = data.categories.map((c) => `
                <tr><td>${c.id}</td><td>${App.escape(c.icon)} ${App.escape(c.name)}</td>
                <td><span class="status status-${App.escape(c.status)}">${App.escape(c.status)}</span></td><td>${c.productCount}</td></tr>`).join('');
            xmlPreview.innerHTML = `
                <small class="muted">${data.count} categories · generated ${App.escape(new Date(data.generated).toLocaleString())}</small>
                <div class="table-wrap"><table class="table table-compact"><thead><tr><th>ID</th><th>Name</th><th>Status</th><th>Products</th></tr></thead><tbody>${rows}</tbody></table></div>`;
        } catch (e) {
            if (!e.handled) xmlPreview.innerHTML = `<div class="alert alert-error">${App.escape(e.message)}</div>`;
        }
    }
    loadXmlPreview();
    document.querySelector('[data-xml-reload]')?.addEventListener('click', () => { loadXmlPreview(); App.toast('categories.xml reloaded.', 'info', 1800); });

    // ------------------------------------------------------------------
    // Category directory: instant filter of the XML-rendered cards
    // ------------------------------------------------------------------
    const dirFilter = document.querySelector('[data-xml-dir-filter]');
    if (dirFilter) {
        const cards = [...document.querySelectorAll('[data-xml-directory] .directory-card')];
        const emptyMsg = document.querySelector('[data-xml-dir-empty]');
        dirFilter.addEventListener('input', () => {
            const q = dirFilter.value.trim().toLowerCase();
            let shown = 0;
            cards.forEach((c) => { const ok = c.dataset.name.includes(q); c.hidden = !ok; shown += ok; });
            emptyMsg.hidden = shown > 0;
        });
    }
})();

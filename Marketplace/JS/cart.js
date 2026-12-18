/**
 * cart.js - AJAX shopping cart and wishlist.
 * Endpoints: ajax/cart.php (add / update / remove) and ajax/wishlist.php (toggle).
 * The server re-checks stock, availability and prices on every request.
 */
(function () {
    'use strict';
    const App = window.App;

    function updateCartBadge(count) {
        document.querySelectorAll('[data-cart-count]').forEach((b) => {
            b.textContent = count > 99 ? '99+' : count;
            b.hidden = !count;
            b.classList.remove('bump');
            void b.offsetWidth;          // restart animation
            b.classList.add('bump');
        });
    }

    async function cartRequest(action, productId, quantity = 1) {
        const data = await App.request('cart.php', { method: 'POST', data: { action, product_id: productId, quantity } });
        updateCartBadge(data.count);
        return data;
    }
    window.Cart = { request: cartRequest, updateBadge: updateCartBadge };

    // ----- Add to cart buttons on product cards (event delegation also covers AJAX-rendered cards)
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-add-to-cart]');
        if (!btn) return;
        e.preventDefault();
        App.setLoading(btn, true);
        try {
            const data = await cartRequest('add', btn.dataset.addToCart, 1);
            App.toast(data.message, 'success');
        } catch (err) {
            if (!err.handled) App.toast(err.message, 'error');
        } finally {
            App.setLoading(btn, false);
        }
    });

    // ----- Add to cart form on the product details page ("Buy now" still submits normally)
    const addForm = document.querySelector('[data-add-form]');
    if (addForm) {
        addForm.addEventListener('submit', async (e) => {
            if (e.submitter && e.submitter.name === 'buy_now') return;   // normal POST -> checkout
            e.preventDefault();
            const btn = e.submitter || addForm.querySelector('button[type="submit"]');
            const qtyInput = addForm.querySelector('[data-qty-input]');
            App.setLoading(btn, true);
            try {
                const data = await cartRequest('add', addForm.product_id.value, qtyInput.value);
                App.toast(data.message, 'success');
                const max = Math.max(1, Number(qtyInput.max) - Number(qtyInput.value));
                qtyInput.max = max;
                qtyInput.value = 1;
            } catch (err) {
                if (!err.handled) App.toast(err.message, 'error');
            } finally {
                App.setLoading(btn, false);
            }
        });
    }

    // ----- Quantity steppers (+ / - buttons)
    document.addEventListener('click', (e) => {
        const step = e.target.closest('[data-qty-stepper] [data-step]');
        if (!step) return;
        const input = step.parentElement.querySelector('input');
        if (input.disabled) return;
        const min = Number(input.min || 1);
        const max = Number(input.max || 99);
        const next = Math.min(max, Math.max(min, Number(input.value || 1) + Number(step.dataset.step)));
        if (next !== Number(input.value)) {
            input.value = next;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        } else if (Number(step.dataset.step) > 0) {
            App.toast(`Only ${max} available.`, 'warning', 2000);
        }
    });

    // ----- Cart page: live quantity update & remove
    const cartLayout = document.querySelector('[data-cart-layout]');
    if (!cartLayout) return;

    function renderSummary(data) {
        const set = (sel, val) => { const el = document.querySelector(sel); if (el) el.textContent = val; };
        set('[data-cart-subtotal]', data.subtotal);
        set('[data-cart-delivery]', data.delivery);
        set('[data-cart-total]', data.total);
        set('[data-cart-count-text]', data.count);
        const warn = document.querySelector('[data-cart-warning]');
        if (warn) warn.hidden = !data.has_problems;
        document.querySelector('[data-checkout-btn]')?.classList.toggle('disabled', data.has_problems);
        (data.items || []).forEach((it) => {
            const row = document.querySelector(`[data-cart-row="${it.product_id}"]`);
            if (!row) return;
            row.querySelector('[data-line-total]').textContent = it.line_total;
            const prob = row.querySelector('[data-cart-problem]');
            prob.textContent = it.problem;
            prob.hidden = !it.problem;
        });
        if (!data.items || data.items.length === 0) {
            cartLayout.remove();
            document.querySelector('[data-cart-empty]').hidden = false;
        }
    }

    const sendQty = App.debounce(async (input) => {
        const row = input.closest('[data-cart-row]');
        row.classList.add('is-updating');
        try {
            const data = await cartRequest('update', input.dataset.cartQty, input.value);
            renderSummary(data);
        } catch (err) {
            if (!err.handled) App.toast(err.message, 'error');
            if (err.data) renderSummary(err.data);
            const item = err.data?.items?.find((i) => String(i.product_id) === input.dataset.cartQty);
            if (item) input.value = item.quantity;
        } finally {
            row.classList.remove('is-updating');
        }
    }, 350);

    cartLayout.addEventListener('change', (e) => {
        const input = e.target.closest('[data-cart-qty]');
        if (!input) return;
        if (!Number.isInteger(Number(input.value)) || Number(input.value) < 1) input.value = 1;
        sendQty(input);
    });
    cartLayout.querySelectorAll('[data-cart-qty-form]').forEach((f) => f.addEventListener('submit', (e) => {
        e.preventDefault();
        sendQty(f.querySelector('[data-cart-qty]'));
    }));

    cartLayout.querySelectorAll('[data-cart-remove-form]').forEach((form) => form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const row = form.closest('[data-cart-row]');
        row.classList.add('is-updating');
        try {
            const data = await cartRequest('remove', form.product_id.value);
            row.classList.add('removing');
            setTimeout(() => { row.remove(); renderSummary(data); }, 250);
            App.toast(data.message, 'info');
        } catch (err) {
            if (!err.handled) App.toast(err.message, 'error');
            row.classList.remove('is-updating');
        }
    }));
})();

/* ------------------------------------------------------------------
 * Wishlist (heart buttons) - ajax/wishlist.php
 * ------------------------------------------------------------------ */
(function () {
    'use strict';
    const App = window.App;

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-wishlist]');
        if (!btn) return;
        e.preventDefault();
        btn.disabled = true;
        try {
            const data = await App.request('wishlist.php', { method: 'POST', data: { product_id: btn.dataset.wishlist } });
            document.querySelectorAll(`[data-wishlist="${btn.dataset.wishlist}"]`).forEach((b) => b.classList.toggle('saved', data.saved));
            App.toast(data.message, data.saved ? 'success' : 'info');
        } catch (err) {
            if (!err.handled) App.toast(err.message, 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // Remove buttons on the wishlist page
    document.querySelectorAll('[data-wishlist-remove]').forEach((btn) => btn.closest('form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = btn.dataset.wishlistRemove;
        try {
            const data = await App.request('wishlist.php', { method: 'POST', data: { product_id: id, action: 'remove' } });
            document.querySelector(`[data-wishlist-row="${id}"]`)?.remove();
            const total = document.querySelector('[data-wishlist-total]');
            if (total) total.textContent = data.count;
            if (data.count === 0) window.location.reload();
            App.toast(data.message, 'info');
        } catch (err) {
            if (!err.handled) App.toast(err.message, 'error');
        }
    }));
})();

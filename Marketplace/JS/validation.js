/**
 * validation.js - client-side form validation (the server validates everything again).
 * Any <form data-validate novalidate> is checked before submit using the HTML attributes
 * required, minlength, maxlength, min, max, pattern, type="email" and data-match="otherId".
 */
(function () {
    'use strict';

    const messages = {
        required: 'This field is required.',
        email: 'Enter a valid email address.',
        minlength: (n) => `Use at least ${n} characters.`,
        maxlength: (n) => `Use at most ${n} characters.`,
        min: (n) => `Must be at least ${n}.`,
        max: (n) => `Must be at most ${n}.`,
        pattern: 'Please use the requested format.',
        match: 'The values do not match.',
        number: 'Enter a valid number.',
        password: 'Use at least 8 characters with letters and numbers.',
        radio: 'Please choose an option.',
    };

    function fieldError(field) {
        const v = field.value.trim();
        if (field.disabled || field.type === 'hidden') return '';
        if (field.type === 'radio') {
            if (!field.required) return '';
            const group = field.form.querySelectorAll(`input[name="${CSS.escape(field.name)}"]`);
            return [...group].some((r) => r.checked) ? '' : messages.radio;
        }
        if (field.type === 'checkbox') return field.required && !field.checked ? messages.required : '';
        if (field.type === 'file') {
            return field.required && field.files.length === 0 ? 'Please choose at least one image.' : '';
        }
        if (field.required && v === '') return messages.required;
        if (v === '') return '';
        if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return messages.email;
        if (field.minLength > 0 && v.length < field.minLength) return messages.minlength(field.minLength);
        if (field.maxLength > 0 && v.length > field.maxLength) return messages.maxlength(field.maxLength);
        if (field.type === 'number') {
            if (isNaN(Number(v))) return messages.number;
            if (field.min !== '' && Number(v) < Number(field.min)) return messages.min(field.min);
            if (field.max !== '' && Number(v) > Number(field.max)) return messages.max(field.max);
        }
        if (field.pattern && !new RegExp(`^(?:${field.pattern})$`).test(v)) return field.title || messages.pattern;
        if (field.hasAttribute('data-password-strength') && (v.length < 8 || !/[A-Za-z]/.test(v) || !/\d/.test(v))) return messages.password;
        if (field.dataset.match) {
            const other = document.getElementById(field.dataset.match);
            if (other && other.value !== field.value) return messages.match;
        }
        return '';
    }

    function showError(field, msg) {
        const holder = field.type === 'radio' ? field.closest('.role-picker, .segmented, .pay-options, .star-input') || field.parentElement
            : field.closest('.qty-stepper, .input-with-btn, .dropzone, .checkbox') || field;
        let el = holder.parentElement.querySelector(':scope > .js-error');
        if (msg) {
            field.classList.add('is-invalid');
            if (!el) {
                el = document.createElement('small');
                el.className = 'field-error js-error';
                holder.insertAdjacentElement('afterend', el);
            }
            el.textContent = msg;
        } else {
            field.classList.remove('is-invalid');
            el?.remove();
        }
    }

    function validateForm(form) {
        let firstBad = null;
        const seenRadio = new Set();
        form.querySelectorAll('input, select, textarea').forEach((field) => {
            if (field.type === 'radio') {
                if (seenRadio.has(field.name)) return;
                seenRadio.add(field.name);
            }
            const msg = fieldError(field);
            showError(field, msg);
            if (msg && !firstBad) firstBad = field;
        });
        if (firstBad) {
            firstBad.focus({ preventScroll: true });
            firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return !firstBad;
    }

    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!validateForm(form)) {
                e.preventDefault();
                e.stopImmediatePropagation();
                window.App?.toast('Please fix the highlighted fields.', 'error');
            } else {
                form.querySelectorAll('button[type="submit"]').forEach((b) => b.classList.add('is-loading'));
            }
        });
        // Validate fields as the user leaves them
        form.addEventListener('focusout', (e) => {
            const f = e.target;
            if (f.matches('input, select, textarea') && (f.value !== '' || f.classList.contains('is-invalid'))) showError(f, fieldError(f));
        });
        form.addEventListener('change', (e) => {
            if (e.target.type === 'radio' || e.target.type === 'checkbox') showError(e.target, fieldError(e.target));
        });
    });

    // Password strength meter
    document.querySelectorAll('[data-password-strength]').forEach((input) => {
        const bar = input.parentElement.querySelector('[data-strength-bar]');
        if (!bar) return;
        input.addEventListener('input', () => {
            const v = input.value;
            let score = 0;
            if (v.length >= 8) score++;
            if (v.length >= 12) score++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;
            const levels = ['#ef4444', '#f97316', '#eab308', '#22c55e', '#16a34a'];
            bar.style.width = `${Math.max(v ? 15 : 0, score * 20)}%`;
            bar.style.background = levels[Math.max(0, score - 1)];
        });
    });

    // Character counter for textareas
    document.querySelectorAll('[data-char-count]').forEach((ta) => {
        const counter = ta.parentElement.querySelector('[data-char-counter]');
        const update = () => { if (counter) counter.textContent = ta.value.length; };
        ta.addEventListener('input', update);
        update();
    });
})();

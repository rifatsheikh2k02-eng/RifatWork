/* =====================================================================
   EduSphere LMS - client-side form validation
   Every <form data-validate> is checked before submit (the server checks
   again - this layer only gives faster feedback).
   Supported: required, type=email|number, minlength, maxlength, min, max,
   pattern, data-match="otherFieldId", file data-max-size / data-extensions.
   Other scripts can add checks by listening for the "lms:validate" event
   and pushing messages into event.detail.errors.
   ===================================================================== */
(function () {
    'use strict';

    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    function labelFor(field) {
        const label = field.id ? document.querySelector(`label[for="${field.id}"]`) : null;
        if (label) return label.childNodes[0].textContent.trim();
        return field.getAttribute('placeholder') || field.name || 'This field';
    }

    function formatBytes(bytes) {
        const units = ['B', 'KB', 'MB', 'GB'];
        let i = 0;
        while (bytes >= 1024 && i < units.length - 1) { bytes /= 1024; i++; }
        return Math.round(bytes * 10) / 10 + ' ' + units[i];
    }

    /** Returns an error message for the field, or '' when it is valid. */
    function checkField(field) {
        if (field.disabled || field.type === 'hidden' || field.closest('[hidden]')) return '';
        const value = field.type === 'file' ? '' : (field.value || '').trim();
        const label = labelFor(field);

        if (field.type === 'radio') {
            if (!field.required) return '';
            const group = field.form.querySelectorAll(`input[name="${CSS.escape(field.name)}"]`);
            return Array.from(group).some((r) => r.checked) ? '' : 'Please choose an option.';
        }
        if (field.type === 'checkbox') {
            return field.required && !field.checked ? 'Please tick this box to continue.' : '';
        }
        if (field.type === 'file') {
            const file = field.files && field.files[0];
            if (!file) return field.required ? 'Please choose a file.' : '';
            const maxSize = parseInt(field.dataset.maxSize || '0', 10);
            if (maxSize && file.size > maxSize) return `The file is too large (max ${formatBytes(maxSize)}).`;
            const exts = (field.dataset.extensions || '').split(',').filter(Boolean);
            const ext = file.name.split('.').pop().toLowerCase();
            if (exts.length && !exts.includes(ext)) return `Allowed file types: ${exts.join(', ').toUpperCase()}.`;
            return '';
        }
        if (field.required && value === '') return `${label} is required.`;
        if (value === '') return '';
        if (field.type === 'email' && !EMAIL_RE.test(value)) return 'Enter a valid email address.';
        if (field.minLength > 0 && value.length < field.minLength) return `${label} must be at least ${field.minLength} characters.`;
        if (field.maxLength > 0 && value.length > field.maxLength) return `${label} must not exceed ${field.maxLength} characters.`;
        if (field.type === 'number') {
            const n = Number(value);
            if (Number.isNaN(n)) return `${label} must be a number.`;
            if (field.min !== '' && n < Number(field.min)) return `${label} must be at least ${field.min}.`;
            if (field.max !== '' && n > Number(field.max)) return `${label} must be at most ${field.max}.`;
        }
        if (field.pattern && !new RegExp('^(?:' + field.pattern + ')$').test(value)) return `${label} has an invalid format.`;
        if (field.dataset.passwordStrength !== undefined && field.required !== false && value.length > 0
            && !(/[A-Za-z]/.test(value) && /\d/.test(value) && value.length >= 8)) {
            return 'Use at least 8 characters with letters and numbers.';
        }
        if (field.dataset.match) {
            const other = document.getElementById(field.dataset.match);
            if (other && other.value !== field.value) return 'Passwords do not match.';
        }
        return '';
    }

    function showError(field, message) {
        const holder = field.closest('.form-group, .dropzone, .option-row, .grade-form, .role-switch, .checkbox') || field.parentElement;
        let box = holder.parentElement.querySelector(`.field-error[data-for="${CSS.escape(field.name)}"]`);
        if (field.type === 'radio') field = field.form.querySelector(`input[name="${CSS.escape(field.name)}"]`);
        const target = field.closest('.dropzone') || field;
        if (message) {
            target.classList.add('is-invalid');
            target.classList.remove('is-valid');
            if (!box) {
                box = document.createElement('div');
                box.className = 'field-error';
                box.dataset.for = field.name;
                const after = field.closest('.input-icon, .dropzone, .role-switch, .checkbox') || field;
                after.insertAdjacentElement('afterend', box);
            }
            box.textContent = message;
        } else {
            target.classList.remove('is-invalid');
            if (field.value && field.type !== 'file') target.classList.add('is-valid');
            if (box) box.remove();
        }
    }

    function validateForm(form) {
        let firstInvalid = null;
        const seenRadio = new Set();
        form.querySelectorAll('input, select, textarea').forEach((field) => {
            if (!field.name || field.type === 'submit') return;
            if (field.type === 'radio') {
                if (seenRadio.has(field.name)) return;
                seenRadio.add(field.name);
            }
            const msg = checkField(field);
            showError(field, msg);
            if (msg && !firstInvalid) firstInvalid = field;
        });
        const event = new CustomEvent('lms:validate', { cancelable: true, detail: { errors: [] } });
        form.dispatchEvent(event);
        if (event.detail.errors.length) {
            if (window.LMS && LMS.toast) event.detail.errors.slice(0, 3).forEach((m) => LMS.toast(m, 'error', 5000));
            if (!firstInvalid) firstInvalid = form.querySelector('.is-invalid') || form;
        }
        if (firstInvalid) {
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (firstInvalid.focus) firstInvalid.focus({ preventScroll: true });
            return false;
        }
        return true;
    }

    function passwordScore(value) {
        let score = 0;
        if (value.length >= 8) score++;
        if (value.length >= 12) score++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
        if (/\d/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;
        return score;
    }

    function initStrength(input) {
        const group = input.closest('.form-group');
        const bar = group && group.querySelector('.strength-bar');
        const text = group && group.querySelector('.strength-text');
        if (!bar) return;
        const levels = [
            ['8%', '#dc2626', 'Too short'], ['25%', '#dc2626', 'Weak'], ['50%', '#d97706', 'Fair'],
            ['70%', '#ca8a04', 'Good'], ['88%', '#16a34a', 'Strong'], ['100%', '#15803d', 'Very strong'],
        ];
        input.addEventListener('input', () => {
            const [w, color, label] = levels[input.value ? passwordScore(input.value) : 0];
            bar.style.width = input.value ? w : '0';
            bar.style.background = color;
            if (text) text.textContent = input.value ? 'Strength: ' + label : 'At least 8 characters with letters and numbers.';
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form[data-validate]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (!validateForm(form)) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return;
                }
                if (form.dataset.confirm) return; // the confirm dialog handles the submit button
                const btn = form.querySelector('button[type="submit"], button:not([type])');
                if (btn && window.LMS && LMS.setLoading) {
                    // Delay so the browser still sends the button's own value.
                    setTimeout(() => LMS.setLoading(btn, true, 'Saving…'), 0);
                }
            });
            form.addEventListener('focusout', (e) => {
                const f = e.target;
                if (f.name && (f.value || f.classList.contains('is-invalid'))) showError(f, checkField(f));
            });
            form.addEventListener('input', (e) => {
                const f = e.target;
                if (f.classList.contains('is-invalid')) showError(f, checkField(f));
                if (f.id) {
                    form.querySelectorAll(`[data-match="${CSS.escape(f.id)}"]`).forEach((m) => { if (m.value) showError(m, checkField(m)); });
                }
            });
            form.addEventListener('change', (e) => {
                if (e.target.type === 'file' || e.target.type === 'radio' || e.target.type === 'checkbox') showError(e.target, checkField(e.target));
            });
        });

        document.querySelectorAll('[data-password-strength]').forEach(initStrength);

        // Show / hide password
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.togglePassword);
                input.type = input.type === 'password' ? 'text' : 'password';
                btn.setAttribute('aria-label', input.type === 'password' ? 'Show password' : 'Hide password');
            });
        });

        // Demo account buttons on the sign-in page
        document.querySelectorAll('[data-demo-email]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('email').value = btn.dataset.demoEmail;
                document.getElementById('password').value = btn.dataset.demoPass;
                document.getElementById('password').focus();
            });
        });

        // Student / teacher fields on the registration page
        const radios = document.querySelectorAll('[data-role-radio]');
        if (radios.length) {
            const apply = () => {
                const role = document.querySelector('[data-role-radio]:checked')?.value || 'student';
                document.querySelectorAll('[data-role-only]').forEach((el) => {
                    el.hidden = el.dataset.roleOnly !== role;
                });
            };
            radios.forEach((r) => r.addEventListener('change', apply));
            apply();
        }
    });

    window.LMSValidation = { validateForm, checkField };
})();

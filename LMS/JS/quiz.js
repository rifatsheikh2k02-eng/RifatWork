/* =====================================================================
   EduSphere LMS - quizzes
   1. Quiz builder (teacher/admin): add/remove questions and options,
      choose the correct answer, live total marks, extra validation.
   2. Quiz player (student): loads questions with AJAX (ajax/quiz.php),
      countdown timer, answer auto-save, navigation palette, submission
      and instant score display.
   ===================================================================== */
(function () {
    'use strict';
    const LMS = window.LMS;
    const MAX_OPTIONS = 6;

    // =================================================================
    // 1. Builder
    // =================================================================
    function initBuilder() {
        const form = document.getElementById('quiz-builder');
        const list = document.getElementById('question-list');
        if (!form || !list) return;
        const summary = form.querySelector('[data-question-summary]');

        const optionRow = (qi, oi, value = '') => `
            <div class="option-row" data-option>
                <label class="correct-toggle" title="Mark as correct answer">
                    <input type="radio" name="questions[${qi}][correct]" value="${oi}">
                    <span><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                </label>
                <input class="form-control" name="questions[${qi}][options][]" value="${LMS.escape(value)}" placeholder="Option ${String.fromCharCode(65 + oi)}">
                <button class="icon-btn" type="button" data-remove-option title="Remove option">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>`;

        const questionCard = (qi) => `
            <div class="card question-card" data-question>
                <div class="question-head">
                    <span class="question-number" data-question-number>Question ${qi + 1}</span>
                    <div class="question-tools">
                        <label class="marks-input">Marks <input class="form-control form-control-sm" type="number" min="0.5" max="100" step="0.5" name="questions[${qi}][marks]" value="1" required data-marks></label>
                        <button class="btn btn-xs btn-danger-soft" type="button" data-remove-question title="Remove question">
                            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                </div>
                <textarea class="form-control" name="questions[${qi}][text]" rows="2" placeholder="Type the question…" required></textarea>
                <div class="option-list" data-options>${[0, 1, 2, 3].map((oi) => optionRow(qi, oi)).join('')}</div>
                <button class="link-btn" type="button" data-add-option>+ Add option</button>
                <small class="muted d-block">Click the circle next to the correct answer.</small>
            </div>`;

        /** Re-number question names so PHP receives a clean questions[i] array. */
        function renumber() {
            let total = 0;
            const questions = list.querySelectorAll('[data-question]');
            questions.forEach((q, qi) => {
                q.querySelector('[data-question-number]').textContent = 'Question ' + (qi + 1);
                q.querySelector('textarea').name = `questions[${qi}][text]`;
                const marks = q.querySelector('[data-marks]');
                marks.name = `questions[${qi}][marks]`;
                total += parseFloat(marks.value) || 0;
                q.querySelectorAll('[data-option]').forEach((row, oi) => {
                    const radio = row.querySelector('input[type="radio"]');
                    radio.name = `questions[${qi}][correct]`;
                    radio.value = oi;
                    const text = row.querySelector('input:not([type="radio"])');
                    text.name = `questions[${qi}][options][]`;
                    text.placeholder = 'Option ' + String.fromCharCode(65 + oi);
                });
                q.querySelector('[data-add-option]').hidden = q.querySelectorAll('[data-option]').length >= MAX_OPTIONS;
            });
            if (summary) summary.textContent = `· ${questions.length} question${questions.length === 1 ? '' : 's'}, ${total} marks`;
        }

        form.addEventListener('click', (e) => {
            if (e.target.closest('[data-add-question]')) {
                const qi = list.querySelectorAll('[data-question]').length;
                list.insertAdjacentHTML('beforeend', questionCard(qi));
                renumber();
                const added = list.lastElementChild;
                added.scrollIntoView({ behavior: 'smooth', block: 'center' });
                added.querySelector('textarea').focus({ preventScroll: true });
            }
            const removeQ = e.target.closest('[data-remove-question]');
            if (removeQ) {
                if (list.querySelectorAll('[data-question]').length === 1) {
                    LMS.toast('A quiz needs at least one question.', 'warning');
                    return;
                }
                removeQ.closest('[data-question]').remove();
                renumber();
            }
            const addO = e.target.closest('[data-add-option]');
            if (addO) {
                const q = addO.closest('[data-question]');
                const opts = q.querySelector('[data-options]');
                const count = opts.querySelectorAll('[data-option]').length;
                if (count >= MAX_OPTIONS) return;
                opts.insertAdjacentHTML('beforeend', optionRow(0, count));
                renumber();
                opts.lastElementChild.querySelector('input:not([type="radio"])').focus();
            }
            const removeO = e.target.closest('[data-remove-option]');
            if (removeO) {
                const opts = removeO.closest('[data-options]');
                if (opts.querySelectorAll('[data-option]').length <= 2) {
                    LMS.toast('Each question needs at least two options.', 'warning');
                    return;
                }
                removeO.closest('[data-option]').remove();
                renumber();
            }
        });
        form.addEventListener('input', (e) => { if (e.target.matches('[data-marks]')) renumber(); });

        // Extra checks run by validation.js before submit.
        form.addEventListener('lms:validate', (e) => {
            list.querySelectorAll('[data-question]').forEach((q, qi) => {
                const options = Array.from(q.querySelectorAll('[data-option]'));
                const filled = options.filter((row) => row.querySelector('input:not([type="radio"])').value.trim() !== '');
                const correct = options.find((row) => row.querySelector('input[type="radio"]').checked);
                let msg = '';
                if (filled.length < 2) msg = `Question ${qi + 1}: fill in at least two options.`;
                else if (!correct) msg = `Question ${qi + 1}: choose the correct answer.`;
                else if (correct.querySelector('input:not([type="radio"])').value.trim() === '') msg = `Question ${qi + 1}: the correct answer cannot be empty.`;
                q.classList.toggle('is-invalid', !!msg);
                if (msg) e.detail.errors.push(msg);
            });
        });

        renumber();
    }

    // =================================================================
    // 2. Player
    // =================================================================
    function initPlayer() {
        const root = document.getElementById('quiz-player');
        if (!root) return;
        const api = root.dataset.api;
        const quizId = root.dataset.quizId;
        const body = root.querySelector('[data-quiz-body]');
        const palette = root.querySelector('[data-quiz-palette]');
        const prevBtn = root.querySelector('[data-quiz-prev]');
        const nextBtn = root.querySelector('[data-quiz-next]');
        const submitBtn = root.querySelector('[data-quiz-submit]');
        const timerEl = root.querySelector('[data-quiz-timer]');
        const timerText = timerEl.querySelector('span');
        const progress = root.querySelector('[data-quiz-progress]');
        const answeredText = root.querySelector('[data-quiz-answered]');
        const saveState = root.querySelector('[data-save-state]');

        const state = { attemptId: null, questions: [], answers: {}, index: 0, deadline: 0, submitting: false, finished: false, timer: null };

        function showMessage(message, kind = 'info') {
            body.innerHTML = `<div class="alert alert-${kind}"><span>${LMS.escape(message)}</span></div>
                <a class="btn btn-light" href="${LMS.escape(root.dataset.back)}">Back to quiz</a>`;
            [prevBtn, nextBtn, submitBtn].forEach((b) => { b.disabled = true; });
            timerText.textContent = '--:--';
        }

        function answeredCount() {
            return state.questions.filter((q) => state.answers[q.id]).length;
        }

        function updateProgress() {
            const n = answeredCount();
            progress.style.width = (state.questions.length ? n / state.questions.length * 100 : 0) + '%';
            answeredText.textContent = `${n} of ${state.questions.length} answered`;
            palette.querySelectorAll('button').forEach((b, i) => {
                b.classList.toggle('answered', !!state.answers[state.questions[i].id]);
                b.classList.toggle('current', i === state.index);
            });
        }

        function render() {
            const q = state.questions[state.index];
            const letters = 'ABCDEF';
            body.innerHTML = `
                <div class="q-meta"><span>Question ${state.index + 1} of ${state.questions.length}</span><span>${q.marks} mark${q.marks === 1 ? '' : 's'}</span></div>
                <div class="q-text">${LMS.escape(q.text)}</div>
                <div class="q-options" role="radiogroup">
                    ${q.options.map((o, i) => `
                        <label class="q-option${state.answers[q.id] === o.id ? ' selected' : ''}">
                            <input type="radio" name="q${q.id}" value="${o.id}"${state.answers[q.id] === o.id ? ' checked' : ''}>
                            <span class="q-letter">${letters[i] || i + 1}</span>
                            <span>${LMS.escape(o.text)}</span>
                        </label>`).join('')}
                </div>`;
            prevBtn.disabled = state.index === 0;
            nextBtn.disabled = state.index === state.questions.length - 1;
            updateProgress();
        }

        const saveAnswer = async (questionId, optionId) => {
            saveState.textContent = 'Saving…';
            saveState.className = 'save-state muted small';
            try {
                await LMS.request(api, { method: 'POST', data: { action: 'save', attempt_id: state.attemptId, question_id: questionId, option_id: optionId } });
                saveState.textContent = '✓ Answer saved';
                saveState.className = 'save-state small saved';
            } catch (e) {
                saveState.textContent = 'Not saved: ' + e.message;
                saveState.className = 'save-state small error';
                if (e.data && e.data.result_url) window.location.href = e.data.result_url;
            }
        };

        body.addEventListener('change', (e) => {
            if (e.target.type !== 'radio' || state.finished) return;
            const q = state.questions[state.index];
            state.answers[q.id] = parseInt(e.target.value, 10);
            body.querySelectorAll('.q-option').forEach((l) => l.classList.toggle('selected', l.contains(e.target)));
            updateProgress();
            saveAnswer(q.id, state.answers[q.id]);
        });

        prevBtn.addEventListener('click', () => { if (state.index > 0) { state.index--; render(); } });
        nextBtn.addEventListener('click', () => { if (state.index < state.questions.length - 1) { state.index++; render(); } });
        palette.addEventListener('click', (e) => {
            const b = e.target.closest('button[data-index]');
            if (b) { state.index = parseInt(b.dataset.index, 10); render(); }
        });
        document.addEventListener('keydown', (e) => {
            if (state.finished || !state.questions.length || e.target.matches('input, textarea')) return;
            if (e.key === 'ArrowRight') nextBtn.click();
            if (e.key === 'ArrowLeft') prevBtn.click();
        });

        function tick() {
            const left = Math.max(0, Math.round((state.deadline - Date.now()) / 1000));
            const m = Math.floor(left / 60), s = left % 60;
            timerText.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            timerEl.classList.toggle('warning', left <= 120 && left > 30);
            timerEl.classList.toggle('danger', left <= 30);
            if (left === 0 && !state.finished) {
                clearInterval(state.timer);
                LMS.toast('Time is up! Submitting your answers…', 'warning');
                submit(true);
            }
        }

        async function submit(auto = false) {
            if (state.submitting || state.finished) return;
            if (!auto) {
                const missing = state.questions.length - answeredCount();
                const msg = missing > 0
                    ? `You have ${missing} unanswered question${missing === 1 ? '' : 's'}. Submit anyway? You cannot change answers afterwards.`
                    : 'Submit your quiz now? You cannot change answers afterwards.';
                if (!(await LMS.confirm(msg, 'Submit quiz'))) return;
            }
            state.submitting = true;
            LMS.setLoading(submitBtn, true, 'Submitting…');
            const fd = new FormData();
            fd.append('action', 'submit');
            fd.append('attempt_id', state.attemptId);
            Object.entries(state.answers).forEach(([q, o]) => fd.append(`answers[${q}]`, o));
            try {
                const res = await LMS.request(api, { method: 'POST', data: fd });
                state.finished = true;
                clearInterval(state.timer);
                showResult(res);
            } catch (e) {
                state.submitting = false;
                LMS.setLoading(submitBtn, false);
                if (e.data && e.data.result_url) {
                    window.location.href = e.data.result_url;
                    return;
                }
                LMS.toast(e.message + ' Retrying may help.', 'error', 6000);
            }
        }
        submitBtn.addEventListener('click', () => submit(false));

        function showResult(res) {
            root.querySelector('.quiz-layout').hidden = true;
            root.querySelector('.quiz-topbar').hidden = true;
            const box = root.querySelector('[data-quiz-result]');
            box.hidden = false;
            box.querySelector('[data-result-score]').textContent = res.score;
            box.querySelector('[data-result-total]').textContent = res.total_marks;
            box.querySelector('[data-result-grade]').textContent = res.grade;
            box.querySelector('[data-result-pct]').textContent = res.percentage + '%';
            box.querySelector('[data-result-link]').href = res.result_url;
            const ring = box.querySelector('[data-result-ring]');
            let p = 0;
            const step = () => {
                p = Math.min(res.percentage, p + 2);
                ring.style.setProperty('--p', p);
                if (p < res.percentage) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
            if (res.late) LMS.toast('Time had run out, so only your auto-saved answers were counted.', 'warning', 6000);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        window.addEventListener('beforeunload', (e) => {
            if (state.attemptId && !state.finished) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Load (or resume) the attempt
        (async function load() {
            try {
                const data = await LMS.request(api, { params: { action: 'load', quiz_id: quizId } });
                state.attemptId = data.attempt_id;
                state.questions = data.questions;
                state.answers = Object.assign({}, data.answers || {});
                Object.keys(state.answers).forEach((k) => { state.answers[k] = parseInt(state.answers[k], 10); });
                state.deadline = Date.now() + data.seconds_left * 1000;
                palette.innerHTML = state.questions.map((q, i) => `<button type="button" data-index="${i}" aria-label="Question ${i + 1}">${i + 1}</button>`).join('');
                submitBtn.disabled = false;
                if (data.attempt_no > 1 || answeredCount() > 0) LMS.toast(`Attempt ${data.attempt_no} loaded. Your saved answers were restored.`, 'info');
                render();
                tick();
                state.timer = setInterval(tick, 1000);
            } catch (e) {
                if (e.data && e.data.result_url) {
                    LMS.toast(e.message, 'warning');
                    setTimeout(() => { window.location.href = e.data.result_url; }, 1500);
                    return;
                }
                showMessage(e.message, 'warning');
            }
        })();
    }

    document.addEventListener('DOMContentLoaded', () => {
        initBuilder();
        initPlayer();
    });
})();

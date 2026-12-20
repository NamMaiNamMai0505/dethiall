/* LMS exam interactions — timer ring, proctor, nav sheet, submit sheet,
   drag & drop, result score animation. No dependencies. */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function onReady(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn, { once: true });
        } else {
            fn();
        }
    }

    /* ------------------------------------------------------------- take --- */
    function initTake(root) {
        var form = root.querySelector('#exam-form');
        if (!form) return;

        // Bám đúng chiều cao thanh điều hướng của LMS để chrome bài thi không đè lên.
        function syncStickyOffsets() {
            var siteHeader = document.getElementById('lms-header');
            var chrome = root.querySelector('.ex-chrome');
            var top = siteHeader ? Math.round(siteHeader.getBoundingClientRect().height) : 0;
            root.style.setProperty('--ex-top', top + 'px');
            if (chrome) root.style.setProperty('--ex-chrome-h', Math.round(chrome.getBoundingClientRect().height) + 'px');
        }
        syncStickyOffsets();
        window.addEventListener('resize', syncStickyOffsets);

        var timerEl = root.querySelector('#exam-timer');
        var timerText = root.querySelector('#exam-timer-text');
        var timerFill = root.querySelector('.ex-timer-fill');
        var progressText = root.querySelector('#exam-progress-text');
        var csrf = root.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.content || '';
        var ends = root.dataset.ends ? new Date(root.dataset.ends) : null;
        var durationMs = (parseInt(root.dataset.duration, 10) || 0) * 60000;
        var circumference = 2 * Math.PI * 18;
        var proctorOn = root.dataset.proctor === '1';
        var requireFs = root.dataset.requireFs === '1';
        var autoSubmit = root.dataset.autoSubmit === '1';
        var maxBlur = root.dataset.maxBlur ? parseInt(root.dataset.maxBlur, 10) : null;
        var heartbeatUrl = root.dataset.heartbeat || '';
        var events = [];
        var blurCount = 0;
        var submitted = false;
        var examStarted = !requireFs;

        function push(type, detail) {
            if (!proctorOn || !examStarted || submitted) return;
            events.push({ type: type, detail: detail || '', at: new Date().toISOString() });
            var hidden = root.querySelector('#proctor_events');
            if (hidden) hidden.value = JSON.stringify(events);
            if (['blur', 'visibility', 'window_blur', 'exit_fullscreen', 'tab_hidden'].indexOf(type) >= 0) {
                blurCount++;
            }
            var pc = root.querySelector('#proctor-count');
            var bc = root.querySelector('#blur-count');
            if (pc) pc.textContent = String(events.length);
            if (bc) bc.textContent = String(blurCount);
            if (heartbeatUrl) {
                fetch(heartbeatUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ proctor_events: [{ type: type, detail: detail || '', at: new Date().toISOString() }] }),
                }).catch(function () {});
            }
            if (autoSubmit && maxBlur && blurCount >= maxBlur) {
                doSubmit('max_blur');
            } else if (autoSubmit && (type === 'exit_fullscreen' || type === 'tab_hidden') && requireFs && blurCount >= 2) {
                doSubmit('leave_fullscreen');
            }
        }

        function doSubmit(reason) {
            if (submitted || !form) return;
            submitted = true;
            push('auto_submit', reason || '');
            var hidden = root.querySelector('#proctor_events');
            if (hidden) hidden.value = JSON.stringify(events);
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }

        function setTimerState(state) {
            if (timerEl) timerEl.dataset.state = state;
        }

        function tick() {
            if (!ends) return;
            var d = ends - new Date();
            if (d <= 0) {
                if (timerText) timerText.textContent = '00:00';
                setTimerState('critical');
                doSubmit('timeout');
                return;
            }
            var m = Math.floor(d / 60000);
            var s = Math.floor((d % 60000) / 1000);
            if (timerText) timerText.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            if (timerFill) {
                var ratio = durationMs > 0 ? Math.max(0, Math.min(1, d / durationMs)) : 1;
                timerFill.style.strokeDashoffset = String(circumference * (1 - ratio));
            }
            if (d <= 60000) setTimerState('critical');
            else if (d <= 5 * 60000) setTimerState('warning');
            else setTimerState('normal');
            setTimeout(tick, 500);
        }
        tick();

        if (proctorOn) {
            document.addEventListener('visibilitychange', function () {
                push(document.hidden ? 'tab_hidden' : 'focus', document.hidden ? 'document.hidden' : 'visible');
            });
            window.addEventListener('blur', function () { push('window_blur'); });
            document.addEventListener('fullscreenchange', function () {
                var fs = !!(document.fullscreenElement || document.webkitFullscreenElement);
                push(fs ? 'enter_fullscreen' : 'exit_fullscreen');
            });
        }

        /* answered state + nav */
        function isAnswered(id) {
            var card = form.querySelector('[data-question-id="' + id + '"]');
            if (!card) return false;
            var checks = card.querySelectorAll('input[type="checkbox"][name^="answers["]');
            if (checks.length) return Array.prototype.some.call(checks, function (c) { return c.checked; });
            var radios = card.querySelectorAll('input[type="radio"][name^="answers["]');
            if (radios.length) return Array.prototype.some.call(radios, function (r) { return r.checked; });
            var fields = card.querySelectorAll('input[type="text"][name^="answers["], select[name^="answers["]');
            return fields.length > 0 && Array.prototype.every.call(fields, function (f) { return f.value.trim() !== ''; });
        }

        function refreshNav() {
            var items = root.querySelectorAll('[data-nav-question]');
            var ids = [];
            var seen = {};
            items.forEach(function (btn) {
                var id = btn.dataset.navQuestion;
                if (!seen[id]) { seen[id] = true; ids.push(id); }
            });
            var done = 0;
            ids.forEach(function (id) {
                var answered = isAnswered(id);
                if (answered) done++;
                root.querySelectorAll('[data-nav-question="' + id + '"]').forEach(function (btn) {
                    btn.dataset.done = answered ? '1' : '0';
                });
            });
            if (progressText) progressText.textContent = String(done) + '/' + String(ids.length);
            var pct = ids.length ? Math.round((done / ids.length) * 100) : 0;
            root.querySelectorAll('.ex-progress-fill').forEach(function (bar) { bar.style.width = pct + '%'; });
            root.querySelectorAll('[data-nav-count]').forEach(function (el) { el.textContent = String(done); });
        }

        form.addEventListener('change', function (e) {
            if (e.target.matches('input, select')) refreshNav();
        });
        form.addEventListener('input', function (e) {
            if (e.target.matches('input[type="text"]')) refreshNav();
        });
        refreshNav();

        root.querySelectorAll('[data-nav-target]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById(btn.dataset.navTarget);
                if (target) target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
                closeNavSheet();
            });
        });

        /* current question highlight */
        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    var id = entry.target.dataset.questionId;
                    root.querySelectorAll('[data-nav-question]').forEach(function (b) {
                        b.dataset.current = b.dataset.navQuestion === id ? '1' : '0';
                    });
                });
            }, { rootMargin: '-45% 0px -45% 0px' });
            root.querySelectorAll('[data-question-id]').forEach(function (card) { observer.observe(card); });
        }

        /* nav sheet */
        var navSheet = root.querySelector('#ex-nav-sheet');
        function openNavSheet() {
            if (!navSheet) return;
            navSheet.dataset.open = '1';
            var btn = root.querySelector('#ex-nav-open');
            if (btn) btn.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            var panel = navSheet.querySelector('.ex-nav-sheet-panel');
            if (panel) panel.focus();
        }
        function closeNavSheet() {
            if (!navSheet || navSheet.dataset.open !== '1') return;
            navSheet.dataset.open = '0';
            var btn = root.querySelector('#ex-nav-open');
            if (btn) btn.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
        }
        var navOpen = root.querySelector('#ex-nav-open');
        if (navOpen) navOpen.addEventListener('click', openNavSheet);
        if (navSheet) {
            navSheet.addEventListener('click', function (e) {
                if (e.target.matches('[data-close-nav]')) closeNavSheet();
            });
        }

        /* submit sheet */
        var sheet = root.querySelector('#exam-submit-confirm');
        var opener = root.querySelector('#btn-submit-exam');
        var confirmBtn = root.querySelector('#btn-confirm-submit-exam');
        var cancelBtn = root.querySelector('#btn-cancel-submit-exam');
        function openSheet() {
            if (!sheet) return;
            sheet.dataset.open = '1';
            document.body.style.overflow = 'hidden';
            if (confirmBtn) confirmBtn.focus();
        }
        function closeSheet() {
            if (!sheet || sheet.dataset.open !== '1') return;
            sheet.dataset.open = '0';
            document.body.style.overflow = '';
            if (opener) opener.focus();
        }
        if (opener) opener.addEventListener('click', openSheet);
        if (cancelBtn) cancelBtn.addEventListener('click', closeSheet);
        if (sheet) {
            sheet.addEventListener('click', function (e) {
                if (e.target.matches('[data-close-sheet]')) closeSheet();
            });
        }
        if (confirmBtn) {
            confirmBtn.addEventListener('click', function () {
                if (submitted) return;
                submitted = true;
                confirmBtn.disabled = true;
                form.requestSubmit ? form.requestSubmit() : form.submit();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeSheet();
                closeNavSheet();
            }
        });

        /* fullscreen gate */
        var btnFs = root.querySelector('#btn-enter-fs');
        if (btnFs) {
            btnFs.addEventListener('click', function () {
                var target = document.documentElement;
                var p = target.requestFullscreen ? target.requestFullscreen() : (target.webkitRequestFullscreen && target.webkitRequestFullscreen());
                Promise.resolve(p).then(function () {
                    root.querySelector('#fs-gate')?.classList.add('is-hidden');
                    form.classList.remove('is-hidden');
                    examStarted = true;
                    push('enter_fullscreen', 'user');
                }).catch(function () {
                    if (window.LmsPopup) window.LmsPopup.error('Trình duyệt chặn fullscreen. Cho phép rồi thử lại.');
                });
            });
        }

        /* drag & drop */
        var draggingKey = '';
        root.querySelectorAll('[data-drag-option]').forEach(function (chip) {
            chip.addEventListener('dragstart', function (e) {
                draggingKey = chip.dataset.key || '';
                e.dataTransfer?.setData('text/plain', draggingKey);
                e.dataTransfer?.setData('application/x-lms-answer', draggingKey);
            });
        });
        root.querySelectorAll('[data-drop-blank]').forEach(function (zone) {
            var select = zone.querySelector('select');
            var paint = function () {
                zone.classList.toggle('is-filled', !!(select && select.value));
            };
            zone.addEventListener('dragover', function (e) { e.preventDefault(); zone.classList.add('is-over'); });
            zone.addEventListener('dragleave', function () { zone.classList.remove('is-over'); paint(); });
            zone.addEventListener('drop', function (e) {
                e.preventDefault();
                zone.classList.remove('is-over');
                var key = e.dataTransfer?.getData('application/x-lms-answer') || e.dataTransfer?.getData('text/plain') || draggingKey;
                if (select && key !== '') {
                    select.value = key;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
                paint();
            });
            select?.addEventListener('change', paint);
            paint();
        });
    }

    /* ----------------------------------------------------------- result --- */
    function initResult(root) {
        var score = root.querySelector('[data-score-ring]');
        if (score) {
            var value = parseFloat(score.dataset.score || '0');
            var outOf = parseFloat(score.dataset.outOf || '10') || 10;
            var circumference = 2 * Math.PI * 70;
            var fill = score.querySelector('.ex-score-fill');
            var number = score.querySelector('[data-score-number]');
            var ratio = Math.max(0, Math.min(1, value / outOf));
            if (fill) {
                fill.style.strokeDashoffset = String(circumference);
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        fill.style.strokeDashoffset = String(circumference * (1 - ratio));
                    });
                });
            }
            if (number) {
                if (reduceMotion) {
                    number.textContent = value.toFixed(2);
                } else {
                    var startedAt = null;
                    var duration = 900;
                    var step = function (ts) {
                        if (startedAt === null) startedAt = ts;
                        var t = Math.min(1, (ts - startedAt) / duration);
                        var eased = 1 - Math.pow(1 - t, 3);
                        number.textContent = (value * eased).toFixed(2);
                        if (t < 1) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                }
            }
        }

        var toggle = root.querySelector('#btn-toggle-detail');
        var panel = root.querySelector('#exam-detail');
        if (toggle && panel) {
            toggle.addEventListener('click', function () {
                var open = panel.hasAttribute('hidden');
                if (open) {
                    panel.removeAttribute('hidden');
                    if (!reduceMotion) {
                        panel.animate(
                            [{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'translateY(0)' }],
                            { duration: 240, easing: 'cubic-bezier(.32,.72,0,1)' }
                        );
                    }
                } else {
                    panel.setAttribute('hidden', '');
                }
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.querySelector('[data-toggle-label]').textContent = open ? 'Ẩn chi tiết bài thi' : 'Xem chi tiết bài thi';
                if (open) panel.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
            });
        }
    }

    onReady(function () {
        document.querySelectorAll('[data-exam-page="take"]').forEach(initTake);
        document.querySelectorAll('[data-exam-page="result"]').forEach(initResult);
    });
})();

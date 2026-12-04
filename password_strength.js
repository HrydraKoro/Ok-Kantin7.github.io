/*
 * Password Strength Meter OK-KANTIN7
 * ----------------------------------
 * Menambahkan bar kekuatan password + checklist di bawah input password baru.
 *
 * Otomatis mendeteksi:
 * - #reg_password (form daftar di Login.php dan Register.php)
 * - input[name="password_baru"] (reset_password.php, keamanan.php, editprofile.php)
 * - input[name="password"][autocomplete="new-password"]
 *
 * Tidak memasang meter di input password lama / konfirmasi password.
 */
(function () {
    'use strict';

    var STYLE_ID = 'ok7-psm-style';
    var counter = 0;

    function injectStyle() {
        if (document.getElementById(STYLE_ID)) return;

        var style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = [
            '.ok7-psm{margin-top:8px;font-size:11px;line-height:1.45;color:#6b7280;font-family:inherit;}',
            '.ok7-psm--tight{margin-top:0;}',
            '.ok7-psm-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:5px;}',
            '.ok7-psm-title{font-weight:700;color:#4b5563;}',
            '.ok7-psm-value{font-weight:800;color:#9ca3af;white-space:nowrap;}',
            '.ok7-psm-track{height:6px;border-radius:999px;background:rgba(128,0,32,.10);overflow:hidden;}',
            '.ok7-psm-bar{display:block;width:0;height:100%;border-radius:inherit;background:#9ca3af;transition:width .25s ease,background-color .25s ease;}',
            '.ok7-psm-rules{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2px 10px;margin-top:6px;}',
            '.ok7-psm-rule{display:flex;align-items:flex-start;gap:4px;color:#9ca3af;transition:color .2s ease;}',
            '.ok7-psm-rule::before{content:"\\25CB";flex:0 0 auto;font-size:10px;line-height:1.5;color:#c4c4c4;}',
            '.ok7-psm-rule.is-ok{color:#15803d;}',
            '.ok7-psm-rule.is-ok::before{content:"\\2713";color:#16a34a;font-weight:900;}',
            'html.dark .ok7-psm{color:#d1d5db;}',
            'html.dark .ok7-psm-title{color:#e5e7eb;}',
            'html.dark .ok7-psm-track{background:rgba(255,255,255,.15);}',
            'html.dark .ok7-psm-rule{color:#9ca3af;}',
            'html.dark .ok7-psm-rule::before{color:#6b7280;}',
            'html.dark .ok7-psm-rule.is-ok{color:#86efac;}',
            'html.dark .ok7-psm-rule.is-ok::before{color:#4ade80;}',
            '@media (max-width:420px){.ok7-psm-rules{grid-template-columns:1fr;}}'
        ].join('');

        document.head.appendChild(style);
    }

    function isTarget(input) {
        if (!input || input.tagName !== 'INPUT' || input.type !== 'password') return false;
        if (input.dataset && input.dataset.psmIgnore === '1') return false;

        if (input.id === 'reg_password') return true;
        if (input.name === 'password_baru') return true;
        if (input.name === 'password' && input.getAttribute('autocomplete') === 'new-password') return true;

        return false;
    }

    function evaluate(value) {
        var checks = {
            length: value.length >= 8,
            upper: /[A-Z]/.test(value),
            lower: /[a-z]/.test(value),
            number: /[0-9]/.test(value),
            symbol: /[^A-Za-z0-9]/.test(value)
        };

        var score = 0;
        if (checks.length) score++;
        if (value.length >= 12) score++;
        if (checks.upper) score++;
        if (checks.lower) score++;
        if (checks.number) score++;
        if (checks.symbol) score++;

        // Password di bawah 8 karakter tidak boleh terlihat kuat.
        if (!checks.length) score = Math.min(score, 1);

        return {
            checks: checks,
            score: Math.max(0, Math.min(6, score))
        };
    }

    function levelFor(score, value) {
        if (!value) {
            return { label: 'Belum diisi', color: '#9ca3af', width: 0 };
        }
        if (score <= 2) {
            return {
                label: 'Lemah',
                color: '#dc2626',
                width: score <= 1 ? 16 : 33
            };
        }
        if (score <= 4) {
            return {
                label: 'Sedang',
                color: '#f59e0b',
                width: score === 3 ? 50 : 66
            };
        }
        if (score === 5) {
            return { label: 'Kuat', color: '#16a34a', width: 83 };
        }
        return { label: 'Sangat Kuat', color: '#15803d', width: 100 };
    }

    function update(input, meter) {
        var value = input.value || '';
        var result = evaluate(value);
        var level = levelFor(result.score, value);

        var valueEl = meter.querySelector('.ok7-psm-value');
        var bar = meter.querySelector('.ok7-psm-bar');
        var track = meter.querySelector('.ok7-psm-track');

        if (valueEl) {
            valueEl.textContent = level.label;
            valueEl.style.color = level.color;
        }
        if (bar) {
            bar.style.width = level.width + '%';
            bar.style.backgroundColor = level.color;
        }
        if (track) {
            track.setAttribute('aria-valuenow', String(level.width));
            track.setAttribute('aria-valuetext', level.label);
        }

        var rules = meter.querySelectorAll('.ok7-psm-rule');
        Array.prototype.forEach.call(rules, function (rule) {
            var key = rule.getAttribute('data-rule');
            if (result.checks[key]) {
                rule.classList.add('is-ok');
            } else {
                rule.classList.remove('is-ok');
            }
        });
    }

    function attach(input) {
        if (input.dataset && input.dataset.psmAttached === '1') return;

        var anchor = input.closest ? input.closest('.pass-wrap') : null;
        if (!anchor) anchor = input;

        var next = anchor.nextElementSibling;
        if (next && next.classList && next.classList.contains('ok7-psm')) {
            if (input.dataset) input.dataset.psmAttached = '1';
            return;
        }

        if (input.dataset) input.dataset.psmAttached = '1';

        counter++;
        var meter = document.createElement('div');
        meter.className = 'ok7-psm';
        meter.id = 'ok7-psm-' + counter;

        // Di reset_password.php input langsung berada di dalam <form class="space-y-3">.
        // Margin dari space-y sudah cukup, jadi meter dibuat rapat.
        if (anchor === input && input.parentElement && input.parentElement.tagName === 'FORM') {
            meter.className += ' ok7-psm--tight';
        }

        meter.innerHTML =
            '<div class="ok7-psm-top">' +
                '<span class="ok7-psm-title">Kekuatan password</span>' +
                '<span class="ok7-psm-value" aria-live="polite">Belum diisi</span>' +
            '</div>' +
            '<div class="ok7-psm-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-valuetext="Belum diisi">' +
                '<span class="ok7-psm-bar"></span>' +
            '</div>' +
            '<div class="ok7-psm-rules">' +
                '<span class="ok7-psm-rule" data-rule="length">Minimal 8 karakter</span>' +
                '<span class="ok7-psm-rule" data-rule="upper">Huruf besar</span>' +
                '<span class="ok7-psm-rule" data-rule="lower">Huruf kecil</span>' +
                '<span class="ok7-psm-rule" data-rule="number">Angka</span>' +
                '<span class="ok7-psm-rule" data-rule="symbol">Simbol (opsional)</span>' +
            '</div>';

        anchor.insertAdjacentElement('afterend', meter);

        var described = input.getAttribute('aria-describedby');
        input.setAttribute('aria-describedby', (described ? described + ' ' : '') + meter.id);

        input.addEventListener('input', function () {
            update(input, meter);
        });
        input.addEventListener('change', function () {
            update(input, meter);
        });

        update(input, meter);
    }

    function scan() {
        var inputs = document.querySelectorAll('input[type="password"]');
        Array.prototype.forEach.call(inputs, function (input) {
            if (isTarget(input)) attach(input);
        });
    }

    function init() {
        injectStyle();
        scan();

        if (window.MutationObserver) {
            new MutationObserver(function () {
                scan();
            }).observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

/* =========================================================
   OK-KANTIN7 — animasi.js
   Scroll reveal + angka berjalan. Tanpa dependensi.
   ========================================================= */
(function () {
    'use strict';

    window.__okAnim = true;

    var reduceMotion = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Scroll reveal ---------- */
    var revealItems = Array.prototype.slice.call(document.querySelectorAll('.reveal'));

    function showAll() {
        revealItems.forEach(function (el) { el.classList.add('is-visible'); });
    }

    if (reduceMotion || !('IntersectionObserver' in window)) {
        showAll();
    } else {
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -36px 0px' });

        revealItems.forEach(function (el) { revealObserver.observe(el); });

        /* Jaring pengaman: konten tidak boleh tertinggal tersembunyi. */
        window.setTimeout(function () {
            revealItems.forEach(function (el) {
                var rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight) el.classList.add('is-visible');
            });
        }, 1200);
    }

    /* ---------- Angka berjalan ---------- */
    function animateCount(el) {
        var target = parseFloat(el.getAttribute('data-count'));
        if (!isFinite(target) || reduceMotion) return;

        var decimals = parseInt(el.getAttribute('data-count-decimals') || '0', 10);
        var suffix = el.getAttribute('data-count-suffix') || '';
        var duration = parseInt(el.getAttribute('data-count-duration') || '900', 10);
        var start = null;

        function frame(now) {
            if (start === null) start = now;
            var progress = Math.min((now - start) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            var value = target * eased;
            var text = value.toLocaleString('id-ID', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });
            el.textContent = text + suffix;
            if (progress < 1) window.requestAnimationFrame(frame);
        }

        el.textContent = (0).toLocaleString('id-ID') + suffix;
        window.requestAnimationFrame(frame);
    }

    var counters = Array.prototype.slice.call(document.querySelectorAll('[data-count]'));
    if (counters.length && !reduceMotion && 'IntersectionObserver' in window) {
        var countObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animateCount(entry.target);
                    countObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { countObserver.observe(el); });
    }
})();

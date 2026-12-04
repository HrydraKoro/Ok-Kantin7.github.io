/*
 * Tombol kembali bergaya browser Back.
 * - Jika ada riwayat navigasi, kembali ke halaman sebelumnya (history.back()).
 * - Jika halaman dibuka langsung / tab baru, pakai referrer internal bila ada.
 * - Jika tidak ada keduanya, href pada tombol tetap menjadi fallback.
 */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var link = event.target && event.target.closest
            ? event.target.closest('a[data-back]')
            : null;

        if (!link) return;
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target && link.target !== '_self') return;

        if (window.history.length > 1) {
            event.preventDefault();
            window.history.back();
            return;
        }

        // Tab baru / direct entry: kembali ke referrer hanya jika masih di situs yang sama.
        var referrer = document.referrer;
        if (!referrer) return;

        try {
            var url = new URL(referrer, window.location.href);
            if (url.origin === window.location.origin && url.href !== window.location.href) {
                event.preventDefault();
                // replace() agar halaman saat ini tidak menambah entri riwayat baru.
                window.location.replace(url.href);
            }
        } catch (err) {
            // Biarkan href fallback bekerja.
        }
    });
})();

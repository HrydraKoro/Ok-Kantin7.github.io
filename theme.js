/*
 * Toggle tema per akun.
 * Nilai awal sudah diterapkan oleh theme.php (ok_theme_script) sebelum render.
 * Saat tombol ditekan, kelas `dark` diubah dan preferensi dikirim ke server.
 */
(function () {
    'use strict';

    var config = window.OK_THEME || {};
    var button = document.getElementById('theme-toggle') || document.getElementById('themeToggle');
    if (!button) return;

    // Admin selalu terang; jangan tampilkan tombol yang tidak berpengaruh.
    if (config.admin) {
        button.style.display = 'none';
        return;
    }

    function isDark() {
        return document.documentElement.classList.contains('dark');
    }

    function syncIcons() {
        var dark = isDark();

        var darkIcon = document.getElementById('theme-toggle-dark-icon');
        var lightIcon = document.getElementById('theme-toggle-light-icon');
        if (darkIcon && lightIcon) {
            darkIcon.classList.toggle('hidden', dark);
            lightIcon.classList.toggle('hidden', !dark);
        }

        var moon = document.getElementById('themeIconMoon');
        var sun = document.getElementById('themeIconSun');
        if (moon && sun) {
            moon.classList.toggle('hidden', dark);
            sun.classList.toggle('hidden', !dark);
        }
    }

    function simpanPreferensi(dark) {
        if (!config.user) return;

        var body = new URLSearchParams();
        body.set('dark', dark ? '1' : '0');
        body.set('csrf', config.csrf || (document.querySelector('meta[name="theme-csrf"]') || {}).content || '');

        fetch(config.endpoint || 'theme_preference.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body.toString()
        }).catch(function () {
            // Preferensi tetap berlaku di halaman ini walau jaringan gagal.
        });
    }

    button.addEventListener('click', function () {
        var dark = !isDark();
        document.documentElement.classList.toggle('dark', dark);
        try { localStorage.setItem('color-theme', dark ? 'dark' : 'light'); } catch (e) {}
        syncIcons();
        simpanPreferensi(dark);
    });

    syncIcons();
})();

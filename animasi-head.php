<?php /* Partial: muat animasi bersama. Aman dipakai di semua halaman. */ ?>
<?php require_once __DIR__ . '/theme.php'; ok_theme_script(); ?>
<link rel="stylesheet" href="animasi.css?v=2">
<script>
    document.documentElement.classList.add('anim-ready');
    window.setTimeout(function () {
        if (!window.__okAnim) {
            var items = document.querySelectorAll('.reveal');
            for (var i = 0; i < items.length; i++) items[i].classList.add('is-visible');
        }
    }, 2000);
</script>
<script src="animasi.js?v=1" defer></script>
<script src="theme.js?v=1" defer></script>
<script src="kembali.js?v=1" defer></script>

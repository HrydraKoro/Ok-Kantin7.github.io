<?php
// Deteksi file logo aplikasi (fleksibel ekstensi).
// Prioritas: foto asli (png/jpg/jpeg/webp) dulu, lalu logo-sekolah.svg bawaan.
// Cukup simpan 1 file logo dengan SALAH SATU nama ini di folder yang sama:
//   logo-sekolah.png / logo-sekolah.jpg / logo-sekolah.jpeg / logo-sekolah.webp
//   atau logo.png / logo.jpg
// Hasil: $siteLogo = nama file yang ketemu, atau '' kalau belum ada (pakai logo lama).
$siteLogo = '';
foreach (['logo-sekolah.png', 'logo-sekolah.jpg', 'logo-sekolah.jpeg', 'logo-sekolah.webp', 'logo.png', 'logo.jpg', 'logo-sekolah.svg', 'logo.svg'] as $lf) {
    if (file_exists(__DIR__ . '/' . $lf)) { $siteLogo = $lf; break; }
}
if ($siteLogo === '') {
    // Toleran: file bernama logo* apa pun (mis. "logo-sekolah (1).png") ikut terdeteksi
    $g = glob(__DIR__ . '/logo*.{png,jpg,jpeg,webp,svg}', GLOB_BRACE) ?: [];
    foreach ($g as $f) {
        if (is_file($f)) { $siteLogo = basename($f); break; }
    }
}

if (!function_exists('site_logo_url')) {
    function site_logo_url(): string
    {
        global $siteLogo;
        return $siteLogo !== '' ? (string)$siteLogo : '';
    }
}

if (!function_exists('site_logo_img')) {
    /**
     * Logo brand dengan rasio tetap dan latar transparan.
     * Ukuran default: 44px di HP, 48px di layar besar.
     */
    function site_logo_img(string $class = '', string $alt = 'OK-KANTIN7', string $extraStyle = ''): string
    {
        $src = site_logo_url();
        if ($src === '') {
            return '';
        }

        $cls = trim('site-logo ' . $class);
        $style = 'width:clamp(44px,3.4vw,48px);height:clamp(44px,3.4vw,48px);'
               . 'object-fit:contain;object-position:center;display:block;'
               . 'background:transparent;border:0;border-radius:0;flex:0 0 auto;'
               . $extraStyle;

        return '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"'
             . ' alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '"'
             . ' class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '"'
             . ' style="' . htmlspecialchars($style, ENT_QUOTES, 'UTF-8') . '"'
             . ' decoding="async">';
    }
}

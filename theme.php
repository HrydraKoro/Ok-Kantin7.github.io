<?php
/**
 * Preferensi tema per akun.
 *
 * - Akun baru selalu terang (dark_mode = FALSE).
 * - Akun admin selalu terang agar profil admin mengikuti panel admin.
 * - Nilai disimpan di kolom users.dark_mode dan disalin ke session agar
 *   tidak perlu query database di setiap request.
 */

require_once __DIR__ . '/session_boot.php';

if (!function_exists('ok_theme_user_id')) {
    function ok_theme_user_id(): int
    {
        return (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
    }
}

if (!function_exists('ok_theme_is_admin')) {
    function ok_theme_is_admin(): bool
    {
        $role = strtolower((string)($_SESSION['role'] ?? $_SESSION['Level'] ?? ''));
        return $role === 'admin';
    }
}

if (!function_exists('ok_theme_is_dark')) {
    function ok_theme_is_dark(): bool
    {
        if (ok_theme_user_id() <= 0 || ok_theme_is_admin()) {
            return false;
        }

        return !empty($_SESSION['dark_mode']);
    }
}

if (!function_exists('ok_theme_script')) {
    /**
     * Terapkan tema sebelum halaman dirender supaya tidak berkedip.
     * Panggil di dalam <head>, sebelum stylesheet.
     */
    function ok_theme_script(): void
    {
        $config = [
            'dark'     => ok_theme_is_dark(),
            'user'     => ok_theme_user_id() > 0,
            'admin'    => ok_theme_is_admin(),
            'csrf'     => (string)($_SESSION['csrf_token'] ?? ''),
            'endpoint' => 'theme_preference.php',
        ];

        echo '<script>window.OK_THEME=' . json_encode($config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
            . ';document.documentElement.classList.toggle("dark",window.OK_THEME.dark===true);</script>' . "\n";
    }
}

if (!function_exists('ok_theme_meta')) {
    /**
     * Meta tag untuk endpoint tema (dipakai theme.js).
     */
    function ok_theme_meta(): void
    {
        echo '<meta name="theme-endpoint" content="theme_preference.php">' . "\n";
        echo '<meta name="theme-csrf" content="' . htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') . '">' . "\n";
    }
}

<?php
require_once __DIR__ . '/site_logo.php';
// Pastikan variabel $initial dan $user['nama_lengkap'] aman jika dipanggil di halaman yang belum mendefinisikannya
$inisial_user = $initial ?? 'U';
$nama_lengkap_user = $user['nama_lengkap'] ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    
    <!-- Konfigurasi Tailwind untuk Dark Mode -->
    <!-- Cek Tema Tersimpan di LocalStorage Agar Tidak Berkedip -->
    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .icon-center { display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body class="bg-[#f8fafc] dark:bg-[#121010] text-[#0f172a] dark:text-white pb-20 transition-colors duration-300">

    <!-- Top Navbar Banner -->
    <header class="bg-[#800020] dark:bg-[#800020] px-6 py-4 flex items-center justify-between shadow-md transition-colors duration-300">
        <div class="flex items-center gap-3">
            <?= site_logo_img() ?>
            <span class="text-2xl font-black text-white tracking-tight">OK-KANTIN7</span>
            <form action="Home.php" method="get" class="relative ml-4 hidden sm:block" role="search">
                <input type="text" name="cari" placeholder="Cari produk..." aria-label="Cari produk" class="bg-white dark:bg-white/20 text-black dark:text-white dark:placeholder-white/70 px-4 py-2 rounded-full text-sm w-64 focus:outline-none transition-colors">
            </form>
        </div>
        <div class="flex items-center gap-2 sm:gap-4">
            
            <!-- Tombol Toggle Dark/Light Mode -->
            <button id="theme-toggle" type="button" class="text-white hover:text-[#ffd700] p-2 rounded-lg icon-center transition">
                <svg id="theme-toggle-dark-icon" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path></svg>
                <svg id="theme-toggle-light-icon" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" fill-rule="evenodd" clip-rule="evenodd"></path></svg>
            </button>

            <a href="chat.php" class="text-white hover:text-[#ffd700] icon-center">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </a>
            <a href="detailpenjualan.php" class="text-white hover:text-[#ffd700] icon-center">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            </a>
            <a href="mulai_jualan.php" class="bg-[#ffd700] text-[#800020] dark:text-black font-extrabold px-4 py-2 rounded-xl text-xs sm:text-sm hover:bg-yellow-400 transition hidden sm:inline-block">
                Mulai Jualan
            </a>
            <div class="flex items-center gap-2 ml-1">
                <div class="w-8 h-8 rounded-full bg-white dark:bg-black text-[#800020] dark:text-white font-bold icon-center text-xs border border-transparent dark:border-white/20 transition-colors">
                    <?= htmlspecialchars($inisial_user) ?>
                </div>
                <span class="text-sm font-bold text-white hidden sm:inline"><?= htmlspecialchars($nama_lengkap_user) ?></span>
            </div>
        </div>
    </header>

    <!-- Script Logika Dark/Light Mode -->
    <script>
        var themeToggleDarkIcon = document.getElementById('theme-toggle-dark-icon');
        var themeToggleLightIcon = document.getElementById('theme-toggle-light-icon');

        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            themeToggleLightIcon.classList.remove('hidden');
        } else {
            themeToggleDarkIcon.classList.remove('hidden');
        }

        var themeToggleBtn = document.getElementById('theme-toggle');

        themeToggleBtn.addEventListener('click', function() {
            themeToggleDarkIcon.classList.toggle('hidden');
            themeToggleLightIcon.classList.toggle('hidden');

            if (localStorage.getItem('color-theme')) {
                if (localStorage.getItem('color-theme') === 'light') {
                    document.documentElement.classList.add('dark');
                    localStorage.setItem('color-theme', 'dark');
                } else {
                    document.documentElement.classList.remove('dark');
                    localStorage.setItem('color-theme', 'light');
                }
            } else {
                if (document.documentElement.classList.contains('dark')) {
                    document.documentElement.classList.remove('dark');
                    localStorage.setItem('color-theme', 'light');
                } else {
                    document.documentElement.classList.add('dark');
                    localStorage.setItem('color-theme', 'dark');
                }
            }
        });
    </script>
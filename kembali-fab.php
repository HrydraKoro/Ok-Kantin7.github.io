<?php
/*
 * Partial: tombol kembali mengambang untuk halaman masuk (Home, landing, banned).
 * Set $kembaliFallback sebelum include untuk menentukan tujuan cadangan
 * ketika tidak ada riwayat navigasi.
 */
$kembaliFallback = isset($kembaliFallback) ? (string)$kembaliFallback : 'Home.php';
?>
<a href="<?= htmlspecialchars($kembaliFallback, ENT_QUOTES, 'UTF-8') ?>" data-back class="kembali-fab" aria-label="Kembali ke halaman sebelumnya" title="Kembali">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M19 12H5M12 19l-7-7 7-7"/>
    </svg>
    <span>Kembali</span>
</a>

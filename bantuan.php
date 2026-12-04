<?php
require_once __DIR__ . '/session_boot.php';
$isLogin = isset($_SESSION['userid']) && $_SESSION['userid'] !== '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Bantuan | OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; background-color: #121010; color: #ffffff; }
        .bg-dark-card { background-color: #1c1817; }
        .bg-dark-border { border-color: rgba(255,255,255,0.08); }
        .faq-jawab { display: none; }
        .faq-buka .faq-jawab { display: block; }
        .faq-buka .faq-panah { transform: rotate(90deg); }
        .faq-panah { transition: transform .15s; }
    </style>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="min-h-screen py-8">
    <div class="max-w-2xl mx-auto px-4 space-y-5">
        
        <!-- Header & FAQ Box -->
        <div class="bg-dark-card rounded-3xl p-6 sm:p-8 shadow-sm border bg-dark-border">
            <a href="<?= $isLogin ? 'profile.php' : 'Home.php' ?>" data-back class="inline-flex items-center gap-1 text-sm font-bold text-[#ffd700] hover:text-[#fff3b0] transition">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali
            </a>
            
            <div class="flex items-center gap-4 mt-5 mb-8">
                <span class="w-12 h-12 rounded-2xl bg-[#ffd700]/10 text-[#ffd700] flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
                </span>
                <div>
                    <h1 class="text-2xl font-black text-white tracking-tight">Pusat Bantuan</h1>
                    <p class="text-xs font-bold text-white/50 mt-0.5">Jawaban cepat seputar OK-KANTIN7</p>
                </div>
            </div>

            <div class="space-y-3" id="faq">
                <?php
                $faqs = [
                    ["Bagaimana cara belanja?", "Buka Beranda, pilih menu kantin favoritmu, lalu checkout. Datang ke kantin untuk mengambil pesananmu tanpa perlu antre panjang."],
                    ["Bagaimana cara membayar?", "Bisa dibayar online via QRIS/Transfer, atau pilih Tunai (bayar saat mengambil makanan di stan kantin)."],
                    ["Bagaimana melacak pesanan?", "Buka menu Pesanan Saya. Perhatikan status pesananmu: Menunggu Pembayaran → Diproses (sedang dimasak) → Siap Diambil → Selesai."],
                    ["Bagaimana cara buka stan jualan?", "Klik 'Mulai Jualan', isi Nama Stan + No HP. Setelah stan aktif, kamu bisa mulai upload menu jualanmu."],
                    ["Lupa password?", "Klik 'Lupa password?' di halaman Login, masukkan email, lalu ikuti instruksi yang dikirimkan."],
                    ["Kenapa saya tidak bisa mengulas produk?", "Ulasan (Rating) hanya bisa diberikan jika kamu sudah membeli dan menyelesaikan pesanan tersebut."],
                ];
                foreach ($faqs as $f): ?>
                <div class="faq-item border bg-dark-border rounded-2xl overflow-hidden bg-[#121010] transition hover:border-white/20">
                    <button type="button" class="faq-tanya w-full flex items-center justify-between gap-3 p-4 text-sm font-bold text-left text-white hover:bg-white/5 transition">
                        <?= htmlspecialchars($f[0]) ?>
                        <svg class="faq-panah shrink-0 text-white/50" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                    <p class="faq-jawab px-4 pb-4 text-sm text-white/50 leading-relaxed"><?= htmlspecialchars($f[1]) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Call to Action Box -->
        <div class="bg-dark-card rounded-3xl p-6 shadow-sm border bg-dark-border">
            <p class="font-black text-sm text-white">Masih butuh bantuan?</p>
            <p class="text-xs font-bold text-white/50 mb-5">Pilih jalur yang sesuai masalahmu.</p>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Tombol Chat Penjual (Garis Merah) -->
                <a href="chat.php" class="flex items-center justify-center gap-2 font-black text-sm px-4 py-3 rounded-xl border-2 border-[#ffd700] text-[#ffd700] hover:bg-[#ffd700] hover:text-black transition">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                    Chat Penjual
                </a>
                <!-- Tombol Chat Admin (Blok Kuning) -->
                <a href="chat_admin.php" class="flex items-center justify-center gap-2 font-black text-sm px-4 py-3 rounded-xl bg-[#800020] text-[#ffd700] hover:bg-[#600018] transition">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M14 9a2 2 0 0 1-2 2H6l-4 4V4c0-1.1.9-2 2-2h12a2 2 0 0 1 2 2z"/></svg>
                    Chat Admin
                </a>
            </div>
        </div>
        
    </div>

    <script>
        document.querySelectorAll('.faq-tanya').forEach(b => {
            b.addEventListener('click', () => b.closest('.faq-item').classList.toggle('faq-buka'));
        });
    </script>
</body>
</html>
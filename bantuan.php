<?php
session_start();
$isLogin = isset($_SESSION['userid']) && $_SESSION['userid'] !== '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Bantuan | Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .faq-jawab { display: none; }
        .faq-buka .faq-jawab { display: block; }
        .faq-buka .faq-panah { transform: rotate(90deg); }
        .faq-panah { transition: transform .15s; }
    </style>
</head>
<body class="bg-black/5 min-h-screen py-8">
    <div class="max-w-2xl mx-auto px-4 space-y-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-black/10">
            <a href="<?= $isLogin ? 'profile.php' : 'Home.php' ?>" class="inline-flex items-center gap-1 text-sm font-semibold transition hover:text-black" style="color:#800020;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali
            </a>
            <div class="flex items-center gap-3 mt-3 mb-6">
                <span class="w-11 h-11 rounded-2xl bg-[#ffd700] text-[#800020] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
                </span>
                <div>
                    <h1 class="text-xl font-extrabold text-black">Pusat Bantuan</h1>
                    <p class="text-xs text-black/50">Jawaban cepat seputar Skajumart</p>
                </div>
            </div>
            <div class="space-y-2.5" id="faq">
                <?php
                $faqs = [
                    ["Bagaimana cara belanja?", "Buka Home.php, klik produk untuk lihat detail, tambah ke keranjang, lalu checkout di halaman Keranjang. Tunjukkan halaman pesanan ke penjual/kantin untuk pembayaran."],
                    ["Bagaimana cara membayar?", "Bisa COD, Transfer, QRIS, atau Tunai di Kantin. Pilih metodenya saat checkout, status awal selalu 'Menunggu Pembayaran'."],
                    ["Bagaimana melacak pesanan?", "Buka menu Pesanan / Lacak Pesanan (detailpenjualan.php). Timeline Dipesan → Dibayar → Dibuat → Dikirim → Sampai menunjukkan posisinya."],
                    ["Bagaimana cara jadi penjual?", "Klik 'Mulai Jualan', isi Nama Toko + No HP + Gmail. Setelah toko jadi, upload produk lewat halaman Upload Produk."],
                    ["Lupa password?", "Klik 'Lupa password?' di halaman Login, masukkan email, lalu ikuti link reset yang muncul."],
                    ["Kenapa saya tidak bisa mengulas produk?", "Ulasan hanya untuk yang sudah membeli produk tersebut (aturan ala Shopee). Selesaikan pembelian dulu."],
                ];
                foreach ($faqs as $f): ?>
                <div class="faq-item border border-black/10 rounded-2xl overflow-hidden">
                    <button type="button" class="faq-tanya w-full flex items-center justify-between gap-3 p-4 text-sm font-bold text-left">
                        <?= htmlspecialchars($f[0]) ?>
                        <svg class="faq-panah shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                    <p class="faq-jawab px-4 pb-4 text-sm text-black/60 leading-relaxed"><?= htmlspecialchars($f[1]) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-black/10">
            <p class="font-bold text-sm">Masih butuh bantuan?</p>
            <p class="text-xs text-black/50 mb-3">Pilih jalur yang sesuai masalahmu.</p>
            <div class="grid grid-cols-2 gap-2">
                <a href="chat.php" class="text-center font-bold text-sm px-4 py-2.5 rounded-2xl border-2 transition" style="border-color:#800020;color:#800020;">Chat Penjual</a>
                <a href="chat_admin.php" class="text-center font-bold text-sm px-4 py-2.5 rounded-2xl transition hover:opacity-90" style="background-color:#800020;color:#ffd700;">Chat Admin</a>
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

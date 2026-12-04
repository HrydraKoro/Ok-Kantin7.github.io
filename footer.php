<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    require_once __DIR__ . '/session_boot.php';
}
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';
?>

<!-- SECTION 1: VALUE PROPOSITION / KEUNGGULAN -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 pb-12 border-b border-black/10">
        <div class="flex items-center gap-3.5 p-3 rounded-2xl hover:bg-[#ffd700]/25 transition duration-300">
            <div class="w-12 h-12 rounded-2xl bg-[#ffd700] text-[#800020] flex items-center justify-center shrink-0">
                <i data-lucide="shopping-bag" class="w-6 h-6"></i>
            </div>
            <div>
                <h5 class="font-bold text-sm text-black">Bebas Antre</h5>
                <p class="text-xs text-black/50 mt-0.5">Ambil sendiri ke kantin</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5 p-3 rounded-2xl hover:bg-[#ffd700]/25 transition duration-300">
            <div class="w-12 h-12 rounded-2xl bg-[#800020] text-[#ffd700] flex items-center justify-center shrink-0">
                <i data-lucide="shield-check" class="w-6 h-6"></i>
            </div>
            <div>
                <h5 class="font-bold text-sm text-black">Pembayaran Praktis</h5>
                <p class="text-xs text-black/50 mt-0.5">100% Proteksi transaksi</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5 p-3 rounded-2xl hover:bg-[#ffd700]/25 transition duration-300">
            <div class="w-12 h-12 rounded-2xl bg-black text-white flex items-center justify-center shrink-0">
                <i data-lucide="rotate-ccw" class="w-6 h-6"></i>
            </div>
            <div>
                <h5 class="font-bold text-sm text-black">Jaminan Garansi</h5>
                <p class="text-xs text-black/50 mt-0.5">Pengembalian 7 hari</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5 p-3 rounded-2xl hover:bg-[#ffd700]/25 transition duration-300">
            <div class="w-12 h-12 rounded-2xl bg-white text-black border border-black/15 flex items-center justify-center shrink-0">
                <i data-lucide="headset" class="w-6 h-6"></i>
            </div>
            <div>
                <h5 class="font-bold text-sm text-black">Layanan CS 24/7</h5>
                <p class="text-xs text-black/50 mt-0.5">Siap bantu kapan saja</p>
            </div>
        </div>
    </div>

    <!-- SECTION 2: MAIN FOOTER NAVIGATION -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 py-12 border-b border-black/10">
        
        <div class="lg:col-span-2 space-y-4">
            <a href="Home.php" class="inline-flex items-center gap-2.5">
                <?= site_logo_img() ?>
                <span class="text-2xl font-black bg-gradient-to-r from-[#800020] to-[#4a0013] bg-clip-text text-transparent tracking-tight">
                    OK-KANTIN7
                </span>
            </a>
            
            <p class="text-xs text-black/50 leading-relaxed max-w-sm">
                Marketplace kantin sekolah untuk memesan makanan dan minuman dari kelas, membayar dengan praktis, lalu mengambil pesanan tanpa antre panjang.
            </p>

            <div class="pt-2">
                <h5 class="text-xs font-bold text-black uppercase tracking-wider mb-2">Butuh Bantuan?</h5>
                <p class="text-xs text-black/50 mb-3">Lihat jawaban cepat seputar pesanan, pembayaran, dan stan kantin.</p>
                <a href="bantuan.php"
                    class="inline-flex items-center gap-2 bg-gradient-to-r from-[#800020] to-[#4a0013] hover:opacity-90 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition shadow-sm">
                    <i data-lucide="help-circle" class="w-4 h-4"></i>
                    <span>Buka Pusat Bantuan</span>
                </a>
            </div>
        </div>

        <div>
            <h4 class="footer-heading text-sm font-bold text-black mb-4">Jelajahi OK-KANTIN7</h4>
            <ul class="space-y-2.5 text-xs text-black/60 font-medium">
                <li><a href="Home.php" class="hover:text-[#800020] transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#800020]"></i> Beranda Utama</a></li>
                <li><a href="Home.php#menu" class="hover:text-[#800020] transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#800020]"></i> Katalog Produk</a></li>
                <li><a href="Home.php#menu" class="hover:text-[#800020] transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#800020]"></i> Menu Hari Ini</a></li>
                <li><a href="Home.php#menu" class="hover:text-[#800020] transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#800020]"></i> Produk Populer</a></li>
            </ul>
        </div>

        <div>
            <h4 class="footer-heading text-sm font-bold text-black mb-4">Akun Saya</h4>
            <ul class="space-y-2.5 text-xs text-black/60 font-medium">
                <li><a href="profile.php" class="hover:text-[#800020] transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#800020]"></i> Profil Saya</a></li>
                <li><a href="editprofile.php" class="hover:text-[#800020] transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#800020]"></i> Pengaturan Akun</a></li>
                <li><a href="pesanan_saya.php" class="hover:text-[#800020] transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#800020]"></i> Riwayat Pesanan</a></li>
                <li><a href="mulaiberjalan.php" class="hover:text-[#800020] transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#800020]"></i> Keranjang Belanja</a></li>
            </ul>
        </div>

        <div>
            <h4 class="footer-heading text-sm font-bold text-black mb-4">Layanan Pelanggan</h4>
            <ul class="space-y-3 text-xs text-black/60">
                <li class="flex items-start gap-2.5">
                    <i data-lucide="map-pin" class="w-4 h-4 text-[#800020] shrink-0 mt-0.5"></i>
                    <span>Jl. Utama OK-KANTIN7 No. 88, Indonesia</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <i data-lucide="phone" class="w-4 h-4 text-[#800020] shrink-0"></i>
                    <span>+62 812-3456-7890</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <i data-lucide="mail" class="w-4 h-4 text-[#800020] shrink-0"></i>
                    <span>support@ok-kantin7.com</span>
                </li>
            </ul>
        </div>

    </div>

    <!-- SECTION 3: METODE PEMBAYARAN -->
    <div class="py-8 grid grid-cols-1 md:grid-cols-2 gap-6 items-center border-b border-black/10">
        <div>
            <h5 class="text-xs font-bold text-black uppercase tracking-wider mb-3">Metode Pembayaran</h5>
            <div class="flex flex-wrap gap-2">
                <span class="payment-badge border border-black/10 bg-black/5 rounded-lg px-2.5 py-1 text-[10px] font-bold text-black/60">BCA</span>
                <span class="payment-badge border border-black/10 bg-black/5 rounded-lg px-2.5 py-1 text-[10px] font-bold text-black/60">MANDIRI</span>
                <span class="payment-badge border border-black/10 bg-black/5 rounded-lg px-2.5 py-1 text-[10px] font-bold text-black/60">BRI</span>
                <span class="payment-badge border border-black/10 bg-black/5 rounded-lg px-2.5 py-1 text-[10px] font-bold text-black/60">BNI</span>
                <span class="payment-badge border border-black/10 bg-black/5 rounded-lg px-2.5 py-1 text-[10px] font-bold text-black/60">GOPAY</span>
                <span class="payment-badge border border-black/10 bg-black/5 rounded-lg px-2.5 py-1 text-[10px] font-bold text-black/60">OVO</span>
                <span class="payment-badge border border-black/10 bg-black/5 rounded-lg px-2.5 py-1 text-[10px] font-bold text-[#800020]">Tunai di Kantin</span>
            </div>
        </div>
    </div>

    <!-- SECTION 4: COPYRIGHT & SOCIAL MEDIA -->
    <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-black/40">
        <p>&copy; <?= date('Y') ?> <span class="font-bold text-black/70">OK-KANTIN7</span>. All rights reserved.</p>
        
        <div class="flex items-center gap-3">
            <a href="bantuan.php" title="Pusat Bantuan" class="w-8 h-8 rounded-full bg-black/5 hover:bg-[#800020] hover:text-[#ffd700] flex items-center justify-center text-black/50 transition duration-200">
                <i data-lucide="help-circle" class="w-4 h-4"></i>
            </a>
            <a href="About.php" title="Tentang Kami" class="w-8 h-8 rounded-full bg-black/5 hover:bg-[#800020] hover:text-[#ffd700] flex items-center justify-center text-black/50 transition duration-200">
                <i data-lucide="info" class="w-4 h-4"></i>
            </a>
            <a href="chat.php" title="Chat Penjual" class="w-8 h-8 rounded-full bg-black/5 hover:bg-[#800020] hover:text-[#ffd700] flex items-center justify-center text-black/50 transition duration-200">
                <i data-lucide="message-circle" class="w-4 h-4"></i>
            </a>
            <a href="mailto:support@ok-kantin7.com" title="Email Dukungan" class="w-8 h-8 rounded-full bg-black/5 hover:bg-[#800020] hover:text-[#ffd700] flex items-center justify-center text-black/50 transition duration-200">
                <i data-lucide="mail" class="w-4 h-4"></i>
            </a>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>lucide.createIcons();</script>
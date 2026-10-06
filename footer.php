<?php
session_start();
require_once __DIR__ . '/koneksi.php';
?>

<!-- SECTION 1: VALUE PROPOSITION / KEUNGGULAN -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 pb-12 border-b border-gray-100">
        <div class="flex items-center gap-3.5 p-3 rounded-2xl hover:bg-orange-50/50 transition duration-300">
            <div class="w-12 h-12 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center shrink-0">
                <i data-lucide="truck" class="w-6 h-6"></i>
            </div>
            <div>
                <h5 class="font-bold text-sm text-gray-900">Gratis Ongkir</h5>
                <p class="text-xs text-gray-500 mt-0.5">Min. belanja Rp 50rb</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5 p-3 rounded-2xl hover:bg-orange-50/50 transition duration-300">
            <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <i data-lucide="shield-check" class="w-6 h-6"></i>
            </div>
            <div>
                <h5 class="font-bold text-sm text-gray-900">Pembayaran Aman</h5>
                <p class="text-xs text-gray-500 mt-0.5">100% Proteksi transaksi</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5 p-3 rounded-2xl hover:bg-orange-50/50 transition duration-300">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <i data-lucide="rotate-ccw" class="w-6 h-6"></i>
            </div>
            <div>
                <h5 class="font-bold text-sm text-gray-900">Jaminan Garansi</h5>
                <p class="text-xs text-gray-500 mt-0.5">Pengembalian 7 hari</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5 p-3 rounded-2xl hover:bg-orange-50/50 transition duration-300">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <i data-lucide="headset" class="w-6 h-6"></i>
            </div>
            <div>
                <h5 class="font-bold text-sm text-gray-900">Layanan CS 24/7</h5>
                <p class="text-xs text-gray-500 mt-0.5">Siap bantu kapan saja</p>
            </div>
        </div>
    </div>

    <!-- SECTION 2: MAIN FOOTER NAVIGATION -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 py-12 border-b border-gray-100">
        
        <!-- BRAND & NEWSLETTER (2 KOLOM LAPTOP) -->
        <div class="lg:col-span-2 space-y-4">
            <a href="Home.php" class="inline-flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-orange-500 to-rose-600 flex items-center justify-center text-white font-black text-xl shadow-md shadow-orange-500/20">
                    S
                </div>
                <span class="text-2xl font-black bg-gradient-to-r from-orange-600 to-rose-600 bg-clip-text text-transparent tracking-tight">
                    Skajumart
                </span>
            </a>
            
            <p class="text-xs text-gray-500 leading-relaxed max-w-sm">
                Destinasi utama kebutuhan harian dan produk impian Anda. Nikmati kemudahan belanja online modern dengan jaminan kualitas dan pengiriman ekstra cepat.
            </p>

            <!-- Form Newsletter -->
            <div class="pt-2">
                <h5 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-2">Dapatkan Promo Eksklusif</h5>
                <form action="#" method="POST" class="flex gap-2 max-w-sm" onsubmit="event.preventDefault();">
                    <div class="relative flex-1">
                        <i data-lucide="mail" class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <input type="email" placeholder="Masukkan email Anda" required
                            class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-100 transition">
                    </div>
                    <button type="submit" 
                        class="bg-gradient-to-r from-orange-500 to-rose-600 hover:opacity-90 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition shadow-sm shrink-0 flex items-center gap-1">
                        <span>Langganan</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- JELAJAHI -->
        <div>
            <h4 class="footer-heading text-sm font-bold text-gray-900 mb-4">Jelajahi Skajumart</h4>
            <ul class="space-y-2.5 text-xs text-gray-600 font-medium">
                <li><a href="Home.php" class="hover:text-orange-600 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-orange-500"></i> Beranda Utama</a></li>
                <li><a href="#" class="hover:text-orange-600 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-orange-500"></i> Katalog Produk</a></li>
                <li><a href="#" class="hover:text-orange-600 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-orange-500"></i> Promo Hari Ini</a></li>
                <li><a href="#" class="hover:text-orange-600 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-orange-500"></i> Produk Populer</a></li>
            </ul>
        </div>

        <!-- AKUN SAYA -->
        <div>
            <h4 class="footer-heading text-sm font-bold text-gray-900 mb-4">Akun Saya</h4>
            <ul class="space-y-2.5 text-xs text-gray-600 font-medium">
                <li><a href="profile.php" class="hover:text-orange-600 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-orange-500"></i> Profil Saya</a></li>
                <li><a href="editprofile.php" class="hover:text-orange-600 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-orange-500"></i> Pengaturan Akun</a></li>
                <li><a href="#" class="hover:text-orange-600 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-orange-500"></i> Riwayat Pesanan</a></li>
                <li><a href="#" class="hover:text-orange-600 transition flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-orange-500"></i> Keranjang Belanja</a></li>
            </ul>
        </div>

        <!-- BANTUAN & KONTAK -->
        <div>
            <h4 class="footer-heading text-sm font-bold text-gray-900 mb-4">Layanan Pelanggan</h4>
            <ul class="space-y-3 text-xs text-gray-600">
                <li class="flex items-start gap-2.5">
                    <i data-lucide="map-pin" class="w-4 h-4 text-orange-500 shrink-0 mt-0.5"></i>
                    <span>Jl. Utama Skajumart No. 88, Indonesia</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <i data-lucide="phone" class="w-4 h-4 text-orange-500 shrink-0"></i>
                    <span>+62 812-3456-7890</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <i data-lucide="mail" class="w-4 h-4 text-orange-500 shrink-0"></i>
                    <span>support@skajumart.com</span>
                </li>
            </ul>
        </div>

    </div>

    <!-- SECTION 3: METODE PEMBAYARAN & EKSPEDISI -->
    <div class="py-8 grid grid-cols-1 md:grid-cols-2 gap-6 items-center border-b border-gray-100">
        <div>
            <h5 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-3">Metode Pembayaran</h5>
            <div class="flex flex-wrap gap-2">
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">BCA</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">MANDIRI</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">BRI</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">BNI</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">GOPAY</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">OVO</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-orange-600">COD</span>
            </div>
        </div>

        <div class="md:text-right">
            <h5 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-3">Mitra Pengiriman</h5>
            <div class="flex flex-wrap md:justify-end gap-2">
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">JNE</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">J&T Express</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">SiCepat</span>
                <span class="payment-badge border border-gray-200 bg-gray-50 rounded-lg px-2.5 py-1 text-[10px] font-bold text-gray-600">GoSend</span>
            </div>
        </div>
    </div>

    <!-- SECTION 4: COPYRIGHT & SOCIAL MEDIA -->
    <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-400">
        <p>&copy; <?= date('Y') ?> <span class="font-bold text-gray-700">Skajumart</span>. All rights reserved.</p>
        
        <!-- Social Media Icons -->
        <div class="flex items-center gap-3">
            <a href="#" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-orange-500 hover:text-white flex items-center justify-center text-gray-500 transition duration-200">
                <i data-lucide="instagram" class="w-4 h-4"></i>
            </a>
            <a href="#" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-orange-500 hover:text-white flex items-center justify-center text-gray-500 transition duration-200">
                <i data-lucide="facebook" class="w-4 h-4"></i>
            </a>
            <a href="#" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-orange-500 hover:text-white flex items-center justify-center text-gray-500 transition duration-200">
                <i data-lucide="twitter" class="w-4 h-4"></i>
            </a>
            <a href="#" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-orange-500 hover:text-white flex items-center justify-center text-gray-500 transition duration-200">
                <i data-lucide="youtube" class="w-4 h-4"></i>
            </a>
        </div>
    </div>

</div>

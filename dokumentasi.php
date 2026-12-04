<?php
require_once __DIR__ . '/site_logo.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumentasi Proyek | OK-KANTIN7</title>
    <meta name="description" content="Dokumentasi proyek OK-KANTIN7: persiapan environment, struktur database, navigasi, konten, desain, kombinasi warna, dan hasil pengujian.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --maroon: #800020;
            --maroon-dark: #4a0013;
            --maroon-soft: #a81337;
            --gold: #ffd700;
            --gold-soft: #fff3b0;
            --cream: #fdfbf7;
            --paper: #ffffff;
            --ink: #1c1817;
            --muted: #6f6764;
            --line: #efe6df;
            --green: #15803d;
            --green-soft: #dcfce7;
            --shadow: 0 18px 45px rgba(80, 0, 20, .08);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: "Plus Jakarta Sans", Arial, sans-serif;
            background: var(--cream);
            color: var(--ink);
            line-height: 1.65;
        }
        a { color: inherit; }

        /* ===== NAVBAR ===== */
        .nav {
            position: sticky; top: 0; z-index: 50;
            background: rgba(128, 0, 32, .97);
            backdrop-filter: blur(10px);
            color: #fff;
            box-shadow: 0 8px 24px rgba(80, 0, 20, .18);
        }
        .nav-in {
            max-width: 1120px; margin: 0 auto;
            padding: 14px 22px;
            display: flex; align-items: center; justify-content: space-between; gap: 18px;
        }
        .brand {
            display: inline-flex; align-items: center; gap: 10px;
            color: var(--gold); text-decoration: none;
            font-size: 21px; font-weight: 900; letter-spacing: -.4px;
        }
        .brand img { width: 38px; height: 38px; object-fit: contain; }
        .nav-links { display: flex; align-items: center; gap: 22px; font-size: 14px; font-weight: 700; }
        .nav-links a { color: rgba(255,255,255,.86); text-decoration: none; padding: 6px 0; border-bottom: 3px solid transparent; }
        .nav-links a:hover { color: var(--gold); }
        .nav-links a.active { color: var(--gold); border-bottom-color: var(--gold); }
        .nav-cta {
            background: var(--gold); color: var(--maroon) !important;
            padding: 9px 16px !important; border-radius: 999px;
            border-bottom: 0 !important; font-weight: 800;
        }

        /* ===== HERO ===== */
        .hero {
            position: relative; overflow: hidden;
            background:
                radial-gradient(circle at 12% 20%, rgba(255,215,0,.16), transparent 32%),
                radial-gradient(circle at 88% 10%, rgba(255,255,255,.12), transparent 28%),
                linear-gradient(135deg, var(--maroon), var(--maroon-dark));
            color: #fff;
            padding: 72px 22px 78px;
        }
        .hero-in { max-width: 1120px; margin: 0 auto; position: relative; z-index: 1; }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--gold); font-size: 12px; font-weight: 900;
            letter-spacing: 2.5px; text-transform: uppercase;
            margin-bottom: 16px;
        }
        .eyebrow::before { content: ""; width: 28px; height: 2px; background: var(--gold); display: inline-block; }
        .hero h1 { font-size: clamp(32px, 5vw, 54px); line-height: 1.08; letter-spacing: -1.5px; max-width: 850px; }
        .hero h1 span { color: var(--gold); }
        .hero p { max-width: 720px; margin-top: 18px; color: rgba(255,255,255,.82); font-size: 16px; }
        .hero-badges { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 28px; }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 7px;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.16);
            color: #fff; border-radius: 999px; padding: 7px 13px;
            font-size: 12px; font-weight: 700;
        }
        .hero-badge b { color: var(--gold); }

        /* ===== LAYOUT ===== */
        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 22px; }
        .section { padding: 58px 0 10px; }
        .section-head { display: flex; align-items: flex-start; gap: 16px; margin-bottom: 24px; }
        .section-no {
            flex: 0 0 auto;
            width: 46px; height: 46px; border-radius: 14px;
            background: var(--maroon); color: var(--gold);
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; font-weight: 900;
            box-shadow: 0 8px 18px rgba(128,0,32,.2);
        }
        .section-head h2 { font-size: clamp(22px, 3vw, 30px); letter-spacing: -.7px; line-height: 1.2; }
        .section-head p { color: var(--muted); font-size: 14px; margin-top: 4px; max-width: 760px; }

        .card {
            background: var(--paper); border: 1px solid var(--line);
            border-radius: 24px; padding: 26px; box-shadow: var(--shadow);
        }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .card h3 { font-size: 17px; margin-bottom: 8px; letter-spacing: -.3px; }
        .card p, .card li { color: var(--muted); font-size: 14px; }
        .card ul { padding-left: 18px; display: grid; gap: 6px; }

        .pill-row { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .pill {
            display: inline-flex; align-items: center; gap: 6px;
            background: #fff8dc; border: 1px solid #f0df9a;
            color: #6b4e00; border-radius: 999px; padding: 5px 11px;
            font-size: 12px; font-weight: 800;
        }
        .pill.maroon { background: #fdecef; border-color: #f3c6d1; color: var(--maroon); }

        /* ===== TABLES ===== */
        .table-wrap { overflow-x: auto; border: 1px solid var(--line); border-radius: 18px; background: #fff; }
        table { width: 100%; border-collapse: collapse; min-width: 640px; }
        th, td { text-align: left; padding: 12px 14px; font-size: 13.5px; vertical-align: top; }
        th { background: #faf6f2; color: #5a4a46; font-size: 11px; text-transform: uppercase; letter-spacing: .7px; font-weight: 900; }
        td { border-top: 1px solid var(--line); color: #4a3f3b; }
        td strong { color: var(--ink); }
        tr:hover td { background: #fffdf8; }

        /* ===== ERD ===== */
        .erd {
            background: #1d1114; color: #f8e9ec;
            border-radius: 20px; padding: 22px;
            font-family: "Cascadia Code", Consolas, monospace;
            font-size: 12.5px; line-height: 1.8;
            overflow-x: auto; white-space: pre;
            border: 1px solid #3a1a22;
        }
        .erd .gold { color: var(--gold); font-weight: 700; }
        .erd .dim { color: #b99aa2; }

        /* ===== COLOR PALETTE ===== */
        .palette { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-top: 8px; }
        .swatch { border-radius: 16px; overflow: hidden; border: 1px solid var(--line); background: #fff; }
        .swatch-color { height: 72px; }
        .swatch-info { padding: 10px 12px; }
        .swatch-info b { display: block; font-size: 12.5px; }
        .swatch-info span { color: var(--muted); font-size: 11px; }

        /* ===== CHECKLIST / TEST ===== */
        .check { display: grid; gap: 10px; }
        .check-item {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 12px 14px; border: 1px solid var(--line);
            border-radius: 14px; background: #fff;
        }
        .check-icon {
            flex: 0 0 auto; width: 24px; height: 24px; border-radius: 50%;
            background: var(--green-soft); color: var(--green);
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 900;
        }
        .check-item b { font-size: 13.5px; }
        .check-item p { font-size: 12.5px; color: var(--muted); margin-top: 1px; }

        .steps { counter-reset: step; display: grid; gap: 12px; }
        .step {
            counter-increment: step;
            display: flex; gap: 14px; align-items: flex-start;
            background: #fff; border: 1px solid var(--line);
            border-radius: 16px; padding: 14px 16px;
        }
        .step::before {
            content: counter(step);
            flex: 0 0 auto; width: 30px; height: 30px; border-radius: 50%;
            background: var(--gold); color: var(--maroon);
            display: flex; align-items: center; justify-content: center;
            font-weight: 900; font-size: 13px;
        }
        .step b { display: block; font-size: 14px; }
        .step span { color: var(--muted); font-size: 13px; }

        .note {
            margin-top: 16px; padding: 14px 16px;
            border-left: 4px solid var(--gold);
            background: #fffbe6; border-radius: 0 14px 14px 0;
            color: #6b4e00; font-size: 13px;
        }
        .note b { color: #4a3500; }

        .cta-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 12px 20px; border-radius: 999px;
            font-size: 13.5px; font-weight: 800; text-decoration: none;
            border: 1px solid transparent; transition: .2s ease;
        }
        .btn-primary { background: var(--maroon); color: #fff; }
        .btn-primary:hover { background: var(--maroon-dark); transform: translateY(-1px); }
        .btn-outline { background: #fff; color: var(--maroon); border-color: #e7c9d2; }
        .btn-outline:hover { border-color: var(--maroon); }

        footer {
            margin-top: 64px; background: #2a0b0b; color: rgba(255,255,255,.72);
            padding: 34px 22px; font-size: 13px;
        }
        .footer-in { max-width: 1120px; margin: 0 auto; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
        .footer-in a { color: var(--gold); text-decoration: none; font-weight: 700; }
        .footer-in a:hover { text-decoration: underline; }

        @media (max-width: 900px) {
            .grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .palette { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 700px) {
            .nav-links { display: none; }
            .grid-2, .grid-3 { grid-template-columns: minmax(0, 1fr); }
            .palette { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hero { padding: 52px 20px 58px; }
            .section { padding: 42px 0 8px; }
            .card { padding: 20px; }
            .section-head { gap: 12px; }
            .section-no { width: 38px; height: 38px; font-size: 15px; }
            .table-wrap, .erd { max-width: 100%; }
        }
        @media print {
            .nav, footer, .cta-row, .hero-badges { display: none !important; }
            body { background: #fff; }
            .hero { background: #fff !important; color: #000; padding: 20px 0; }
            .hero p, .eyebrow { color: #333; }
            .card, .table-wrap { box-shadow: none; break-inside: avoid; }
            .section { padding: 20px 0; }
        }
    </style>
</head>
<body>

<header class="nav">
    <div class="nav-in">
        <a href="Home.php" class="brand"><?= site_logo_img() ?> OK-KANTIN7</a>
        <nav class="nav-links" aria-label="Navigasi dokumentasi">
            <a href="Home.php">Beranda</a>
            <a href="About.php">Tentang</a>
            <a href="dokumentasi.php" class="active" aria-current="page">Dokumentasi</a>
            <a href="bantuan.php">Bantuan</a>
            <a href="Home.php#menu" class="nav-cta">Pesan Sekarang</a>
        </nav>
    </div>
</header>

<section class="hero">
    <div class="hero-in">
        <div class="eyebrow">Laporan &amp; Penyajian Proyek</div>
        <h1>Dokumentasi&nbsp;<span>OK-KANTIN7</span><br>Marketplace Kantin Sekolah</h1>
        <p>
            Halaman ini merangkum seluruh aspek penilaian proyek: konfigurasi environment,
            tools yang digunakan, struktur database, navigasi, konten, desain, kombinasi warna,
            serta bukti bahwa aplikasi berjalan sesuai rancangan.
        </p>
        <div class="hero-badges">
            <span class="hero-badge"><b>17</b> tabel database</span>
            <span class="hero-badge"><b>20+</b> halaman aplikasi</span>
            <span class="hero-badge"><b>67</b> uji keamanan lulus</span>
            <span class="hero-badge"><b>100%</b> responsif</span>
        </div>
    </div>
</section>

<main class="wrap">

    <!-- ================= A. PERSIAPAN ================= -->
    <section class="section" id="persiapan">
        <div class="section-head">
            <div class="section-no">A</div>
            <div>
                <h2>Persiapan</h2>
                <p>Konfigurasi perangkat lunak pada masing-masing environment dan tools yang dipakai selama pembuatan program.</p>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <h3>1. Konfigurasi Environment</h3>
                <p>Konfigurasi dipisahkan dari kode melalui file <code>.env</code>, sehingga nilai lokal dan produksi tidak perlu mengubah source code.</p>
                <div class="table-wrap" style="margin-top:14px">
                    <table>
                        <thead>
                            <tr><th>Environment</th><th>Konfigurasi</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Lokal (XAMPP)</strong></td>
                                <td>Windows, Apache, PHP 8.2+, PostgreSQL Supabase, <code>APP_ENV=local</code>, <code>MAIL_ENABLED=0</code>.</td>
                            </tr>
                            <tr>
                                <td><strong>Produksi (Hosting)</strong></td>
                                <td>Linux VPS, Apache/Nginx, PHP 8.2+, HTTPS, <code>APP_ENV=production</code>, <code>MAIL_ENABLED=1</code>, <code>.env</code> dibuat ulang di server.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="note">
                    <b>Variabel utama:</b> <code>APP_ENV</code>, <code>APP_URL</code>, <code>DB_HOST</code>,
                    <code>DB_PORT</code>, <code>DB_NAME</code>, <code>DB_USER</code>, <code>DB_PASS</code>,
                    <code>ADMIN_SETUP_TOKEN</code>, <code>MAIL_ENABLED</code>. Password dan token tidak
                    ditulis di dokumentasi ini.
                </div>
            </div>

            <div class="card">
                <h3>2. Tools Sesuai Kebutuhan</h3>
                <p>Tools dipilih berdasarkan kebutuhan pengembangan, pengujian, dan deployment.</p>
                <div class="table-wrap" style="margin-top:14px">
                    <table>
                        <thead>
                            <tr><th>Tool</th><th>Kegunaan</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>VS Code</strong></td><td>Menulis dan merapikan kode PHP, CSS, JavaScript.</td></tr>
                            <tr><td><strong>XAMPP</strong></td><td>Apache + PHP untuk menjalankan aplikasi di lokal.</td></tr>
                            <tr><td><strong>Supabase</strong></td><td>PostgreSQL cloud, dashboard SQL, dan manajemen data.</td></tr>
                            <tr><td><strong>Tailwind CSS</strong></td><td>Utility CSS dan build stylesheet produksi.</td></tr>
                            <tr><td><strong>Git</strong></td><td>Version control dan pelacakan perubahan.</td></tr>
                            <tr><td><strong>Chrome DevTools</strong></td><td>Inspeksi layout, responsive mode, console, dan network.</td></tr>
                            <tr><td><strong>PHP CLI</strong></td><td>Migrasi database, lint, dan smoke test.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="pill-row">
                    <span class="pill">PHP 8.2+</span>
                    <span class="pill">PostgreSQL</span>
                    <span class="pill">Tailwind CSS</span>
                    <span class="pill">Apache</span>
                    <span class="pill">Git</span>
                    <span class="pill">VS Code</span>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top:18px">
            <h3>Perintah Penting</h3>
            <div class="grid-2" style="margin-top:10px">
                <div>
                    <p><strong>Menjalankan aplikasi lokal</strong></p>
                    <p>Letakkan proyek di <code>C:\xampp\htdocs\Skajumart1</code>, jalankan Apache, lalu buka <code>http://localhost/Skajumart1/</code>.</p>
                </div>
                <div>
                    <p><strong>Migrasi &amp; pengujian</strong></p>
                    <p><code>php tools/migrate_security.php</code><br><code>php tools/security_smoke_test.php</code><br><code>npm run build:css</code></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= B. PELAKSANAAN ================= -->
    <section class="section" id="pelaksanaan">
        <div class="section-head">
            <div class="section-no">B</div>
            <div>
                <h2>Pelaksanaan Proyek</h2>
                <p>Struktur database, menu navigasi dan link, konten, desain, serta kombinasi warna yang dipakai aplikasi.</p>
            </div>
        </div>

        <!-- B1 DATABASE -->
        <div class="card">
            <h3>1. Struktur Database</h3>
            <p>
                Aplikasi memakai PostgreSQL (Supabase) dengan <strong>17 tabel</strong> (16 tabel aplikasi + <code>login_attempts</code>) yang dikelompokkan
                menjadi akun, katalog, transaksi, interaksi, dan keamanan. Relasi utama memakai
                <em>foreign key</em> dan <em>ON DELETE CASCADE</em> agar data turunan ikut bersih.
            </p>

            <div class="erd" style="margin-top:16px"><span class="gold">users</span> <span class="dim">(akun &amp; role)</span>
  ├── <span class="gold">stores</span> <span class="dim">(stan penjual)</span>
  │     └── <span class="gold">products</span> <span class="dim">(menu &amp; stok)</span>
  │           ├── <span class="gold">product_images</span> <span class="dim">(foto tambahan)</span>
  │           ├── <span class="gold">reviews</span> <span class="dim">(rating &amp; komentar)</span>
  │           │     ├── <span class="gold">review_replies</span>
  │           │     └── <span class="gold">review_likes</span>
  │           └── <span class="gold">wishlist</span> <span class="dim">(favorit)</span>
  ├── <span class="gold">orders</span> <span class="dim">(pesanan)</span>
  │     ├── <span class="gold">order_items</span> <span class="dim">(detail item)</span>
  │     └── <span class="gold">payments</span> <span class="dim">(pembayaran)</span>
  ├── <span class="gold">messages</span> <span class="dim">(chat)</span>
  │     └── <span class="gold">message_reactions</span> <span class="dim">(emoji)</span>
  ├── <span class="gold">reports</span> <span class="dim">(laporan pengguna)</span>
  │     └── <span class="gold">report_photos</span> <span class="dim">(bukti foto)</span>
  └── <span class="gold">login_attempts</span> <span class="dim">(rate limit keamanan)</span>

<span class="gold">categories</span> <span class="dim">(kategori menu)</span> ──&gt; <span class="gold">products</span></div>

            <div class="grid-3" style="margin-top:18px">
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Akun &amp; Toko</h3>
                    <ul>
                        <li><strong>users</strong> — akun, role, session_version, status blokir.</li>
                        <li><strong>stores</strong> — data stan, verifikasi KTP/QRIS.</li>
                        <li><strong>login_attempts</strong> — rate limit login/reset.</li>
                    </ul>
                </div>
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Katalog</h3>
                    <ul>
                        <li><strong>categories</strong> — kategori menu.</li>
                        <li><strong>products</strong> — harga, stok, status, soft delete.</li>
                        <li><strong>product_images</strong> — foto tambahan produk.</li>
                    </ul>
                </div>
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Transaksi</h3>
                    <ul>
                        <li><strong>orders</strong> — pesanan, kode ambil, slot waktu.</li>
                        <li><strong>order_items</strong> — detail item &amp; subtotal.</li>
                        <li><strong>payments</strong> — metode &amp; bukti bayar.</li>
                    </ul>
                </div>
            </div>

            <div class="grid-3" style="margin-top:14px">
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Interaksi</h3>
                    <ul>
                        <li><strong>messages</strong> — chat, balasan, status baca.</li>
                        <li><strong>message_reactions</strong> — reaksi emoji.</li>
                        <li><strong>wishlist</strong> — produk favorit.</li>
                    </ul>
                </div>
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Ulasan</h3>
                    <ul>
                        <li><strong>reviews</strong> — rating &amp; komentar pembeli.</li>
                        <li><strong>review_replies</strong> — balasan penjual.</li>
                        <li><strong>review_likes</strong> — like ulasan.</li>
                    </ul>
                </div>
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Pelaporan</h3>
                    <ul>
                        <li><strong>reports</strong> — laporan pengguna.</li>
                        <li><strong>report_photos</strong> — bukti foto laporan.</li>
                        <li><strong>login_attempts</strong> — perlindungan brute force.</li>
                    </ul>
                </div>
            </div>

            <div class="note">
                <b>Index &amp; migrasi:</b> <code>idx_products_store_status</code>,
                <code>idx_orders_user_status</code>, <code>idx_messages_pair</code>,
                <code>idx_stores_status_verifikasi</code>, dan index rate limit.
                Migrasi dijalankan dengan <code>php tools/migrate_security.php</code>.
            </div>
        </div>

        <!-- B2 NAVIGASI -->
        <div class="card" style="margin-top:18px">
            <h3>2. Menu Navigasi &amp; Link</h3>
            <p>Navigasi utama konsisten di halaman publik dan memiliki fallback untuk pengguna yang belum login.</p>
            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead>
                        <tr><th>Menu</th><th>Tujuan</th><th>Fungsi</th></tr>
                    </thead>
                    <tbody>
                        <tr><td><strong>Beranda</strong></td><td><code>Home.php</code></td><td>Katalog menu, pencarian, kategori, dan produk terlaris.</td></tr>
                        <tr><td><strong>Keranjang</strong></td><td><code>mulaiberjalan.php</code></td><td>Checkout, alamat, slot waktu, dan metode bayar.</td></tr>
                        <tr><td><strong>Pesanan Saya</strong></td><td><code>pesanan_saya.php</code></td><td>Riwayat dan status pesanan.</td></tr>
                        <tr><td><strong>Bantuan</strong></td><td><code>bantuan.php</code></td><td>FAQ dan jalur chat penjual/admin.</td></tr>
                        <tr><td><strong>Tentang</strong></td><td><code>About.php</code></td><td>Profil kelompok, fitur, database, dan tools.</td></tr>
                        <tr><td><strong>Dokumentasi</strong></td><td><code>dokumentasi.php</code></td><td>Halaman ini: laporan dan bukti aspek penilaian.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="pill-row">
                <span class="pill maroon">Semua link <code>.php</code> dicek</span>
                <span class="pill maroon">Tidak ada link mati <code>#</code> di navigasi utama</span>
                <span class="pill maroon">Redirect login untuk halaman privat</span>
            </div>
        </div>

        <!-- B3 CONTENT -->
        <div class="card" style="margin-top:18px">
            <h3>3. Content</h3>
            <p>Konten disusun per peran pengguna, dari katalog sampai dashboard admin.</p>
            <div class="grid-3" style="margin-top:14px">
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Pembeli</h3>
                    <ul>
                        <li>Landing page dan katalog menu.</li>
                        <li>Pencarian, filter kategori, produk terlaris.</li>
                        <li>Detail produk, ulasan, wishlist, keranjang.</li>
                        <li>Checkout, pembayaran, lacak pesanan.</li>
                    </ul>
                </div>
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Penjual</h3>
                    <ul>
                        <li>Buka stan dan verifikasi KTP/QRIS.</li>
                        <li>Upload/edit produk dan stok.</li>
                        <li>Chat pembeli dan balas ulasan.</li>
                        <li>Dashboard penjualan.</li>
                    </ul>
                </div>
                <div class="card" style="box-shadow:none;background:#fdfaf7">
                    <h3>Admin</h3>
                    <ul>
                        <li>Kelola pengguna, stan, produk, pesanan.</li>
                        <li>Verifikasi stan dan laporan pengguna.</li>
                        <li>Blokir akun dan moderasi konten.</li>
                        <li>Statistik dan pengaturan situs.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- B4 DESIGN -->
        <div class="card" style="margin-top:18px">
            <h3>4. Desain</h3>
            <p>Desain memakai pendekatan <em>card-based</em>, sudut membulat, hierarki tipografi yang jelas, dan mode terang/gelap.</p>
            <div class="grid-2" style="margin-top:14px">
                <div>
                    <ul>
                        <li><strong>Responsif</strong> — grid menyesuaikan desktop, tablet, dan ponsel.</li>
                        <li><strong>Konsisten</strong> — navbar, kartu, tombol, dan badge memakai pola yang sama.</li>
                        <li><strong>Mudah dipindai</strong> — judul tebal, teks pendukung, dan CTA kontras.</li>
                    </ul>
                </div>
                <div>
                    <ul>
                        <li><strong>Aksesibel</strong> — label form, <code>aria-label</code>, dan fokus input.</li>
                        <li><strong>Dark mode</strong> — tersedia di halaman utama dan profil.</li>
                        <li><strong>Feedback</strong> — hover, transisi, badge notifikasi, dan status pesanan.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- B5 COLORS -->
        <div class="card" style="margin-top:18px">
            <h3>5. Kombinasi Warna</h3>
            <p>Palet utama: <strong>maroon</strong> sebagai warna identitas, <strong>gold</strong> sebagai aksen, dan <strong>cream</strong> sebagai latar.</p>
            <div class="palette">
                <div class="swatch">
                    <div class="swatch-color" style="background:#800020"></div>
                    <div class="swatch-info"><b>Maroon</b><span>#800020 · utama</span></div>
                </div>
                <div class="swatch">
                    <div class="swatch-color" style="background:#4a0013"></div>
                    <div class="swatch-info"><b>Maroon Dark</b><span>#4A0013 · hover</span></div>
                </div>
                <div class="swatch">
                    <div class="swatch-color" style="background:#ffd700"></div>
                    <div class="swatch-info"><b>Gold</b><span>#FFD700 · aksen</span></div>
                </div>
                <div class="swatch">
                    <div class="swatch-color" style="background:#fdfbf7"></div>
                    <div class="swatch-info"><b>Cream</b><span>#FDFBF7 · latar</span></div>
                </div>
                <div class="swatch">
                    <div class="swatch-color" style="background:#1c1817"></div>
                    <div class="swatch-info"><b>Ink</b><span>#1C1817 · teks</span></div>
                </div>
            </div>
            <div class="note">
                <b>Kontras:</b> teks putih di atas maroon, teks maroon di atas gold, dan teks gelap
                di atas cream. Warna merah terang lama sudah diseragamkan ke maroon agar identitas
                visual konsisten di semua halaman publik.
            </div>
        </div>
    </section>

    <!-- ================= C. PELAPORAN ================= -->
    <section class="section" id="pelaporan">
        <div class="section-head">
            <div class="section-no">C</div>
            <div>
                <h2>Pelaporan</h2>
                <p>Bukti aplikasi berjalan sesuai rancangan dan panduan penyajian proyek.</p>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <h3>1. Aplikasi Berjalan Sesuai Rancangan</h3>
                <div class="check" style="margin-top:12px">
                    <div class="check-item"><div class="check-icon">✓</div><div><b>Halaman utama &amp; publik</b><p>Landing, Home, About, Bantuan, Login, Register, dan detail produk merespons HTTP 200 tanpa error PHP.</p></div></div>
                    <div class="check-item"><div class="check-icon">✓</div><div><b>Alur pesanan</b><p>Katalog → keranjang → checkout → pembayaran → pesanan saya berjalan dengan pengurangan stok bersyarat.</p></div></div>
                    <div class="check-item"><div class="check-icon">✓</div><div><b>Keamanan</b><p>CSRF, rate limit database, password policy, session_version, IDOR fix, dan upload tervalidasi lulus smoke test.</p></div></div>
                    <div class="check-item"><div class="check-icon">✓</div><div><b>Halaman privat</b><p>Profil, pesanan, favorit, chat, upload, dan admin mengarahkan ke login bila sesi tidak valid.</p></div></div>
                </div>
            </div>

            <div class="card">
                <h3>2. Penyajian</h3>
                <p>Alur demonstrasi yang disarankan saat presentasi:</p>
                <div class="steps" style="margin-top:12px">
                    <div class="step"><div><b>Buka landing page</b><span>Jelaskan masalah antrean kantin dan solusi OK-KANTIN7.</span></div></div>
                    <div class="step"><div><b>Masuk / daftar akun</b><span>Tunjukkan validasi password dan keamanan sesi.</span></div></div>
                    <div class="step"><div><b>Pesan menu</b><span>Cari produk, buka detail, tambah ke keranjang, checkout.</span></div></div>
                    <div class="step"><div><b>Bayar &amp; lacak</b><span>Pilih metode bayar, lihat kode ambil dan status pesanan.</span></div></div>
                    <div class="step"><div><b>Panel penjual/admin</b><span>Upload produk, verifikasi stan, kelola pesanan dan laporan.</span></div></div>
                    <div class="step"><div><b>Tutup dengan dokumentasi</b><span>Buka halaman ini untuk menunjukkan struktur database, desain, dan hasil uji.</span></div></div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top:18px">
            <h3>Ringkasan Pengujian</h3>
            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead>
                        <tr><th>Aspek</th><th>Metode</th><th>Hasil</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Koneksi database</td><td>Query <code>information_schema</code> dan smoke test</td><td><strong style="color:#15803d">Lulus</strong></td></tr>
                        <tr><td>Struktur tabel &amp; index</td><td>17 tabel, foreign key, index utama</td><td><strong style="color:#15803d">Lulus</strong></td></tr>
                        <tr><td>Navigasi &amp; link</td><td>Pemeriksaan semua <code>href</code> internal</td><td><strong style="color:#15803d">Lulus</strong></td></tr>
                        <tr><td>Upload gambar</td><td>Whitelist ekstensi, MIME, ukuran, nama acak</td><td><strong style="color:#15803d">Lulus</strong></td></tr>
                        <tr><td>Eksekusi PHP di folder upload</td><td>Uji akses file <code>.php</code> di <code>uploads/</code></td><td><strong style="color:#15803d">403 Forbidden</strong></td></tr>
                        <tr><td>CSRF &amp; rate limit</td><td>Uji token salah/kosong dan batas percobaan</td><td><strong style="color:#15803d">Lulus</strong></td></tr>
                        <tr><td>Lint PHP</td><td><code>php -l</code> seluruh file</td><td><strong style="color:#15803d">Lulus</strong></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="cta-row">
                <a href="Home.php" class="btn btn-primary">Buka Aplikasi &rarr;</a>
                <a href="About.php" class="btn btn-outline">Profil Kelompok</a>
                <a href="bantuan.php" class="btn btn-outline">Pusat Bantuan</a>
            </div>
        </div>
    </section>

</main>

<footer>
    <div class="footer-in">
        <p>&copy; <?= date('Y') ?> OK-KANTIN7 — Dokumentasi Proyek. Dibuat oleh kelompok XI-1 &amp; RPL XI-2.</p>
        <p><a href="Home.php">Beranda</a> &nbsp;·&nbsp; <a href="About.php">Tentang</a> &nbsp;·&nbsp; <a href="bantuan.php">Bantuan</a></p>
    </div>
</footer>

</body>
</html>

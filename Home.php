<?php
session_start();
require_once 'koneksi.php';

// Filter kategori (?kat=NamaKategori) & pencarian (?cari=...)
$kat_filter = trim($_GET['kat'] ?? '');
$pencarian  = trim($_GET['cari'] ?? '');

$sql = "SELECT products.*, categories.nama_kategori, stores.nama_toko
        FROM products
        LEFT JOIN categories ON products.categoryid = categories.categoryid
        LEFT JOIN stores ON products.storeid = stores.storeid
        WHERE products.status = 'aktif'";
$param = [];
$types = '';
if ($kat_filter !== '') {
    $sql .= " AND categories.nama_kategori = ?";
    $param[] = $kat_filter;
    $types .= 's';
}
if ($pencarian !== '') {
    $sql .= " AND (products.nama_produk LIKE ? OR stores.nama_toko LIKE ?)";
    $like = "%$pencarian%";
    $param[] = $like;
    $param[] = $like;
    $types .= 'ss';
}
$sql .= " ORDER BY products.productid DESC";

$products = [];
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($param)) $stmt->bind_param($types, ...$param);
    $stmt->execute();
    $hasil = $stmt->get_result();
    while ($row = $hasil->fetch_assoc()) {
        $foto = $row['foto_produk'] ?? '';
        $products[] = [
             'id'     => (int)$row['productid'],
             'name'   => $row['nama_produk'],
             'price'  => 'Rp' . number_format((float)$row['harga'], 0, ',', '.'),
             'image'  => ($foto !== '' && $foto !== null) ? $foto : 'https://via.placeholder.com/200x200?text=Skajumart',
             'toko'   => $row['nama_toko'] ?? '-',
             'kat'    => $row['nama_kategori'] ?? '-',
             'desc'   => $row['deskripsi'] ?? '',
             'rating' => 0,
             'sold'   => 0
        ];
    }
    $stmt->close();
}

// Kategori + hitungan produk aktif (untuk pil filter etalase)
$kats = [];
$totalSemua = 0;
$qk = $conn->query("SELECT c.categoryid, c.nama_kategori, COUNT(p.productid) AS jml FROM categories c LEFT JOIN products p ON p.categoryid = c.categoryid AND p.status = 'aktif' GROUP BY c.categoryid ORDER BY c.nama_kategori");
if ($qk) {
    while ($r = $qk->fetch_assoc()) { $kats[] = $r; $totalSemua += (int)$r['jml']; }
}

// Badge angka: pesanan menunggu bayar milik user (kalau sudah login)
$jml_notif = 0;
$uid = $_SESSION['userid'] ?? $_SESSION['UserID'] ?? null;
if ($uid !== null) {
    $uid = (int)$uid;
    $q_notif = $conn->query("SELECT COUNT(*) AS jml FROM orders WHERE userid = $uid AND status = 'menunggu_pembayaran'");
    if ($q_notif) $jml_notif = (int)$q_notif->fetch_assoc()['jml'];
}
// Foto + nama untuk navbar (kalau sudah login)
$navFoto = '';
$navNama = '';
$navUid = $_SESSION['userid'] ?? $_SESSION['UserID'] ?? null;
if ($navUid !== null) {
    $navUid = (int)$navUid;
    $nu = $conn->prepare("SELECT foto_profil, nama_lengkap FROM users WHERE userid = ? LIMIT 1");
    if ($nu) {
        $nu->bind_param("i", $navUid);
        $nu->execute();
        if ($rnu = $nu->get_result()->fetch_assoc()) {
            $navFoto = $rnu['foto_profil'] ?? '';
            $navNama = $rnu['nama_lengkap'] ?? '';
        }
        $nu->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Marketplace - Maroon & Kuning</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* CSS Reset & Variable Setup */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f8f6f0;
        }

        /* Navbar: Dominan Merah Marun */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 5%;
            background-color: #800020; /* Merah Marun */
            color: white;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* Tombol Hamburger */
        .hamburger-btn {
            background: none;
            border: none;+
            color: #ffd700;
            font-size: 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s;
        }

        .hamburger-btn:hover {
            transform: scale(1.1);
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #ffd700; /* Aksesori Kuning Emas */
        }

        .search-box {
            display: flex;
            width: 45%;
        }

        /* Wrapper livesearch */
        .search-wrap { position: relative; width: 45%; }
        .search-wrap .search-box { width: 100%; }
        #liveBox {
            position: absolute; top: calc(100% + 6px); left: 0; right: 0;
            background: #fff; border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.18);
            overflow: hidden; display: none; z-index: 200;
            text-align: left;
        }
        #liveBox.show { display: block; }
        .live-row { display: flex; align-items: center; gap: 10px; padding: 10px 12px; text-decoration: none; color: #333; font-size: 14px; }
        .live-row:hover { background: #fffdf0; }
        .live-row img { width: 36px; height: 36px; object-fit: cover; border-radius: 6px; }
        .live-main { flex: 1; display: flex; flex-direction: column; }
        .live-main small { color: #800020; font-weight: bold; }
        .live-tag { font-size: 10px; font-weight: bold; background: #800020; color: #ffd700; border-radius: 20px; padding: 2px 8px; white-space: nowrap; }

        .search-box input {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 6px 0 0 6px;
            outline: none;
            color: #333;
            background-color: #fff;
        }
        .search-box input::placeholder { color: #999; }

        /* Tombol Cari: Kuning */
        .search-box button {
            padding: 10px 20px;
            border: none;
            background-color: #ffd700; /* Kuning */
            color: #800020; /* Teks Merah Marun */
            font-weight: bold;
            border-radius: 0 6px 6px 0;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .search-box button:hover {
            background-color: #e6c200;
        }

        .nav-icons a {
            color: white;
            text-decoration: none;
            margin-left: 15px;
            font-weight: 500;
        }

        .nav-icons a:hover {
            color: #ffd700;
        }

        /* Sidebar / Drawer Menu */
        .sidebar {
            position: fixed;
            top: 0;
            left: -280px; /* Sembunyikan di luar layar kiri */
            width: 280px;
            height: 100%;
            background-color: #ffffff;
            box-shadow: 4px 0 15px rgba(0,0,0,0.15);
            z-index: 1000;
            transition: left 0.3s ease-in-out;
            display: flex;
            flex-direction: column;
        }

        .sidebar.active {
            left: 0; /* Munculkan sidebar */
        }

        .sidebar-header {
            background-color: #800020;
            color: #ffd700;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .sidebar-header h3 {
            font-size: 20px;
        }

        .close-btn {
            background: none;
            border: none;
            color: #ffd700;
            font-size: 22px;
            cursor: pointer;
        }

        .sidebar-menu {
            list-style: none;
            padding: 15px 0;
            overflow-y: auto;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            color: #333;
            text-decoration: none;
            font-weight: 500;
            border-left: 4px solid transparent;
            transition: all 0.2s;
        }

        .sidebar-menu li a:hover {
            background-color: #fffdf0;
            color: #800020;
            border-left-color: #ffd700;
        }

        /* Overlay Gelap saat Sidebar Buka */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 15px;
        }

        /* Hero Banner: Kombinasi Gradient Merah Marun & Kuning */
        .hero-banner {
            background: linear-gradient(135deg, #ffd700, #800020 );
            color: white;
            padding: 40px;
            border-radius: 12px;
            margin-bottom: 25px;
            border-left: 8px solid #ffd700; /* Accent Border Kuning */
        }

        .hero-banner h1 {
            color: #800020;
            margin-bottom: 10px;
        }

        /* Categories */
        .categories h3, .product-section h3 {
            margin-bottom: 15px;
            color: #800020;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .cat-card {
            background: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            font-weight: 600;
            color: #800020;
            border: 1px solid #ffd700;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            cursor: pointer;
            transition: transform 0.2s, background-color 0.2s;
        }

        .cat-card:hover {
            background-color: #fffdf0;
            transform: translateY(-2px);
        }

        .cat-card { text-decoration: none; display: block; }
        .cat-card.cat-active {
            background-color: #fffdf0;
            border-color: #800020;
            box-shadow: 0 0 0 2px #ffd700;
        }

        /* Etalase ala contoh */
        .etalase-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
        .etalase-head h2 { font-size: 26px; font-weight: 800; color: #111827; margin: 0; }
        .etalase-head p { color: #6b7280; font-size: 14px; margin: 4px 0 0; }
        .pil-wrap { display: flex; gap: 10px; flex-wrap: wrap; }
        .pil { display: inline-block; padding: 9px 18px; border-radius: 999px; background: #fff; border: 1px solid #e5e7eb; color: #374151; font-size: 13px; font-weight: 600; text-decoration: none; transition: all .15s; }
        .pil:hover { border-color: #2563eb; color: #2563eb; }
        .pil.aktif { background: #2563eb; border-color: #2563eb; color: #fff; box-shadow: 0 4px 12px rgba(37,99,235,.35); }
        .etalase-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 22px; }
        @media (max-width: 700px) { .etalase-grid { grid-template-columns: 1fr; } }
        .et-card { background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.06); border: 1px solid #f1f5f9; text-decoration: none; color: inherit; display: block; transition: transform .15s, box-shadow .15s; }
        .et-card:hover { transform: translateY(-3px); box-shadow: 0 10px 28px rgba(0,0,0,.10); }
        .et-foto { position: relative; }
        .et-foto img { width: 100%; aspect-ratio: 16/10; object-fit: cover; display: block; }
        .et-badge { position: absolute; top: 14px; left: 14px; display: inline-flex; align-items: center; gap: 6px; background: #d1fae5; color: #047857; font-size: 11px; font-weight: 800; letter-spacing: .5px; padding: 6px 12px; border-radius: 999px; }
        .et-body { padding: 18px 20px 20px; }
        .et-toko { display: flex; align-items: center; gap: 6px; color: #9ca3af; font-size: 12px; }
        .et-judul { font-size: 17px; font-weight: 800; color: #111827; margin: 6px 0; }
        .clamp2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .et-desc { font-size: 13px; color: #6b7280; line-height: 1.55; }
        .et-foot { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 14px; padding-top: 14px; border-top: 1px solid #f1f5f9; }
        .et-harga-label { font-size: 12px; color: #9ca3af; }
        .et-harga { font-size: 20px; font-weight: 800; color: #2563eb; }
        .et-go { width: 44px; height: 44px; border-radius: 14px; background: #111827; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .et-card:hover .et-go { background: #2563eb; }

        /* Product Grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
        }

        .product-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: transform 0.2s;
            border: 1px solid #f0e6d2;
        }

        .product-card:hover {
            transform: translateY(-4px);
            border-color: #ffd700;
        }

        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .product-info {
            padding: 12px;
        }

        .product-title {
            font-size: 14px;
            color: #333;
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .product-price {
            font-size: 16px;
            font-weight: bold;
            color: #800020; /* Harga Merah Marun */
            margin-bottom: 8px;
        }

        .product-meta {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #666;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .search-wrap {
                display: none; /* Bisa dikustomisasi sesuai kebutuhan mobile */
            }
        }
    </style>
</head>
<body>

    <header class="navbar">
        <div class="nav-left">
            <!-- Tombol Hamburger di Pojok Kiri Atas -->
            <button class="hamburger-btn" id="hamburgerBtn" title="Menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
            </button>
            <div class="logo">Skajumart</div>
        </div>
        <form class="search-box" method="get" action="Home.php">
            <?php if ($kat_filter !== ''): ?><input type="hidden" name="kat" value="<?php echo htmlspecialchars($kat_filter); ?>"><?php endif; ?>
            <input type="text" name="cari" placeholder="Cari barang, toko, atau kategori..." value="<?php echo htmlspecialchars($pencarian); ?>">
            <button type="submit">Cari</button>
        </form>
        <div class="nav-icons" style="display:flex;align-items:center;">
            <a href="profile.php" style="display:inline-flex;align-items:center;gap:6px;"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Akun</a>
            <a href="profile.php" title="<?php echo $navNama !== '' ? htmlspecialchars($navNama) : 'Profil saya'; ?>" style="margin-left:10px;display:inline-flex;">
                <?php if ($navFoto !== ''): ?>
                    <img src="<?php echo htmlspecialchars($navFoto); ?>" alt="Foto profil" style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid #ffd700;">
                <?php else: ?>
                    <span style="width:32px;height:32px;border-radius:50%;background:#ffd700;color:#800020;display:inline-flex;align-items:center;justify-content:center;font-weight:bold;font-size:14px;border:2px solid #ffd700;"><?php echo $navNama !== '' ? htmlspecialchars(strtoupper(substr($navNama, 0, 1))) : '?'; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <!-- Sidebar / Drawer Menu -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3>Menu Utama</h3>
            <button class="close-btn" id="closeBtn"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
        </div>
        <ul class="sidebar-menu">

<ul class="space-y-1 font-medium text-sm text-gray-700">
    <li>
        <a href="index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-orange-50 hover:text-orange-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-gray-500"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>Beranda</span>
        </a>
    </li>
    <li>
        <a href="kategori-elektronik.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-orange-50 hover:text-orange-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-gray-500"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>
            <span>Kategori Elektronik</span>
        </a>
    </li>
    <li>
        <a href="kategori-makanan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-orange-50 hover:text-orange-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-gray-500"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
            <span>Kategori Makanan</span>
        </a>
    </li>
    <li>
        <a href="kategori-sepatu.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-orange-50 hover:text-orange-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-gray-500"><path d="M4 16v-2.38C4 11.5 2.97 10.5 3 8c.03-2.72 1.49-6 4.5-6C9.37 2 10 3.8 10 5.5c0 3.11-2 5.66-2 8.68V16a2 2 0 1 1-4 0Z"/><path d="M20 20v-2.38c0-2.12 1.03-3.12 1-5.62-.03-2.72-1.49-6-4.5-6C14.63 6 14 7.8 14 9.5c0 3.11 2 5.66 2 8.68V20a2 2 0 1 0 4 0Z"/><path d="M16 17h4"/><path d="M4 13h4"/></svg>
            <span>Kategori Sepatu</span>
        </a>
    </li>
    <li>
        <a href="pesanan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-orange-50 hover:text-orange-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-gray-500"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
            <span>Pesanan Saya</span>
        </a>
    </li>
    <li>
        <a href="ulasan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-orange-50 hover:text-orange-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-gray-500"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            <span>Ulasan & Penilaian</span>
        </a>
    </li>
    <li>
        <a href="pengaturan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-orange-50 hover:text-orange-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-gray-500"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
            <span>Pengaturan Akun</span>
        </a>
    </li>
    <li>
        <a href="logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-red-600 hover:bg-red-50 transition mt-4">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
            <span>Keluar</span>
        </a>
    </li>
</ul>
        </ul>
    </nav>

    <div class="container">
        <!-- Banner Promo -->
        <section class="hero-banner">
            <h1 class="font-extrabold">Produk paling populer akhir akhir ini</h1>
            <p>Ma</p>
        </section>

        <section class="etalase-head">
            <div>
                <h2>Jelajahi Etalase Sekolah</h2>
                <p>Pilih kategori penawaran yang ingin kamu lihat hari ini</p>
            </div>
            <div class="pil-wrap">
                <a href="Home.php" class="pil<?php echo $kat_filter === '' ? ' aktif' : ''; ?>">Semua (<?php echo $totalSemua; ?>)</a>
                <?php foreach ($kats as $k): ?>
                    <a href="Home.php?kat=<?php echo urlencode($k['nama_kategori']); ?>" class="pil<?php echo $kat_filter === $k['nama_kategori'] ? ' aktif' : ''; ?>"><?php echo htmlspecialchars($k['nama_kategori']); ?></a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php if ($pencarian !== ''): ?>
            <p style="font-size:13px;color:#6b7280;margin:-6px 0 14px;">Hasil cari: "<strong><?php echo htmlspecialchars($pencarian); ?></strong>" &bull; <a href="Home.php" style="color:#2563eb;">Reset</a></p>
        <?php endif; ?>

        <!-- Grid Produk -->
        <section class="product-section">
            <?php if (empty($products)): ?>
                <div class="et-card">
                    <div class="et-body">
                        <p style="font-size:14px;color:#6b7280;">Belum ada produk<?php echo $kat_filter !== '' ? ' di kategori ini' : ''; ?>. Yuk jadi yang pertama <a href="upload.php" style="color:#2563eb;font-weight:bold;">upload produk</a>!</p>
                    </div>
                </div>
            <?php else: ?>
            <div class="etalase-grid">
                <?php foreach ($products as $item): ?>
                    <a href="detailproduk.php?id=<?php echo $item['id']; ?>" class="et-card">
                        <div class="et-foto">
                            <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
                            <span class="et-badge"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg><?php echo strtoupper(htmlspecialchars($item['kat'])); ?></span>
                        </div>
                        <div class="et-body">
                            <p class="et-toko"><svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/></svg><?php echo htmlspecialchars($item['toko']); ?></p>
                            <h4 class="et-judul"><?php echo $item['name']; ?></h4>
                            <p class="et-desc clamp2"><?php echo htmlspecialchars($item['desc'] !== '' ? $item['desc'] : 'Produk pilihan dari ' . $item['toko'] . '. Klik untuk lihat detail, rating, dan ulasan.'); ?></p>
                            <div class="et-foot">
                                <div>
                                    <div class="et-harga-label">Harga</div>
                                    <div class="et-harga"><?php echo $item['price']; ?></div>
                                </div>
                                <span class="et-go"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- ================= FOOTER SHOPLOCAL ================= -->
    <footer class="mt-10">

        <!-- Strip keunggulan -->
        <div class="bg-[#ffd700]">
            <div class="max-w-[1200px] mx-auto px-4 py-5 grid grid-cols-1 sm:grid-cols-3 gap-4 text-[#4a0013]">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                    <div><p class="font-bold text-sm">100% Transaksi Aman</p><p class="text-xs opacity-80">Uang kembali jika barang tak sampai</p></div>
                </div>
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
                    <div><p class="font-bold text-sm">Pengiriman Super Cepat</p><p class="text-xs opacity-80">Same-day khusus area sekolah</p></div>
                </div>
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    <div><p class="font-bold text-sm">7 Hari Pengembalian</p><p class="text-xs opacity-80">Retur mudah tanpa ribet</p></div>
                </div>
            </div>
        </div>

        <!-- Newsletter -->
        <div class="bg-[#800020] border-t-4 border-[#ffd700]">
            <div class="max-w-[1200px] mx-auto px-4 py-8 flex flex-col md:flex-row items-center gap-5 justify-between">
                <div class="text-center md:text-left">
                    <h3 class="text-[#ffd700] text-xl font-bold">Dapatkan Promo Spesial!</h3>
                    <p class="text-white/80 text-sm mt-1">Daftarkan email kamu untuk info diskon & produk terbaru Skajumart.</p>
                </div>
                <form id="newsletterForm" class="flex w-full md:w-auto">
                    <input id="newsletterEmail" type="email" required placeholder="Alamat email kamu..."
                        class="w-full md:w-72 px-4 py-2.5 rounded-l-lg text-sm outline-none">
                    <button class="bg-[#ffd700] hover:bg-[#e6c200] text-[#800020] font-bold px-5 text-sm rounded-r-lg transition flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                        Langganan
                    </button>
                </form>
            </div>
            <p id="newsletterOk" class="hidden text-center text-[#ffd700] text-sm pb-5 -mt-3">Terima kasih sudah berlangganan! Cek email kamu untuk voucher perdana.</p>
        </div>

        <!-- Konten utama footer -->
        <div class="bg-[#4a0013] text-white/85">
            <div class="max-w-[1200px] mx-auto px-4 py-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">

                <div>
                    <p class="text-[#ffd700] text-2xl font-bold mb-3">ShopLocal</p>
                    <p class="text-sm leading-relaxed text-white/70">Marketplace sekolah Skajumart — belanja kebutuhan harian, jajanan kantin, dan alat tulis dengan aman, cepat, dan terpercaya.</p>
                    <div class="flex gap-2.5 mt-4">
                        <a href="#" title="Facebook" class="w-9 h-9 rounded-full bg-white/10 hover:bg-[#ffd700] hover:text-[#4a0013] flex items-center justify-center transition">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                        </a>
                        <a href="#" title="Instagram" class="w-9 h-9 rounded-full bg-white/10 hover:bg-[#ffd700] hover:text-[#4a0013] flex items-center justify-center transition">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
                        </a>
                        <a href="#" title="Twitter" class="w-9 h-9 rounded-full bg-white/10 hover:bg-[#ffd700] hover:text-[#4a0013] flex items-center justify-center transition">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"/></svg>
                        </a>
                        <a href="#" title="YouTube" class="w-9 h-9 rounded-full bg-white/10 hover:bg-[#ffd700] hover:text-[#4a0013] flex items-center justify-center transition">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/></svg>
                        </a>
                    </div>
                </div>

                <div>
                    <p class="text-[#ffd700] font-bold text-sm uppercase tracking-wider mb-4">Belanja</p>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="mulaiberjalan.php" class="hover:text-[#ffd700] transition">Semua Produk</a></li>
                        <li><a href="kategori-elektronik.php" class="hover:text-[#ffd700] transition">Kategori Elektronik</a></li>
                        <li><a href="kategori-makanan.php" class="hover:text-[#ffd700] transition">Kategori Makanan</a></li>
                        <li><a href="kategori-sepatu.php" class="hover:text-[#ffd700] transition">Kategori Sepatu</a></li>
                        <li><a href="detailpenjualan.php" class="hover:text-[#ffd700] transition">Lacak Pesanan</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-[#ffd700] font-bold text-sm uppercase tracking-wider mb-4">Bantuan</p>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="profile.php" class="hover:text-[#ffd700] transition">Akun Saya</a></li>
                        <li><a href="chat.php" class="hover:text-[#ffd700] transition">Chat Penjual</a></li>
                        <li><a href="#" class="hover:text-[#ffd700] transition">Cara Belanja</a></li>
                        <li><a href="#" class="hover:text-[#ffd700] transition">Kebijakan Pengembalian</a></li>
                        <li><a href="#" class="hover:text-[#ffd700] transition">Syarat & Ketentuan</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-[#ffd700] font-bold text-sm uppercase tracking-wider mb-4">Hubungi Kami</p>
                    <ul class="space-y-3 text-sm text-white/70">
                        <li class="flex items-start gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0 text-[#ffd700]"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            Kantin Utama Skajumart, Jl. Sekolah No. 1
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#ffd700]"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            08xx-xxxx-xxxx (Senin–Jumat)
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-[#ffd700]"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            halo@skajumart.sekolah.id
                        </li>
                    </ul>
                    <p class="text-[#ffd700] font-bold text-xs uppercase tracking-wider mt-5 mb-2.5">Pembayaran & Kurir</p>
                    <div class="flex flex-wrap gap-1.5">
                        <span class="text-[11px] font-bold border border-white/25 rounded-md px-2 py-1">COD</span>
                        <span class="text-[11px] font-bold border border-white/25 rounded-md px-2 py-1">Transfer</span>
                        <span class="text-[11px] font-bold border border-white/25 rounded-md px-2 py-1">QRIS</span>
                        <span class="text-[11px] font-bold border border-white/25 rounded-md px-2 py-1">JNE</span>
                        <span class="text-[11px] font-bold border border-white/25 rounded-md px-2 py-1">J&T</span>
                        <span class="text-[11px] font-bold border border-white/25 rounded-md px-2 py-1">Antar Sekolah</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- Bar bawah -->
        <div class="bg-[#2b000b] text-white/60">
            <div class="max-w-[1200px] mx-auto px-4 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
                <p>&copy; <span id="footYear">2026</span> ShopLocal Skajumart. Seluruh hak cipta dilindungi.</p>
                <div class="flex items-center gap-4">
                    <a href="#" class="hover:text-[#ffd700] transition">Privasi</a>
                    <a href="#" class="hover:text-[#ffd700] transition">Ketentuan</a>
                    <a href="profile.php" class="hover:text-[#ffd700] transition">Akun</a>
                </div>
            </div>
        </div>

    </footer>

    <!-- Tombol kembali ke atas -->
    <button id="toTopBtn" title="Kembali ke atas"
        class="hidden fixed bottom-8 left-8 w-12 h-12 rounded-full bg-[#800020] hover:bg-[#4a0013] text-[#ffd700] items-center justify-center shadow-lg z-50 transition">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto"><path d="m5 12 7-7 7 7"/><path d="M12 19V5"/></svg>
    </button>

    <script>
        document.getElementById('footYear').textContent = new Date().getFullYear();

        document.getElementById('newsletterForm').addEventListener('submit', function (e) {
            e.preventDefault();
            if (document.getElementById('newsletterEmail').value) {
                document.getElementById('newsletterOk').classList.remove('hidden');
                document.getElementById('newsletterEmail').value = '';
            }
        });

        const toTopBtn = document.getElementById('toTopBtn');
        window.addEventListener('scroll', function () {
            if (window.scrollY > 400) {
                toTopBtn.classList.remove('hidden');
                toTopBtn.classList.add('flex');
            } else {
                toTopBtn.classList.add('hidden');
                toTopBtn.classList.remove('flex');
            }
        });
        toTopBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    </script>

    <a href="upload.php" title="Upload Produk" class="fixed bottom-28 right-8 bg-[#ffd700] text-[#800020] w-16 h-16 rounded-full flex items-center justify-center shadow-[0_8px_30px_rgb(0,0,0,0.12)] z-50 group hover:bg-[#e6c200] transition">
        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        <span class="absolute right-20 bg-gray-800 text-white text-xs font-bold px-3 py-1.5 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
            Upload Produk
        </span>
    </a>

    <a href="chat.php" class="fixed bottom-8 right-8 bg-red-600 text-white w-16 h-16 rounded-full flex items-center justify-center shadow-[0_8px_30px_rgb(0,0,0,0.12)] z-50 group">
        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"></path>
        </svg>
        <span class="absolute right-20 bg-gray-800 text-white text-xs font-bold px-3 py-1.5 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
            Chat Penjual
        </span>
    </a>

    <script>
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const closeBtn = document.getElementById('closeBtn');

        function toggleSidebar() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        }

        hamburgerBtn.addEventListener('click', toggleSidebar);
        closeBtn.addEventListener('click', toggleSidebar);
        sidebarOverlay.addEventListener('click', toggleSidebar);
    </script>

</body>
</html>
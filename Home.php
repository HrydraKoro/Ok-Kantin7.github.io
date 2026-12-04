<?php
require_once __DIR__ . '/session_boot.php';
require_once 'koneksi.php';
require_once __DIR__ . '/site_logo.php';
require_once __DIR__ . '/produk_terlaris.php';
require_once __DIR__ . '/theme.php';

/* Nama situs */
$namaSitus = 'OK-KANTIN7';

/* ============ FILTER & PENCARIAN ============ */
$kat_filter = trim($_GET['kat'] ?? '');
$pencarian  = trim($_GET['cari'] ?? '');

$sql = "SELECT products.*, categories.nama_kategori, stores.nama_toko,
               " . sql_jumlah_terjual('products') . " AS terjual
        FROM products
        LEFT JOIN categories ON products.categoryid = categories.categoryid
        LEFT JOIN stores ON products.storeid = stores.storeid
        WHERE products.status = 'aktif'";
$param = [];

if ($kat_filter !== '') {
    $sql .= " AND categories.nama_kategori = ?";
    $param[] = $kat_filter;
}
if ($pencarian !== '') {
    $sql .= " AND (products.nama_produk LIKE ? OR stores.nama_toko LIKE ? OR categories.nama_kategori LIKE ?)";
    $like = "%$pencarian%";
    $param[] = $like;
    $param[] = $like;
    $param[] = $like;
}
/* Menu terlaris tampil lebih dulu; produk baru jadi urutan cadangan. */
$sql .= " ORDER BY " . sql_urut_terlaris('products');

$products = [];
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->execute($param);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $foto = $row['foto_produk'] ?? '';
        $products[] = [
            'id'       => (int)$row['productid'],
            'name'     => $row['nama_produk'],
            'price'    => 'Rp ' . number_format((float)$row['harga'], 0, ',', '.'),
            'image'    => $foto,
            'has_foto' => ($foto !== '' && $foto !== null),
            'toko'     => $row['nama_toko'] ?? '-',
            'kat'      => $row['nama_kategori'] ?? '-',
            'desc'     => $row['deskripsi'] ?? '',
            'terjual'  => (int)($row['terjual'] ?? 0),
        ];
    }
}

/* ============ KATEGORI + JUMLAH ============ */
$kats = [];
$totalSemua = 0;
$qk = $conn->query("SELECT c.categoryid, c.nama_kategori, COUNT(p.productid) AS jml FROM categories c LEFT JOIN products p ON p.categoryid = c.categoryid AND p.status = 'aktif' GROUP BY c.categoryid ORDER BY jml DESC, c.nama_kategori");
if ($qk) {
    while ($r = $qk->fetch(PDO::FETCH_ASSOC)) {
        $kats[] = $r;
        $totalSemua += (int)$r['jml'];
    }
}

/* ============ STAN / TOKO ============ */
$stores = [];
try {
    $qs = $conn->query("SELECT s.storeid, s.nama_toko, COUNT(p.productid) AS jml FROM stores s LEFT JOIN products p ON p.storeid = s.storeid AND p.status = 'aktif' GROUP BY s.storeid, s.nama_toko ORDER BY jml DESC, s.nama_toko LIMIT 6");
    if ($qs) { while ($r = $qs->fetch(PDO::FETCH_ASSOC)) { $stores[] = $r; } }
} catch (Throwable $ex) { $stores = []; }

/* ============ NOTIFIKASI & PROFIL ============ */
$jml_notif = 0;
$notif_link = 'pesanan_saya.php'; 
$navFoto = '';
$navNama = '';
$uid = $_SESSION['userid'] ?? $_SESSION['UserID'] ?? null;
$navRole = strtolower((string)($_SESSION['role'] ?? $_SESSION['Level'] ?? ''));

if ($uid !== null) {
    $uid = (int)$uid;
    $latest_order_id = 0;

    // 1. CEK PESANAN PEMBELI
    $q_notif_beli = $conn->query("SELECT orderid FROM orders WHERE userid = $uid AND status = 'menunggu_pembayaran' ORDER BY orderid DESC LIMIT 1");
    if ($q_notif_beli && $rowNotif = $q_notif_beli->fetch(PDO::FETCH_ASSOC)) {
        $jml_notif++;
        $latest_order_id = (int)$rowNotif['orderid'];
    }

    // 2. CEK PESANAN PENJUAL
    $q_store = $conn->query("SELECT storeid FROM stores WHERE userid = $uid LIMIT 1");
    if ($q_store && $rowStore = $q_store->fetch(PDO::FETCH_ASSOC)) {
        $store_id = (int)$rowStore['storeid'];
        
        $q_notif_jual = $conn->query("
            SELECT DISTINCT o.orderid 
            FROM orders o
            JOIN order_items oi ON o.orderid = oi.orderid
            JOIN products p ON oi.productid = p.productid
            WHERE p.storeid = $store_id AND o.status IN ('menunggu_pembayaran', 'diproses')
            ORDER BY o.orderid DESC
        ");
        
        if ($q_notif_jual) {
            $orders_jual = $q_notif_jual->fetchAll(PDO::FETCH_ASSOC);
            $total_jual = count($orders_jual);
            if ($total_jual > 0) {
                $jml_notif += $total_jual;
                if ($latest_order_id === 0) {
                    $latest_order_id = (int)$orders_jual[0]['orderid'];
                }
            }
        }
    }

    if ($latest_order_id > 0) {
        $notif_link = 'detailpenjualan.php?id=' . $latest_order_id;
    }

    // 3. AMBIL DATA PROFIL
    $nu = $conn->prepare("SELECT foto_profil, nama_lengkap FROM users WHERE userid = ? LIMIT 1");
    if ($nu) {
        $nu->execute([$uid]);
        if ($rnu = $nu->fetch(PDO::FETCH_ASSOC)) {
            $navFoto = $rnu['foto_profil'] ?? '';
            $navNama = $rnu['nama_lengkap'] ?? '';
        }
    }
}
$inisial = $navNama !== '' ? strtoupper(substr($navNama, 0, 1)) : '?';

/* ============ WISHLIST (TERSIMPAN DI DATABASE) ============ */
$wishlistIds = [];
if ($uid !== null) {
    try {
        $qw = $conn->prepare("SELECT productid FROM wishlist WHERE userid = ?");
        $qw->execute([(int)$uid]);
        $wishlistIds = array_map('intval', $qw->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $ex) {
        $wishlistIds = [];
    }
}

/* ============ HELPER ============ */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function svg($path, $size = 20, $extra = '') {
    return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" '.$extra.'>'.$path.'</svg>';
}
$P = [
    'food'   => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
    'cup'    => '<path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v2M10 2v2M14 2v2"/>',
    'shirt'  => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
    'book'   => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    'tag'    => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
    'grid'   => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
    'cart'   => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
    'bell'   => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'user'   => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'clock'  => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    'list'   => '<line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/>',
    'arrow'  => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
    'plus'   => '<path d="M5 12h14"/><path d="M12 5v14"/>',
    'heart'  => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
    'store'  => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M2 7h20"/>',
    'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
    'qr'     => '<rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/>',
    'bag'    => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
    'chat'   => '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/>',
    'up'     => '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>',
    'chev'   => '<path d="m6 9 6 6 6-6"/>',
    'menu'   => '<line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/>',
    'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
    'edit'   => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
    'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
    'box'    => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
    'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
];
function ikonKat($nama, $P, $size = 18) {
    $n = strtolower($nama);
    $map = ['makan' => 'food', 'minum' => 'cup', 'pakaian' => 'shirt', 'fashion' => 'shirt', 'buku' => 'book', 'alat tulis' => 'book'];
    $k = 'tag';
    foreach ($map as $kw => $v) { if (strpos($n, $kw) !== false) { $k = $v; break; } }
    return svg($P[$k], $size);
}

$placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><rect width="200" height="200" fill="#fff4e0"/><g fill="none" stroke="#800020" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" transform="translate(52 52) scale(4)"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></g></svg>';
$placeholder = 'data:image/svg+xml;utf8,' . rawurlencode($placeholderSvg);
function fotoSrc($item, $placeholder) {
    $src = $item['has_foto'] ? $item['image'] : '';
    if ($src === '' || $src === null) return $placeholder;
    // Jika foto lokal sudah tidak ada di folder uploads, pakai placeholder agar tidak 404
    if (!preg_match('~^https?://~i', $src)) {
        $rel = ltrim(str_replace('\\', '/', $src), '/');
        if (!is_file(__DIR__ . '/' . $rel)) return $placeholder;
    }
    return $src;
}

$heroItem = null;
foreach ($products as $p) { if ($p['has_foto'] && fotoSrc($p, '') !== '') { $heroItem = $p; break; } }
$chips = array_slice($products, 0, 2);
$tints = ['#fdeee3', '#e8f3e9', '#fff1c4', '#fde3e3', '#e6edfb', '#f3e8fa'];
$avaColors = ['#800020', '#f59e0b', '#16a34a', '#2563eb', '#9333ea', '#0d9488'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - <?php echo e($namaSitus); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <?php ok_theme_script(); ?>
    
    <style>
        :root {
            --red: #800020; --red-d: #600018; --red-deep: #4a0013;
            --yellow: #ffd700; --yellow-d: #e6c200;
            --ink: #1d1a1a; --muted: #6f6764; --bg: #fdfaf7; --line: #efe6df;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; scroll-padding-top: 100px; }
        body { font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif; background: var(--bg); color: var(--ink); line-height: 1.5; }
        a { color: inherit; text-decoration: none; }
        button, select, input { font-family: inherit; }
        button { cursor: pointer; }
        svg { flex-shrink: 0; }
        :focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }
        .wrap { max-width: 1400px; margin: 0 auto; padding: 0 clamp(16px, 4vw, 56px); }
        
        .hidden { display: none !important; }

        /* ============ DARK MODE ============ */
        html.dark {
            --ink: #fdfaf7; --muted: #a39a96; --bg: #121010; --line: #2a2523;
        }
        html.dark .navbar, html.dark .user-menu, html.dark .countdown, 
        html.dark .step, html.dark .stan, html.dark .m-foot, html.dark .step .no {
            background: #1a1818 !important; color: var(--ink); border-color: var(--line);
        }
        html.dark .menu-card { background: #231f1e !important; }
        html.dark .hero-search { background: #1a1818; }
        html.dark .hero-search input, html.dark .hero-search select { color: var(--ink); }
        html.dark .hero-search .sel { color: #d9d2ce; border-color: var(--line); }
        html.dark .hero-search .sel svg { color: #d9d2ce; }
        .hero-search select option { color: #1c1817; background: #ffffff; }
        html.dark .hero-search select option { color: #fdfaf7; background: #1a1818; }
        html.dark .fab-chat { background: #600018; color: #ffd700; box-shadow: 0 12px 28px rgba(255, 215, 0, .3); }
        html.dark .fab-chat span { background: #1a1818; color: #ffd700; }
        html.dark .pill { background: #1a1818; border-color: var(--line); color: var(--ink); }
        html.dark .pill.on { background: var(--red); color: #fff; }
        html.dark .kosong { background: #1a1818; border-color: var(--line); }

        /* ============ NAVBAR ============ */
        .navbar { position: sticky; top: 0; z-index: 100; background: #fff; box-shadow: 0 2px 18px rgba(60, 20, 10, .07); }
        .nav-in { height: 82px; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
        .logo { display: flex; align-items: center; gap: 8px; font-size: clamp(22px, 2.45vw, 32px); font-weight: 800; letter-spacing: -1.2px; white-space: nowrap; flex-shrink: 0; }
        .logo svg { color: var(--red); width: 34px; height: 34px; stroke-width: 2.6; }
        .logo img { width: clamp(44px, 3.4vw, 48px); height: clamp(44px, 3.4vw, 48px); object-fit: contain; background: transparent; border-radius: 0; flex-shrink: 0; }
        .nav-links { display: flex; gap: clamp(20px, 3.2vw, 48px); font-size: 17px; font-weight: 500; }
        .nav-links .mobile-login { display: none; }
        .nav-links a { padding: 6px 2px; position: relative; transition: color .15s; }
        .nav-links a:hover, .nav-links a.on { color: var(--red); }
        .nav-links a.on::after { content: ""; position: absolute; left: 0; right: 0; bottom: -4px; height: 3px; border-radius: 3px; background: var(--red); }
        .nav-icons { display: flex; align-items: center; gap: 8px; }
        .icon-btn { position: relative; width: 44px; height: 44px; border-radius: 50%; display: grid; place-items: center; background: none; border: none; color: var(--ink); transition: background .15s, color .15s; }
        .icon-btn:hover { background: #fdecec; color: var(--red); }
        .icon-btn svg { width: 26px; height: 26px; }
        .badge { position: absolute; top: 2px; right: 0; min-width: 19px; height: 19px; padding: 0 5px; border-radius: 99px; background: var(--red); color: #fff; font-size: 11px; font-weight: 800; line-height: 15px; text-align: center; border: 2px solid #fff; }
        .btn-masuk { background: var(--red); color: #fff; font-weight: 700; font-size: 15px; padding: 11px 22px; border-radius: 99px; transition: background .15s; }
        .btn-masuk:hover { background: var(--red-d); }
        .user-wrap { position: relative; }
        .user-menu { position: absolute; right: 0; top: calc(100% + 10px); width: 230px; background: #fff; border-radius: 18px; box-shadow: 0 18px 44px rgba(60, 20, 10, .2); padding: 8px; display: none; z-index: 200; }
        .user-menu.open { display: block; }
        .user-menu .who { padding: 10px 12px 12px; border-bottom: 1px solid var(--line); margin-bottom: 6px; font-weight: 700; font-size: 14px; }
        .user-menu a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; font-size: 14px; font-weight: 500; }
        .user-menu a:hover { background: #fff3f3; color: var(--red); }
        .user-menu a.out { color: var(--red); }
        .user-menu a.admin-link { background: #fff8e1; color: #800020; font-weight: 800; border: 1px solid #ffd700; margin-bottom: 2px; }
        .user-menu a.admin-link:hover { background: #ffd700; color: #4a0013; }
        html.dark .user-menu a.admin-link { background: rgba(255, 215, 0, .12); color: #ffd700; border-color: rgba(255, 215, 0, .35); }
        html.dark .user-menu a.admin-link:hover { background: #ffd700; color: #4a0013; }
        .burger { display: none; }

        /* ============ HERO ============ */
        .hero-copy { min-width: 0; }
        .hero { margin-top: 40px; position: relative; overflow: hidden; border-radius: clamp(26px, 3vw, 44px); color: #fff;
            background: radial-gradient(circle at 80% 10%, #a81337 0, transparent 50%), linear-gradient(135deg, #800020, #600018 70%, #4a0013);
            padding: clamp(28px, 5vw, 72px) clamp(22px, 5vw, 90px); display: grid; grid-template-columns: 1.25fr .75fr; gap: 48px; align-items: center; }
        .eyebrow { color: var(--yellow); font-size: 14px; font-weight: 700; letter-spacing: 3px; text-transform: uppercase; margin-bottom: 18px; }
        .hero h1 { font-size: clamp(34px, 5.2vw, 76px); font-weight: 800; line-height: 1.04; letter-spacing: -2px; margin-bottom: 22px; }
        .hero .lead { font-size: clamp(15px, 1.4vw, 20px); line-height: 1.65; max-width: 640px; color: rgba(255,255,255,.92); margin-bottom: 34px; }

        .hero-search { display: flex; align-items: center; background: #fff; border-radius: 99px; padding: 8px 8px 8px 24px; max-width: 760px; box-shadow: 0 14px 34px rgba(80, 0, 0, .25); }
        .hero-search .sel { display: flex; align-items: center; gap: 10px; color: #6a6a6a; padding-right: 12px; border-right: 1px solid #e5e0dc; }
        .hero-search select { appearance: none; border: none; background: none; outline: none; font-weight: 700; font-size: 16px; color: var(--ink); padding-right: 6px; max-width: 150px; cursor: pointer; }
        .hero-search input { flex: 1; min-width: 0; border: none; outline: none; padding: 14px 16px; font-size: 16px; color: var(--ink); background: none; }
        .hero-search input::placeholder { color: #9b9390; }
        .hero-search button { border: none; background: var(--yellow); color: var(--ink); font-weight: 800; font-size: 16px; padding: 15px 34px; border-radius: 99px; transition: background .15s, transform .15s; }
        .hero-search button:hover { background: var(--yellow-d); transform: scale(1.03); }

        .chips { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 38px; }
        .chip { display: flex; align-items: center; gap: 14px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.12); backdrop-filter: blur(4px); padding: 14px 26px 14px 16px; border-radius: 22px; transition: transform .2s, background .2s; max-width: 100%; }
        .chip > div { min-width: 0; }
        .chip b { max-width: 100%; }
        .chip:hover { transform: translateY(-3px); background: rgba(255,255,255,.22); }
        .chip img { width: 68px; height: 68px; border-radius: 50%; object-fit: cover; border: 3px solid rgba(255,255,255,.85); background: #fff; }
        .chip small { display: block; color: var(--yellow); font-size: 13px; font-weight: 700; }
        .chip b { font-size: 18px; font-weight: 800; line-height: 1.2; display: block; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .hero-img { position: relative; aspect-ratio: 4 / 5; border-radius: 34px; overflow: hidden; background: #1a1311; box-shadow: 0 30px 60px rgba(60, 0, 0, .45); transform: rotate(1.5deg); }
        .hero-img img { width: 100%; height: 100%; object-fit: cover; }
        .hero-img .noimg { width: 100%; height: 100%; display: grid; place-items: center; color: var(--yellow); }
        .hero-img .noimg svg { width: 38%; height: auto; stroke-width: 1.4; }
        .hero-img::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to top, rgba(20,8,6,.75), transparent 45%); }
        .hero-tag { position: absolute; z-index: 2; left: 18px; right: 18px; bottom: 18px; display: flex; justify-content: space-between; align-items: flex-end; gap: 10px; }
        .hero-tag span { font-size: 12px; font-weight: 700; color: var(--yellow); display: block; }
        .hero-tag b { font-size: 20px; font-weight: 800; line-height: 1.2; }
        .hero-tag .pr { background: var(--yellow); color: var(--ink); font-weight: 800; padding: 8px 14px; border-radius: 99px; font-size: 14px; white-space: nowrap; }

        /* ============ COUNTDOWN ============ */
        .countdown { margin-top: 30px; background: #fff; border: 3px solid var(--yellow); border-radius: 40px; padding: 26px 20px; display: flex; align-items: center; justify-content: center; gap: 22px; box-shadow: 0 10px 30px rgba(255, 196, 0, .15); }
        .cd-ico { width: 76px; height: 76px; border-radius: 50%; background: var(--yellow); color: var(--red); display: grid; place-items: center; flex-shrink: 0; }
        .cd-ico svg { width: 40px; height: 40px; stroke-width: 2.4; }
        .cd-label { font-size: 16px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #5b5350; }
        .cd-time { font-size: clamp(34px, 4vw, 52px); font-weight: 800; color: var(--red); letter-spacing: 1px; line-height: 1.1; font-variant-numeric: tabular-nums; }

        /* ============ SECTION UMUM ============ */
        section.blok { padding: clamp(56px, 7vw, 96px) 0 0; }
        .head-c { text-align: center; margin-bottom: 34px; }
        .head-c .small { color: var(--red); font-size: 20px; font-weight: 600; margin-bottom: 6px; }
        .head-c h2 { font-size: clamp(32px, 4.4vw, 56px); font-weight: 800; letter-spacing: -1.5px; line-height: 1.1; }
        .head-c p.sub { color: var(--muted); margin: 12px auto 0; max-width: 520px; }
        .head-l { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 26px; flex-wrap: wrap; }
        .head-l h2 { font-size: clamp(26px, 3vw, 38px); font-weight: 800; letter-spacing: -1px; }
        .head-l p { color: var(--muted); font-size: 15px; }
        .link-all { color: var(--red); font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
        .link-all:hover { gap: 10px; }

        /* ============ DISCOVER MENU ============ */
        .pills { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-bottom: 40px; }
        .pill { display: inline-flex; align-items: center; gap: 8px; padding: 11px 20px; border-radius: 99px; background: #fff; border: 1.5px solid var(--line); font-size: 14px; font-weight: 600; transition: all .15s; }
        .pill small { font-size: 12px; color: var(--muted); font-weight: 600; }
        .pill:hover { border-color: var(--red); color: var(--red); }
        .pill.on { background: var(--red); border-color: var(--red); color: #fff; box-shadow: 0 8px 20px rgba(128, 0, 32, .28); }
        .pill.on small { color: rgba(255,255,255,.85); }
        .hasil { text-align: center; font-size: 14px; color: var(--muted); margin: -20px 0 28px; }
        .hasil a { color: var(--red); font-weight: 700; }

        .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 28px; padding-top: 40px; }
        .menu-card { position: relative; background: var(--tint); border-radius: 32px; padding: 0 18px 18px; display: flex; flex-direction: column; align-items: center; text-align: center; transition: transform .25s, box-shadow .25s; }
        .menu-card:hover { transform: translateY(-8px); box-shadow: 0 22px 40px rgba(60, 20, 10, .14); }
        .m-img { width: 180px; height: 180px; border-radius: 50%; border: 7px solid #fff; overflow: hidden; background: #fff; margin-top: -40px; box-shadow: 0 16px 30px rgba(60, 20, 10, .2); transition: transform .35s; }
        .menu-card:hover .m-img { transform: scale(1.06) rotate(-4deg); }
        .m-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .m-cat { position: absolute; top: 16px; left: 16px; z-index: 2; display: inline-flex; align-items: center; gap: 5px; background: #fff; color: var(--red); font-size: 12px; font-weight: 700; padding: 5px 12px; border-radius: 99px; max-width: 55%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .wish { position: absolute; top: 12px; right: 14px; z-index: 3; width: 38px; height: 38px; border-radius: 50%; border: none; background: #fff; color: #a39a96; display: grid; place-items: center; transition: all .15s; }
        .wish:hover { color: var(--red); transform: scale(1.1); }
        .wish.on { background: var(--red); color: #fff; }
        .wish.on svg { fill: currentColor; }
        .m-toko { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; color: var(--muted); margin-top: 16px; }
        .m-name { font-size: 19px; font-weight: 800; line-height: 1.25; margin: 4px 0 6px; letter-spacing: -.3px; }
        .m-name a::after { content: ""; position: absolute; inset: 0; border-radius: 32px; z-index: 1; }
        .m-desc { font-size: 13px; color: #6a615d; line-height: 1.55; margin-bottom: 16px; }
        .clamp2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .m-foot { margin-top: auto; width: 100%; background: #fff; border-radius: 22px; padding: 10px 10px 10px 18px; display: flex; align-items: center; justify-content: space-between; }
        .m-foot small { display: block; font-size: 11px; color: var(--muted); text-align: left; }
        .m-price { font-size: 19px; font-weight: 800; color: var(--red); }
        .m-go { width: 44px; height: 44px; border-radius: 50%; background: var(--red); color: #fff; display: grid; place-items: center; transition: background .15s, transform .15s; }
        .menu-card:hover .m-go { background: var(--ink); transform: rotate(90deg); }
        .menu-card.more { display: none; }
        .menu-grid.all .menu-card.more { display: flex; }
        .load-wrap { text-align: center; margin-top: 44px; }
        .btn-outline { display: inline-flex; align-items: center; gap: 10px; background: #fff; color: var(--red); border: 2px solid var(--red); font-weight: 800; font-size: 16px; padding: 14px 34px; border-radius: 99px; transition: all .15s; }
        .btn-outline:hover { background: var(--red); color: #fff; }
        .kosong { grid-column: 1 / -1; text-align: center; background: #fff; border: 2px dashed #e7d6cc; border-radius: 28px; padding: 54px 20px; color: var(--muted); }
        .kosong svg { color: var(--red); width: 46px; height: 46px; margin-bottom: 10px; }
        .kosong a { color: var(--red); font-weight: 700; }

        /* ============ CARA PESAN ============ */
        .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; }
        .step { background: #fff; border: 1.5px solid var(--line); border-radius: 28px; padding: 28px 24px; position: relative; transition: transform .2s, border-color .2s; }
        .step:hover { transform: translateY(-5px); border-color: var(--yellow); }
        .step .no { position: absolute; top: 18px; right: 22px; font-size: 44px; font-weight: 800; color: #f6e9e0; line-height: 1; }
        .step .ic { width: 58px; height: 58px; border-radius: 18px; background: var(--red); color: #fff; display: grid; place-items: center; margin-bottom: 18px; }
        .step:nth-child(2) .ic, .step:nth-child(4) .ic { background: var(--yellow); color: var(--red-deep); }
        .step h3 { font-size: 18px; font-weight: 800; margin-bottom: 6px; }
        .step p { font-size: 14px; color: var(--muted); }

        /* ============ STAN ============ */
        .stan-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
        .stan { display: flex; align-items: center; gap: 16px; background: #fff; border: 1.5px solid var(--line); border-radius: 24px; padding: 18px 20px; transition: all .2s; }
        .stan:hover { border-color: var(--red); box-shadow: 0 12px 26px rgba(128, 0, 32, .12); transform: translateY(-3px); }
        .stan .ava-s { width: 60px; height: 60px; border-radius: 20px; display: grid; place-items: center; color: #fff; font-size: 24px; font-weight: 800; flex-shrink: 0; }
        .stan b { display: block; font-size: 17px; font-weight: 800; line-height: 1.25; }
        .stan small { color: var(--muted); font-size: 13px; }
        .stan .go { margin-left: auto; color: var(--red); }

        /* ============ CTA PENJUAL ============ */
        .cta { position: relative; overflow: hidden; border-radius: 40px; background: var(--yellow); padding: clamp(30px, 5vw, 64px); display: grid; grid-template-columns: 1.3fr .7fr; gap: 30px; align-items: center; }
        .cta::before { content: ""; position: absolute; width: 380px; height: 380px; right: -90px; top: -110px; border-radius: 50%; background: rgba(255,255,255,.35); }
        .cta h2 { font-size: clamp(28px, 3.6vw, 46px); font-weight: 800; line-height: 1.1; letter-spacing: -1.2px; margin-bottom: 12px; color: var(--red-deep); }
        .cta p { max-width: 520px; margin-bottom: 26px; color: #5a3b00; font-size: 16px; }
        .cta-btns { display: flex; gap: 12px; flex-wrap: wrap; position: relative; z-index: 1; }
        .btn-red { background: var(--red); color: #fff; font-weight: 800; padding: 15px 30px; border-radius: 99px; display: inline-flex; align-items: center; gap: 10px; transition: background .15s, transform .15s; }
        .btn-red:hover { background: var(--red-deep); transform: translateY(-2px); }
        .btn-white { background: #fff; color: var(--red-deep); font-weight: 800; padding: 15px 30px; border-radius: 99px; display: inline-flex; align-items: center; gap: 10px; transition: transform .15s; }
        .btn-white:hover { transform: translateY(-2px); }
        .cta-art { position: relative; display: grid; place-items: center; color: var(--red); }
        .cta-art svg { width: 190px; height: 190px; stroke-width: 1.2; filter: drop-shadow(0 14px 14px rgba(127, 13, 13, .25)); }

        /* ============ FOOTER ============ */
        footer { margin-top: clamp(56px, 7vw, 96px); background: #2a0b0b; color: #fff; }
        .foot-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr 1fr; gap: 36px; padding: 56px 0 40px; }
        footer .logo { color: #fff; font-size: 28px; margin-bottom: 12px; }
        footer .logo svg { color: var(--yellow); }
        footer p { color: rgba(255,255,255,.7); font-size: 14px; max-width: 320px; }
        footer h4 { color: var(--yellow); font-size: 15px; font-weight: 800; margin-bottom: 14px; }
        footer ul { list-style: none; display: grid; gap: 10px; font-size: 14px; }
        footer ul a { color: rgba(255,255,255,.78); transition: color .15s; }
        footer ul a:hover { color: var(--yellow); }
        .sosmed { display: flex; gap: 10px; margin-top: 18px; }
        .sosmed a { width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,.1); display: grid; place-items: center; transition: all .15s; }
        .sosmed a:hover { background: var(--yellow); color: var(--ink); transform: translateY(-3px); }
        .copy { border-top: 1px solid rgba(255,255,255,.1); padding: 18px 0; text-align: center; font-size: 13px; color: rgba(255,255,255,.55); }

        /* ============ FLOATING ============ */
        .fab-chat { position: fixed; right: 24px; bottom: 26px; z-index: 90; width: 64px; height: 64px; border-radius: 50%; background: var(--red); color: #fff; display: grid; place-items: center; box-shadow: 0 12px 28px rgba(128, 0, 32, .4); transition: transform .15s; }
        .fab-chat:hover { transform: scale(1.08); }
        .fab-chat span { position: absolute; right: 76px; background: var(--ink); color: #fff; font-size: 12px; font-weight: 700; padding: 6px 12px; border-radius: 10px; white-space: nowrap; opacity: 0; pointer-events: none; transition: opacity .15s; }
        .fab-chat:hover span { opacity: 1; }
        #toTop { position: fixed; right: 31px; bottom: 104px; z-index: 90; width: 50px; height: 50px; border-radius: 50%; border: none; background: var(--yellow); color: var(--red-deep); display: none; place-items: center; box-shadow: 0 10px 24px rgba(0,0,0,.2); }
        #toTop.show { display: grid; }

        /* ============ RESPONSIVE ============ */
        @media (max-width: 1100px) {
            .hero { grid-template-columns: 1fr; }
            .hero-img { max-width: 420px; aspect-ratio: 4 / 3.4; transform: none; }
            .steps { grid-template-columns: repeat(2, 1fr); }
            .stan-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 1280px) {
            .burger { display: grid; }
            .nav-links { display: none; position: absolute; left: 0; right: 0; top: 82px; background: #fff; flex-direction: column; gap: 0; padding: 8px clamp(16px,4vw,56px) 16px; box-shadow: 0 14px 24px rgba(60,20,10,.12); }
            .nav-links.open { display: flex; }
            .nav-links a { padding: 14px 4px; border-bottom: 1px solid var(--line); }
            .nav-links a.on::after { display: none; }
        }
        @media (max-width: 900px) {
            .burger { display: grid; }
            .nav-links { display: none; position: absolute; left: 0; right: 0; top: 82px; background: #fff; flex-direction: column; gap: 0; padding: 8px clamp(16px,4vw,56px) 16px; box-shadow: 0 14px 24px rgba(60,20,10,.12); }
            .nav-links.open { display: flex; }
            .nav-links a { padding: 14px 4px; border-bottom: 1px solid var(--line); }
            .nav-links a.on::after { display: none; }
            .cta { grid-template-columns: 1fr; }
            .cta-art { display: none; }
            .foot-grid { grid-template-columns: 1fr 1fr; }
            .countdown { flex-direction: column; text-align: center; gap: 12px; }
        }
        @media (max-width: 640px) {
            .nav-in { height: 70px; gap: 8px; }
            .nav-links { top: 70px; }
            .logo { font-size: 22px; gap: 6px; }
            .logo svg { width: 28px; height: 28px; }
            .logo img { width: 44px; height: 44px; }
            .nav-icons { gap: 4px; }
            .icon-btn { width: 36px; height: 36px; }
            .icon-btn svg { width: 22px; height: 22px; }
            .hero-search { flex-wrap: wrap; border-radius: 28px; padding: 10px; }
            .hero-search .sel { width: 100%; border-right: none; border-bottom: 1px solid #eee; padding: 4px 8px 10px; }
            .hero-search input { padding: 12px 8px; }
            .hero-search button { width: 100%; }
            .steps, .stan-grid { grid-template-columns: 1fr; }
            .menu-grid { grid-template-columns: 1fr 1fr; gap: 14px; padding-top: 36px; }
            .menu-card { border-radius: 24px; padding: 0 10px 12px; }
            .m-img { width: 118px; height: 118px; border-width: 5px; margin-top: -34px; }
            .m-name { font-size: 15px; }
            .m-desc { display: none; }
            .m-cat { top: 10px; left: 10px; font-size: 10px; padding: 3px 8px; }
            .wish { top: 8px; right: 8px; width: 32px; height: 32px; }
            .m-foot { padding: 8px 8px 8px 12px; border-radius: 16px; }
            .m-price { font-size: 14px; }
            .m-go { width: 34px; height: 34px; }
            .foot-grid { grid-template-columns: 1fr; }
            /* FAB lebih ringkas di HP agar tidak menutupi harga/kartu */
            .fab-chat { width: 54px; height: 54px; right: 14px; bottom: 16px; }
            .fab-chat svg { width: 24px; height: 24px; }
            .fab-chat span { display: none; }
            #toTop { width: 42px; height: 42px; right: 20px; bottom: 80px; }
        }
        @media (max-width: 480px) {
            .btn-masuk { display: none; }
            .nav-links .mobile-login { display: flex; }
        }
        @media (max-width: 380px) {
            #theme-toggle { display: none; }
            .nav-icons { gap: 2px; }
            .icon-btn { width: 34px; height: 34px; }
            .logo { font-size: 20px; }
            .logo img { width: 44px; height: 44px; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; scroll-behavior: auto !important; } }
    </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body class="home">

<!-- ================= NAVBAR ================= -->
<header class="navbar">
    <div class="wrap nav-in">
        <a href="Home.php" class="logo">
            <?= site_logo_img() ?>
            <?php echo e($namaSitus); ?>
        </a>

        <nav class="nav-links" id="navLinks" aria-label="Navigasi utama">
            <a href="Home.php" class="on">Home</a>
            <a href="mulaiberjalan.php">Keranjang</a>
            <a href="pesanan_saya.php">Pesanan Saya</a>
            <a href="bantuan.php">Bantuan</a>
            <a href="About.php">About</a>
            <a href="dokumentasi.php">Dokumentasi</a>
            <?php if ($uid === null): ?>
                <a href="Login.php" class="mobile-login">Masuk</a>
            <?php endif; ?>
        </nav>

        <div class="nav-icons">
            <button id="theme-toggle" class="icon-btn" aria-label="Toggle Dark Mode">
                <svg id="theme-toggle-dark-icon" class="hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                <svg id="theme-toggle-light-icon" class="hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
            </button>
            <a href="mulaiberjalan.php" class="icon-btn" title="Keranjang" aria-label="Keranjang"><?php echo svg($P['cart'], 26); ?></a>
            <a href="<?php echo $jml_notif > 0 ? $notif_link : 'pesanan_saya.php'; ?>" class="icon-btn" title="Notifikasi" aria-label="Notifikasi">
                <?php echo svg($P['bell'], 26); ?>
                <?php if ($jml_notif > 0): ?><span class="badge"><?php echo $jml_notif; ?></span><?php endif; ?>
            </a>
            <?php if ($uid !== null): ?>
                <div class="user-wrap">
                    <button class="icon-btn" id="userBtn" aria-label="Menu akun" aria-expanded="false" style="padding: 0; overflow: hidden; border: 2px solid var(--red); background: var(--yellow);">
                        <?php if ($navFoto !== '' && $navFoto !== null): ?>
                            <img src="<?php echo e($navFoto); ?>" alt="Foto profil" style="width: 100%; height: 100%; object-fit: cover; display: block; border-radius: 50%;">
                        <?php else: ?>
                            <span style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; color: var(--red-deep); font-weight: 800; font-size: 20px;">
                                <?php echo $inisial; ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    <div class="user-menu" id="userMenu">
                        <div class="who"><?php echo e($navNama !== '' ? $navNama : 'Akun saya'); ?></div>
                        <?php if ($navRole === 'admin'): ?>
                            <a href="admin.php" class="admin-link"><?php echo svg($P['shield'], 18); ?>Panel Admin</a>
                        <?php endif; ?>
                        <a href="profile.php"><?php echo svg($P['user'], 18); ?>Profil Saya</a>
                        <a href="editprofile.php"><?php echo svg($P['edit'], 18); ?>Pengaturan Akun</a>
                        <a href="pesanan_saya.php"><?php echo svg($P['box'], 18); ?>Pesanan Saya</a>
                        <a href="favorit.php"><?php echo svg($P['heart'], 18); ?>Favorit Saya</a>
                        <a href="upload.php"><?php echo svg($P['upload'], 18); ?>Upload Produk</a>
                        <a href="logout.php" class="out"><?php echo svg($P['logout'], 18); ?>Keluar</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="Login.php" class="btn-masuk">Masuk</a>
            <?php endif; ?>
            <button class="icon-btn burger" id="burger" aria-label="Buka menu" aria-expanded="false"><?php echo svg($P['menu'], 26); ?></button>
        </div>
    </div>
</header>

<main class="wrap">

    <!-- ================= HERO ================= -->
    <section class="hero" aria-label="Pesan makanan">
        <div class="hero-copy">
            <p class="eyebrow">Kantin Sekolah &bull; Cepat &bull; Praktis</p>
            <h1>Pesan Dulu, Ambil Tanpa Antre!</h1>
            <p class="lead">Pesan makanan favoritmu dari kelas, bayar dengan praktis, dan ambil langsung ke stan menggunakan kode unik saat jam istirahat tiba.</p>

            <form class="hero-search" method="get" action="Home.php#menu" role="search">
                <label class="sel">
                    <?php echo svg($P['list'], 22); ?>
                    <select name="kat" aria-label="Kategori">
                        <option value="">Categories</option>
                        <?php foreach ($kats as $k): ?>
                            <option value="<?php echo e($k['nama_kategori']); ?>"<?php echo $kat_filter === $k['nama_kategori'] ? ' selected' : ''; ?>><?php echo e($k['nama_kategori']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php echo svg($P['chev'], 16); ?>
                </label>
                <input type="text" name="cari" placeholder="Cari es teh, nasi goreng..." value="<?php echo e($pencarian); ?>" aria-label="Cari menu">
                <button type="submit">Search</button>
            </form>

            <?php if (!empty($chips)): ?>
            <div class="chips">
                <?php foreach ($chips as $c): ?>
                    <a class="chip" href="detailproduk.php?id=<?php echo $c['id']; ?>">
                        <img src="<?php echo e(fotoSrc($c, $placeholder)); ?>" alt="" onerror="this.onerror=null;this.src=FALLBACK">
                        <div><small><?php echo e($c['price']); ?></small><b><?php echo e($c['name']); ?></b></div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="hero-img">
            <?php if ($heroItem): ?>
                <img src="<?php echo e(fotoSrc($heroItem, $placeholder)); ?>" alt="<?php echo e($heroItem['name']); ?>" onerror="this.onerror=null;this.src=FALLBACK">
                <div class="hero-tag">
                    <div><span><?php echo $heroItem['terjual'] > 0 ? 'Menu terlaris' : 'Menu pilihan'; ?></span><b><?php echo e($heroItem['name']); ?></b></div>
                    <div class="pr"><?php echo e($heroItem['price']); ?></div>
                </div>
            <?php else: ?>
                <div class="noimg"><?php echo svg($P['food'], 100); ?></div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ================= COUNTDOWN ISTIRAHAT ================= -->
    <section class="countdown" aria-live="polite">
        <div class="cd-ico"><?php echo svg($P['clock'], 40); ?></div>
        <div>
            <div class="cd-label" id="cdLabel">Menuju istirahat</div>
            <div class="cd-time" id="cdTime">00 : 00 : 00</div>
        </div>
    </section>

    <!-- ================= DISCOVER MENU ================= -->
    <section class="blok" id="menu">
        <div class="head-c reveal">
            <p class="small">Our Menu</p>
            <h2>Discover Menu</h2>
            <p class="sub">Pilih menu dari stan favoritmu, pesan sekarang, ambil saat istirahat.</p>
        </div>

        <div class="pills">
            <a href="Home.php#menu" class="pill<?php echo $kat_filter === '' ? ' on' : ''; ?>"><?php echo svg($P['grid'], 18); ?>Semua <small><?php echo $totalSemua; ?></small></a>
            <?php foreach ($kats as $k): ?>
                <a href="Home.php?kat=<?php echo urlencode($k['nama_kategori']); ?>#menu" class="pill<?php echo $kat_filter === $k['nama_kategori'] ? ' on' : ''; ?>">
                    <?php echo ikonKat($k['nama_kategori'], $P); ?><?php echo e($k['nama_kategori']); ?> <small><?php echo (int)$k['jml']; ?></small>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($pencarian !== ''): ?>
            <p class="hasil">Hasil cari: "<strong><?php echo e($pencarian); ?></strong>" &bull; <a href="Home.php#menu">Reset</a></p>
        <?php endif; ?>

        <div class="menu-grid" id="menuGrid">
            <?php if (empty($products)): ?>
                <div class="kosong">
                    <?php echo svg($P['food'], 46); ?>
                    <p>Belum ada menu<?php echo $kat_filter !== '' ? ' di kategori ini' : ''; ?>.<br>Yuk jadi yang pertama <a href="upload.php">upload produk</a>!</p>
                </div>
            <?php else: foreach ($products as $i => $item): ?>
                <article class="menu-card<?php echo $i >= 8 ? ' more' : ''; ?>" style="--tint: <?php echo $tints[$i % count($tints)]; ?>">
                    <?php if ($item['kat'] !== '-'): ?><span class="m-cat"><?php echo e($item['kat']); ?></span><?php endif; ?>
                    <button type="button" class="wish<?php echo in_array((int)$item['id'], $wishlistIds, true) ? ' on' : ''; ?>" data-id="<?php echo $item['id']; ?>" aria-label="Simpan ke favorit" aria-pressed="<?php echo in_array((int)$item['id'], $wishlistIds, true) ? 'true' : 'false'; ?>"><?php echo svg($P['heart'], 18); ?></button>
                    <div class="m-img"><img src="<?php echo e(fotoSrc($item, $placeholder)); ?>" alt="<?php echo e($item['name']); ?>" loading="lazy" onerror="this.onerror=null;this.src=FALLBACK"></div>
                    <span class="m-toko"><?php echo svg($P['store'], 13); ?><?php echo e($item['toko']); ?></span>
                    <h3 class="m-name clamp2"><a href="detailproduk.php?id=<?php echo $item['id']; ?>"><?php echo e($item['name']); ?></a></h3>
                    <p class="m-desc clamp2"><?php echo e($item['desc'] !== '' ? $item['desc'] : 'Menu pilihan dari ' . $item['toko'] . '. Klik untuk lihat detail dan ulasan.'); ?></p>
                    <div class="m-foot">
                        <div><small>Harga</small><div class="m-price"><?php echo e($item['price']); ?></div></div>
                        <span class="m-go"><?php echo svg($P['plus'], 22); ?></span>
                    </div>
                </article>
            <?php endforeach; endif; ?>
        </div>

        <?php if (count($products) > 8): ?>
            <div class="load-wrap" id="loadWrap">
                <button class="btn-outline btn-lift" id="loadMore">Lihat Semua Menu (<?php echo count($products); ?>) <?php echo svg($P['chev'], 18); ?></button>
            </div>
        <?php endif; ?>
    </section>

    <!-- ================= CARA PESAN ================= -->
    <section class="blok">
        <div class="head-c reveal">
            <p class="small">Mudah &amp; Cepat</p>
            <h2>Cara Pesan</h2>
        </div>
        <div class="steps reveal">
            <div class="step"><span class="no">1</span><div class="ic"><?php echo svg($P['bag'], 28); ?></div><h3>Pilih menu</h3><p>Cari makanan atau minuman dari berbagai stan, lalu masukkan ke keranjang.</p></div>
            <div class="step"><span class="no">2</span><div class="ic"><?php echo svg($P['wallet'], 28); ?></div><h3>Bayar praktis</h3><p>Selesaikan pembayaran dari kelas tanpa perlu antre di kasir.</p></div>
            <div class="step"><span class="no">3</span><div class="ic"><?php echo svg($P['qr'], 28); ?></div><h3>Dapat kode unik</h3><p>Setiap pesanan punya kode unik untuk diambil saat jam istirahat.</p></div>
            <div class="step"><span class="no">4</span><div class="ic"><?php echo svg($P['store'], 28); ?></div><h3>Ambil di stan</h3><p>Tunjukkan kodemu ke penjual dan pesananmu langsung disiapkan.</p></div>
        </div>
    </section>

    <!-- ================= STAN ================= -->
    <?php if (!empty($stores)): ?>
    <section class="blok">
        <div class="head-l reveal">
            <div>
                <h2>Stan Kantin</h2>
                <p>Kenali penjual langganan di sekolahmu.</p>
            </div>
            <a href="Home.php#menu" class="link-all">Lihat semua menu <?php echo svg($P['arrow'], 18); ?></a>
        </div>
        <div class="stan-grid reveal">
            <?php foreach ($stores as $i => $s): ?>
                <a class="stan" href="Home.php?cari=<?php echo urlencode($s['nama_toko']); ?>#menu">
                    <span class="ava-s" style="background: <?php echo $avaColors[$i % count($avaColors)]; ?>"><?php echo e(strtoupper(substr($s['nama_toko'], 0, 1))); ?></span>
                    <div><b><?php echo e($s['nama_toko']); ?></b><small><?php echo (int)$s['jml']; ?> menu tersedia</small></div>
                    <span class="go"><?php echo svg($P['arrow'], 20); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ================= CTA PENJUAL ================= -->
    <section class="blok">
        <div class="cta reveal reveal-zoom">
            <div style="position:relative;z-index:1">
                <h2>Punya dagangan? Buka stanmu di sini.</h2>
                <p>Upload produkmu, terima pesanan dari seluruh kelas, dan siapkan sebelum jam istirahat dimulai.</p>
                <div class="cta-btns">
                    <a href="mulai_jualan.php" class="btn-red btn-lift btn-shine">Mulai Jualan <?php echo svg($P['arrow'], 18); ?></a>
                    <a href="upload.php" class="btn-white btn-lift"><?php echo svg($P['upload'], 18); ?>Upload Produk</a>
                </div>
            </div>
            <div class="cta-art"><?php echo svg($P['store'], 190); ?></div>
        </div>
    </section>
</main>

<!-- ================= FOOTER ================= -->
<footer>
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <div class="logo"><?php echo svg($P['food'], 30); ?><?php echo e($namaSitus); ?></div>
                <p>Marketplace kantin sekolah Skajumart. Pesan makanan, ambil tanpa antre, dengan aman dan terpercaya.</p>
                <div class="sosmed">
                    <a href="bantuan.php" title="Pusat Bantuan" aria-label="Pusat Bantuan"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg></a>
                    <a href="About.php" title="Tentang Kami" aria-label="Tentang Kami"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></a>
                </div>
            </div>
            <div>
                <h4>Belanja</h4>
                <ul>
                    <li><a href="Home.php#menu">Semua Menu</a></li>
                    <li><a href="mulaiberjalan.php">Keranjang</a></li>
                    <li><a href="pesanan_saya.php">Lacak Pesanan</a></li>
                    <li><a href="mulai_jualan.php">Mulai Jualan</a></li>
                </ul>
            </div>
            <div>
                <h4>Bantuan</h4>
                <ul>
                    <li><a href="bantuan.php">Pusat Bantuan</a></li>
                    <li><a href="chat.php">Chat Penjual</a></li>
                    <li><a href="chat_admin.php">Chat Admin</a></li>
                    <li><a href="About.php">Tentang Kami</a></li>
                    <li><a href="dokumentasi.php">Dokumentasi</a></li>
                </ul>
            </div>
            <div>
                <h4>Akun Saya</h4>
                <ul>
                    <?php if ($uid !== null): ?>
                        <li><a href="profile.php">Profil Saya</a></li>
                        <li><a href="editprofile.php">Edit Profil</a></li>
                        <li><a href="upload.php">Upload Produk</a></li>
                        <li><a href="logout.php">Keluar</a></li>
                    <?php else: ?>
                        <li><a href="Login.php">Masuk</a></li>
                        <li><a href="Register.php">Daftar Akun</a></li>
                        <li><a href="mulai_jualan.php">Mulai Jualan</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="copy">&copy; <span id="footYear">2026</span> <?php echo e($namaSitus); ?> &mdash; Skajumart. Seluruh hak cipta dilindungi.</div>
    </div>
</footer>

<button id="toTop" aria-label="Kembali ke atas"><?php echo svg($P['up'], 22); ?></button>
<a href="chat.php" class="fab-chat" aria-label="Chat Penjual"><?php echo svg($P['chat'], 28); ?><span>Chat Penjual</span></a>

<script>
    const FALLBACK = <?php echo json_encode($placeholder); ?>;
    document.getElementById('footYear').textContent = new Date().getFullYear();

    const burger = document.getElementById('burger'), navLinks = document.getElementById('navLinks');
    burger.addEventListener('click', () => {
        const open = navLinks.classList.toggle('open');
        burger.setAttribute('aria-expanded', open);
    });
    const userBtn = document.getElementById('userBtn'), userMenu = document.getElementById('userMenu');
    if (userBtn) {
        userBtn.addEventListener('click', e => { e.stopPropagation(); const o = userMenu.classList.toggle('open'); userBtn.setAttribute('aria-expanded', o); });
        document.addEventListener('click', e => { if (!userMenu.contains(e.target)) userMenu.classList.remove('open'); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') userMenu.classList.remove('open'); });
    }

    const JADWAL = [
        { nama: 'Istirahat 1',          mulai: '09:30', selesai: '09:50' },
        { nama: 'Istirahat 2 (ISHOMA)', mulai: '11:50', selesai: '12:30' }
    ];
    const toSec = t => { const [h, m] = t.split(':').map(Number); return h * 3600 + m * 60; };
    const pad = n => String(n).padStart(2, '0');
    function tick() {
        const d = new Date();
        const now = d.getHours() * 3600 + d.getMinutes() * 60 + d.getSeconds();
        let label, sisa;
        const aktif = JADWAL.find(j => now >= toSec(j.mulai) && now < toSec(j.selesai));
        if (aktif) {
            label = 'Sedang ' + aktif.nama + ' \u2022 selesai dalam';
            sisa = toSec(aktif.selesai) - now;
        } else {
            const next = JADWAL.find(j => toSec(j.mulai) > now);
            if (next) { label = 'Menuju ' + next.nama; sisa = toSec(next.mulai) - now; }
            else { label = 'Menuju ' + JADWAL[0].nama + ' besok'; sisa = 86400 - now + toSec(JADWAL[0].mulai); }
        }
        document.getElementById('cdLabel').textContent = label;
        document.getElementById('cdTime').textContent = pad(Math.floor(sisa / 3600)) + ' : ' + pad(Math.floor(sisa % 3600 / 60)) + ' : ' + pad(sisa % 60);
    }
    tick(); setInterval(tick, 1000);

    const loadMore = document.getElementById('loadMore');
    if (loadMore) loadMore.addEventListener('click', () => {
        document.getElementById('menuGrid').classList.add('all');
        document.getElementById('loadWrap').remove();
    });

    document.querySelectorAll('.wish').forEach(btn => {
        const id = btn.dataset.id;
        const set = on => { btn.classList.toggle('on', on); btn.setAttribute('aria-pressed', on ? 'true' : 'false'); };
        btn.addEventListener('click', async () => {
            try {
                const fd = new FormData();
                fd.append('productid', id);
                const res = await fetch('wishlist_toggle.php', {
                    method: 'POST',
                    body: fd,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });
                const data = await res.json();
                if (data.login) { window.location.href = 'Login.php'; return; }
                if (data.ok) set(data.status === 'added');
            } catch (e) {}
        });
    });

    const toTop = document.getElementById('toTop');
    window.addEventListener('scroll', () => toTop.classList.toggle('show', window.scrollY > 500));
    toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
</script>
</body>
</html>
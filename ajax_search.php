<?php
require_once __DIR__ . '/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
$data = [];

if ($q !== '') {
    try {
        // 1. Saran kategori (maks 3) - Hanya mencari Makanan & Minuman
        $like = '%' . $q . '%';
        $s = $conn->prepare("SELECT nama_kategori FROM categories WHERE nama_kategori IN ('Makanan', 'Minuman') AND nama_kategori LIKE ? ORDER BY nama_kategori LIMIT 3");
        $s->execute([$like]);
        while ($a = $s->fetch()) {
            $data[] = [
                'tipe'  => 'kategori',
                'judul' => $a['nama_kategori'],
                'url'   => 'Home.php?kat=' . urlencode($a['nama_kategori'])
            ];
        }

        // 2. Saran produk aktif (maks 5)
        $s = $conn->prepare("SELECT nama_produk, foto_produk, harga FROM products WHERE status = 'aktif' AND nama_produk LIKE ? ORDER BY productid DESC LIMIT 5");
        $s->execute([$like]);
        while ($f = $s->fetch()) {
            $data[] = [
                'tipe'  => 'produk',
                'judul' => $f['nama_produk'],
                'harga' => 'Rp' . number_format((float)$f['harga'], 0, ',', '.'),
                'foto'  => $f['foto_produk'] ?? '',
                'url'   => 'Home.php?cari=' . urlencode($f['nama_produk'])
            ];
        }
    } catch (PDOException $e) { /* kirim hasil kosong */ }
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);
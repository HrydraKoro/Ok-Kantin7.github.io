<?php
require_once __DIR__ . '/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
$data = [];

if ($q !== '' && isset($conn) && !$conn->connect_error) {

    // 1. Saran kategori (maks 3)
    $s = $conn->prepare("SELECT nama_kategori FROM categories WHERE nama_kategori LIKE CONCAT('%', ?, '%') ORDER BY nama_kategori LIMIT 3");
    if ($s) {
        $s->bind_param("s", $q);
        $s->execute();
        $r = $s->get_result();
        while ($a = $r->fetch_assoc()) {
            $data[] = [
                'tipe'  => 'kategori',
                'judul' => $a['nama_kategori'],
                'url'   => 'Home.php?kat=' . urlencode($a['nama_kategori'])
            ];
        }
        $s->close();
    }

    // 2. Saran produk aktif (maks 5)
    $s = $conn->prepare("SELECT nama_produk, foto_produk, harga FROM products WHERE status = 'aktif' AND nama_produk LIKE CONCAT('%', ?, '%') ORDER BY productid DESC LIMIT 5");
    if ($s) {
        $s->bind_param("s", $q);
        $s->execute();
        $r = $s->get_result();
        while ($f = $r->fetch_assoc()) {
            $data[] = [
                'tipe'  => 'produk',
                'judul' => $f['nama_produk'],
                'harga' => 'Rp' . number_format((float)$f['harga'], 0, ',', '.'),
                'foto'  => $f['foto_produk'] ?? '',
                'url'   => 'Home.php?cari=' . urlencode($f['nama_produk'])
            ];
        }
        $s->close();
    }
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);

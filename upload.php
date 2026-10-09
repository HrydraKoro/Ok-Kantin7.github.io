<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// Wajib login
if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];
$namaUser = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? 'Pengguna';

$msg = '';
$err = '';

// Ambil kategori untuk dropdown
$kats = [];
$qk = $conn->query("SELECT categoryid, nama_kategori FROM categories ORDER BY nama_kategori");
if ($qk) {
    while ($r = $qk->fetch_assoc()) $kats[] = $r;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $categoryid  = (int)($_POST['categoryid'] ?? 0);
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $harga       = (float)($_POST['harga'] ?? 0);
    $stok        = max(0, (int)($_POST['stok'] ?? 1));

    if ($nama_produk === '') {
        $err = 'Nama produk wajib diisi.';
    } elseif ($categoryid <= 0) {
        $err = 'Pilih kategori dulu.';
    } elseif ($harga <= 0) {
        $err = 'Harga harus lebih dari 0.';
    } else {
        // --- Kumpulkan file foto (maks 4) ---
        $files = [];
        if (isset($_FILES['foto']) && is_array($_FILES['foto']['name'])) {
            $n = count($_FILES['foto']['name']);
            for ($i = 0; $i < $n; $i++) {
                if ($_FILES['foto']['error'][$i] === UPLOAD_ERR_OK) {
                    $files[] = [
                        'name' => $_FILES['foto']['name'][$i],
                        'tmp'  => $_FILES['foto']['tmp_name'][$i],
                        'size' => $_FILES['foto']['size'][$i],
                    ];
                }
            }
        }
        if (count($files) > 4) {
            $err = 'Maksimal 4 foto.';
        } else {
            $allowed = ['jpg' => 1, 'jpeg' => 1, 'png' => 1, 'webp' => 1];
            foreach ($files as $f) {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                if (!isset($allowed[$ext])) { $err = 'Foto harus JPG, PNG, atau WEBP.'; break; }
                if ($f['size'] > 2 * 1024 * 1024) { $err = 'Tiap foto maksimal 2MB.'; break; }
            }
        }

        if ($err === '') {
            // --- Cari / buatkan toko milik user ---
            $s = $conn->prepare("SELECT storeid FROM stores WHERE userid = ? LIMIT 1");
            $s->bind_param("i", $userid);
            $s->execute();
            $rowS = $s->get_result()->fetch_assoc();
            $s->close();
            if ($rowS) {
                $storeid = (int)$rowS['storeid'];
            } else {
                $nama_toko = 'Toko ' . $namaUser;
                $ins = $conn->prepare("INSERT INTO stores (userid, nama_toko) VALUES (?, ?)");
                $ins->bind_param("is", $userid, $nama_toko);
                $ins->execute();
                $storeid = $ins->insert_id;
                $ins->close();
            }

            // --- Simpan file ke uploads/produk/ ---
            $upload_dir = __DIR__ . '/uploads/produk/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $saved = [];
            foreach ($files as $f) {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                $fname = 'produk_' . $userid . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($f['tmp'], $upload_dir . $fname)) {
                    $saved[] = 'uploads/produk/' . $fname;
                }
            }

            // --- Insert produk (foto pertama jadi foto utama) ---
            $foto_utama = $saved[0] ?? null;
            $ip = $conn->prepare("INSERT INTO products (storeid, categoryid, nama_produk, deskripsi, harga, stok, foto_produk) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $ip->bind_param("iissdis", $storeid, $categoryid, $nama_produk, $deskripsi, $harga, $stok, $foto_utama);
            if ($ip->execute()) {
                $pid = $ip->insert_id;
                // --- Simpan semua foto ke product_images ---
                foreach ($saved as $idx => $path) {
                    $utama = ($idx === 0) ? 1 : 0;
                    $im = $conn->prepare("INSERT INTO product_images (productid, nama_file, foto_utama) VALUES (?, ?, ?)");
                    $im->bind_param("isi", $pid, $path, $utama);
                    $im->execute();
                    $im->close();
                }
                $msg = 'Produk "' . $nama_produk . '" berhasil diupload (' . count($saved) . ' foto)!';
            } else {
                $err = 'Gagal menyimpan produk: ' . $conn->error;
            }
            $ip->close();
        }
    }
}

$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Produk | Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .field label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; color: #334155; }
        .field input[type=text], .field input[type=number], .field select, .field textarea {
            width: 100%; padding: 11px 14px; font-size: 14px;
            border: 1px solid rgba(0,0,0,.15); border-radius: 14px; outline: none; background: #fff;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,.12);
        }
        #preview img { width: 72px; height: 72px; object-fit: cover; border-radius: 14px; border: 1px solid rgba(0,0,0,.15); }
    </style>
</head>
<body class="bg-black/5 text-black min-h-screen py-8">

    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-black/10">

            <a href="profile.php" class="inline-flex items-center gap-1 text-sm font-semibold text-[#800020] hover:text-black mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali ke Profil
            </a>

            <div class="flex items-center gap-3 mb-6">
                <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#800020] to-black text-white flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                </span>
                <div>
                    <h1 class="text-xl font-extrabold">Upload Produk</h1>
                    <p class="text-xs text-black/50">Jual produkmu di Skajumart (maks 4 foto)</p>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?= $e($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?= $e($err) ?></div>
            <?php endif; ?>

            <form method="post" action="upload.php" enctype="multipart/form-data" class="space-y-4">
                <div class="field">
                    <label>Nama Produk *</label>
                    <input type="text" name="nama_produk" required maxlength="150" placeholder="cth: Roti Coklat Lumer" value="<?= $e($_POST['nama_produk'] ?? '') ?>">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="field">
                        <label>Kategori *</label>
                        <select name="categoryid" required>
                            <option value="">-- Pilih kategori --</option>
                            <?php foreach ($kats as $k): ?>
                                <option value="<?= (int)$k['categoryid'] ?>" <?= ((int)($_POST['categoryid'] ?? 0) === (int)$k['categoryid']) ? 'selected' : '' ?>><?= $e($k['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Stok</label>
                        <input type="number" name="stok" min="0" value="<?= $e($_POST['stok'] ?? '10') ?>">
                    </div>
                </div>

                <div class="field">
                    <label>Harga (Rp) *</label>
                    <input type="number" name="harga" min="1" required placeholder="cth: 5000" value="<?= $e($_POST['harga'] ?? '') ?>">
                </div>

                <div class="field">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" rows="3" placeholder="Ceritakan produkmu..."><?= $e($_POST['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="field">
                    <label>Foto Produk (bisa lebih dari 1, maks 4 — JPG/PNG/WEBP, tiap maks 2MB)</label>
                    <input type="file" name="foto[]" accept=".jpg,.jpeg,.png,.webp" multiple
                        class="w-full text-sm file:mr-3 file:px-4 file:py-2.5 file:rounded-xl file:border-0 file:bg-[#ffd700]/40 file:text-[#800020] file:font-bold hover:file:bg-[#ffd700]/60">
                    <div id="preview" class="flex flex-wrap gap-2 mt-3"></div>
                    <p id="fotoInfo" class="text-xs text-black/50 mt-1">Belum ada foto dipilih.</p>
                </div>

                <button type="submit" class="w-full font-bold py-3 rounded-2xl transition hover:opacity-90" style="background-color:#800020;color:#ffd700;">
                    Upload Produk
                </button>
            </form>

        </div>
    </div>

    <script>
        const input = document.querySelector('input[name="foto[]"]');
        const preview = document.getElementById('preview');
        const info = document.getElementById('fotoInfo');
        input.addEventListener('change', () => {
            preview.innerHTML = '';
            const files = Array.from(input.files).slice(0, 4);
            if (input.files.length > 4) {
                info.textContent = 'Maksimal 4 foto! Hanya 4 pertama yang dipakai.';
                info.className = 'text-xs text-red-500 mt-1 font-semibold';
            } else if (files.length > 0) {
                info.textContent = files.length + ' foto dipilih.';
                info.className = 'text-xs text-black mt-1 font-semibold';
            } else {
                info.textContent = 'Belum ada foto dipilih.';
                info.className = 'text-xs text-black/50 mt-1';
            }
            files.forEach(f => {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                preview.appendChild(img);
            });
        });
    </script>
</body>
</html>

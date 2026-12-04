<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/local_upload.php';
require_once __DIR__ . '/upload_helper.php';

// Wajib login
if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];
$namaUser = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? 'Pengguna';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $kategori_input = trim($_POST['kategori_rasa'] ?? ''); // Menangkap input ketikan rasa
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $stok        = max(0, (int)($_POST['stok'] ?? 1));
    
    // PERBAIKAN HARGA: Bersihkan titik, koma, spasi, dan tulisan Rp
    $clean_harga = str_replace(['.', ',', 'Rp', 'rp', ' '], '', $_POST['harga'] ?? '0');
    $harga       = (float)$clean_harga;

    if ($nama_produk === '') {
        $err = 'Nama produk wajib diisi.';
    } elseif ($kategori_input === '') {
        $err = 'Kategori atau varian rasa wajib diisi.';
    } elseif ($harga <= 0) {
        $err = 'Harga harus lebih dari 0.';
    } else {
        
        // --- SISTEM OTOMATIS CEK ATAU BUAT KATEGORI (RASA) BARU ---
        $categoryid = 0;
        try {
            // Cek apakah rasa/kategori yang diketik sudah ada di database (abaikan huruf besar/kecil)
            $cekKat = $conn->prepare("SELECT categoryid FROM categories WHERE LOWER(nama_kategori) = LOWER(?) LIMIT 1");
            $cekKat->execute([$kategori_input]);
            $rowKat = $cekKat->fetch(PDO::FETCH_ASSOC);
            
            if ($rowKat) {
                // Jika sudah ada, gunakan ID-nya
                $categoryid = (int)$rowKat['categoryid'];
            } else {
                // Jika belum ada, buatkan otomatis ke tabel categories
                $nama_kat_baru = ucwords(strtolower($kategori_input)); // Format rapi: "es krim" -> "Es Krim"
                $insKat = $conn->prepare("INSERT INTO categories (nama_kategori) VALUES (?)");
                if ($insKat->execute([$nama_kat_baru])) {
                    $categoryid = (int)$conn->lastInsertId();
                } else {
                    $err = 'Sistem gagal membuat varian rasa baru.';
                }
            }
        } catch (PDOException $e) {
            $err = 'Terjadi kesalahan sistem saat mengecek kategori.';
        }

        // Jika tidak ada error di kategori, lanjut proses foto
        if ($err === '') {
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
                foreach ($files as $f) {
                    [$valid, $extOrError] = upload_validate_image(
                        (string)$f['tmp'],
                        (string)$f['name'],
                        2 * 1024 * 1024
                    );
                    if (!$valid) {
                        $err = $extOrError;
                        break;
                    }
                }
            }

            if ($err === '') {
                // --- Cari / buatkan toko milik user ---
                $s = $conn->prepare("SELECT storeid FROM stores WHERE userid = ? LIMIT 1");
                $s->execute([$userid]);
                $rowS = $s->fetch();
                if ($rowS) {
                    $storeid = (int)$rowS['storeid'];
                } else {
                    $nama_toko = 'Toko ' . $namaUser;
                    $ins = $conn->prepare("INSERT INTO stores (userid, nama_toko) VALUES (?, ?)");
                    $ins->execute([$userid, $nama_toko]);
                    $storeid = (int)$conn->lastInsertId();
                }

                // --- Simpan file ---
                $upload_dir = __DIR__ . '/uploads/produk/';
                if (!upload_ensure_dir($upload_dir)) {
                    $err = 'Gagal menyiapkan folder upload.';
                }
                $mime_map = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
                $saved = [];
                if ($err === '') {
                    foreach ($files as $f) {
                        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                        $fname = upload_random_name('produk_' . $userid, $ext);
                        $mime = $mime_map[$ext] ?? 'image/jpeg';
                        $hasil = upload_save_local($f['tmp'], 'produk/' . $fname, $mime, $upload_dir, 'uploads/produk/', $fname);
                        if ($hasil !== false) {
                            $saved[] = $hasil;
                        }
                    }
                }

                // --- Insert produk ---
                $foto_utama = $saved[0] ?? null;
                $ip = $conn->prepare("INSERT INTO products (storeid, categoryid, nama_produk, deskripsi, harga, stok, foto_produk) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($ip->execute([$storeid, $categoryid, $nama_produk, $deskripsi, $harga, $stok, $foto_utama])) {
                    $pid = (int)$conn->lastInsertId();
                    foreach ($saved as $idx => $path) {
                        $utama = ($idx === 0) ? 1 : 0;
                        $im = $conn->prepare("INSERT INTO product_images (productid, nama_file, foto_utama) VALUES (?, ?, ?)");
                        $im->execute([$pid, $path, $utama]);
                    }
                    $msg = 'Produk "' . $nama_produk . '" berhasil diupload!';
                } else {
                    $err = 'Gagal menyimpan produk.';
                }
            }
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
    <title>Upload Produk | OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .field label { display: block; font-size: 13px; font-weight: 800; margin-bottom: 8px; color: #1e293b; text-transform: uppercase; letter-spacing: 0.5px; }
        .field input[type=text], .field input[type=number], .field select, .field textarea {
            width: 100%; padding: 14px 16px; font-size: 14px;
            border: 1.5px solid #e2e8f0; border-radius: 16px; outline: none; background: #f8fafc; transition: all 0.2s;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            border-color: #ffd700; background: #fff; box-shadow: 0 4px 12px rgba(255, 215, 0, 0.15);
        }
        #preview img { width: 80px; height: 80px; object-fit: cover; border-radius: 16px; border: 2px solid #e2e8f0; }
    </style>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-[#fdfaf7] text-gray-900 min-h-screen py-6 sm:py-10">

    <div class="max-w-2xl mx-auto px-4">
        
        <a href="profile.php" data-back class="inline-flex items-center gap-2 text-sm font-black text-[#800020] hover:text-red-700 transition mb-6 bg-white px-4 py-2 rounded-full shadow-sm border border-gray-100">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>

        <div class="bg-white rounded-[32px] p-6 sm:p-10 shadow-lg border border-gray-100 relative overflow-hidden">
            <!-- Ornamen Latar -->
            <div class="absolute top-0 right-0 w-40 h-40 bg-[#ffd700] opacity-10 rounded-full blur-3xl transform translate-x-10 -translate-y-10 pointer-events-none"></div>

            <div class="flex items-center gap-4 mb-8 relative z-10">
                <span class="w-14 h-14 rounded-2xl bg-[#ffd700] text-[#800020] flex items-center justify-center shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                </span>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-[#800020]">Upload Produk</h1>
                    <p class="text-sm font-bold text-gray-500 mt-1">Tambah menu jualanmu ke OK-KANTIN7</p>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="mb-6 px-5 py-4 rounded-2xl text-sm font-bold bg-[#ffd700]/20 text-[#800020] border border-[#800020]/20 flex items-center gap-3"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg><?= $e($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="mb-6 px-5 py-4 rounded-2xl text-sm font-bold bg-red-50 text-red-700 border border-red-200 flex items-center gap-3"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><?= $e($err) ?></div>
            <?php endif; ?>

            <form method="post" action="upload.php" enctype="multipart/form-data" class="space-y-6 relative z-10">
                        <?= csrf_field() ?>
                
                <div class="field">
                    <label>Nama Produk Lengkap *</label>
                    <input type="text" name="nama_produk" required maxlength="150" placeholder="cth: Es Mambo (Rasa Coklat)" value="<?= $e($_POST['nama_produk'] ?? '') ?>">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Dropdown Diganti menjadi Input Teks Bebas -->
                    <div class="field">
                        <label>Varian Rasa / Kategori *</label>
                        <input type="text" name="kategori_rasa" required placeholder="Ketik rasa... cth: Coklat Lumer" value="<?= $e($_POST['kategori_rasa'] ?? '') ?>">
                        <p class="text-[10px] text-gray-500 font-semibold mt-2">*Ketik bebas rasa atau jenis produknya</p>
                    </div>
                    <div class="field">
                        <label>Stok Produk *</label>
                        <input type="number" name="stok" min="0" required placeholder="Sisa barang untuk varian ini" value="<?= $e($_POST['stok'] ?? '10') ?>">
                    </div>
                </div>

                <div class="field">
                    <label>Harga Jual (Rp) *</label>
                    <input type="text" name="harga" required placeholder="cth: 5000 atau 5.000" value="<?= $e($_POST['harga'] ?? '') ?>">
                </div>

                <div class="field">
                    <label>Deskripsi Singkat</label>
                    <textarea name="deskripsi" rows="3" placeholder="Jelaskan produkmu secara singkat supaya pembeli makin ngiler..."><?= $e($_POST['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="field">
                    <label>Foto Produk <span class="text-gray-400 lowercase">(Maks 4 foto - JPG/PNG)</span></label>
                    <input type="file" name="foto[]" accept=".jpg,.jpeg,.png,.webp" multiple
                        class="w-full text-sm font-semibold file:mr-4 file:px-5 file:py-3 file:rounded-xl file:border-0 file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200 file:cursor-pointer file:transition cursor-pointer border-dashed border-2 border-gray-300 bg-transparent p-4">
                    <div id="preview" class="flex flex-wrap gap-3 mt-4"></div>
                    <p id="fotoInfo" class="text-xs text-gray-500 font-bold mt-2">Belum ada foto yang dipilih.</p>
                </div>

                <button type="submit" class="w-full font-black text-lg py-4 rounded-2xl transition hover:scale-[1.02] shadow-lg mt-4" style="background-color:#ffd700;color:#800020;">
                    Simpan & Jual Produk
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
                info.innerHTML = '<span class="text-red-600">Terlalu banyak! Maksimal hanya 4 foto pertama yang akan disimpan.</span>';
            } else if (files.length > 0) {
                info.innerHTML = `<span class="text-[#800020]">${files.length} foto berhasil dipilih.</span>`;
            } else {
                info.textContent = 'Belum ada foto yang dipilih.';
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
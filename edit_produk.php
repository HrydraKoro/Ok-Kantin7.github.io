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
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: profile.php");
    exit;
}

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
}

// Pastikan produk ini benar milik toko user yang login, sekaligus ambil nama kategorinya
$cek_prod = $conn->prepare("
    SELECT p.*, c.nama_kategori 
    FROM products p 
    JOIN stores s ON p.storeid = s.storeid 
    LEFT JOIN categories c ON p.categoryid = c.categoryid
    WHERE p.productid = ? AND s.userid = ?
");
$cek_prod->execute([$id, $userid]);
$prod = $cek_prod->fetch();

if (!$prod) {
    die("Akses ditolak. Produk tidak ditemukan atau ini bukan produk Anda.");
}

// Format harga awal dari database untuk ditampilkan di form (misal: "Rp 20.000")
$formatted_harga_awal = 'Rp ' . number_format((float)$prod['harga'], 0, ',', '.');

// --- PROSES HAPUS PRODUK ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_produk'])) {
    try {
        $conn->prepare("DELETE FROM product_images WHERE productid = ?")->execute([$id]);
        $conn->prepare("DELETE FROM wishlist WHERE productid = ?")->execute([$id]);
        
        $del = $conn->prepare("DELETE FROM products WHERE productid = ?");
        $del->execute([$id]);

        header("Location: Home.php?msg=produk_dihapus");
        exit;
    } catch (PDOException $e) {
        $err = 'Gagal menghapus produk karena masih ada riwayat pesanan terkait.';
    }
}

// --- PROSES UPDATE PRODUK ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_produk'])) {
    $nama_produk    = trim($_POST['nama_produk'] ?? '');
    $kategori_input = trim($_POST['kategori_rasa'] ?? ''); 
    $deskripsi      = trim($_POST['deskripsi'] ?? '');
    $stok           = max(0, (int)($_POST['stok'] ?? 1));
    
    // Perbaikan Harga: Hapus semua tulisan 'Rp', spasi, dan titik agar menjadi angka murni
    $clean_harga = str_replace(['Rp', 'rp', '.', ' '], '', $_POST['harga'] ?? '0');
    $harga       = (float)$clean_harga;

    if ($nama_produk === '') { 
        $err = 'Nama produk wajib diisi.'; 
    } elseif ($kategori_input === '') { 
        $err = 'Varian rasa atau kategori wajib diisi.'; 
    } elseif ($harga <= 0) { 
        $err = 'Harga harus lebih dari 0.'; 
    } else {
        
        // --- SISTEM OTOMATIS CEK ATAU BUAT KATEGORI BARU ---
        $categoryid = (int)$prod['categoryid']; 
        try {
            $cekKat = $conn->prepare("SELECT categoryid FROM categories WHERE LOWER(nama_kategori) = LOWER(?) LIMIT 1");
            $cekKat->execute([$kategori_input]);
            $rowKat = $cekKat->fetch(PDO::FETCH_ASSOC);
            
            if ($rowKat) {
                $categoryid = (int)$rowKat['categoryid'];
            } else {
                $nama_kat_baru = ucwords(strtolower($kategori_input));
                $insKat = $conn->prepare("INSERT INTO categories (nama_kategori) VALUES (?)");
                if ($insKat->execute([$nama_kat_baru])) {
                    $categoryid = (int)$conn->lastInsertId();
                } else {
                    $err = 'Gagal membuat kategori/rasa baru.';
                }
            }
        } catch (PDOException $e) {
            $err = 'Terjadi kesalahan sistem saat mengecek varian rasa.';
        }

        // Jika kategori beres, lanjut proses foto
        if ($err === '') {
            $files = [];
            $has_new_photos = false;
            
            if (isset($_FILES['foto']) && is_array($_FILES['foto']['name']) && $_FILES['foto']['name'][0] !== '') {
                $has_new_photos = true;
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
                
                if (count($files) > 4) { $err = 'Maksimal 4 foto.'; } 
                else {
                    foreach ($files as $f) {
                        [$valid, $extOrError] = upload_validate_image((string)$f['tmp'], (string)$f['name'], 2 * 1024 * 1024);
                        if (!$valid) { $err = $extOrError; break; }
                    }
                }
            }

            // Jika foto juga beres, eksekusi UPDATE
            if ($err === '') {
                $foto_utama = $prod['foto_produk'];
                
                if ($has_new_photos && count($files) > 0) {
                    $upload_dir = __DIR__ . '/uploads/produk/';
                    if (!upload_ensure_dir($upload_dir)) { $err = 'Gagal menyiapkan folder upload.'; }
                    $mime_map = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
                    $saved = [];
                    
                    if ($err === '') {
                        foreach ($files as $f) {
                            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                            $fname = upload_random_name('produk_' . $userid, $ext);
                            $mime = $mime_map[$ext] ?? 'image/jpeg';
                            $hasil = upload_save_local($f['tmp'], 'produk/' . $fname, $mime, $upload_dir, 'uploads/produk/', $fname);
                            if ($hasil !== false) { $saved[] = $hasil; }
                        }
                    }
                    
                    if (!empty($saved)) {
                        $foto_utama = $saved[0];
                        $conn->prepare("DELETE FROM product_images WHERE productid = ?")->execute([$id]);
                        foreach ($saved as $idx => $path) {
                            $utama = ($idx === 0) ? 1 : 0;
                            $im = $conn->prepare("INSERT INTO product_images (productid, nama_file, foto_utama) VALUES (?, ?, ?)");
                            $im->execute([$id, $path, $utama]);
                        }
                    }
                }

                $upd = $conn->prepare("UPDATE products SET categoryid = ?, nama_produk = ?, deskripsi = ?, harga = ?, stok = ?, foto_produk = ? WHERE productid = ?");
                if ($upd->execute([$categoryid, $nama_produk, $deskripsi, $harga, $stok, $foto_utama, $id])) {
                    header("Location: Home.php?msg=produk_diperbarui");
                    exit;
                } else {
                    $err = 'Gagal mengupdate produk.';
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
    <title>Edit / Hapus Produk | OK-KANTIN7</title>
    <!-- Font modern Plus Jakarta Sans -->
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
        
        <div class="bg-white rounded-[32px] p-6 sm:p-10 shadow-lg border border-gray-100 relative overflow-hidden">
            
            <div class="flex items-center justify-between mb-8 relative z-10">
                <a href="detailproduk.php?id=<?= $id ?>" data-back class="inline-flex items-center gap-2 text-sm font-black text-[#800020] hover:text-red-700 transition bg-gray-50 hover:bg-gray-100 px-4 py-2 rounded-full border border-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    Kembali
                </a>
                
                <form method="post" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                        <?= csrf_field() ?>
                    <button type="submit" name="hapus_produk" value="1" class="px-5 py-2.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-black rounded-full transition flex items-center gap-2 border border-red-100">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        Hapus Produk
                    </button>
                </form>
            </div>

            <div class="flex items-center gap-4 mb-8 relative z-10">
                <span class="w-14 h-14 rounded-2xl bg-[#ffd700] text-[#800020] flex items-center justify-center shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                </span>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-[#800020]">Edit Produk</h1>
                    <p class="text-sm font-bold text-gray-500 mt-1">Perbarui info menu jualanmu</p>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="mb-6 px-5 py-4 rounded-2xl text-sm font-bold bg-[#ffd700]/20 text-[#800020] border border-[#800020]/20 flex items-center gap-3"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg><?= $e($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="mb-6 px-5 py-4 rounded-2xl text-sm font-bold bg-red-50 text-red-700 border border-red-200 flex items-center gap-3"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><?= $e($err) ?></div>
            <?php endif; ?>

            <form method="post" action="edit_produk.php?id=<?= (int) $id ?>" enctype="multipart/form-data" class="space-y-6 relative z-10">
                <?= csrf_field() ?>
                
                <div class="field">
                    <label>Nama Produk Lengkap *</label>
                    <input type="text" name="nama_produk" required maxlength="150" value="<?= $e($_POST['nama_produk'] ?? $prod['nama_produk']) ?>">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="field">
                        <label>Varian Rasa / Kategori *</label>
                        <input type="text" name="kategori_rasa" required placeholder="Cth: Coklat Lumer" value="<?= $e($_POST['kategori_rasa'] ?? $prod['nama_kategori']) ?>">
                        <p class="text-[10px] text-gray-500 font-semibold mt-2">*Ketik bebas rasa atau jenis produknya</p>
                    </div>
                    <div class="field">
                        <label>Stok Produk *</label>
                        <input type="number" name="stok" min="0" required value="<?= $e($_POST['stok'] ?? $prod['stok']) ?>">
                    </div>
                </div>

                <div class="field">
                    <label>Harga Jual (Rp) *</label>
                    <input type="text" id="inputHarga" name="harga" required placeholder="Rp 0" value="<?= $e($_POST['harga'] ?? $formatted_harga_awal) ?>">
                </div>

                <div class="field">
                    <label>Deskripsi Singkat</label>
                    <textarea name="deskripsi" rows="3"><?= $e($_POST['deskripsi'] ?? $prod['deskripsi']) ?></textarea>
                </div>

                <div class="field bg-gray-50 p-6 rounded-3xl border-2 border-dashed border-gray-200">
                    <label class="mb-4">Ganti Foto Produk <span class="text-gray-400 lowercase">(Opsional - Maks 4 foto)</span></label>
                    <input type="file" name="foto[]" accept=".jpg,.jpeg,.png,.webp" multiple
                        class="w-full text-sm font-semibold file:mr-4 file:px-5 file:py-3 file:rounded-xl file:border-0 file:bg-white file:text-gray-700 hover:file:bg-gray-100 file:cursor-pointer file:transition cursor-pointer file:shadow-sm">
                    <div id="preview" class="flex flex-wrap gap-3 mt-4"></div>
                </div>

                <button type="submit" name="update_produk" value="1" class="w-full font-black text-lg py-4 rounded-2xl transition hover:scale-[1.02] shadow-lg mt-4" style="background-color:#ffd700;color:#800020;">
                    Simpan Perubahan
                </button>
            </form>

        </div>
    </div>

    <script>
        /* SCRIPT UNTUK PREVIEW FOTO */
        const input = document.querySelector('input[name="foto[]"]');
        const preview = document.getElementById('preview');
        
        input.addEventListener('change', () => {
            preview.innerHTML = '';
            const files = Array.from(input.files).slice(0, 4);
            files.forEach(f => {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                preview.appendChild(img);
            });
        });

        /* SCRIPT UNTUK FORMAT HARGA OTOMATIS (Rp XX.XXX) */
        const hargaInput = document.getElementById('inputHarga');
        
        hargaInput.addEventListener('keyup', function(e) {
            // Hapus karakter selain angka
            let val = this.value.replace(/[^0-9]/g, ''); 
            
            if (val !== '') {
                // Tambahkan titik setiap 3 angka
                let formatted = val.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
                // Tambahkan teks 'Rp ' di depannya
                this.value = 'Rp ' + formatted;
            } else {
                this.value = '';
            }
        });
    </script>
</body>
</html>
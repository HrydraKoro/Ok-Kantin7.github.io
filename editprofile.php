<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];
$msg = '';
$err = '';

try {
    $stmt = $conn->prepare("SELECT nama_lengkap, username, email, no_hp, alamat, foto_profil FROM users WHERE userid = ? LIMIT 1");
    $stmt->execute([$userid]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $user = null;
}

if (!$user) {
    header("Location: logout.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $alamat   = trim($_POST['alamat'] ?? '');
    $passBaru = $_POST['password_baru'] ?? '';
    $fotoBaru = $user['foto_profil'];

    if ($nama === '' || $email === '') {
        $err = 'Nama lengkap dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Format email tidak valid.';
    } elseif ($passBaru !== '' && strlen($passBaru) < 4) {
        $err = 'Password baru minimal 4 karakter (kosongkan jika tidak diubah).';
    } else {
        try {
            // Email tidak boleh dipakai akun lain
            $cek = $conn->prepare("SELECT userid FROM users WHERE email = ? AND userid <> ? LIMIT 1");
            $cek->execute([$email, $userid]);
            
            if ($cek->fetch(PDO::FETCH_ASSOC)) {
                $err = 'Email sudah dipakai akun lain.';
            } else {
                // Upload foto (opsional)
                if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
                    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
                    $ext = strtolower(pathinfo($_FILES['avatar_file']['name'], PATHINFO_EXTENSION));
                    if (!isset($allowed[$ext])) {
                        $err = 'Foto harus JPG, PNG, atau WEBP.';
                    } elseif ($_FILES['avatar_file']['size'] > 2 * 1024 * 1024) {
                        $err = 'Ukuran foto maksimal 2MB.';
                    } else {
                        $upload_dir = __DIR__ . '/uploads/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        $file_name = 'profil_' . $userid . '_' . time() . '.' . $ext;
                        if (move_uploaded_file($_FILES['avatar_file']['tmp_name'], $upload_dir . $file_name)) {
                            $fotoBaru = 'uploads/' . $file_name;
                        } else {
                            $err = 'Gagal mengunggah foto.';
                        }
                    }
                }

                if ($err === '') {
                    if ($passBaru !== '') {
                        $hash = password_hash($passBaru, PASSWORD_DEFAULT);
                        $up = $conn->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?, foto_profil = ?, password = ? WHERE userid = ?");
                        $up->execute([$nama, $email, $no_hp, $alamat, $fotoBaru, $hash, $userid]);
                    } else {
                        $up = $conn->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?, foto_profil = ? WHERE userid = ?");
                        $up->execute([$nama, $email, $no_hp, $alamat, $fotoBaru, $userid]);
                    }
                    
                    $msg = 'Profile berhasil diperbarui!';
                    $user['nama_lengkap'] = $nama;
                    $user['email'] = $email;
                    $user['no_hp'] = $no_hp;
                    $user['alamat'] = $alamat;
                    $user['foto_profil'] = $fotoBaru;
                    $_SESSION['nama'] = $nama;
                    $_SESSION['nama_lengkap'] = $nama;
                    $_SESSION['email'] = $email;
                }
            }
        } catch (PDOException $e) {
            $err = 'Gagal menyimpan: terjadi kesalahan database.';
        }
    }
}

$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$inisial = strtoupper(substr((string)$user['nama_lengkap'], 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-black/5 text-black font-sans min-h-screen py-8">

    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-black/10">

            <a href="profile.php" class="inline-flex items-center gap-1 text-sm font-semibold text-[#800020] hover:text-black mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali ke Profil
            </a>

            <div class="flex items-center gap-4 mb-6">
                <?php if (!empty($user['foto_profil'])): ?>
                    <img src="<?php echo $e($user['foto_profil']); ?>" class="w-16 h-16 rounded-full object-cover border-2 border-[#ffd700]" alt="Foto profil">
                <?php else: ?>
                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-[#800020] to-black text-white flex items-center justify-center text-2xl font-extrabold">
                        <?php echo $e($inisial); ?>
                    </div>
                <?php endif; ?>
                <div>
                    <h1 class="text-xl font-extrabold">Edit Profile</h1>
                    <p class="text-sm text-black/50">@<?php echo $e($user['username']); ?></p>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?php echo $e($msg); ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?php echo $e($err); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['saved'])): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]">Perubahan tersimpan.</div>
            <?php endif; ?>

            <form method="post" action="editprofile.php" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" required value="<?php echo $e($user['nama_lengkap']); ?>"
                        class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">Username (tidak bisa diubah)</label>
                    <input type="text" value="<?php echo $e($user['username']); ?>" disabled
                        class="w-full px-4 py-2.5 rounded-2xl border border-black/10 bg-black/5 text-sm text-black/50">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">Email</label>
                    <input type="email" name="email" required value="<?php echo $e($user['email']); ?>"
                        class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">No HP</label>
                    <input type="text" name="no_hp" value="<?php echo $e($user['no_hp']); ?>" placeholder="08xx-xxxx-xxxx"
                        class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">Alamat</label>
                    <textarea name="alamat" rows="2" placeholder="Alamat pengiriman"
                        class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]"><?php echo $e($user['alamat']); ?></textarea>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">Foto Profil (opsional, JPG/PNG/WEBP maks 2MB)</label>
                    <input type="file" name="avatar_file" accept=".jpg,.jpeg,.png,.webp"
                        class="w-full text-sm file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-[#ffd700]/40 file:text-[#800020] file:font-semibold hover:file:bg-[#ffd700]/60">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">Password Baru (kosongkan jika tidak diubah)</label>
                    <input type="password" name="password_baru" placeholder="Minimal 4 karakter" autocomplete="new-password"
                        class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>

                <button type="submit"
                    class="w-full font-bold py-3 rounded-2xl transition hover:opacity-90" style="background-color:#800020;color:#ffd700;">
                    Simpan Perubahan
                </button>
            </form>

        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>

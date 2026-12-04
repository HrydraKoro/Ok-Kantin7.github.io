<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/rate_limit.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/local_upload.php';
require_once __DIR__ . '/upload_helper.php';
require_once __DIR__ . '/password_policy.php';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];
$msg = '';
$err = '';

$stmt = $conn->prepare("SELECT nama_lengkap, username, email, no_hp, alamat, foto_profil, password FROM users WHERE userid = ? LIMIT 1");
$stmt->execute([$userid]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: logout.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $alamat   = trim($_POST['alamat'] ?? '');
    $passLama = (string)($_POST['password_lama'] ?? '');
    $passBaru = $_POST['password_baru'] ?? '';
    $fotoBaru = $user['foto_profil'];
    $storedPass = (string)($user['password'] ?? '');
    $emailChanged = strcasecmp($email, (string)$user['email']) !== 0;
    $needsOldPass = $passBaru !== '' || $emailChanged;
    $oldPassOk = $storedPass !== '' && (
        password_verify($passLama, $storedPass)
        || hash_equals($storedPass, $passLama)
        || (strlen($storedPass) === 32 && hash_equals(strtolower($storedPass), md5($passLama)))
    );
    $rateId = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . $userid;

    if ($nama === '' || $email === '') {
        $err = 'Nama lengkap dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Format email tidak valid.';
    } elseif ($passBaru !== '' && !password_is_strong($passBaru)) {
        $err = password_policy_message() . ' (kosongkan jika tidak diubah).';
    } elseif ($needsOldPass && rl_too_many('profile_change', $rateId, 5, 900)) {
        $err = 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.';
    } elseif ($needsOldPass && !$oldPassOk) {
        rl_hit('profile_change', $rateId, 900, 5);
        $err = 'Password lama salah. Isi password lama dengan benar jika ingin mengganti email atau password.';
    } else {
        $cek = $conn->prepare("SELECT userid FROM users WHERE email = ? AND userid <> ? LIMIT 1");
        $cek->execute([$email, $userid]);
        if ($cek->fetch()) {
            $err = 'Email sudah dipakai akun lain.';
        } else {
            if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
                $tmp = (string)($_FILES['avatar_file']['tmp_name'] ?? '');
                $originalName = (string)($_FILES['avatar_file']['name'] ?? '');

                [$valid, $extOrError] = upload_validate_image($tmp, $originalName, 2 * 1024 * 1024);
                if (!$valid) {
                    $err = $extOrError;
                } else {
                    $upload_dir = __DIR__ . '/uploads/';
                    if (!upload_ensure_dir($upload_dir)) {
                        $err = 'Gagal menyiapkan folder upload.';
                    } else {
                        $file_name = upload_random_name('profil_' . $userid, $extOrError);
                        $mime_map = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
                        $mime = $mime_map[$extOrError] ?? 'image/jpeg';
                        $hasil = upload_save_local($tmp, 'avatar/' . $file_name, $mime, $upload_dir, 'uploads/', $file_name);
                        if ($hasil !== false) {
                            $fotoBaru = $hasil;
                        } else {
                            $err = 'Gagal mengunggah foto.';
                        }
                    }
                }
            }

            if ($err === '') {
                $set = "nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?, foto_profil = ?";
                $params = [$nama, $email, $no_hp, $alamat, $fotoBaru];

                if ($passBaru !== '') {
                    $set .= ", password = ?";
                    $params[] = password_hash($passBaru, PASSWORD_DEFAULT);
                }
                if ($needsOldPass) {
                    $set .= ", session_version = COALESCE(session_version, 0) + 1";
                }

                $params[] = $userid;
                $sql = "UPDATE users SET $set WHERE userid = ?";
                $up = $conn->prepare($sql);
                $ok = $up->execute($params);

                if ($ok) {
                    if ($needsOldPass) {
                        $svStmt = $conn->prepare("SELECT session_version FROM users WHERE userid = ? LIMIT 1");
                        $svStmt->execute([$userid]);
                        $_SESSION['session_version'] = (int)$svStmt->fetchColumn();
                        rl_clear('profile_change', $rateId);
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
                } else {
                    $err = 'Gagal menyimpan perubahan.';
                }
            }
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
    <title>Edit Profile | OK-KANTIN7</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-black/5 text-black font-sans min-h-screen py-8">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-black/10">
            <a href="profile.php" data-back class="inline-flex items-center gap-1 text-sm font-semibold text-[#800020] hover:text-black mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali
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

            <?php if ($msg): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?php echo $e($msg); ?></div><?php endif; ?>
            <?php if ($err): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?php echo $e($err); ?></div><?php endif; ?>
            <?php if (isset($_GET['saved'])): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]">Perubahan tersimpan.</div><?php endif; ?>

            <form method="post" action="editprofile.php" enctype="multipart/form-data" class="space-y-4">
                        <?= csrf_field() ?>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" required value="<?php echo $e($user['nama_lengkap']); ?>" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Username (tidak bisa diubah)</label>
                    <input type="text" value="<?php echo $e($user['username']); ?>" disabled class="w-full px-4 py-2.5 rounded-2xl border border-black/10 bg-black/5 text-sm text-black/50">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Email</label>
                    <input type="email" name="email" required value="<?php echo $e($user['email']); ?>" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">No HP</label>
                    <input type="text" name="no_hp" value="<?php echo $e($user['no_hp']); ?>" placeholder="08xx-xxxx-xxxx" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Asal Kelas</label>
                    <textarea name="alamat" rows="2" placeholder="Asal Kelas (cth: XI RPL 2)" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]"><?php echo $e($user['alamat']); ?></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Foto Profil (opsional, JPG/PNG/WEBP maks 2MB)</label>
                    <input type="file" name="avatar_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-sm file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-[#ffd700]/40 file:text-[#800020] file:font-semibold hover:file:bg-[#ffd700]/60">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Password Lama (wajib jika mengganti password)</label>
                    <input type="password" name="password_lama" placeholder="Kosongkan jika tidak ganti password" autocomplete="current-password" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Password Baru (kosongkan jika tidak diubah)</label>
                    <input type="password" name="password_baru" placeholder="Minimal 8 karakter" autocomplete="new-password" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020] focus:ring-2 focus:ring-[#ffd700]">
                </div>
                <button type="submit" class="w-full font-bold py-3 rounded-2xl transition hover:opacity-90" style="background-color:#800020;color:#ffd700;">Simpan Perubahan</button>
            </form>
        </div>
    </div>
    <script>lucide.createIcons();</script>
    <script src="password_strength.js?v=1" defer></script>
</body>
</html>
<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/rate_limit.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';
require_once __DIR__ . '/laporan_helper.php';
require_once __DIR__ . '/password_policy.php';

// =========================================================================
// 1. AUTO-MIGRASI DATABASE (MySQL/MariaDB)
// =========================================================================
try {
    $hasColumn = static function (string $table, string $column) use ($conn): bool {
        $q = $conn->prepare("SELECT 1 FROM information_schema.columns
                             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
                             LIMIT 1");
        $q->execute([$table, $column]);
        return (bool)$q->fetchColumn();
    };
    $addColumn = static function (string $table, string $column, string $definition) use ($conn, $hasColumn): void {
        if (!$hasColumn($table, $column)) {
            $conn->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    };

    // Kolom tambahan toko & akun.
    $addColumn('stores', 'foto_ktp', 'VARCHAR(255) DEFAULT NULL');
    $addColumn('stores', 'foto_qris', 'VARCHAR(255) DEFAULT NULL');
    $addColumn('stores', 'status_verifikasi', "VARCHAR(50) DEFAULT 'menunggu'");
    $addColumn('stores', 'catatan_admin', 'TEXT DEFAULT NULL');
    $addColumn('users', 'dark_mode', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColumn('users', 'is_banned', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColumn('users', 'banned_reason', 'TEXT DEFAULT NULL');
    $addColumn('users', 'banned_at', 'DATETIME NULL');
    $addColumn('users', 'session_version', 'INT NOT NULL DEFAULT 0');
} catch (Throwable $e) {
    error_log('Auto-migrasi kolom gagal: ' . $e->getMessage());
}

// Auto-migrasi fitur laporan & blokir akun.
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS reports (
          reportid INT AUTO_INCREMENT PRIMARY KEY,
          reporter_userid INT NOT NULL,
          reported_userid INT NOT NULL,
          productid INT NULL,
          orderid INT NULL,
          kategori VARCHAR(40) NOT NULL,
          penjelasan TEXT NOT NULL,
          status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
          admin_note TEXT NULL,
          handled_by INT NULL,
          handled_at DATETIME NULL,
          tanggal_report DATETIME DEFAULT CURRENT_TIMESTAMP,
          KEY idx_reports_status (status),
          KEY idx_reports_reported (reported_userid),
          CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_userid) REFERENCES users(userid) ON DELETE CASCADE,
          CONSTRAINT fk_reports_reported FOREIGN KEY (reported_userid) REFERENCES users(userid) ON DELETE CASCADE,
          CONSTRAINT fk_reports_product FOREIGN KEY (productid) REFERENCES products(productid) ON DELETE SET NULL,
          CONSTRAINT fk_reports_order FOREIGN KEY (orderid) REFERENCES orders(orderid) ON DELETE SET NULL,
          CONSTRAINT fk_reports_handler FOREIGN KEY (handled_by) REFERENCES users(userid) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $conn->exec("
        CREATE TABLE IF NOT EXISTS report_photos (
          photoid INT AUTO_INCREMENT PRIMARY KEY,
          reportid INT NOT NULL,
          nama_file TEXT NOT NULL,
          KEY idx_report_photos_reportid (reportid),
          CONSTRAINT fk_report_photos_report FOREIGN KEY (reportid) REFERENCES reports(reportid) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (Throwable $e) {
    error_log('Auto-migrasi tabel laporan gagal: ' . $e->getMessage());
}

// Auto-migrasi index untuk performa query yang sering dipakai.
$autoIndexes = [
    ['idx_products_store_status', 'products', '(storeid, status)'],
    ['idx_products_status', 'products', '(status)'],
    ['idx_orders_status', 'orders', '(status)'],
    ['idx_orders_user_status', 'orders', '(userid, status)'],
    ['idx_messages_pair', 'messages', '(pengirim_id, penerima_id, waktu)'],
    ['idx_messages_inbox', 'messages', '(penerima_id, status_baca)'],
    ['idx_messages_reply', 'messages', '(reply_to)'],
    ['idx_stores_status_verifikasi', 'stores', '(status_verifikasi)'],
    ['idx_users_role', 'users', '(role)'],
];
foreach ($autoIndexes as [$idxName, $idxTable, $idxCols]) {
    try {
        // MySQL tidak mendukung CREATE INDEX IF NOT EXISTS; duplikat diabaikan.
        $conn->exec("CREATE INDEX `{$idxName}` ON `{$idxTable}` {$idxCols}");
    } catch (Throwable $e) {
        // Index sudah ada atau database belum siap.
    }
}

// Deteksi nama kolom password di tabel users ('password' atau 'password_hash')
$passCol = 'password';
try {
    $qCols = $conn->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users'");
    if ($qCols) {
        $cols = $qCols->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('password', $cols, true)) {
            $passCol = 'password';
        } elseif (in_array('password_hash', $cols, true)) {
            $passCol = 'password_hash';
        }
    }
} catch (Throwable $e) {}

function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

$msg = '';
$err = '';

// Cek apakah sudah ada minimal 1 akun Admin di database
$totalAdmin = 0;
try {
    $totalAdmin = (int)$conn->query("SELECT COUNT(*) FROM users WHERE LOWER(COALESCE(role, '')) = 'admin'")->fetchColumn();
} catch (Throwable $e) {}

$myId = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);

// Defense in depth: koneksi.php sudah memeriksa session_version untuk setiap
// request, tetapi panel admin memeriksanya lagi sebelum aksi sensitif.
if ($myId > 0) {
    try {
        $__sv = $conn->prepare("SELECT session_version FROM users WHERE userid = ? LIMIT 1");
        $__sv->execute([$myId]);
        $__dbSv = $__sv->fetchColumn();
        if ($__dbSv !== false) {
            $__dbSv = (int)$__dbSv;
            if (isset($_SESSION['session_version']) && (int)$_SESSION['session_version'] !== $__dbSv) {
                $_SESSION = [];
                session_destroy();
                header('Location: Login.php?sesi=berakhir');
                exit;
            }
            $_SESSION['session_version'] = $__dbSv;
        }
    } catch (Throwable $e) {
        // Kolom session_version belum ada; koneksi.php juga akan melewatinya.
    }
}
// Setup admin tanpa token hanya untuk pengembangan lokal yang benar-benar
// berjalan sebagai APP_ENV=local, bukan sekadar request dari 127.0.0.1.
$isLocalRequest = in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true)
    && strtolower((string)env_get('APP_ENV', 'production')) === 'local';
$setupTokenConfigured = env_get('ADMIN_SETUP_TOKEN', '') !== '';

// Token CSRF untuk aksi-aksi baru di panel admin (laporan & blokir akun)
if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(24));
}
$adminCsrf = (string)$_SESSION['admin_csrf'];

// =========================================================================
// 2. PROSES SETUP ADMIN PERTAMA & LOGIN ADMIN LANGSUNG DI FILE INI
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';

    // Setup admin pertama hanya boleh dari localhost atau dengan token setup.
    if ($aksi === 'setup_admin_pertama' && $totalAdmin === 0) {
        $setupToken = env_get('ADMIN_SETUP_TOKEN', '');
        $providedToken = (string)($_POST['setup_token'] ?? '');
        if (!$isLocalRequest && ($setupToken === '' || !hash_equals($setupToken, $providedToken))) {
            $err = 'Setup admin pertama hanya bisa dilakukan dari localhost atau dengan token setup yang benar.';
            $aksi = '';
        }
    }

    // A. Setup Akun Admin Pertama (jika belum ada admin sama sekali)
    if ($aksi === 'setup_admin_pertama' && $totalAdmin === 0) {
        $mode = $_POST['mode_setup'] ?? 'baru';
        try {
            if ($mode === 'akun_sekarang' && $myId > 0) {
                $up = $conn->prepare("UPDATE users SET role = 'admin' WHERE userid = ?");
                $up->execute([$myId]);
                $_SESSION['role'] = 'admin';
                header("Location: admin.php");
                exit;
            } else {
                $nama  = trim($_POST['nama_lengkap'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $no_hp = trim($_POST['no_hp'] ?? '');
                $pass  = (string)($_POST['password'] ?? '');

                if ($nama === '' || $email === '' || $pass === '') {
                    $err = "Nama, Email, dan Password wajib diisi.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $err = "Format email tidak valid.";
                } elseif (!password_is_strong($pass)) {
                    $err = password_policy_message();
                } else {
                    $cek = $conn->prepare("SELECT userid FROM users WHERE email = ? LIMIT 1");
                    $cek->execute([$email]);
                    $existing = $cek->fetch(PDO::FETCH_ASSOC);

                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    if ($existing) {
                        $up = $conn->prepare("UPDATE users SET nama_lengkap = ?, no_hp = ?, {$passCol} = ?, role = 'admin' WHERE userid = ?");
                        $up->execute([$nama, $no_hp, $hash, $existing['userid']]);
                        $adminId = (int)$existing['userid'];
                    } else {
                        $ins = $conn->prepare("INSERT INTO users (nama_lengkap, email, no_hp, {$passCol}, role) VALUES (?, ?, ?, ?, 'admin')");
                        $ins->execute([$nama, $email, $no_hp, $hash]);
                        $adminId = (int)$conn->lastInsertId();
                    }

                    session_regenerate_id(true);
                    unset($_SESSION['session_version']);
                    $_SESSION['userid'] = $adminId;
                    $_SESSION['UserID'] = $adminId;
                    $_SESSION['nama'] = $nama;
                    $_SESSION['nama_lengkap'] = $nama;
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = 'admin';
                    $_SESSION['Level'] = 'admin';
                    $_SESSION['dark_mode'] = false;

                    header("Location: admin.php");
                    exit;
                }
            }
        } catch (Throwable $e) {
            error_log('Setup admin pertama gagal: ' . $e->getMessage());
            $err = "Gagal membuat admin pertama. Periksa log server untuk detailnya.";
        }
    }

    // B. Login Khusus Admin (jika membuka admin.php dalam keadaan belum login)
    elseif ($aksi === 'login_admin') {
        $email = trim((string)($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $rateIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $rateId = $rateIp . '|admin|' . strtolower($email);

        if (rl_too_many('admin_login', $rateId, 5, 900) || rl_too_many('admin_login_ip', $rateIp, 20, 900)) {
            $err = "Terlalu banyak percobaan login admin. Coba lagi dalam 15 menit.";
        } else {
            try {
                $stmt = $conn->prepare("SELECT userid, nama_lengkap, username, email, role, COALESCE(is_banned, FALSE) AS is_banned, banned_reason, {$passCol} AS pass_db FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $u = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$u || strtolower($u['role'] ?? '') !== 'admin') {
                    rl_hit('admin_login', $rateId, 900, 5);
                    rl_hit('admin_login_ip', $rateIp, 900, 20);
                    $err = "Email atau password admin salah.";
                } elseif (!empty($u['is_banned'])) {
                    $err = "Akun admin ini sedang diblokir. Hubungi admin lain untuk membuka blokir.";
                } else {
                    $stored = (string)($u['pass_db'] ?? '');
                    $passOk = $stored !== '' && password_verify($pass, $stored);

                    // Migrasi akun lama: plaintext/MD5 diubah ke password_hash saat login berhasil.
                    if (!$passOk && $stored !== '' && empty(password_get_info($stored)['algo'])) {
                        $legacyOk = hash_equals($stored, $pass)
                            || (strlen($stored) === 32 && hash_equals(strtolower($stored), md5($pass)));
                        if ($legacyOk) {
                            $passOk = true;
                            $conn->prepare("UPDATE users SET {$passCol} = ? WHERE userid = ?")
                                ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['userid']]);
                        }
                    }

                    if (!$passOk) {
                        rl_hit('admin_login', $rateId, 900, 5);
                        rl_hit('admin_login_ip', $rateIp, 900, 20);
                        $err = "Email atau password admin salah.";
                    } else {
                        if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                            $conn->prepare("UPDATE users SET {$passCol} = ? WHERE userid = ?")
                                ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['userid']]);
                        }
                        rl_clear('admin_login', $rateId);
                        rl_clear('admin_login_ip', $rateIp);
                        session_regenerate_id(true);
                        unset($_SESSION['session_version']);
                        $_SESSION['userid'] = (int)$u['userid'];
                        $_SESSION['UserID'] = (int)$u['userid'];
                        $_SESSION['Username'] = $u['username'] ?? $u['email'];
                        $_SESSION['nama'] = $u['nama_lengkap'];
                        $_SESSION['nama_lengkap'] = $u['nama_lengkap'];
                        $_SESSION['email'] = $u['email'];
                        $_SESSION['role'] = 'admin';
                        $_SESSION['Level'] = 'admin';
                        $_SESSION['dark_mode'] = false;
                        header("Location: admin.php");
                        exit;
                    }
                }
            } catch (Throwable $e) {
                error_log('Login admin gagal: ' . $e->getMessage());
                $err = "Terjadi kesalahan sistem saat login admin.";
            }
        }
    }

    // C. Logout Admin
    elseif ($aksi === 'logout_admin') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $__p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $__p['path'], $__p['domain'], $__p['secure'], $__p['httponly']);
        }
        session_destroy();
        // Jangan tampilkan lagi layar "Portal Admin" setelah keluar.
        header("Location: Home.php");
        exit;
    }
}

// Cek ulang status admin saat ini
$me = null;
if ($myId > 0) {
    try {
        $stmtMe = $conn->prepare("SELECT userid, nama_lengkap, email, role FROM users WHERE userid = ? LIMIT 1");
        $stmtMe->execute([$myId]);
        $rowMe = $stmtMe->fetch(PDO::FETCH_ASSOC);
        if ($rowMe && strtolower($rowMe['role'] ?? '') === 'admin') {
            $me = $rowMe;
            $_SESSION['role'] = 'admin';
        }
    } catch (Throwable $e) {}
}

// =========================================================================
// TAMPILAN KHUSUS JIKA BELUM ADA ADMIN ATAU BELUM LOGIN SEBAGAI ADMIN
// =========================================================================
if ($totalAdmin === 0 || !$me):
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $totalAdmin === 0 ? 'Setup Admin Pertama' : 'Login Admin' ?> | OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>body { font-family: "Plus Jakarta Sans", sans-serif; }</style>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-[#f8fafc] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-[32px] p-8 shadow-xl border border-gray-100 space-y-6">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-[#800020] text-[#ffd700] flex items-center justify-center font-black">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div>
                <h1 class="text-xl font-black text-[#800020]">
                    <?= $totalAdmin === 0 ? 'Buat Akun Admin Pertama' : 'Portal Admin OK-KANTIN7' ?>
                </h1>
                <p class="text-xs text-gray-500 font-semibold">
                    <?= $totalAdmin === 0 ? 'Otomatis tersimpan ke database tanpa perlu buka Supabase' : 'Masuk menggunakan akun dengan role Admin' ?>
                </p>
            </div>
        </div>

        <?php if ($err): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 text-xs font-bold px-4 py-3 rounded-2xl"><?= e($err) ?></div>
        <?php endif; ?>

        <?php if ($totalAdmin === 0 && !$isLocalRequest && !$setupTokenConfigured): ?>
            <div class="bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold px-4 py-3 rounded-2xl">
                Setup admin pertama dinonaktifkan karena belum ada ADMIN_SETUP_TOKEN di file .env.
                Atur token tersebut lewat server, lalu muat ulang halaman ini.
            </div>
        <?php endif; ?>

        <?php if ($totalAdmin === 0): ?>
            <?php if ($myId > 0): ?>
                <form method="POST" class="bg-[#ffd700]/20 border border-[#ffd700] p-4 rounded-2xl space-y-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="setup_admin_pertama">
                    <input type="hidden" name="mode_setup" value="akun_sekarang">
                    <?php if (!$isLocalRequest): ?>
                        <div>
                            <label class="block text-[10px] font-extrabold uppercase text-gray-600 mb-1">Token Setup Admin</label>
                            <input type="password" name="setup_token" required autocomplete="off" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-[#800020]">
                        </div>
                    <?php endif; ?>
                    <p class="text-xs font-bold text-gray-800">Kamu sedang login. Jadikan akun yang sedang aktif ini sebagai Admin?</p>
                    <button type="submit" class="w-full bg-[#800020] text-[#ffd700] font-black text-xs py-3 rounded-xl hover:opacity-95 transition">
                        Jadikan Akun Ini Admin Sekarang
                    </button>
                </form>
                <div class="text-center text-xs font-bold text-gray-400">ATAU BUAT AKUN ADMIN BARU</div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                    <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="setup_admin_pertama">
                <input type="hidden" name="mode_setup" value="baru">
                <?php if (!$isLocalRequest): ?>
                    <div>
                        <label class="block text-xs font-extrabold uppercase text-gray-600 mb-1">Token Setup Admin *</label>
                        <input type="password" name="setup_token" required autocomplete="off" placeholder="Diambil dari ADMIN_SETUP_TOKEN di .env" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                    </div>
                <?php endif; ?>
                <div>
                    <label class="block text-xs font-extrabold uppercase text-gray-600 mb-1">Nama Admin *</label>
                    <input type="text" name="nama_lengkap" required placeholder="cth: Admin Utama" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase text-gray-600 mb-1">Email Admin *</label>
                    <input type="email" name="email" required placeholder="cth: admin@okkantin.com" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase text-gray-600 mb-1">No WhatsApp</label>
                    <input type="text" name="no_hp" placeholder="0812..." class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase text-gray-600 mb-1">Password *</label>
                    <input type="password" name="password" required placeholder="Minimal 8 karakter (huruf besar, kecil, angka)" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                </div>
                <button type="submit" class="w-full bg-[#ffd700] text-[#800020] font-black text-sm py-3.5 rounded-xl shadow hover:bg-yellow-400 transition">
                    Simpan & Masuk ke Panel Admin
                </button>
            </form>
        <?php else: ?>
            <form method="POST" class="space-y-4">
                    <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="login_admin">
                <div>
                    <label class="block text-xs font-extrabold uppercase text-gray-600 mb-1">Email Admin</label>
                    <input type="email" name="email" required placeholder="admin@gmail.com" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase text-gray-600 mb-1">Password</label>
                    <input type="password" name="password" required placeholder="Masukkan password admin" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                </div>
                <button type="submit" class="w-full bg-[#800020] text-[#ffd700] font-black text-sm py-3.5 rounded-xl shadow hover:bg-black transition">
                    Masuk Panel Admin
                </button>
            </form>
            <div class="text-center">
                <a href="Home.php" data-back class="text-xs font-bold text-gray-500 hover:text-[#800020]">← Kembali</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
exit;
endif;

// =========================================================================
// 3. PROSES AKSI FITUR KHUSUS ADMIN (Setelah Terverifikasi sebagai Admin)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';

    try {
        // A. Terima atau Tolak Pendaftaran Toko (KTP & QRIS)
        if ($aksi === 'verifikasi_toko') {
            $storeid   = (int)($_POST['storeid'] ?? 0);
            $targetUid = (int)($_POST['userid'] ?? 0);
            $keputusan = $_POST['keputusan'] ?? '';
            $catatan   = trim($_POST['catatan_admin'] ?? '');

            if ($storeid > 0 && in_array($keputusan, ['disetujui', 'ditolak'], true)) {
                $upStore = $conn->prepare("UPDATE stores SET status_verifikasi = ?, catatan_admin = ? WHERE storeid = ?");
                $upStore->execute([$keputusan, $catatan !== '' ? $catatan : null, $storeid]);

                $roleBaru = ($keputusan === 'disetujui') ? 'penjual' : 'pembeli';
                $upUser = $conn->prepare("UPDATE users SET role = ? WHERE userid = ? AND LOWER(COALESCE(role,'')) <> 'admin'");
                $upUser->execute([$roleBaru, $targetUid]);

                $msg = ($keputusan === 'disetujui')
                    ? "Pengajuan toko DISETUJUI! Akun penjual sekarang aktif dan bisa mengunggah produk."
                    : "Pengajuan toko telah DITOLAK.";
            }
        }

        // A2. Cabut status penjual: akun kembali menjadi pembeli.
        elseif ($aksi === 'cabut_penjual') {
            $targetUid = (int)($_POST['userid'] ?? 0);
            $storeid   = (int)($_POST['storeid'] ?? 0);

            if ($targetUid <= 0) {
                $err = "Akun penjual yang dipilih tidak valid.";
            } else {
                $uq = $conn->prepare("SELECT userid, nama_lengkap, role FROM users WHERE userid = ? LIMIT 1");
                $uq->execute([$targetUid]);
                $userTarget = $uq->fetch(PDO::FETCH_ASSOC);

                if (!$userTarget) {
                    $err = "Akun penjual tidak ditemukan.";
                } elseif (strtolower((string)$userTarget['role']) === 'admin') {
                    $err = "Akun admin tidak bisa dicabut status penjualnya.";
                } else {
                    if ($storeid <= 0) {
                        $sq = $conn->prepare("SELECT storeid FROM stores WHERE userid = ? LIMIT 1");
                        $sq->execute([$targetUid]);
                        $storeid = (int)$sq->fetchColumn();
                    }

                    $conn->beginTransaction();
                    try {
                        $conn->prepare("UPDATE users SET role = 'pembeli' WHERE userid = ?")
                            ->execute([$targetUid]);

                        if ($storeid > 0) {
                            $conn->prepare("UPDATE stores SET status_verifikasi = 'ditolak', catatan_admin = ? WHERE storeid = ?")
                                ->execute(['Status penjual dicabut oleh admin. Akun kembali menjadi pembeli.', $storeid]);
                        }

                        $conn->commit();
                        $msg = "Status penjual akun " . $userTarget['nama_lengkap'] . " berhasil dicabut. Akun kembali menjadi pembeli.";
                    } catch (Throwable $e) {
                        $conn->rollBack();
                        throw $e;
                    }
                }
            }
        }

        // B. Update Data Akun & Toko Langsung dari Admin (Pengganti edit di Supabase)
        elseif ($aksi === 'update_user') {
            $editUid   = (int)($_POST['edit_userid'] ?? 0);
            $editNama  = trim($_POST['edit_nama'] ?? '');
            $editEmail = trim($_POST['edit_email'] ?? '');
            $editHp    = trim($_POST['edit_no_hp'] ?? '');
            $editRole  = strtolower(trim($_POST['edit_role'] ?? 'pembeli'));
            $editPass  = trim($_POST['edit_password'] ?? '');

            $editStoreId   = (int)($_POST['edit_storeid'] ?? 0);
            $editNamaToko  = trim($_POST['edit_nama_toko'] ?? '');
            $editStatusVer = $_POST['edit_status_verifikasi'] ?? 'menunggu';

            if ($editUid <= 0 || $editNama === '' || $editEmail === '') {
                $err = "Nama lengkap dan email wajib diisi.";
            } elseif (!filter_var($editEmail, FILTER_VALIDATE_EMAIL)) {
                $err = "Format email tidak valid.";
            } elseif (!in_array($editRole, ['pembeli', 'penjual', 'admin'], true)) {
                $err = "Role tidak valid.";
            } elseif ($editPass !== '' && !password_is_strong($editPass)) {
                $err = password_policy_message();
            } else {
                $cekEmail = $conn->prepare("SELECT userid FROM users WHERE email = ? AND userid <> ? LIMIT 1");
                $cekEmail->execute([$editEmail, $editUid]);
                if ($cekEmail->fetch()) {
                    $err = "Email tersebut sudah dipakai akun lain.";
                } else {
                    if ($editPass !== '') {
                        $hash = password_hash($editPass, PASSWORD_DEFAULT);
                        $qUp = $conn->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, role = ?, {$passCol} = ?, session_version = COALESCE(session_version, 0) + 1 WHERE userid = ?");
                        $qUp->execute([$editNama, $editEmail, $editHp, $editRole, $hash, $editUid]);
                        $svQ = $conn->prepare("SELECT session_version FROM users WHERE userid = ? LIMIT 1");
                        $svQ->execute([$editUid]);
                        $newSessionVersion = (int)$svQ->fetchColumn();
                        if ((int)$editUid === (int)$myId) {
                            $_SESSION['session_version'] = $newSessionVersion;
                        }
                    } else {
                        $qUp = $conn->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, role = ? WHERE userid = ?");
                        $qUp->execute([$editNama, $editEmail, $editHp, $editRole, $editUid]);
                    }

                    // Jika punya toko, update data tokonya juga
                    if ($editStoreId > 0 && $editNamaToko !== '') {
                        $qSt = $conn->prepare("UPDATE stores SET nama_toko = ?, status_verifikasi = ? WHERE storeid = ?");
                        $qSt->execute([$editNamaToko, $editStatusVer, $editStoreId]);
                    }

                    $msg = "Data akun #{$editUid} ({$editNama}) berhasil diperbarui langsung ke database!";
                }
            }
        }

        // C. Tambah Akun Admin Baru
        elseif ($aksi === 'tambah_admin') {
            $newNama  = trim($_POST['new_nama'] ?? '');
            $newEmail = trim($_POST['new_email'] ?? '');
            $newHp    = trim($_POST['new_no_hp'] ?? '');
            $newPass  = $_POST['new_password'] ?? '';

            if ($newNama === '' || $newEmail === '' || $newPass === '') {
                $err = "Nama, Email, dan Password wajib diisi.";
            } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $err = "Format email tidak valid.";
            } elseif (!password_is_strong($newPass)) {
                $err = password_policy_message();
            } else {
                $cek = $conn->prepare("SELECT userid FROM users WHERE email = ? LIMIT 1");
                $cek->execute([$newEmail]);
                if ($cek->fetch()) {
                    $err = "Email sudah terdaftar.";
                } else {
                    $hash = password_hash($newPass, PASSWORD_DEFAULT);
                    $ins = $conn->prepare("INSERT INTO users (nama_lengkap, email, no_hp, {$passCol}, role) VALUES (?, ?, ?, ?, 'admin')");
                    $ins->execute([$newNama, $newEmail, $newHp, $hash]);
                    $msg = "Akun Admin baru ({$newNama}) berhasil dibuat!";
                }
            }
        }

        // D. Hapus Produk Bermasalah
        elseif ($aksi === 'hapus_produk') {
            $pid = (int)($_POST['productid'] ?? 0);
            if ($pid > 0) {
                $conn->prepare("DELETE FROM products WHERE productid = ?")->execute([$pid]);
                $msg = "Produk #{$pid} berhasil dihapus dari katalog.";
            }
        }

        // E. Hapus Akun User / Penjual
        elseif ($aksi === 'hapus_user') {
            $delUid = (int)($_POST['del_userid'] ?? 0);
            if ($delUid === $myId) {
                $err = "Tidak bisa menghapus akun Admin yang sedang dipakai login.";
            } elseif ($delUid > 0) {
                $conn->prepare("DELETE FROM stores WHERE userid = ?")->execute([$delUid]);
                $conn->prepare("DELETE FROM users WHERE userid = ?")->execute([$delUid]);
                $msg = "Akun #{$delUid} berhasil dihapus.";
            }
        }

        // F. Tindak Lanjuti Laporan Pengguna (Blokir / Tandai Ditinjau / Tolak)
        elseif ($aksi === 'tangani_laporan') {
            $rid = (int)($_POST['reportid'] ?? 0);
            $keputusan = (string)($_POST['keputusan'] ?? '');
            $catatan = trim((string)($_POST['admin_note'] ?? ''));

            if (!hash_equals($adminCsrf, (string)($_POST['csrf'] ?? ''))) {
                $err = "Sesi admin tidak valid. Muat ulang halaman lalu coba lagi.";
            } elseif ($rid <= 0 || !in_array($keputusan, ['ban', 'proses', 'tolak'], true)) {
                $err = "Aksi laporan tidak valid.";
            } else {
                $rq = $conn->prepare("
                    SELECT rp.reportid, rp.reported_userid, rp.kategori, rp.status,
                           u.nama_lengkap, u.role, COALESCE(u.is_banned, FALSE) AS is_banned
                    FROM reports rp
                    JOIN users u ON u.userid = rp.reported_userid
                    WHERE rp.reportid = ? LIMIT 1
                ");
                $rq->execute([$rid]);
                $laporan = $rq->fetch();

                if (!$laporan) {
                    $err = "Laporan #{$rid} tidak ditemukan.";
                } elseif ($keputusan === 'ban') {
                    $targetUid = (int)$laporan['reported_userid'];
                    if ($targetUid === $myId) {
                        $err = "Tidak bisa memblokir akun yang sedang dipakai login.";
                    } elseif (strtolower((string)$laporan['role']) === 'admin') {
                        $err = "Akun admin tidak bisa diblokir.";
                    } else {
                        $alasanBan = $catatan !== '' ? $catatan : ('Diblokir karena laporan: ' . laporan_kategori_label((string)$laporan['kategori']));

                        // Blokir akun + nonaktifkan produk + tutup laporan (satu transaksi).
                        $conn->beginTransaction();
                        $conn->prepare("UPDATE users SET is_banned = TRUE, banned_reason = ?, banned_at = NOW() WHERE userid = ?")
                            ->execute([$alasanBan, $targetUid]);
                        $conn->prepare("UPDATE products SET status = 'nonaktif' WHERE storeid IN (SELECT storeid FROM stores WHERE userid = ?)")
                            ->execute([$targetUid]);
                        $conn->prepare("UPDATE reports SET status = 'selesai', admin_note = ?, handled_by = ?, handled_at = NOW() WHERE reportid = ?")
                            ->execute([$catatan !== '' ? $catatan : $alasanBan, $myId, $rid]);
                        $conn->commit();
                        $msg = "Akun " . $laporan['nama_lengkap'] . " berhasil diblokir. Produk penjual otomatis dinonaktifkan.";
                    }
                } else {
                    $statusBaru = $keputusan === 'tolak' ? 'ditolak' : 'diproses';
                    $conn->prepare("UPDATE reports SET status = ?, admin_note = ?, handled_by = ?, handled_at = NOW() WHERE reportid = ?")
                        ->execute([$statusBaru, $catatan !== '' ? $catatan : null, $myId, $rid]);
                    $msg = $keputusan === 'tolak'
                        ? "Laporan #{$rid} ditolak."
                        : "Laporan #{$rid} ditandai sedang ditinjau.";
                }
            }
        }

        // G. Blokir / Aktifkan Akun Langsung dari Daftar User
        elseif ($aksi === 'toggle_ban') {
            $targetUid = (int)($_POST['userid'] ?? 0);
            $mode = (string)($_POST['mode'] ?? 'ban');

            if (!hash_equals($adminCsrf, (string)($_POST['csrf'] ?? ''))) {
                $err = "Sesi admin tidak valid. Muat ulang halaman lalu coba lagi.";
            } elseif ($targetUid <= 0) {
                $err = "Akun yang dipilih tidak valid.";
            } else {
                $uq = $conn->prepare("SELECT userid, nama_lengkap, role, COALESCE(is_banned, FALSE) AS is_banned FROM users WHERE userid = ? LIMIT 1");
                $uq->execute([$targetUid]);
                $userTarget = $uq->fetch();

                if (!$userTarget) {
                    $err = "Akun tidak ditemukan.";
                } elseif ($targetUid === $myId) {
                    $err = "Tidak bisa memblokir akun yang sedang dipakai login.";
                } elseif (strtolower((string)$userTarget['role']) === 'admin') {
                    $err = "Akun admin tidak bisa diblokir.";
                } elseif ($mode === 'ban') {
                    // Blokir akun + nonaktifkan semua produk tokonya (satu transaksi).
                    $conn->beginTransaction();
                    $conn->prepare("UPDATE users SET is_banned = TRUE, banned_reason = ?, banned_at = NOW() WHERE userid = ?")
                        ->execute(['Diblokir manual oleh admin.', $targetUid]);
                    $conn->prepare("UPDATE products SET status = 'nonaktif' WHERE storeid IN (SELECT storeid FROM stores WHERE userid = ?)")
                        ->execute([$targetUid]);
                    $conn->commit();
                    $msg = "Akun " . $userTarget['nama_lengkap'] . " berhasil diblokir.";
                } else {
                    // Buka blokir + aktifkan kembali produk (satu transaksi).
                    // Produk yang memang dihapus penjual (punya alasan_hapus) tetap nonaktif.
                    $conn->beginTransaction();
                    $conn->prepare("UPDATE users SET is_banned = FALSE, banned_reason = NULL, banned_at = NULL WHERE userid = ?")
                        ->execute([$targetUid]);
                    $conn->prepare("UPDATE products SET status = 'aktif' WHERE storeid IN (SELECT storeid FROM stores WHERE userid = ?) AND (alasan_hapus IS NULL OR alasan_hapus = '')")
                        ->execute([$targetUid]);
                    $conn->commit();
                    $msg = "Blokir akun " . $userTarget['nama_lengkap'] . " telah dicabut dan produk tokonya diaktifkan kembali.";
                }
            }
        }
    } catch (Throwable $e) {
        error_log('Aksi admin gagal: ' . $e->getMessage());
        $err = "Aksi gagal diproses. Periksa log server untuk detailnya.";
    }
}

// =========================================================================
// 4. AMBIL SEMUA DATA UNTUK DASHBOARD ADMIN
// =========================================================================
$daftarToko = [];
$daftarUser = [];
$daftarProduk = [];
$daftarLaporan = [];
$laporanFoto = [];
$jumlahMenunggu = 0;
$jumlahDisetujui = 0;
$jumlahLaporanMenunggu = 0;

try {
    $qToko = $conn->query("
        SELECT s.storeid, s.userid, s.nama_toko, s.tanggal_dibuat, s.foto_ktp, s.foto_qris,
               COALESCE(s.status_verifikasi, 'menunggu') AS status_verifikasi,
               COALESCE(s.catatan_admin, '') AS catatan_admin,
               u.nama_lengkap, u.email, u.no_hp
        FROM stores s
        JOIN users u ON s.userid = u.userid
        ORDER BY 
            CASE WHEN COALESCE(s.status_verifikasi, 'menunggu') = 'menunggu' THEN 1
                 WHEN s.status_verifikasi = 'disetujui' THEN 2
                 ELSE 3 END,
            s.storeid DESC
    ");
    if ($qToko) {
        $daftarToko = $qToko->fetchAll(PDO::FETCH_ASSOC);
        foreach ($daftarToko as $t) {
            if ($t['status_verifikasi'] === 'menunggu') $jumlahMenunggu++;
            if ($t['status_verifikasi'] === 'disetujui') $jumlahDisetujui++;
        }
    }

    $qUsers = $conn->query("
        SELECT u.userid, u.nama_lengkap, u.email, u.no_hp, COALESCE(u.role, 'pembeli') AS role,
               COALESCE(u.is_banned, FALSE) AS is_banned, u.banned_reason,
               s.storeid, s.nama_toko, COALESCE(s.status_verifikasi, '') AS status_verifikasi
        FROM users u
        LEFT JOIN stores s ON s.userid = u.userid
        ORDER BY u.userid DESC
    ");
    if ($qUsers) {
        $daftarUser = $qUsers->fetchAll(PDO::FETCH_ASSOC);
    }

    $qLaporan = $conn->query("
        SELECT rp.reportid, rp.reporter_userid, rp.reported_userid, rp.productid, rp.orderid,
               rp.kategori, rp.penjelasan, rp.status, rp.admin_note, rp.handled_at, rp.tanggal_report,
               pelapor.nama_lengkap AS pelapor_nama, pelapor.email AS pelapor_email,
               terlapor.nama_lengkap AS terlapor_nama, terlapor.email AS terlapor_email,
               terlapor.role AS terlapor_role,
               COALESCE(terlapor.is_banned, FALSE) AS terlapor_banned,
               terlapor.banned_reason AS terlapor_ban_reason,
               s.nama_toko AS terlapor_toko,
               p.nama_produk,
               handler.nama_lengkap AS handler_nama
        FROM reports rp
        JOIN users pelapor ON pelapor.userid = rp.reporter_userid
        JOIN users terlapor ON terlapor.userid = rp.reported_userid
        LEFT JOIN stores s ON s.userid = rp.reported_userid
        LEFT JOIN products p ON p.productid = rp.productid
        LEFT JOIN users handler ON handler.userid = rp.handled_by
        ORDER BY
            CASE rp.status
                WHEN 'menunggu' THEN 0
                WHEN 'diproses' THEN 1
                WHEN 'selesai' THEN 2
                ELSE 3
            END,
            rp.reportid DESC
    ");
    if ($qLaporan) {
        $daftarLaporan = $qLaporan->fetchAll(PDO::FETCH_ASSOC);
        foreach ($daftarLaporan as $lap) {
            if ($lap['status'] === 'menunggu') {
                $jumlahLaporanMenunggu++;
            }
        }
    }

    $qFoto = $conn->query("SELECT reportid, nama_file FROM report_photos ORDER BY photoid ASC");
    if ($qFoto) {
        foreach ($qFoto->fetchAll(PDO::FETCH_ASSOC) as $foto) {
            $laporanFoto[(int)$foto['reportid']][] = $foto['nama_file'];
        }
    }

    $qProd = $conn->query("
        SELECT p.productid, p.nama_produk, p.harga, p.stok, p.foto_produk, s.nama_toko
        FROM products p
        LEFT JOIN stores s ON p.storeid = s.storeid
        ORDER BY p.productid DESC LIMIT 50
    ");
    if ($qProd) {
        $daftarProduk = $qProd->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    error_log('Gagal memuat data admin: ' . $e->getMessage());
    $err = "Gagal memuat sebagian data admin. Silakan muat ulang halaman.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-[#f8fafc] text-gray-900 min-h-screen pb-16">

    <!-- Top Navbar Khusus Admin -->
    <header class="bg-[#800020] text-white px-3 sm:px-8 py-3 sm:py-4 sticky top-0 z-40 shadow-md">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <a href="Home.php" data-back class="shrink-0 w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition" title="Kembali" aria-label="Kembali">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                </a>
                <div class="shrink-0">
                    <?= site_logo_img() ?>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-sm sm:text-lg font-black tracking-tight text-[#ffd700] leading-tight">OK-KANTIN7</h1>
                        <span class="hidden sm:inline-block text-[10px] font-black uppercase bg-white/15 px-2 py-0.5 rounded-md text-white">Admin Panel</span>
                    </div>
                    <p class="text-[11px] sm:text-xs text-white/80 truncate leading-snug">Login sebagai: <strong><?= e($me['nama_lengkap']) ?></strong></p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <!-- Lonceng Notifikasi Laporan Pengguna -->
                <button onclick="switchTab('laporan')" class="relative bg-white/10 hover:bg-white/20 p-2.5 rounded-xl transition" title="Laporan Pengguna">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    <?php if ($jumlahLaporanMenunggu > 0): ?>
                        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-black w-5 h-5 rounded-full flex items-center justify-center animate-bounce shadow">
                            <?= $jumlahLaporanMenunggu ?>
                        </span>
                    <?php endif; ?>
                </button>

                <!-- Lonceng Notifikasi Pengajuan Penjual -->
                <button onclick="switchTab('verifikasi')" class="relative bg-white/10 hover:bg-white/20 p-2.5 rounded-xl transition" title="Notifikasi Verifikasi Penjual">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <?php if ($jumlahMenunggu > 0): ?>
                        <span class="absolute -top-1 -right-1 bg-[#ffd700] text-[#800020] text-[10px] font-black w-5 h-5 rounded-full flex items-center justify-center animate-bounce shadow">
                            <?= $jumlahMenunggu ?>
                        </span>
                    <?php endif; ?>
                </button>

                <a href="chat.php" class="bg-white/10 hover:bg-white/20 text-xs font-bold px-3.5 py-2.5 rounded-xl transition hidden sm:inline-block">Chat</a>
                <a href="profile.php" class="bg-[#ffd700] text-[#800020] hover:bg-yellow-300 text-xs font-black px-3 sm:px-4 py-2.5 rounded-xl transition shadow-sm">Profil</a>
                <form method="POST" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="logout_admin">
                    <button type="submit" class="bg-black/30 hover:bg-black/50 text-white text-xs font-bold px-2.5 sm:px-3 py-2.5 rounded-xl transition">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-8 pt-6 space-y-6">

        <!-- Notifikasi Real-time Pengajuan Penjual Baru -->
        <?php if ($jumlahMenunggu > 0): ?>
            <div class="bg-gradient-to-r from-[#800020] to-[#a81337] text-white p-4 sm:p-5 rounded-2xl shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4 border border-[#ffd700]/40">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-[#ffd700] text-[#800020] flex items-center justify-center font-black shrink-0">!</div>
                    <div>
                        <p class="font-black text-sm sm:text-base">Notifikasi Pengajuan Penjual Baru</p>
                        <p class="text-xs text-white/90">Ada <strong><?= $jumlahMenunggu ?> akun penjual</strong> yang sudah upload foto KTP & QRIS dan menunggu persetujuanmu.</p>
                    </div>
                </div>
                <button onclick="switchTab('verifikasi')" class="bg-[#ffd700] text-[#800020] text-xs font-black px-5 py-2.5 rounded-xl hover:scale-105 transition shrink-0">
                    Cek KTP & QRIS
                </button>
            </div>
        <?php endif; ?>

        <?php if ($jumlahLaporanMenunggu > 0): ?>
            <div class="bg-gradient-to-r from-red-700 to-[#a81337] text-white p-4 sm:p-5 rounded-2xl shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4 border border-red-300/40">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-white text-red-700 flex items-center justify-center font-black shrink-0">!</div>
                    <div>
                        <p class="font-black text-sm sm:text-base">Notifikasi Laporan Penipuan / Scam</p>
                        <p class="text-xs text-white/90">Ada <strong><?= $jumlahLaporanMenunggu ?> laporan pengguna</strong> yang menunggu tinjauan. Periksa bukti foto, lalu blokir akun jika terbukti.</p>
                    </div>
                </div>
                <button onclick="switchTab('laporan')" class="bg-white text-red-700 text-xs font-black px-5 py-2.5 rounded-xl hover:scale-105 transition shrink-0">
                    Tinjau Laporan
                </button>
            </div>
        <?php endif; ?>

        <?php if ($msg): ?>
            <div class="bg-green-50 border border-green-200 text-green-800 px-5 py-4 rounded-2xl text-sm font-bold flex items-center justify-between">
                <span><?= e($msg) ?></span>
                <button onclick="this.parentElement.remove()" class="text-green-700 font-black text-lg">&times;</button>
            </div>
        <?php endif; ?>
        <?php if ($err): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-5 py-4 rounded-2xl text-sm font-bold flex items-center justify-between">
                <span><?= e($err) ?></span>
                <button onclick="this.parentElement.remove()" class="text-red-700 font-black text-lg">&times;</button>
            </div>
        <?php endif; ?>

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm">
                <p class="text-[11px] font-extrabold text-gray-400 uppercase">Menunggu Verifikasi</p>
                <p class="text-3xl font-black text-[#800020] mt-1"><?= $jumlahMenunggu ?></p>
            </div>
            <div class="bg-white p-5 rounded-3xl border <?= $jumlahLaporanMenunggu > 0 ? 'border-red-300 ring-2 ring-red-100' : 'border-gray-200' ?> shadow-sm">
                <p class="text-[11px] font-extrabold text-gray-400 uppercase">Laporan Menunggu</p>
                <p class="text-3xl font-black <?= $jumlahLaporanMenunggu > 0 ? 'text-red-600' : 'text-gray-900' ?> mt-1"><?= $jumlahLaporanMenunggu ?></p>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm">
                <p class="text-[11px] font-extrabold text-gray-400 uppercase">Penjual Disetujui</p>
                <p class="text-3xl font-black text-green-600 mt-1"><?= $jumlahDisetujui ?></p>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm">
                <p class="text-[11px] font-extrabold text-gray-400 uppercase">Total Produk Kantin</p>
                <p class="text-3xl font-black text-gray-900 mt-1"><?= count($daftarProduk) ?></p>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm">
                <p class="text-[11px] font-extrabold text-gray-400 uppercase">Total Semua Akun</p>
                <p class="text-3xl font-black text-gray-900 mt-1"><?= count($daftarUser) ?></p>
            </div>
        </div>

        <!-- Menu Navigasi Khusus Admin -->
        <div class="flex flex-wrap gap-2 bg-white p-2 rounded-2xl border border-gray-200 shadow-sm w-fit">
            <button id="tab-btn-verifikasi" onclick="switchTab('verifikasi')" class="tab-btn px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-black transition bg-[#800020] text-[#ffd700]">
                Verifikasi Penjual (<?= $jumlahMenunggu ?>)
            </button>
            <button id="tab-btn-laporan" onclick="switchTab('laporan')" class="tab-btn px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:bg-gray-100 transition">
                Laporan<?= $jumlahLaporanMenunggu > 0 ? ' (' . $jumlahLaporanMenunggu . ')' : '' ?>
            </button>
            <button id="tab-btn-users" onclick="switchTab('users')" class="tab-btn px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:bg-gray-100 transition">
                Update Data Akun & Toko
            </button>
            <button id="tab-btn-produk" onclick="switchTab('produk')" class="tab-btn px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:bg-gray-100 transition">
                Moderasi Produk
            </button>
            <button id="tab-btn-admin" onclick="switchTab('admin')" class="tab-btn px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-gray-600 hover:bg-gray-100 transition">
                + Tambah Admin
            </button>
        </div>

        <!-- ========================================================= -->
        <!-- TAB 1: PENERIMAAN & PENOLAKAN PENJUAL (KTP & QRIS)        -->
        <!-- ========================================================= -->
        <section id="tab-verifikasi" class="tab-panel space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-black text-gray-900">Verifikasi KTP & QRIS Penjual</h2>
                <span class="text-xs font-bold text-gray-500">Klik foto untuk memperbesar</span>
            </div>

            <?php if (empty($daftarToko)): ?>
                <div class="bg-white rounded-3xl border border-gray-200 p-10 text-center text-sm text-gray-500 font-bold">
                    Belum ada pengajuan penjual yang masuk.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <?php foreach ($daftarToko as $toko): 
                        $st = $toko['status_verifikasi'];
                        $badgeClass = 'bg-yellow-100 text-yellow-800 border-yellow-300';
                        if ($st === 'disetujui') $badgeClass = 'bg-green-100 text-green-800 border-green-300';
                        if ($st === 'ditolak')   $badgeClass = 'bg-red-100 text-red-800 border-red-300';
                    ?>
                    <div class="bg-white rounded-3xl border <?= $st === 'menunggu' ? 'border-[#ffd700] ring-2 ring-[#ffd700]/40' : 'border-gray-200' ?> p-6 shadow-sm flex flex-col justify-between gap-5">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-lg font-black text-[#800020]"><?= e($toko['nama_toko']) ?></h3>
                                    <p class="text-xs font-bold text-gray-700 mt-0.5">Pemilik: <?= e($toko['nama_lengkap']) ?></p>
                                    <p class="text-xs text-gray-500 mt-0.5"><?= e($toko['email']) ?> • <?= e($toko['no_hp'] ?: '-') ?></p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase border <?= $badgeClass ?>">
                                    <?= e($st) ?>
                                </span>
                            </div>

                            <!-- Foto KTP & Foto QRIS -->
                            <div class="grid grid-cols-2 gap-3 bg-gray-50 p-3 rounded-2xl border border-gray-100">
                                <div>
                                    <p class="text-[11px] font-extrabold text-gray-500 uppercase mb-1.5">Foto KTP</p>
                                    <?php if (!empty($toko['foto_ktp'])): ?>
                                        <img src="<?= e($toko['foto_ktp']) ?>" onclick="openImgModal('<?= e($toko['foto_ktp']) ?>', 'KTP - <?= e($toko['nama_toko']) ?>')" alt="KTP" class="w-full h-36 object-cover rounded-xl border border-gray-200 cursor-zoom-in hover:opacity-90 transition">
                                    <?php else: ?>
                                        <div class="w-full h-36 rounded-xl bg-gray-200/70 flex items-center justify-center text-xs text-gray-400 font-bold">Tidak ada KTP</div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <p class="text-[11px] font-extrabold text-gray-500 uppercase mb-1.5">Foto QRIS</p>
                                    <?php if (!empty($toko['foto_qris'])): ?>
                                        <img src="<?= e($toko['foto_qris']) ?>" onclick="openImgModal('<?= e($toko['foto_qris']) ?>', 'QRIS - <?= e($toko['nama_toko']) ?>')" alt="QRIS" class="w-full h-36 object-cover rounded-xl border border-gray-200 cursor-zoom-in hover:opacity-90 transition">
                                    <?php else: ?>
                                        <div class="w-full h-36 rounded-xl bg-gray-200/70 flex items-center justify-center text-xs text-gray-400 font-bold">Tidak ada QRIS</div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($toko['catatan_admin'])): ?>
                                <p class="text-xs bg-gray-100 text-gray-700 px-3 py-2 rounded-xl"><strong>Catatan Admin:</strong> <?= e($toko['catatan_admin']) ?></p>
                            <?php endif; ?>
                        </div>

                        <!-- Form Penerimaan / Penolakan / Pencabutan -->
                        <?php if ($st === 'disetujui'): ?>
                            <div class="space-y-3 pt-3 border-t border-gray-100">
                                <div class="rounded-2xl border border-green-200 bg-green-50 px-4 py-3">
                                    <p class="text-xs font-black text-green-700">✓ Penjual Terverifikasi</p>
                                    <p class="text-[11px] font-semibold text-green-600 mt-0.5">Akun ini berstatus penjual dan dapat mengunggah produk.</p>
                                </div>
                                <form method="POST" onsubmit="return confirm('Cabut status penjual akun ini? Akun akan kembali menjadi pembeli.')" class="pt-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="cabut_penjual">
                                    <input type="hidden" name="storeid" value="<?= (int)$toko['storeid'] ?>">
                                    <input type="hidden" name="userid" value="<?= (int)$toko['userid'] ?>">
                                    <button type="submit" class="w-full bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 font-black text-xs py-3 rounded-xl transition">
                                        Cabut Status Penjual
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                        <form method="POST" class="space-y-3 pt-3 border-t border-gray-100">
                    <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="verifikasi_toko">
                            <input type="hidden" name="storeid" value="<?= (int)$toko['storeid'] ?>">
                            <input type="hidden" name="userid" value="<?= (int)$toko['userid'] ?>">
                            <input type="text" name="catatan_admin" placeholder="Catatan / alasan (opsional, misal: Foto KTP buram)" value="<?= e($toko['catatan_admin']) ?>" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-[#800020]">

                            <div class="flex items-center gap-3">
                                <button type="submit" name="keputusan" value="disetujui" class="flex-1 bg-green-600 hover:bg-green-700 text-white font-black text-xs py-3 rounded-xl transition shadow-sm">
                                    ✓ Terima Penjual
                                </button>
                                <button type="submit" name="keputusan" value="ditolak" onclick="return confirm('Tolak pendaftaran toko ini?')" class="flex-1 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 font-black text-xs py-3 rounded-xl transition">
                                    ✕ Tolak
                                </button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- ========================================================= -->
        <!-- TAB 1B: LAPORAN PENGGUNA (SCAM / PENIPUAN)                -->
        <!-- ========================================================= -->
        <section id="tab-laporan" class="tab-panel hidden space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-black text-gray-900">Laporan Pengguna</h2>
                    <p class="text-xs text-gray-500">Tinjau bukti foto & penjelasan. Blokir akun yang terbukti menipu; produk penjual otomatis dinonaktifkan.</p>
                </div>
                <span class="self-start sm:self-auto px-3 py-1.5 rounded-full text-[11px] font-black border <?= $jumlahLaporanMenunggu > 0 ? 'bg-red-50 text-red-700 border-red-200' : 'bg-gray-100 text-gray-600 border-gray-200' ?>">
                    <?= $jumlahLaporanMenunggu ?> menunggu tinjauan
                </span>
            </div>

            <?php if (empty($daftarLaporan)): ?>
                <div class="bg-white rounded-3xl border border-gray-200 p-10 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-green-50 text-green-600 flex items-center justify-center mx-auto mb-3 text-2xl font-black">✓</div>
                    <p class="text-sm text-gray-600 font-bold">Belum ada laporan dari pengguna.</p>
                    <p class="text-xs text-gray-400 mt-1">Laporan penipuan atau scam akan muncul di sini.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($daftarLaporan as $lap):
                        $rid = (int)$lap['reportid'];
                        $statusLap = (string)$lap['status'];
                        $badgeLap = laporan_status_badge($statusLap);
                        $fotos = $laporanFoto[$rid] ?? [];
                        $terlaporBanned = in_array($lap['terlapor_banned'], [true, 1, '1', 't', 'true'], true);
                        $tanggalLap = !empty($lap['tanggal_report']) ? date('d M Y, H:i', strtotime($lap['tanggal_report'])) : '-';
                    ?>
                    <div class="bg-white rounded-3xl border <?= $statusLap === 'menunggu' ? 'border-[#ffd700] ring-2 ring-[#ffd700]/30' : 'border-gray-200' ?> shadow-sm overflow-hidden">
                        <div class="p-5 sm:p-6 space-y-4">
                            <!-- Header laporan -->
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="bg-[#800020] text-[#ffd700] text-[11px] font-black px-2.5 py-1 rounded-lg">#<?= $rid ?></span>
                                <span class="text-xs sm:text-sm font-black text-gray-900"><?= e(laporan_kategori_label((string)$lap['kategori'])) ?></span>
                                <span class="text-[10px] font-black uppercase px-2.5 py-1 rounded-full border <?= $badgeLap ?>">
                                    <?= laporan_status_icon($statusLap) ?> <?= e(laporan_status_label($statusLap)) ?>
                                </span>
                                <span class="ml-auto text-[11px] font-semibold text-gray-400"><?= e($tanggalLap) ?></span>
                            </div>

                            <!-- Pelapor & terlapor -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="bg-gray-50 border border-gray-200 rounded-2xl p-4">
                                    <p class="text-[10px] font-black uppercase tracking-wide text-gray-400 mb-1.5">Pelapor</p>
                                    <p class="text-sm font-black text-gray-900"><?= e($lap['pelapor_nama']) ?></p>
                                    <p class="text-[11px] font-semibold text-gray-500 break-all"><?= e($lap['pelapor_email']) ?></p>
                                    <p class="text-[10px] font-bold text-gray-400 mt-1">User #<?= (int)$lap['reporter_userid'] ?></p>
                                </div>
                                <div class="border rounded-2xl p-4 <?= $terlaporBanned ? 'bg-red-50 border-red-200' : 'bg-[#fffdf5] border-[#ffd700]/50' ?>">
                                    <p class="text-[10px] font-black uppercase tracking-wide <?= $terlaporBanned ? 'text-red-400' : 'text-[#a88900]' ?> mb-1.5">Terlapor</p>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="text-sm font-black text-gray-900"><?= e($lap['terlapor_nama']) ?></p>
                                        <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded-md bg-white/70 border border-gray-200 text-gray-600"><?= e($lap['terlapor_role']) ?></span>
                                        <?php if ($terlaporBanned): ?>
                                            <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded-md bg-red-600 text-white">Diblokir</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-[11px] font-semibold text-gray-500 break-all"><?= e($lap['terlapor_email']) ?></p>
                                    <?php if (!empty($lap['terlapor_toko'])): ?>
                                        <p class="text-[11px] font-black text-[#800020] mt-1">🏪 <?= e($lap['terlapor_toko']) ?></p>
                                    <?php endif; ?>
                                    <p class="text-[10px] font-bold text-gray-400 mt-1">User #<?= (int)$lap['reported_userid'] ?></p>
                                    <?php if ($terlaporBanned && !empty($lap['terlapor_ban_reason'])): ?>
                                        <p class="text-[11px] font-semibold text-red-700 mt-2 bg-white/70 border border-red-100 rounded-lg px-2.5 py-2">Alasan blokir: <?= e($lap['terlapor_ban_reason']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Penjelasan -->
                            <div class="bg-[#fdfaf7] border border-gray-200 rounded-2xl p-4">
                                <p class="text-[10px] font-black uppercase tracking-wide text-gray-400 mb-1.5">Penjelasan Pelapor</p>
                                <p class="text-sm text-gray-800 leading-relaxed whitespace-pre-line"><?= e($lap['penjelasan']) ?></p>
                            </div>

                            <!-- Konteks pesanan / produk -->
                            <?php if (!empty($lap['orderid']) || !empty($lap['productid'])): ?>
                                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                    <?php if (!empty($lap['orderid'])): ?>
                                        <a href="detailpenjualan.php?id=<?= (int)$lap['orderid'] ?>" class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 border border-blue-200 px-3 py-1.5 rounded-full hover:bg-blue-100 transition">Lihat Pesanan #<?= (int)$lap['orderid'] ?></a>
                                    <?php endif; ?>
                                    <?php if (!empty($lap['productid'])): ?>
                                        <a href="detailproduk.php?id=<?= (int)$lap['productid'] ?>" class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-700 border border-gray-200 px-3 py-1.5 rounded-full hover:bg-gray-200 transition">Lihat Produk<?= !empty($lap['nama_produk']) ? ': ' . e($lap['nama_produk']) : '' ?></a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Foto bukti -->
                            <?php if (!empty($fotos)): ?>
                                <div>
                                    <p class="text-[10px] font-black uppercase tracking-wide text-gray-400 mb-2">Foto Bukti (<?= count($fotos) ?>)</p>
                                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                                        <?php foreach ($fotos as $foto): ?>
                                            <img src="<?= e($foto) ?>" alt="Bukti laporan #<?= $rid ?>" onclick="openImgModal('<?= e($foto) ?>', 'Bukti Laporan #<?= $rid ?>')" class="w-full h-24 sm:h-28 object-cover rounded-xl border border-gray-200 bg-gray-100 cursor-zoom-in hover:opacity-90 transition">
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Hasil tinjauan sebelumnya -->
                            <?php if (!empty($lap['handled_at']) || !empty($lap['admin_note'])): ?>
                                <div class="text-[11px] font-semibold text-gray-500 bg-gray-50 border border-gray-100 rounded-xl px-3.5 py-2.5">
                                    <?php if (!empty($lap['admin_note'])): ?>
                                        <span class="font-black text-gray-600">Catatan admin:</span> <?= e($lap['admin_note']) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($lap['handled_at'])): ?>
                                        <span class="block mt-1 text-gray-400">Ditangani oleh <?= e($lap['handler_nama'] ?: 'Admin') ?> · <?= date('d M Y, H:i', strtotime($lap['handled_at'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Aksi admin -->
                        <div class="border-t border-gray-100 bg-gray-50/80 p-5 sm:p-6">
                            <?php if ($terlaporBanned): ?>
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-black text-red-700">Akun ini sudah diblokir.</p>
                                        <p class="text-[11px] text-gray-500 font-semibold mt-0.5">Cabut blokir hanya jika laporan terbukti keliru.</p>
                                    </div>
                                    <form method="POST" onsubmit="return confirm('Cabut blokir akun ini?')" class="shrink-0">
                    <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="toggle_ban">
                                        <input type="hidden" name="csrf" value="<?= e($adminCsrf) ?>">
                                        <input type="hidden" name="userid" value="<?= (int)$lap['reported_userid'] ?>">
                                        <input type="hidden" name="mode" value="unban">
                                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-xs font-black px-4 py-2.5 rounded-xl transition">Cabut Blokir Akun</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <form method="POST" class="space-y-3">
                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="tangani_laporan">
                                    <input type="hidden" name="csrf" value="<?= e($adminCsrf) ?>">
                                    <input type="hidden" name="reportid" value="<?= $rid ?>">
                                    <input type="text" name="admin_note" maxlength="500" placeholder="Catatan admin / alasan blokir (opsional)" value="<?= e($lap['admin_note']) ?>" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs font-semibold focus:outline-none focus:border-[#800020] bg-white">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit" name="keputusan" value="ban" onclick="return confirm('Blokir akun <?= e(addslashes($lap['terlapor_nama'])) ?>? Semua produknya akan dinonaktifkan.')" class="bg-red-600 hover:bg-red-700 text-white text-xs font-black px-4 py-2.5 rounded-xl transition shadow-sm">
                                            Blokir Akun Terlapor
                                        </button>
                                        <?php if ($statusLap === 'menunggu'): ?>
                                            <button type="submit" name="keputusan" value="proses" class="bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-black px-4 py-2.5 rounded-xl transition">
                                                Tandai Sedang Ditinjau
                                            </button>
                                        <?php endif; ?>
                                        <button type="submit" name="keputusan" value="tolak" onclick="return confirm('Tolak laporan ini?')" class="bg-white hover:bg-gray-100 text-gray-600 border border-gray-300 text-xs font-black px-4 py-2.5 rounded-xl transition">
                                            Tolak Laporan
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- ========================================================= -->
        <!-- TAB 2: UPDATE DATA AKUN & TOKO LANGSUNG DARI ADMIN        -->
        <!-- ========================================================= -->
        <section id="tab-users" class="tab-panel hidden space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-gray-900">Update Data Semua Akun & Toko</h2>
                    <p class="text-xs text-gray-500">Edit nama, email, no HP, password, role, atau status toko langsung dari sini tanpa membuka Supabase.</p>
                </div>
                <input type="text" id="searchUser" onkeyup="filterUsers()" placeholder="Cari nama, email, role, atau toko..." class="bg-white border border-gray-300 rounded-xl px-4 py-2.5 text-xs font-semibold w-full sm:w-72 focus:outline-none focus:border-[#800020]">
            </div>

            <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/80 text-[11px] font-black uppercase text-gray-500">
                            <th class="py-3.5 px-4">ID</th>
                            <th class="py-3.5 px-4">Nama & Email</th>
                            <th class="py-3.5 px-4">No HP</th>
                            <th class="py-3.5 px-4">Role</th>
                            <th class="py-3.5 px-4">Toko & Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        <?php foreach ($daftarUser as $u): 
                            $r = strtolower($u['role']);
                            $roleBadge = 'bg-gray-100 text-gray-700';
                            if ($r === 'admin')   $roleBadge = 'bg-[#800020] text-[#ffd700]';
                            if ($r === 'penjual') $roleBadge = 'bg-amber-100 text-amber-800';
                        ?>
                        <tr class="user-row hover:bg-gray-50/80 transition">
                            <td class="py-3.5 px-4 font-bold text-gray-400">#<?= (int)$u['userid'] ?></td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="font-black text-gray-900"><?= e($u['nama_lengkap']) ?></p>
                                    <?php if (!empty($u['is_banned'])): ?>
                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase bg-red-600 text-white">Diblokir</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-gray-500"><?= e($u['email']) ?></p>
                                <?php if (!empty($u['is_banned']) && !empty($u['banned_reason'])): ?>
                                    <p class="text-[10px] text-red-500 font-semibold mt-0.5 max-w-[240px] truncate" title="<?= e($u['banned_reason']) ?>"><?= e($u['banned_reason']) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-gray-700"><?= e($u['no_hp'] ?: '-') ?></td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase <?= $roleBadge ?>">
                                    <?= e($r) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <?php if (!empty($u['storeid'])): ?>
                                    <p class="font-bold text-gray-900"><?= e($u['nama_toko']) ?></p>
                                    <span class="text-[10px] font-bold uppercase text-gray-500">Status: <?= e($u['status_verifikasi']) ?></span>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                    onclick='openEditModal(<?= json_encode($u, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                    class="bg-[#ffd700] hover:bg-yellow-400 text-[#800020] font-black px-3 py-1.5 rounded-lg transition">
                                    Edit Data
                                </button>

                                <?php if ((int)$u['userid'] !== $myId): ?>
                                <?php if (strtolower((string)$u['role']) !== 'admin'): ?>
                                <form method="POST" class="inline" onsubmit="return confirm('<?= !empty($u['is_banned']) ? 'Cabut blokir akun ini?' : 'Blokir akun ini? Produk penjual akan dinonaktifkan.' ?>')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="toggle_ban">
                                    <input type="hidden" name="csrf" value="<?= e($adminCsrf) ?>">
                                    <input type="hidden" name="userid" value="<?= (int)$u['userid'] ?>">
                                    <input type="hidden" name="mode" value="<?= !empty($u['is_banned']) ? 'unban' : 'ban' ?>">
                                    <button type="submit" class="<?= !empty($u['is_banned']) ? 'bg-green-50 hover:bg-green-600 text-green-700 hover:text-white' : 'bg-orange-50 hover:bg-orange-600 text-orange-700 hover:text-white' ?> font-bold px-2.5 py-1.5 rounded-lg transition">
                                        <?= !empty($u['is_banned']) ? 'Aktifkan' : 'Blokir' ?>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Hapus permanen akun <?= e(addslashes((string)$u['nama_lengkap'])) ?>?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="hapus_user">
                                    <input type="hidden" name="del_userid" value="<?= (int)$u['userid'] ?>">
                                    <button type="submit" class="bg-red-50 hover:bg-red-600 text-red-600 hover:text-white font-bold px-2.5 py-1.5 rounded-lg transition">
                                        Hapus
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- TAB 3: MODERASI PRODUK KANTIN                             -->
        <!-- ========================================================= -->
        <section id="tab-produk" class="tab-panel hidden space-y-4">
            <h2 class="text-lg font-black text-gray-900">Daftar Produk Penjual (Moderasi Admin)</h2>
            <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/80 text-[11px] font-black uppercase text-gray-500">
                            <th class="py-3.5 px-4">Produk</th>
                            <th class="py-3.5 px-4">Toko</th>
                            <th class="py-3.5 px-4">Harga</th>
                            <th class="py-3.5 px-4">Stok</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        <?php if (empty($daftarProduk)): ?>
                            <tr><td colspan="5" class="py-8 text-center text-gray-400 font-bold">Belum ada produk.</td></tr>
                        <?php else: foreach ($daftarProduk as $p): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4 flex items-center gap-3">
                                    <img src="<?= e($p['foto_produk'] ?: 'https://via.placeholder.com/60') ?>" class="w-10 h-10 rounded-lg object-cover bg-gray-100">
                                    <span class="font-bold text-gray-900"><?= e($p['nama_produk']) ?></span>
                                </td>
                                <td class="py-3 px-4 font-semibold text-gray-600"><?= e($p['nama_toko'] ?? '-') ?></td>
                                <td class="py-3 px-4 font-black text-[#800020]"><?= rupiah($p['harga']) ?></td>
                                <td class="py-3 px-4 font-bold"><?= (int)$p['stok'] ?></td>
                                <td class="py-3 px-4 text-right">
                                    <form method="POST" onsubmit="return confirm('Hapus produk ini?')">
                    <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="hapus_produk">
                                        <input type="hidden" name="productid" value="<?= (int)$p['productid'] ?>">
                                        <button type="submit" class="bg-red-50 hover:bg-red-600 text-red-600 hover:text-white font-bold px-3 py-1.5 rounded-lg transition">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- TAB 4: TAMBAH AKUN ADMIN BARU                             -->
        <!-- ========================================================= -->
        <section id="tab-admin" class="tab-panel hidden">
            <div class="max-w-xl bg-white rounded-3xl border border-gray-200 p-6 sm:p-8 shadow-sm">
                <h2 class="text-lg font-black text-[#800020] mb-1">Tambah Akun Admin Baru</h2>
                <p class="text-xs text-gray-500 mb-6">Akun ini langsung memiliki akses penuh ke halaman Admin Panel.</p>

                <form method="POST" class="space-y-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="tambah_admin">
                    <div>
                        <label class="block text-xs font-extrabold uppercase text-gray-700 mb-1.5">Nama Lengkap *</label>
                        <input type="text" name="new_nama" required placeholder="cth: Admin Kantin 2" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase text-gray-700 mb-1.5">Email Login *</label>
                        <input type="email" name="new_email" required placeholder="cth: admin2@gmail.com" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase text-gray-700 mb-1.5">No WhatsApp</label>
                        <input type="text" name="new_no_hp" placeholder="0812..." class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase text-gray-700 mb-1.5">Password *</label>
                        <input type="password" name="new_password" required placeholder="Minimal 8 karakter (huruf besar, kecil, angka)" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-[#800020]">
                    </div>
                    <button type="submit" class="w-full bg-[#800020] hover:bg-black text-[#ffd700] font-black py-3.5 rounded-xl transition shadow-md">
                        Simpan Akun Admin
                    </button>
                </form>
            </div>
        </section>

    </main>

    <!-- MODAL PERBESAR FOTO KTP / QRIS -->
    <div id="imgModal" onclick="this.classList.add('hidden')" class="fixed inset-0 bg-black/80 z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-4 space-y-3" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between">
                <h3 id="imgModalTitle" class="font-black text-sm text-[#800020]">Preview Dokumen</h3>
                <button onclick="document.getElementById('imgModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-gray-100 font-black text-gray-600">&times;</button>
            </div>
            <img id="imgModalSrc" src="" alt="Dokumen" class="w-full max-h-[75vh] object-contain rounded-2xl bg-gray-100">
        </div>
    </div>

    <!-- MODAL UPDATE DATA AKUN & TOKO -->
    <div id="editModal" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-xl space-y-5 my-8">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="text-lg font-black text-[#800020]">Update Data Akun & Toko</h3>
                <button type="button" onclick="closeEditModal()" class="w-8 h-8 rounded-full bg-gray-100 font-black text-gray-600">&times;</button>
            </div>

            <form method="POST" class="space-y-4">
                    <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="update_user">
                <input type="hidden" name="edit_userid" id="edit_userid">
                <input type="hidden" name="edit_storeid" id="edit_storeid">

                <div>
                    <label class="block text-xs font-extrabold text-gray-600 uppercase mb-1">Nama Lengkap *</label>
                    <input type="text" name="edit_nama" id="edit_nama" required class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-extrabold text-gray-600 uppercase mb-1">Email *</label>
                        <input type="email" name="edit_email" id="edit_email" required class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-gray-600 uppercase mb-1">No HP</label>
                        <input type="text" name="edit_no_hp" id="edit_no_hp" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-extrabold text-gray-600 uppercase mb-1">Role Akun</label>
                        <select name="edit_role" id="edit_role" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm bg-white font-bold">
                            <option value="pembeli">Pembeli</option>
                            <option value="penjual">Penjual</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-gray-600 uppercase mb-1">Reset Password (Opsional)</label>
                        <input type="text" name="edit_password" placeholder="Kosongkan jika tetap" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div id="editStoreSection" class="hidden pt-3 border-t border-gray-100 space-y-3">
                    <p class="text-xs font-black text-[#800020] uppercase">Data Toko Terhubung</p>
                    <div>
                        <label class="block text-xs font-extrabold text-gray-600 uppercase mb-1">Nama Toko</label>
                        <input type="text" name="edit_nama_toko" id="edit_nama_toko" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-gray-600 uppercase mb-1">Status Verifikasi Toko</label>
                        <select name="edit_status_verifikasi" id="edit_status_verifikasi" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm bg-white font-bold">
                            <option value="menunggu">Menunggu</option>
                            <option value="disetujui">Disetujui</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                </div>

                <div class="flex gap-3 pt-3">
                    <button type="button" onclick="closeEditModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 rounded-xl text-xs">Batal</button>
                    <button type="submit" class="flex-1 bg-[#800020] hover:bg-black text-[#ffd700] font-black py-3 rounded-xl text-xs shadow">Simpan ke Database</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(name) {
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
            document.getElementById('tab-' + name).classList.remove('hidden');

            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('bg-[#800020]', 'text-[#ffd700]', 'font-black');
                b.classList.add('text-gray-600', 'font-bold');
            });
            const activeBtn = document.getElementById('tab-btn-' + name);
            activeBtn.classList.add('bg-[#800020]', 'text-[#ffd700]', 'font-black');
            activeBtn.classList.remove('text-gray-600', 'font-bold');

            if (history.replaceState) {
                history.replaceState(null, '', '#' + name);
            }
        }

        // Izinkan link langsung ke tab, misal admin.php#laporan
        const tabAwal = (location.hash || '').replace('#', '');
        if (tabAwal && document.getElementById('tab-' + tabAwal)) {
            switchTab(tabAwal);
        }

        function openImgModal(src, title) {
            document.getElementById('imgModalSrc').src = src;
            document.getElementById('imgModalTitle').textContent = title;
            document.getElementById('imgModal').classList.remove('hidden');
        }

        function openEditModal(u) {
            document.getElementById('edit_userid').value = u.userid;
            document.getElementById('edit_nama').value = u.nama_lengkap || '';
            document.getElementById('edit_email').value = u.email || '';
            document.getElementById('edit_no_hp').value = u.no_hp || '';
            document.getElementById('edit_role').value = (u.role || 'pembeli').toLowerCase();

            const storeSec = document.getElementById('editStoreSection');
            if (u.storeid) {
                storeSec.classList.remove('hidden');
                document.getElementById('edit_storeid').value = u.storeid;
                document.getElementById('edit_nama_toko').value = u.nama_toko || '';
                document.getElementById('edit_status_verifikasi').value = u.status_verifikasi || 'menunggu';
            } else {
                storeSec.classList.add('hidden');
                document.getElementById('edit_storeid').value = '';
            }

            document.getElementById('editModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        function filterUsers() {
            const q = document.getElementById('searchUser').value.toLowerCase();
            document.querySelectorAll('.user-row').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        }
    </script>
</body>
</html>
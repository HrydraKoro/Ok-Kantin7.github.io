<?php
/**
 * Smoke test keamanan & integritas OK-KANTIN7.
 * Jalankan dari root proyek: php tools/security_smoke_test.php
 */

require_once __DIR__ . '/../session_boot.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../rate_limit.php';
require_once __DIR__ . '/../password_policy.php';

$pass = 0;
$fail = 0;

function check(string $label, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS  {$label}\n";
    } else {
        $fail++;
        echo "FAIL  {$label}\n";
    }
}

function source_contains(string $file, string $needle): bool
{
    $path = __DIR__ . '/../' . $file;
    return is_file($path) && str_contains((string)file_get_contents($path), $needle);
}

function source_missing(string $file, string $needle): bool
{
    $path = __DIR__ . '/../' . $file;
    return is_file($path) && !str_contains((string)file_get_contents($path), $needle);
}

// ---------------------------------------------------------------------------
// 1. CSRF
// ---------------------------------------------------------------------------
$token = csrf_token();
check('CSRF token dibuat', strlen($token) === 64);
check('CSRF field berisi token', str_contains(csrf_field(), $token));

$_POST['csrf_token'] = $token;
check('CSRF token benar diterima', csrf_verify());

$_POST['csrf_token'] = 'token-salah';
check('CSRF token salah ditolak', !csrf_verify());

unset($_POST['csrf_token']);
check('CSRF token kosong ditolak', !csrf_verify());

// ---------------------------------------------------------------------------
// 2. Rate limit berbasis database
// ---------------------------------------------------------------------------
$rateId = 'smoke_' . bin2hex(random_bytes(4));
check('Rate limit awal tidak aktif', !rl_too_many('smoke', $rateId, 3, 60));
for ($i = 0; $i < 3; $i++) {
    rl_hit('smoke', $rateId, 60, 3);
}
check('Rate limit aktif setelah batas', rl_too_many('smoke', $rateId, 3, 60));
rl_clear('smoke', $rateId);
check('Rate limit bisa dibersihkan', !rl_too_many('smoke', $rateId, 3, 60));

// ---------------------------------------------------------------------------
// 3. Koneksi & konfigurasi environment
// ---------------------------------------------------------------------------
check('Koneksi database tersedia', $conn instanceof PDO);
check('DB_HOST terbaca dari environment', env_get('DB_HOST') !== '');
check('APP_ENV memiliki nilai default aman', in_array(env_get('APP_ENV', 'production'), ['local', 'production'], true));

// ---------------------------------------------------------------------------
// 4. Password
// ---------------------------------------------------------------------------
$hash = password_hash('Abcdef12', PASSWORD_DEFAULT);
check('Password hash dapat diverifikasi', password_verify('Abcdef12', $hash));
check('Password salah tidak cocok', !password_verify('abcdef12', $hash));
check('Policy menerima Abcdef12', password_is_strong('Abcdef12'));
check('Policy menolak tanpa huruf besar', !password_is_strong('abcdef12'));
check('Policy menolak tanpa huruf kecil', !password_is_strong('ABCDEF12'));
check('Policy menolak tanpa angka', !password_is_strong('Abcdefgh'));
check('Policy menolak terlalu pendek', !password_is_strong('Ab1'));

// ---------------------------------------------------------------------------
// 5. Struktur database
// ---------------------------------------------------------------------------
$expectedTables = [
    'users', 'stores', 'categories', 'products', 'product_images',
    'orders', 'order_items', 'payments', 'messages', 'message_reactions',
    'reviews', 'review_replies', 'review_likes', 'wishlist',
    'reports', 'report_photos', 'login_attempts',
];
$tables = $conn->query("
    SELECT table_name FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'
")->fetchAll(PDO::FETCH_COLUMN);
$missingTables = array_values(array_diff($expectedTables, $tables));
check('Semua tabel utama tersedia', $missingTables === []);

$fkCount = (int)$conn->query("
    SELECT COUNT(*) FROM information_schema.table_constraints
    WHERE constraint_schema = DATABASE() AND constraint_type = 'FOREIGN KEY'
")->fetchColumn();
check('Foreign key tersedia', $fkCount > 0);

$indexes = $conn->query("
    SELECT DISTINCT index_name FROM information_schema.statistics WHERE table_schema = DATABASE()
")->fetchAll(PDO::FETCH_COLUMN);
$expectedIndexes = [
    'idx_products_store_status',
    'idx_orders_user_status',
    'idx_messages_pair',
    'idx_stores_status_verifikasi',
    'idx_login_attempts_lookup',
];
$missingIndexes = array_values(array_diff($expectedIndexes, $indexes));
check('Index performa utama tersedia', $missingIndexes === []);

$sessionVersion = (int)$conn->query("
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'session_version'
")->fetchColumn();
check('Kolom users.session_version tersedia', $sessionVersion === 1);

$loginAttempts = (int)$conn->query("
    SELECT COUNT(*) FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'login_attempts'
")->fetchColumn();
check('Tabel login_attempts tersedia', $loginAttempts === 1);

// ---------------------------------------------------------------------------
// 6. Regresi kode keamanan penting
// ---------------------------------------------------------------------------
check('Login memakai session_regenerate_id', source_contains('Login.php', 'session_regenerate_id(true)'));
check('Login memakai password_verify', source_contains('Login.php', 'password_verify('));
check('Checkout memakai update stok bersyarat', source_contains('mulaiberjalan.php', 'AND stok >= ?'));
check('Pesanan final tidak bisa diaktifkan lagi', source_contains('detailpenjualan.php', "in_array(\$oldStatus, ['dibatalkan', 'selesai'], true)"));
check('Reset password memakai hash token', source_contains('minta_reset.php', "hash('sha256', \$token)"));
check('Reset password menaikkan session_version', source_contains('reset_password.php', 'session_version = COALESCE(session_version, 0) + 1'));
check('Upload memakai nama file acak', source_contains('upload_helper.php', 'random_bytes(8)'));
check('Upload memvalidasi MIME asli', source_contains('upload_helper.php', 'finfo_file('));
check('Upload memvalidasi isi gambar', source_contains('upload_helper.php', 'getimagesize('));
check('Upload memakai whitelist ekstensi', source_contains('upload_helper.php', "'webp' => 'image/webp'"));
check('Password wajib huruf besar/kecil/angka', source_contains('password_policy.php', 'preg_match'));
check('Pesan mengambil identitas dari sesi', source_contains('ambilpesan.php', 'Identitas pembaca selalu diambil dari sesi'));
check('Kirim pesan memakai identitas sesi', source_contains('kirimpesan.php', "\$_SESSION['userid']"));
check('Admin memakai SameSite Strict', source_contains('session_boot.php', "'Strict'"));
check('Cookie session HttpOnly', source_contains('session_boot.php', "'httponly' => true"));
check('Admin memeriksa session_version', source_contains('admin.php', 'session_version'));
check('Rate limit memakai tabel database', source_contains('rate_limit.php', 'login_attempts'));
check('Reset token tidak dicatat di produksi', source_contains('minta_reset.php', "env_get('APP_ENV', 'production')"));
check('Logout POST mewajibkan CSRF', source_contains('logout.php', 'csrf_require()'));
check('IDOR user1 dihapus dari ambilpesan', source_missing('ambilpesan.php', "\$_GET['user1']") && source_missing('ambilpesan.php', "\$_POST['user1']"));

// ---------------------------------------------------------------------------
// 7. Proteksi file & upload
// ---------------------------------------------------------------------------
check('.env diabaikan git', source_contains('.gitignore', '.env'));
check('.htaccess memblokir file sensitif', source_contains('.htaccess', '.env') && source_contains('.htaccess', '.sql'));
check('Folder upload punya .htaccess', is_file(__DIR__ . '/../uploads/.htaccess'));
check('Uploads tidak mengeksekusi PHP', source_contains('uploads/.htaccess', 'Require all denied'));
check('Folder chat punya .htaccess', is_file(__DIR__ . '/../uploads/chat/.htaccess'));
check('Folder produk punya .htaccess', is_file(__DIR__ . '/../uploads/produk/.htaccess'));
check('Folder verifikasi punya .htaccess', is_file(__DIR__ . '/../uploads/verifikasi/.htaccess'));

// ---------------------------------------------------------------------------
// 8. Navigasi, konten, dan dokumentasi
// ---------------------------------------------------------------------------
$publicPages = ['Home.php', 'landing.php', 'About.php', 'bantuan.php', 'dokumentasi.php'];
$deadLinks = 0;
$brokenFiles = [];
foreach ($publicPages as $page) {
    $path = __DIR__ . '/../' . $page;
    if (!is_file($path)) {
        $brokenFiles[] = $page;
        continue;
    }
    $html = (string)file_get_contents($path);
    $deadLinks += substr_count($html, 'href="#"');
    preg_match_all('/href="([^"]+\.php)(?:[?#][^"]*)?"/', $html, $m);
    foreach ($m[1] as $target) {
        if (!is_file(__DIR__ . '/../' . $target)) {
            $brokenFiles[] = $page . ' -> ' . $target;
        }
    }
}
check('Tidak ada link mati href="#" di halaman publik', $deadLinks === 0);
check('Semua link .php halaman publik valid', $brokenFiles === []);

check('Halaman dokumentasi tersedia', is_file(__DIR__ . '/../dokumentasi.php'));
check('Dokumentasi memuat aspek Persiapan', source_contains('dokumentasi.php', 'Persiapan'));
check('Dokumentasi memuat Struktur Database', source_contains('dokumentasi.php', 'Struktur Database'));
check('Dokumentasi memuat Menu Navigasi', source_contains('dokumentasi.php', 'Menu Navigasi'));
check('Dokumentasi memuat Content', source_contains('dokumentasi.php', 'Content'));
check('Dokumentasi memuat Desain', source_contains('dokumentasi.php', 'Desain'));
check('Dokumentasi memuat Kombinasi Warna', source_contains('dokumentasi.php', 'Kombinasi Warna'));
check('Dokumentasi memuat Aplikasi Berjalan', source_contains('dokumentasi.php', 'Aplikasi Berjalan'));
check('Dokumentasi memuat Penyajian', source_contains('dokumentasi.php', 'Penyajian'));
check('Palet maroon & gold konsisten', source_contains('dokumentasi.php', '#800020') && source_contains('dokumentasi.php', '#ffd700'));
check('About memuat Tentang Proyek', source_contains('About.php', 'Tentang Proyek'));
check('README tersedia', is_file(__DIR__ . '/../README.md'));
check('Dokumen database tersedia', is_file(__DIR__ . '/../docs/DATABASE.md'));
check('Dokumen persiapan tersedia', is_file(__DIR__ . '/../docs/PERSIAPAN.md'));
check('Panduan presentasi tersedia', is_file(__DIR__ . '/../docs/PANDUAN_PRESENTASI.md'));

// ---------------------------------------------------------------------------
// Ringkasan
// ---------------------------------------------------------------------------
echo "\nHasil: {$pass} lulus, {$fail} gagal.\n";
exit($fail === 0 ? 0 : 1);

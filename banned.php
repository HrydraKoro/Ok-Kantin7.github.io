<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
define('SKIP_BAN_CHECK', true);
require_once __DIR__ . '/koneksi.php';

$uid = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
if ($uid <= 0) {
    header('Location: Login.php');
    exit;
}

$stmt = $conn->prepare("SELECT nama_lengkap, COALESCE(is_banned, FALSE) AS is_banned, banned_reason, banned_at FROM users WHERE userid = ? LIMIT 1");
$stmt->execute([$uid]);
$user = $stmt->fetch();

if (!$user || empty($user['is_banned'])) {
    header('Location: Home.php');
    exit;
}

function banned_e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

$alasan = trim((string)($user['banned_reason'] ?? ''));
$tanggal = !empty($user['banned_at']) ? date('d M Y, H:i', strtotime($user['banned_at'])) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Diblokir | OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <?php include __DIR__ . '/animasi-head.php'; ?>
    <style>body { font-family: "Plus Jakarta Sans", sans-serif; background: #fdfbf7; }</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6">

    <div class="w-full max-w-md anim-fade-up">
        <a href="Home.php" data-back class="inline-flex items-center gap-1 text-xs font-bold mb-3 transition hover:underline" style="color:#800020;" aria-label="Kembali">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
        <div class="bg-white rounded-[32px] border border-red-200 shadow-xl shadow-red-900/5 p-7 sm:p-9 text-center">
            <div class="w-20 h-20 rounded-full bg-red-50 text-red-600 flex items-center justify-center mx-auto mb-5">
                <svg width="38" height="38" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" d="M5.6 5.6l12.8 12.8"/>
                </svg>
            </div>

            <p class="text-[10px] font-black uppercase tracking-[0.2em] text-red-500">Akun Diblokir</p>
            <h1 class="text-xl sm:text-2xl font-black text-gray-900 mt-1">Hai, <?= banned_e($user['nama_lengkap']) ?></h1>
            <p class="text-sm text-gray-600 mt-3 leading-relaxed">
                Akunmu sementara tidak bisa digunakan karena ada laporan yang ditindaklanjuti admin.
                Kamu tidak dapat berbelanja, mengirim pesan, atau mengakses fitur lain sampai blokir dicabut.
            </p>

            <?php if ($alasan !== ''): ?>
                <div class="mt-5 text-left bg-red-50 border border-red-200 rounded-2xl p-4">
                    <p class="text-[10px] font-black uppercase tracking-wide text-red-500 mb-1">Alasan dari Admin</p>
                    <p class="text-sm font-bold text-red-800 break-words whitespace-pre-line"><?= banned_e($alasan) ?></p>
                    <?php if ($tanggal !== ''): ?>
                        <p class="text-[11px] font-semibold text-red-400 mt-2">Diblokir sejak <?= banned_e($tanggal) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="mt-6 bg-[#ffd700]/15 border border-[#ffd700]/60 rounded-2xl p-4 text-left">
                <p class="text-xs font-black text-[#800020]">Merasa ini sebuah kekeliruan?</p>
                <p class="text-xs text-[#6f5a00] font-semibold mt-1 leading-relaxed">
                    Hubungi admin atau guru pengelola kantin di sekolah. Sebutkan nama akunmu dan jelaskan kronologinya
                    agar admin bisa memeriksa ulang laporan.
                </p>
            </div>

            <form action="logout.php" method="POST" class="mt-6">
                <?= csrf_field() ?>
                <button type="submit" class="w-full bg-[#800020] hover:bg-black text-[#ffd700] font-black text-sm py-3.5 rounded-2xl transition shadow-md">
                    Keluar dari Akun
                </button>
            </form>
        </div>
        <p class="text-center text-[11px] font-bold text-gray-400 mt-4">OK-KANTIN7 · Jajan Tanpa Antre</p>
    </div>

</body>
</html>

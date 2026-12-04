<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/theme.php';

// Nomor WA admin (opsional): isi manual jika admin belum punya akun / no HP di database.
// Contoh: '6281234567890' (pakai kode negara, tanpa +, spasi, atau strip). Kosongkan = tombol WA ikut nomor admin.
$waManual = '6285766261498';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$myId = (int)$_SESSION['userid'];

// Cari admin utama (akun pertama ber-role admin)
$admin = null;
$qa = $conn->query("SELECT userid, nama_lengkap, no_hp FROM users WHERE role = 'admin' ORDER BY userid ASC LIMIT 1");
if ($qa) $admin = $qa->fetch();

$adminId = $admin ? (int)$admin['userid'] : 0;
$adminNama = $admin ? $admin['nama_lengkap'] : 'Admin Utama';

// Nomor WA: manual dulu, kalau kosong pakai no HP admin
function waKeFormat($no) {
    $d = preg_replace('/\D+/', '', (string)$no);
    if (str_starts_with($d, '08')) $d = '62' . substr($d, 1);
    return $d;
}
$waNumber = $waManual !== '' ? waKeFormat($waManual) : ($admin && !empty($admin['no_hp']) ? waKeFormat($admin['no_hp']) : '');
$waLink = $waNumber !== '' ? 'https://wa.me/' . $waNumber . '?text=' . urlencode('Halo Admin OK-KANTIN7, saya butuh bantuan.') : '';

// Riwayat chat dengan admin (dari database)
$riwayat = [];
if ($adminId > 0) {
    $s = $conn->prepare("SELECT m.*, u.nama_lengkap FROM messages m JOIN users u ON u.userid = m.pengirim_id WHERE ((m.pengirim_id = ? AND m.penerima_id = ?) OR (m.pengirim_id = ? AND m.penerima_id = ?)) ORDER BY m.waktu ASC LIMIT 200");
    $s->execute([$myId, $adminId, $adminId, $myId]);
    while ($r = $s->fetch()) $riwayat[] = $r;
    // Tandai dibaca
    $t = $conn->prepare("UPDATE messages SET status_baca = TRUE WHERE penerima_id = ? AND pengirim_id = ?");
    $t->execute([$myId, $adminId]);
}
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Admin | OK-KANTIN7</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <?php ok_theme_script(); ?>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        html.dark body { background: #1a1818; }
        html.dark .bg-white { background: #1c1817; border-color: rgba(255,255,255,0.1); }
        html.dark .text-gray-900 { color: #fdfaf7; }
        html.dark .text-gray-700 { color: #d9d2ce; }
        html.dark .text-gray-600 { color: #b3aca8; }
        html.dark .border-black\/10 { border-color: rgba(255,255,255,0.1); }
        html.dark .bg-black\/5 { background: #0f0e0d; }
    </style>
    <script src="theme.js?v=1" defer></script>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-black/5 min-h-screen">
    <!-- Header -->
    <header class="text-white shadow h-16 flex items-center px-4 sm:px-6 gap-3 sm:gap-4 z-10 shrink-0 mb-8" style="background-color:#800020;">
        <span class="shrink-0"><?php include __DIR__ . '/site_logo.php'; echo site_logo_img(); ?></span>
        <h1 class="text-base sm:text-xl font-bold truncate whitespace-nowrap min-w-0" style="color:#ffd700;">OK-KANTIN7 <span class="text-white font-medium">Chat Admin</span></h1>
        <a href="bantuan.php" data-back class="ml-auto w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center transition-colors" title="Kembali" aria-label="Kembali">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="m15 18-6-6 6-6"/></svg>
        </a>
    </header>

    <div class="max-w-2xl mx-auto px-4 space-y-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-black/10">
            <div class="flex items-center gap-3 mt-3">
                <span class="w-11 h-11 rounded-2xl flex items-center justify-center font-extrabold text-lg" style="background-color:#800020;color:#ffd700;">A</span>
                <div>
                    <h1 class="text-xl font-extrabold text-black">Chat Admin Utama</h1>
                    <p class="text-xs text-black/50">Jalur khusus — bukan chat penjual/toko</p>
                </div>
            </div>

            <?php if ($waLink !== ''): ?>
            <a href="<?= $e($waLink) ?>" target="_blank" rel="noopener" class="mt-5 flex items-center justify-between p-4 rounded-2xl bg-black text-white hover:opacity-90 transition">
                <span class="flex items-center gap-3">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="#25D366"><path d="M17.5 14.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.9 1.22 3.1.15.2 2.1 3.2 5.1 4.49.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.08 1.76-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35M12.05 21.79h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.88 9.9-9.88a9.83 9.83 0 0 1 9.88 9.89c0 5.45-4.44 9.88-9.89 9.88m8.42-18.3A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.9 11.9 0 0 0 5.68 1.45h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.16-3.47-8.41"/></svg>
                    <span><strong class="text-sm">Lanjut ke WhatsApp Admin</strong><br><span class="text-xs text-white/60">Fast respon di jam sekolah</span></span>
                </span>
                <span aria-hidden="true">&rarr;</span>
            </a>
            <?php endif; ?>

            <?php if ($adminId > 0): ?>
            <div class="mt-5 border border-black/10 rounded-2xl overflow-hidden">
                <div class="px-4 py-3 flex items-center gap-2.5" style="background-color:#800020;">
                    <span class="w-9 h-9 rounded-full bg-[#ffd700] text-[#800020] flex items-center justify-center font-extrabold"><?= $e(strtoupper(substr($adminNama, 0, 1))) ?></span>
                    <div>
                        <p class="text-sm font-bold text-white"><?= $e($adminNama) ?></p>
                        <p class="text-[11px] text-[#ffd700]">● Online — admin utama</p>
                    </div>
                </div>
                <div id="boxAdmin" class="h-64 overflow-y-auto p-4 space-y-2 bg-black/5 text-sm">
                    <?php if (empty($riwayat)): ?>
                        <p class="text-black/40 text-sm">Belum ada pesan. Sapa admin di bawah 👇</p>
                    <?php else: foreach ($riwayat as $m): $saya = ((int)$m['pengirim_id'] === $myId); ?>
                        <div class="<?= $saya ? 'ml-auto text-white' : 'mr-auto bg-white border border-black/10' ?> px-3 py-2 rounded-2xl max-w-[80%] w-fit shadow-sm" <?= $saya ? 'style="background-color:#800020;"' : '' ?>>
                            <?= $m['gambar'] ? '<img src="' . $e($m['gambar']) . '" class="w-full max-w-[200px] rounded-lg mb-2 object-cover" alt="Foto">' : '' ?>
                            <?= nl2br($e($m['isi_pesan'])) ?>
                            <span class="block text-[10px] mt-1 text-right <?= $saya ? 'text-white/70' : 'text-black/40' ?>"><?= $e(date('H:i', strtotime($m['waktu']))) ?></span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
                <form id="formAdmin" class="flex gap-2 p-3 border-t border-black/10 bg-white">
                    <input id="inAdmin" class="flex-1 px-3 py-2 rounded-xl border border-black/10 text-sm outline-none focus:border-[#800020]" placeholder="Tulis pesan ke admin..." autocomplete="off">
                    <button class="text-sm font-bold px-5 py-2 rounded-xl transition hover:opacity-90" style="background-color:#800020;color:#ffd700;">Kirim</button>
                </form>
            </div>
            <?php else: ?>
            <div class="mt-5 px-4 py-4 rounded-2xl text-sm bg-[#ffd700]/20 text-black border border-[#800020]">
                Akun <strong>admin utama</strong> belum terdaftar di database, jadi ruang chat admin belum aktif.
                <?= $waLink !== '' ? 'Sementara pakai tombol WhatsApp di atas.' : 'Minta ketua kelompok mendaftarkan 1 akun admin (role = admin) + nomor WA, atau isi <code>$waManual</code> di file ini.' ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($adminId > 0): ?>
    <script>
        const boxAdmin = document.getElementById('boxAdmin');
        const formAdmin = document.getElementById('formAdmin');
        const inAdmin = document.getElementById('inAdmin');
        const adminId = <?= (int)$adminId ?>;
        boxAdmin.scrollTop = boxAdmin.scrollHeight;

        let lastAdminSignature = '';

        async function muatAdmin() {
            try {
                const res = await fetch(`ambilpesan.php?user1=<?= (int)$myId ?>&user2=${adminId}`, { cache: 'no-store' });
                const teks = await res.text();
                if (teks === lastAdminSignature) return;
                const uj = teks.lastIndexOf(']');
                const data = JSON.parse(uj === -1 ? teks : teks.slice(0, uj + 1));
                lastAdminSignature = teks;
                const nempel = boxAdmin.scrollHeight - boxAdmin.clientHeight <= boxAdmin.scrollTop + 10;
                boxAdmin.innerHTML = data.length ? '' : '<p class="text-black/40 text-sm">Belum ada pesan. Sapa admin di bawah 👇</p>';
                data.forEach(m => {
                    const saya = m.pengirim_id == <?= (int)$myId ?>;
                    const d = document.createElement('div');
                    d.className = (saya ? 'ml-auto text-white' : 'mr-auto bg-white border border-black/10') + ' px-3 py-2 rounded-2xl max-w-[80%] w-fit shadow-sm';
                    if (saya) d.style.backgroundColor = '#800020';
                    d.textContent = m.isi_pesan || '';
                    boxAdmin.appendChild(d);
                });
                if (nempel) boxAdmin.scrollTop = boxAdmin.scrollHeight;
            } catch (e) {}
        }

        formAdmin.addEventListener('submit', async (e) => {
            e.preventDefault();
            const t = inAdmin.value.trim();
            if (!t) return;
            const fd = new FormData();
            fd.append('penerima_id', adminId);
            fd.append('isi_pesan', t);
            inAdmin.value = '';
            await fetch('kirimpesan.php', {
                method: 'POST',
                body: fd,
                headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' }
            });
            muatAdmin();
        });
        setInterval(() => {
            if (!document.hidden) muatAdmin();
        }, 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) muatAdmin();
        });
    </script>
    <?php endif; ?>
</body>
</html>

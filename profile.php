<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// Wajib login
if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];

// Ambil data user dari database (PDO)
$user = null;
if (isset($conn)) {
    try {
        $stmt = $conn->prepare("SELECT nama_lengkap, username, email, no_hp, alamat, foto_profil, role, tanggal_daftar FROM users WHERE userid = ? LIMIT 1");
        $stmt->execute([$userid]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $ex) { // Menggunakan $ex agar tidak bentrok dengan $e
        $user = null;
    }
}

// Fallback data
$nama      = $user['nama_lengkap'] ?? $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$username  = $user['username']     ?? $_SESSION['username'] ?? '-';
$email     = $user['email']        ?? $_SESSION['email'] ?? '-';
$role      = $user['role']         ?? $_SESSION['role'] ?? '-';
$no_hp     = $user['no_hp']        ?? '-';
$alamat    = $user['alamat']       ?? '-';
$foto      = $user['foto_profil']  ?? '';
$daftar    = $user['tanggal_daftar'] ?? null;
$bergabung = $daftar ? date('d M Y', strtotime($daftar)) : '-';

// Refresh session
$_SESSION['nama']         = $nama;
$_SESSION['nama_lengkap'] = $nama;
$_SESSION['username']     = $username;
$_SESSION['email']        = $email;
$_SESSION['role']         = $role;

// Helper sanitasi HTML
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$inisial = strtoupper(substr($nama, 0, 1));

// Hitung pesan belum dibaca
$unread = 0;
if (isset($conn)) {
    try {
        $uq = $conn->prepare("SELECT COUNT(*) AS c FROM messages WHERE penerima_id = ? AND dibaca = 0");
        $uq->execute([$userid]);
        $row = $uq->fetch(PDO::FETCH_ASSOC);
        $unread = $row ? (int)$row['c'] : 0;
    } catch (PDOException $ex) { // Menggunakan $ex agar tidak bentrok dengan $e
        $unread = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .cover-pattern {
            background-image: radial-gradient(rgba(255,255,255,.22) 1.5px, transparent 1.5px);
            background-size: 18px 18px;
        }
        .row-data { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid rgba(0,0,0,.08); font-size: 14px; }
        .row-data:last-child { border-bottom: 0; }
        .row-data strong { text-align: right; max-width: 60%; overflow-wrap: anywhere; }
    </style>
</head>
<body class="bg-black/5 text-black min-h-screen">

    <!-- TOP NAVBAR -->
    <header class="bg-[#800020] text-white sticky top-0 z-40 shadow">
        <div class="max-w-6xl mx-auto px-4 py-2.5 flex items-center justify-between gap-3">
            <a href="Home.php" class="font-extrabold text-lg tracking-tight">Skajumart</a>
            <div class="flex items-center gap-4">
                <a href="chat.php" title="Chat" class="relative hover:bg-white/15 p-2 rounded-full transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    <span id="badgeChat" class="<?= $unread > 0 ? 'flex' : 'hidden' ?> absolute -top-0.5 -right-0.5 bg-red-500 text-[10px] min-w-4 h-4 px-1 rounded-full items-center justify-center font-bold"><?= $unread > 9 ? '9+' : (int)$unread ?></span>
                </a>
                <a href="#" title="Notifikasi" class="hover:bg-white/15 p-2 rounded-full transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                </a>
                <a href="mulaiberjalan.php" title="Keranjang" class="hover:bg-white/15 p-2 rounded-full transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                </a>
                <a href="mulai_jualan.php" class="hidden sm:flex items-center gap-2 bg-white/15 hover:bg-white/25 border border-white/40 px-3 py-1.5 rounded-lg text-sm font-semibold transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/></svg>
                    Mulai Jualan
                </a>
                <div class="flex items-center gap-2 pl-1">
                    <?php if ($foto !== ''): ?>
                        <img src="<?= $e($foto) ?>" class="w-8 h-8 rounded-full object-cover border-2 border-white/70" alt="Foto profil">
                    <?php else: ?>
                        <div class="w-8 h-8 rounded-full bg-white text-[#800020] flex items-center justify-center font-extrabold text-sm"><?= $e($inisial) ?></div>
                    <?php endif; ?>
                    <span class="text-sm font-semibold hidden md:block"><?= $e($nama) ?></span>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- SIDEBAR KIRI -->
            <div class="lg:col-span-4 space-y-4">

                <!-- Card Profil + cover -->
                <div class="bg-white rounded-3xl shadow-md border border-black/10 overflow-hidden">
                    <div class="cover-pattern bg-gradient-to-br from-[#800020] to-black h-24"></div>
                    <div class="px-6 pb-6">
                        <div class="-mt-8 mb-3">
                            <?php if ($foto !== ''): ?>
                                <img src="<?= $e($foto) ?>" class="w-16 h-16 rounded-full object-cover border-4 border-white shadow" alt="Foto profil">
                            <?php else: ?>
                                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-[#800020] to-black text-white flex items-center justify-center text-2xl font-extrabold border-4 border-white shadow"><?= $e($inisial) ?></div>
                            <?php endif; ?>
                        </div>
                        <h2 class="font-bold text-lg leading-tight"><?= $e($nama) ?></h2>
                        <p class="text-xs text-black/50 mt-0.5"><?= $e($email) ?></p>
                        <div class="flex items-center gap-2 mt-3">
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-[#ffd700] text-[#800020] uppercase tracking-wide">@<?= $e($username) ?></span>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-black text-white uppercase tracking-wide"><?= $e($role) ?></span>
                        </div>
                        <p class="text-[11px] text-black/40 mt-3">Bergabung sejak <?= $e($bergabung) ?></p>
                    </div>
                </div>

                <!-- Menu Navigasi -->
                <div class="bg-white rounded-3xl p-4 shadow-sm border border-black/10">
                    <span class="text-xs font-bold text-black/40 uppercase tracking-wider px-3 mb-2 block">Menu Navigasi</span>
                    <nav class="space-y-1">
                        <a href="profile.php" class="flex items-center justify-between px-3 py-3 rounded-2xl bg-[#ffd700]/25 text-[#800020] font-semibold text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Akun Saya
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                        <a href="editprofile.php" class="flex items-center justify-between px-3 py-3 rounded-2xl text-black/60 hover:bg-black/5 transition font-medium text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                Edit Profile
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-black/30"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                        <a href="chat_admin.php" class="flex items-center justify-between px-3 py-3 rounded-2xl text-black/60 hover:bg-black/5 transition font-medium text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Zm0 0a9 9 0 0 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M21 16v2a4 4 0 0 1-4 4h-5"/></svg>
                                Chat Admin
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-black/30"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                        <a href="Home.php" class="flex items-center justify-between px-3 py-3 rounded-2xl text-black/60 hover:bg-black/5 transition font-medium text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                Home
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-black/30"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                        <a href="logout.php" class="flex items-center justify-between px-3 py-3 rounded-2xl text-black/60 hover:bg-black/5 transition font-medium text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
                                Ganti Akun / Login
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-black/30"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    </nav>
                </div>

            </div>

            <!-- KONTEN KANAN -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Data Akun (dari database) -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-black/10">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-black/40 uppercase tracking-wider">Data Akun</span>
                        <a href="editprofile.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#800020] hover:text-black bg-[#ffd700]/25 hover:bg-[#ffd700] px-3 py-1.5 rounded-xl transition">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                            Edit
                        </a>
                    </div>
                    <div class="text-sm">
                        <div class="row-data"><span class="text-black/50">Nama Lengkap</span><strong><?= $e($nama) ?></strong></div>
                        <div class="row-data"><span class="text-black/50">Username</span><strong>@<?= $e($username) ?></strong></div>
                        <div class="row-data"><span class="text-black/50">Email</span><strong><?= $e($email) ?></strong></div>
                        <div class="row-data"><span class="text-black/50">No HP</span><strong><?= $e($no_hp !== '' ? $no_hp : '-') ?></strong></div>
                        <div class="row-data"><span class="text-black/50">Alamat</span><strong><?= $e($alamat !== '' ? $alamat : '-') ?></strong></div>
                        <div class="row-data"><span class="text-black/50">Role</span><strong><?= $e($role) ?></strong></div>
                        <div class="row-data"><span class="text-black/50">Terdaftar</span><strong><?= $e($bergabung) ?></strong></div>
                    </div>
                </div>

                <!-- Pengaturan -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-black/10 space-y-3">
                    <span class="text-xs font-bold text-black/40 uppercase tracking-wider mb-2 block">Pengaturan & Fitur</span>

                    <a href="alamat.php" class="flex items-center justify-between p-3.5 rounded-2xl bg-black/5 hover:bg-[#ffd700]/30 transition group">
                        <span class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-red-100 text-red-500 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            </span>
                            <span class="text-sm font-semibold text-black/70 group-hover:text-[#800020] transition">Alamat Pengiriman</span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-black/40 group-hover:translate-x-1 transition-transform"><path d="m9 18 6-6-6-6"/></svg>
                    </a>

                    <a href="keamanan.php" class="flex items-center justify-between p-3.5 rounded-2xl bg-black/5 hover:bg-[#ffd700]/30 transition group">
                        <span class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-black text-[#ffd700] flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                            </span>
                            <span class="text-sm font-semibold text-black/70 group-hover:text-[#800020] transition">Keamanan & Password</span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-black/40 group-hover:translate-x-1 transition-transform"><path d="m9 18 6-6-6-6"/></svg>
                    </a>

                    <a href="bantuan.php" class="flex items-center justify-between p-3.5 rounded-2xl bg-black/5 hover:bg-[#ffd700]/30 transition group">
                        <span class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-[#ffd700] text-[#800020] flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
                            </span>
                            <span class="text-sm font-semibold text-black/70 group-hover:text-[#800020] transition">Pusat Bantuan</span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-black/40 group-hover:translate-x-1 transition-transform"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                </div>

            </div>

        </div>
    </div>

    <!-- TOAST NOTIFIKASI CHAT MASUK -->
    <div id="toastChat" class="hidden fixed bottom-5 right-5 w-[300px] bg-black text-white rounded-2xl shadow-2xl p-4 z-50 cursor-pointer">
        <p id="toastDari" class="text-xs font-bold text-[#ffd700]"></p>
        <p id="toastIsi" class="text-sm mt-1"></p>
        <p class="text-[11px] text-white/60 mt-2">Klik untuk membalas &rarr;</p>
    </div>

    <script>
        // --- Notifikasi chat masuk (cek tiap 5 detik) ---
        let idTerakhir = 0, pertama = true, bolehBunyi = false;
        const badge = document.getElementById('badgeChat');
        const toast = document.getElementById('toastChat');
        document.addEventListener('click', () => { bolehBunyi = true; }, { once: true });

        function bunyi() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const o = ctx.createOscillator(), g = ctx.createGain();
                o.connect(g); g.connect(ctx.destination);
                o.frequency.value = 880; o.type = 'sine';
                g.gain.setValueAtTime(0.12, ctx.currentTime);
                o.start(); o.stop(ctx.currentTime + 0.25);
            } catch (e) {}
        }

        async function cekNotif() {
            try {
                const res = await fetch('notif_chat.php');
                const teks = await res.text();
                const ujung = teks.lastIndexOf('}');
                const d = JSON.parse(ujung === -1 ? teks : teks.slice(0, ujung + 1));
                if (d.unread > 0) {
                    badge.textContent = d.unread > 9 ? '9+' : d.unread;
                    badge.classList.remove('hidden'); badge.classList.add('flex');
                    document.title = '(' + d.unread + ') Profil Saya | Skajumart';
                } else {
                    badge.classList.add('hidden'); badge.classList.remove('flex');
                    document.title = 'Profil Saya | Skajumart';
                }
                if (d.baru && d.baru.length) {
                    const maks = Math.max(...d.baru.map(m => m.msgid));
                    if (pertama) {
                        idTerakhir = maks;
                        pertama = false;
                    } else if (maks > idTerakhir) {
                        const m = d.baru.find(x => x.msgid === maks);
                        idTerakhir = maks;
                        document.getElementById('toastDari').textContent = m.dari_nama;
                        document.getElementById('toastIsi').textContent = m.isi_pesan || '(mengirim foto)';
                        toast.onclick = () => location.href = 'chat.php?user=' + m.dari_id;
                        toast.classList.remove('hidden');
                        if (bolehBunyi) bunyi();
                        clearTimeout(window._tst);
                        window._tst = setTimeout(() => toast.classList.add('hidden'), 6000);
                    }
                }
            } catch (e) {}
        }
        setInterval(cekNotif, 5000);
        cekNotif();
    </script>
</body>
</html>

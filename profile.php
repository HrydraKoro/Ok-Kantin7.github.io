<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// Wajib login: kalau belum ada sesi, kirim ke Login.php
if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];

// --- Ambil data terbaru langsung dari database ---
$user = null;
if (isset($conn) && !$conn->connect_error) {
    $stmt = $conn->prepare("SELECT nama_lengkap, username, email, no_hp, alamat, foto_profil, role, tanggal_daftar FROM users WHERE userid = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $userid);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }
}

// Fallback ke session kalau baris tidak ketemu di database
$nama     = $user['nama_lengkap'] ?? $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$username = $user['username']     ?? $_SESSION['username'] ?? '-';
$email    = $user['email']        ?? $_SESSION['email'] ?? '-';
$role     = $user['role']         ?? $_SESSION['role'] ?? '-';
$no_hp    = $user['no_hp']        ?? '-';
$alamat   = $user['alamat']       ?? '-';
$foto     = $user['foto_profil']  ?? '';
$daftar   = $user['tanggal_daftar'] ?? null;
$bergabung = $daftar ? date('d M Y', strtotime($daftar)) : '-';

// Segarkan session supaya halaman lain ikut terbaru
$_SESSION['nama'] = $nama;
$_SESSION['nama_lengkap'] = $nama;
$_SESSION['username'] = $username;
$_SESSION['email'] = $email;
$_SESSION['role'] = $role;

$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$inisial = strtoupper(substr($nama, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | Skajumart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .cover-pattern {
            background-image: radial-gradient(rgba(255,255,255,.22) 1.5px, transparent 1.5px);
            background-size: 18px 18px;
        }
        .row-data { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .row-data:last-child { border-bottom: 0; }
        .row-data strong { text-align: right; max-width: 60%; overflow-wrap: anywhere; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen">

    <!-- TOP NAVBAR -->
    <header class="bg-[#1f6feb] text-white sticky top-0 z-40 shadow">
        <div class="max-w-6xl mx-auto px-4 py-2.5 flex items-center justify-between gap-3">
            <a href="Home.php" class="font-extrabold text-lg tracking-tight">Skajumart</a>
            <div class="flex items-center gap-4">
                <button id="btnChat" title="Chat" class="relative hover:bg-white/15 p-2 rounded-full transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    <span class="absolute -top-0.5 -right-0.5 bg-red-500 text-[10px] w-4 h-4 rounded-full flex items-center justify-center font-bold">1</span>
                </button>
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
                        <div class="w-8 h-8 rounded-full bg-white text-[#1f6feb] flex items-center justify-center font-extrabold text-sm"><?= $e($inisial) ?></div>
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
                <div class="bg-white rounded-3xl shadow-md border border-gray-100 overflow-hidden">
                    <div class="cover-pattern bg-gradient-to-br from-orange-500 to-rose-600 h-24"></div>
                    <div class="px-6 pb-6">
                        <div class="-mt-8 mb-3">
                            <?php if ($foto !== ''): ?>
                                <img src="<?= $e($foto) ?>" class="w-16 h-16 rounded-full object-cover border-4 border-white shadow" alt="Foto profil">
                            <?php else: ?>
                                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-orange-500 to-rose-600 text-white flex items-center justify-center text-2xl font-extrabold border-4 border-white shadow"><?= $e($inisial) ?></div>
                            <?php endif; ?>
                        </div>
                        <h2 class="font-bold text-lg leading-tight"><?= $e($nama) ?></h2>
                        <p class="text-xs text-gray-500 mt-0.5"><?= $e($email) ?></p>
                        <div class="flex items-center gap-2 mt-3">
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-orange-100 text-orange-700 uppercase tracking-wide">@<?= $e($username) ?></span>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-blue-100 text-blue-700 uppercase tracking-wide"><?= $e($role) ?></span>
                        </div>
                        <p class="text-[11px] text-gray-400 mt-3">Bergabung sejak <?= $e($bergabung) ?></p>
                    </div>
                </div>

                <!-- Menu Navigasi -->
                <div class="bg-white rounded-3xl p-4 shadow-sm border border-gray-100">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider px-3 mb-2 block">Menu Navigasi</span>
                    <nav class="space-y-1">
                        <a href="profile.php" class="flex items-center justify-between px-3 py-3 rounded-2xl bg-orange-50 text-orange-600 font-semibold text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Akun Saya
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                        <a href="editprofile.php" class="flex items-center justify-between px-3 py-3 rounded-2xl text-gray-600 hover:bg-gray-50 transition font-medium text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                Edit Profile
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-300"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                        <a href="Home.php" class="flex items-center justify-between px-3 py-3 rounded-2xl text-gray-600 hover:bg-gray-50 transition font-medium text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                Home
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-300"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                        <a href="Login.php" class="flex items-center justify-between px-3 py-3 rounded-2xl text-gray-600 hover:bg-gray-50 transition font-medium text-sm">
                            <span class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
                                Ganti Akun / Login
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-300"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    </nav>
                </div>

            </div>

            <!-- KONTEN KANAN -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Data Akun (dari database) -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Data Akun</span>
                        <a href="editprofile.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-orange-600 hover:text-orange-700 bg-orange-50 hover:bg-orange-100 px-3 py-1.5 rounded-xl transition">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                            Edit
                        </a>
                    </div>
                    <div class="text-sm">
                        <div class="row-data"><span class="text-gray-500">Nama Lengkap</span><strong><?= $e($nama) ?></strong></div>
                        <div class="row-data"><span class="text-gray-500">Username</span><strong>@<?= $e($username) ?></strong></div>
                        <div class="row-data"><span class="text-gray-500">Email</span><strong><?= $e($email) ?></strong></div>
                        <div class="row-data"><span class="text-gray-500">No HP</span><strong><?= $e($no_hp !== '' ? $no_hp : '-') ?></strong></div>
                        <div class="row-data"><span class="text-gray-500">Alamat</span><strong><?= $e($alamat !== '' ? $alamat : '-') ?></strong></div>
                        <div class="row-data"><span class="text-gray-500">Role</span><strong><?= $e($role) ?></strong></div>
                        <div class="row-data"><span class="text-gray-500">Terdaftar</span><strong><?= $e($bergabung) ?></strong></div>
                    </div>
                </div>

                <!-- Pengaturan -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-gray-100 space-y-3">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2 block">Pengaturan & Fitur</span>

                    <a href="#" class="flex items-center justify-between p-3.5 rounded-2xl bg-gray-50 hover:bg-orange-50/60 transition group">
                        <span class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-red-100 text-red-500 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            </span>
                            <span class="text-sm font-semibold text-gray-700 group-hover:text-orange-600 transition">Alamat Pengiriman</span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-400 group-hover:translate-x-1 transition-transform"><path d="m9 18 6-6-6-6"/></svg>
                    </a>

                    <a href="editprofile.php" class="flex items-center justify-between p-3.5 rounded-2xl bg-gray-50 hover:bg-orange-50/60 transition group">
                        <span class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-500 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                            </span>
                            <span class="text-sm font-semibold text-gray-700 group-hover:text-orange-600 transition">Keamanan & Password</span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-400 group-hover:translate-x-1 transition-transform"><path d="m9 18 6-6-6-6"/></svg>
                    </a>

                    <a href="#" class="flex items-center justify-between p-3.5 rounded-2xl bg-gray-50 hover:bg-orange-50/60 transition group">
                        <span class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-purple-100 text-purple-500 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
                            </span>
                            <span class="text-sm font-semibold text-gray-700 group-hover:text-orange-600 transition">Pusat Bantuan</span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-400 group-hover:translate-x-1 transition-transform"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                </div>

            </div>

        </div>
    </div>

    <!-- POPUP CHAT -->
    <div id="chatPopup" class="hidden fixed bottom-5 right-5 w-[320px] bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden z-50">
        <div class="bg-[#1f6feb] text-white px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2 font-bold text-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                Chat Skajumart
            </div>
            <button id="btnCloseChat" class="hover:bg-white/20 p-1 rounded-full">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
        <div class="flex text-sm">
            <button data-chat="toko" class="chat-tab flex-1 py-2 font-semibold bg-orange-50 text-orange-600">Toko</button>
            <button data-chat="admin" class="chat-tab flex-1 py-2 font-semibold text-gray-500 hover:bg-gray-50">Admin</button>
        </div>
        <div id="chatMessages" class="h-56 overflow-y-auto p-3 space-y-2 bg-gray-50 text-sm"></div>
        <form id="chatForm" class="flex gap-2 p-2 border-t">
            <input id="chatInput" class="flex-1 px-3 py-2 rounded-xl border border-gray-200 text-sm outline-none focus:border-blue-500" placeholder="Tulis pesan..." autocomplete="off">
            <button class="bg-[#1f6feb] hover:bg-blue-700 text-white p-2.5 rounded-xl transition">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
            </button>
        </form>
    </div>

    <script>
        // --- Chat dummy (tanpa backend / database) ---
        const chatPopup = document.getElementById('chatPopup');
        const btnChat = document.getElementById('btnChat');
        const btnCloseChat = document.getElementById('btnCloseChat');
        const chatMessages = document.getElementById('chatMessages');
        const chatForm = document.getElementById('chatForm');
        const chatInput = document.getElementById('chatInput');
        let activeChat = 'toko';

        const chatAwal = {
            toko: [{ dari: 'toko', teks: 'Halo! Ada yang bisa dibantu di Skajumart?' }],
            admin: [{ dari: 'admin', teks: 'Halo, ini admin sekolah. Silakan tanya di sini.' }]
        };

        function renderChat() {
            chatMessages.innerHTML = '';
            chatAwal[activeChat].forEach(m => {
                const kanan = m.dari === 'saya';
                const div = document.createElement('div');
                div.className = kanan
                    ? 'ml-auto bg-[#1f6feb] text-white px-3 py-2 rounded-2xl rounded-br-sm max-w-[80%] w-fit'
                    : 'mr-auto bg-white border px-3 py-2 rounded-2xl rounded-bl-sm max-w-[80%] w-fit shadow-sm';
                div.textContent = m.teks;
                chatMessages.appendChild(div);
            });
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        btnChat.addEventListener('click', () => {
            chatPopup.classList.toggle('hidden');
            renderChat();
        });
        btnCloseChat.addEventListener('click', () => chatPopup.classList.add('hidden'));

        document.querySelectorAll('.chat-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                activeChat = tab.dataset.chat;
                document.querySelectorAll('.chat-tab').forEach(t => {
                    t.className = 'chat-tab flex-1 py-2 font-semibold text-gray-500 hover:bg-gray-50';
                });
                tab.className = 'chat-tab flex-1 py-2 font-semibold bg-orange-50 text-orange-600';
                renderChat();
            });
        });

        chatForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const teks = chatInput.value.trim();
            if (!teks) return;
            chatAwal[activeChat].push({ dari: 'saya', teks });
            chatInput.value = '';
            renderChat();
            setTimeout(() => {
                chatAwal[activeChat].push({ dari: activeChat, teks: 'Pesan diterima! Admin/toko akan membalas secepatnya.' });
                if (!chatPopup.classList.contains('hidden')) renderChat();
            }, 800);
        });
    </script>
</body>
</html>

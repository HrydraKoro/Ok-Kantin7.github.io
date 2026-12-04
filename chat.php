<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';
require_once __DIR__ . '/theme.php';

$myId = isset($_SESSION['userid']) ? (int)$_SESSION['userid'] : (isset($_SESSION['UserID']) ? (int)$_SESSION['UserID'] : 0);
if ($myId <= 0) {
    header("Location: Login.php");
    exit;
}

// Role untuk tombol hapus: admin boleh menghapus pesan di percakapannya.
$myRole = '';
if (isset($conn)) {
    try {
        $roleStmt = $conn->prepare("SELECT role FROM users WHERE userid = ? LIMIT 1");
        $roleStmt->execute([$myId]);
        $myRole = (string)$roleStmt->fetchColumn();
    } catch (Throwable $e) {
        $myRole = '';
    }
}
$isAdmin = strtolower($myRole) === 'admin';

// Daftar kontak: penjual/admin + siapa pun yang pernah chat dengan saya
$kontak = [];
if (isset($conn)) {
    try {
        $qc = $conn->prepare("SELECT DISTINCT u.userid, u.nama_lengkap FROM users u
            LEFT JOIN stores s ON s.userid = u.userid
            LEFT JOIN messages m ON (m.pengirim_id = u.userid AND m.penerima_id = ?) OR (m.penerima_id = u.userid AND m.pengirim_id = ?)
            WHERE u.userid <> ? AND (s.storeid IS NOT NULL OR u.role IN ('penjual','admin') OR m.msgid IS NOT NULL)
            ORDER BY u.nama_lengkap LIMIT 20");
        $qc->execute([$myId, $myId, $myId]);
        while ($row = $qc->fetch(PDO::FETCH_ASSOC)) {
            $kontak[] = $row;
        }
    } catch (PDOException $ex) {
        $kontak = [];
    }
}

$target = (int)($_GET['user'] ?? 0);
$ok = false;
foreach ($kontak as $k) if ((int)$k['userid'] === $target) { $ok = true; break; }
if (!$ok) $target = !empty($kontak) ? (int)$kontak[0]['userid'] : 0;

$targetNama = 'Pilih kontak';
foreach ($kontak as $k) if ((int)$k['userid'] === $target) $targetNama = $k['nama_lengkap'];

$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

function chatInitial(string $name): string {
    $name = trim($name);
    if ($name === '') return '?';
    $first = function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1);
    return strtoupper($first);
}

function renderKontakList(array $kontak, int $target): void {
    if (empty($kontak)) {
        echo '<p class="p-5 text-sm text-gray-400 font-medium">Belum ada obrolan. Mulai chat dari halaman produk penjual.</p>';
        return;
    }

    foreach ($kontak as $k) {
        $aktif = ((int)$k['userid'] === $target);
        $nama = htmlspecialchars((string)($k['nama_lengkap'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $inisial = htmlspecialchars(chatInitial((string)($k['nama_lengkap'] ?? '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        ?>
        <a href="chat.php?user=<?= (int)$k['userid'] ?>" class="p-4 border-b border-gray-50 flex items-center gap-4 transition hover:bg-gray-50 <?= $aktif ? 'bg-[#ffd700]/10 border-l-4' : '' ?>" <?= $aktif ? 'style="border-left-color:#800020;"' : '' ?>>
            <div class="w-12 h-12 rounded-full text-white flex items-center justify-center font-bold shrink-0 text-lg shadow-sm" style="background-color:#800020;"><?= $inisial ?></div>
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-bold text-gray-900 truncate"><?= $nama ?></h3>
                <p class="text-xs text-gray-500 font-medium truncate mt-0.5">Ketuk untuk membuka chat</p>
            </div>
        </a>
        <?php
    }
}

// Samakan daftar ini dengan $allowedEmojis di reaksi.php.
$reactionEmojis = ['👍', '❤️', '😂', '😮', '😢', '🙏', '🔥', '👏', '😍', '🤔', '😡', '🎉', '💯', '🙌', '👌', '🤝', '😭', '🤣'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Chat - OK-KANTIN7</title>
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php ok_theme_script(); ?>
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .chat-container { height: calc(100vh - 4.5rem); height: calc(100dvh - 4.5rem); }
        .scroll-hidden::-webkit-scrollbar { width: 6px; }
        .scroll-hidden::-webkit-scrollbar-thumb { background: #800020; border-radius: 10px; }
        @supports (padding: env(safe-area-inset-bottom)) {
            .safe-bottom { padding-bottom: env(safe-area-inset-bottom); }
        }
        
        /* Dark mode styling */
        html.dark body { background: #1a1818; color: #fdfaf7; }
        html.dark aside, html.dark section { background: #1c1817; border-color: rgba(255,255,255,0.1); }
        html.dark .border-gray-100 { border-color: rgba(255,255,255,0.05); }
        html.dark .border-gray-200 { border-color: rgba(255,255,255,0.1); }
        html.dark .bg-white { background: #1c1817; }
        html.dark .bg-gray-50 { background: #252322; }
        html.dark .bg-gray-100 { background: #2a2826; }
        html.dark .text-gray-900 { color: #fdfaf7; }
        html.dark .text-gray-600 { color: #d9d2ce; }
        html.dark .text-gray-500 { color: #b3aca8; }
        html.dark .text-gray-400 { color: #8e8783; }
        html.dark #chat-box { background-color: #0f0e0d; }
        html.dark #chat-toast { background: #ffd700; color: #1c1817; }
    </style>
    <script src="theme.js?v=1" defer></script>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-[#f8f6f0] h-screen overflow-hidden flex flex-col" style="height: 100dvh;">

    <!-- Header -->
    <header class="text-white shadow h-16 flex items-center px-4 sm:px-6 gap-3 sm:gap-4 z-10 shrink-0" style="background-color:#800020;">
        <span class="shrink-0"><?= site_logo_img() ?></span>
        <h1 class="text-base sm:text-xl font-bold truncate whitespace-nowrap min-w-0" style="color:#ffd700;">OK-KANTIN7 <span class="text-white font-medium">Chat</span></h1>
        <button type="button" data-push-toggle aria-pressed="false" title="Aktifkan notifikasi" aria-label="Aktifkan notifikasi" class="ml-auto w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        </button>
        <a href="profile.php" data-back class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center transition-colors" title="Kembali" aria-label="Kembali">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="m15 18-6-6 6-6"/></svg>
        </a>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto p-4 flex gap-4 chat-container min-h-0">

        <!-- Daftar kontak (Sidebar Kiri) -->
        <aside class="w-1/3 bg-white rounded-3xl shadow-sm border border-gray-200 overflow-y-auto scroll-hidden hidden md:block">
            <div class="p-5 border-b border-gray-100 font-black text-lg" style="color:#800020;">Daftar Pesan</div>
            <?php renderKontakList($kontak, $target); ?>
        </aside>

        <!-- Ruang chat Utama (Kanan) -->
        <section class="flex-1 bg-white rounded-3xl shadow-sm border border-gray-200 flex flex-col overflow-hidden relative min-w-0 min-h-0">

            <!-- Chat Header -->
            <div class="p-4 border-b border-gray-100 flex items-center gap-3 bg-white shadow-sm z-10 shrink-0">
                <div class="w-10 h-10 rounded-full text-[#800020] bg-[#ffd700] flex items-center justify-center font-black text-lg"><?= $e(chatInitial($targetNama)) ?></div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-sm font-black text-gray-900 truncate"><?= $e($targetNama) ?></h2>
                    <span class="text-[11px] font-bold flex items-center gap-1.5 text-green-600">
                        <span class="w-2 h-2 rounded-full bg-green-500 block animate-pulse"></span>
                        <?= $target > 0 ? 'Online' : 'Pilih kontak' ?>
                    </span>
                </div>
                <button type="button" id="mobileContactsBtn2" class="md:hidden ml-auto text-[11px] font-bold px-3 py-2 rounded-xl bg-[#ffd700]/30 text-[#800020] hover:bg-[#ffd700]/50 transition shrink-0" aria-label="Ganti kontak">Kontak</button>
            </div>

            <!-- Area Balon Chat -->
            <div id="chat-box" class="flex-1 min-h-0 p-4 sm:p-5 overflow-y-auto scroll-hidden flex flex-col gap-4 bg-[url('https://i.pinimg.com/736x/8c/98/99/8c98994518b575bfd8c949e91d20548b.jpg')] bg-cover bg-center bg-fixed"></div>

            <!-- Input Form (Bawah) -->
            <?php if ($target > 0): ?>
            <div class="bg-white border-t border-gray-200 p-4 shrink-0 safe-bottom">

                <!-- Bar reaksi emoji -->
                <div id="reaction-bar" class="hidden mb-3 bg-white border border-gray-200 rounded-2xl p-2.5 shadow-sm">
                    <div class="flex items-center justify-between px-1 mb-1.5">
                        <span class="text-[11px] font-bold text-gray-500">Pilih reaksi</span>
                        <button type="button" id="cancel-reaction" class="text-gray-400 hover:text-gray-700 text-lg leading-none" aria-label="Tutup reaksi">&times;</button>
                    </div>
                    <div id="reaction-options" class="grid grid-cols-6 sm:grid-cols-9 gap-1"></div>
                </div>

                <!-- Preview balasan -->
                <div id="reply-preview" class="hidden mb-3 flex items-start gap-3 bg-[#fff7e6] border-l-4 border-[#800020] rounded-xl px-3 py-2">
                    <div class="flex-1 min-w-0">
                        <p id="reply-preview-name" class="text-[11px] font-black" style="color:#800020;">Membalas</p>
                        <p id="reply-preview-text" class="text-xs text-gray-600 truncate"></p>
                    </div>
                    <button type="button" id="cancel-reply" class="text-gray-400 hover:text-gray-700 text-lg leading-none shrink-0" aria-label="Batal membalas">&times;</button>
                </div>

                <div id="file-preview-container" class="hidden mb-3 relative max-w-[100px]">
                    <img id="file-preview-img" src="" class="w-24 h-24 object-cover rounded-xl border-2 border-[#ffd700] shadow-sm" alt="Preview foto">
                    <button type="button" id="remove-file-btn" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold hover:scale-110 transition" aria-label="Hapus foto">&times;</button>
                </div>

                <form id="chat-form" class="flex gap-2 items-end">
                    <!-- Tombol Upload Foto -->
                    <label class="w-12 h-12 bg-gray-100 hover:bg-gray-200 rounded-2xl flex items-center justify-center cursor-pointer text-gray-600 transition shrink-0" title="Kirim foto">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        <input type="file" id="chat-image" accept="image/jpeg,image/png,image/webp" class="hidden">
                    </label>

                    <!-- Kotak Ketik -->
                    <textarea id="chat-input" rows="1" class="flex-1 min-w-0 bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:border-[#ffd700] focus:ring-2 focus:ring-[#ffd700]/30 resize-none h-12 min-h-[48px] max-h-[120px] transition-all" placeholder="Ketik pesan..."></textarea>

                    <!-- Tombol Kirim -->
                    <button type="submit" id="send-btn" class="text-[#800020] bg-[#ffd700] hover:bg-yellow-400 px-4 sm:px-5 h-12 rounded-2xl font-black transition-colors text-sm shadow-sm flex items-center gap-2 shrink-0 disabled:opacity-60 disabled:cursor-not-allowed">
                        <span class="hidden sm:inline">Kirim</span>
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- Daftar kontak versi mobile -->
    <div id="mobileContacts" class="fixed inset-0 z-50 hidden md:hidden">
        <div class="absolute inset-0 bg-black/40" data-close-contacts></div>
        <div class="absolute bottom-0 inset-x-0 bg-white rounded-t-3xl max-h-[75vh] flex flex-col shadow-2xl safe-bottom">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between shrink-0">
                <div>
                    <h2 class="font-black text-lg" style="color:#800020;">Daftar Pesan</h2>
                    <p class="text-xs text-gray-400 font-medium">Pilih kontak untuk mulai chat</p>
                </div>
                <button type="button" id="closeContactsBtn" class="w-9 h-9 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center text-xl leading-none transition" aria-label="Tutup daftar kontak">&times;</button>
            </div>
            <div class="overflow-y-auto scroll-hidden flex-1">
                <?php renderKontakList($kontak, $target); ?>
            </div>
        </div>
    </div>

    <div id="chat-toast" class="fixed left-1/2 -translate-x-1/2 bottom-24 z-[60] bg-gray-900 text-white text-xs font-semibold px-4 py-2.5 rounded-full shadow-xl opacity-0 pointer-events-none transition-opacity duration-200"></div>

    <script>
        const myUserId = <?= (int)$myId ?>;
        const isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
        const targetUserId = <?= (int)$target ?>;
        const targetName = <?= json_encode((string)$targetNama, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
        const EMOJIS = <?= json_encode($reactionEmojis, JSON_UNESCAPED_UNICODE) ?>;

        const chatBox = document.getElementById('chat-box');
        const chatForm = document.getElementById('chat-form');
        const chatInput = document.getElementById('chat-input');
        const chatImage = document.getElementById('chat-image');
        const filePreviewContainer = document.getElementById('file-preview-container');
        const filePreviewImg = document.getElementById('file-preview-img');
        const removeFileBtn = document.getElementById('remove-file-btn');
        const replyPreview = document.getElementById('reply-preview');
        const replyPreviewName = document.getElementById('reply-preview-name');
        const replyPreviewText = document.getElementById('reply-preview-text');
        const cancelReplyBtn = document.getElementById('cancel-reply');
        const reactionBar = document.getElementById('reaction-bar');
        const reactionOptions = document.getElementById('reaction-options');
        const cancelReactionBtn = document.getElementById('cancel-reaction');
        const toast = document.getElementById('chat-toast');

        let replyTo = null;
        let reactingTo = null;
        let currentMessages = [];
        let lastSignature = '';
        let fetchInFlight = false;
        let sending = false;
        let toastTimer = null;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function parseDate(value) {
            if (!value) return null;

            // Safari/iOS lebih ketat soal pecahan detik; batasi ke 3 digit.
            let normalized = String(value).trim().replace(' ', 'T');
            normalized = normalized.replace(/(\.\d{3})\d+/, '$1');

            const d = new Date(normalized);
            return isNaN(d.getTime()) ? null : d;
        }

        function formatTime(value) {
            const d = parseDate(value);
            if (!d) return '';
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }

        function dateKey(value) {
            const d = parseDate(value);
            return d ? d.toDateString() : '';
        }

        function formatDateLabel(value) {
            const d = parseDate(value);
            if (!d) return '';
            const today = new Date();
            const yesterday = new Date();
            yesterday.setDate(today.getDate() - 1);
            if (d.toDateString() === today.toDateString()) return 'Hari ini';
            if (d.toDateString() === yesterday.toDateString()) return 'Kemarin';
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        }

        function showToast(message) {
            if (!toast) return;
            toast.textContent = message;
            toast.classList.remove('opacity-0');
            toast.classList.add('opacity-100');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toast.classList.add('opacity-0');
                toast.classList.remove('opacity-100');
            }, 2600);
        }

        function reactionSummary(msg) {
            const map = new Map();
            (msg.reactions || []).forEach(r => {
                const emoji = r.emoji || '';
                if (!emoji) return;
                if (!map.has(emoji)) map.set(emoji, { count: 0, mine: false, names: [] });
                const item = map.get(emoji);
                item.count += 1;
                if (Number(r.userid) === Number(myUserId)) item.mine = true;
                if (r.nama) item.names.push(r.nama);
            });

            // Kompatibilitas reaksi lama yang tersimpan di kolom messages.reaksi.
            if (!map.size && msg.reaksi) {
                map.set(msg.reaksi, { count: 1, mine: false, names: [] });
            }

            return Array.from(map.entries()).map(([emoji, info]) => ({ emoji, ...info }));
        }

        function renderReactions(msg, isMe) {
            const summary = reactionSummary(msg);
            if (!summary.length) return '';

            const chips = summary.map(r => {
                const title = r.names.length ? escapeHtml(r.names.join(', ')) : 'Reaksi';
                const activeClass = r.mine
                    ? 'bg-[#ffd700]/30 border-[#800020]/30 text-[#800020]'
                    : 'bg-white border-gray-200 text-gray-600';
                return `<button type="button" data-emoji="${escapeHtml(r.emoji)}" onclick="kirimReaksi(${Number(msg.msgid)}, this.dataset.emoji)" title="${title}" class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold shadow-sm transition hover:scale-105 ${activeClass}">
                    <span>${escapeHtml(r.emoji)}</span>${r.count > 1 ? `<span>${r.count}</span>` : ''}
                </button>`;
            }).join('');

            return `<div class="flex flex-wrap gap-1 mt-1 ${isMe ? 'self-end' : 'self-start'}">${chips}</div>`;
        }

        function renderReply(msg, isMe) {
            if (!msg.reply_to) return '';

            const name = Number(msg.reply_pengirim) === Number(myUserId)
                ? 'Anda'
                : (msg.reply_nama || targetName || 'Pengguna');
            let snippet = '';
            if (msg.reply_isi) snippet = String(msg.reply_isi).replace(/\s+/g, ' ').trim();
            else if (msg.reply_gambar) snippet = '📷 Foto';
            else snippet = 'Pesan';
            if (snippet.length > 80) snippet = snippet.slice(0, 80) + '…';

            return `<div class="mb-2 rounded-r-lg border-l-2 ${isMe ? 'border-[#800020]' : 'border-[#ffd700]'} bg-black/[0.04] px-2 py-1 max-w-[190px] sm:max-w-[260px]">
                <p class="text-[10px] font-black text-[#800020]">${escapeHtml(name)}</p>
                <p class="text-[11px] text-gray-500 truncate">${escapeHtml(snippet)}</p>
            </div>`;
        }

        function renderMessage(msg) {
            const isMe = Number(msg.pengirim_id) === Number(myUserId);
            const jam = formatTime(msg.waktu);
            const imgHtml = msg.gambar
                ? `<img src="${escapeHtml(msg.gambar)}" class="w-full max-w-[220px] rounded-xl mb-2 object-cover border border-black/10" alt="Foto">`
                : '';
            const teksHtml = msg.isi_pesan
                ? `<p class="whitespace-pre-wrap break-words">${escapeHtml(msg.isi_pesan)}</p>`
                : '';
            const status = isMe
                ? `<span class="text-[10px] font-bold ${msg.status_baca ? 'text-[#1e88e5]' : 'text-gray-400'}" title="${msg.status_baca ? 'Dibaca' : 'Terkirim'}">${msg.status_baca ? '✓✓' : '✓'}</span>`
                : '';

            return `<div class="flex flex-col ${isMe ? 'items-end' : 'items-start'} w-full" data-msgid="${Number(msg.msgid)}">
                <div class="group flex items-end gap-1.5 sm:gap-2 max-w-[92%] sm:max-w-[78%] ${isMe ? 'flex-row-reverse' : 'flex-row'}">
                    <div class="relative p-3 sm:p-4 rounded-2xl shadow-sm text-sm text-black break-words min-w-[80px] ${isMe ? 'bg-[#fff7e6] rounded-tr-sm border border-[#ffd700]/30' : 'bg-white rounded-tl-sm border border-gray-200'}">
                        ${renderReply(msg, isMe)}
                        ${imgHtml}
                        ${teksHtml}
                        <div class="flex items-center ${isMe ? 'justify-end' : 'justify-start'} gap-1 mt-1">
                            <span class="text-[10px] text-gray-400">${jam}</span>
                            ${status}
                        </div>
                    </div>
                    <div class="flex items-center gap-0.5 pb-1 opacity-70 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity shrink-0">
                        <button type="button" onclick="bukaReaksi(${Number(msg.msgid)})" class="w-7 h-7 rounded-full bg-white border border-gray-200 text-gray-500 hover:text-[#800020] hover:border-[#ffd700] flex items-center justify-center shadow-sm" title="Beri reaksi" aria-label="Beri reaksi">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
                        </button>
                        <button type="button" onclick="mulaiBalas(${Number(msg.msgid)})" class="w-7 h-7 rounded-full bg-white border border-gray-200 text-gray-500 hover:text-[#800020] hover:border-[#ffd700] flex items-center justify-center shadow-sm" title="Balas" aria-label="Balas">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                        </button>
                        ${(isMe || isAdmin) ? `<button type="button" onclick="hapusPesan(${Number(msg.msgid)})" class="w-7 h-7 rounded-full bg-white border border-gray-200 text-gray-500 hover:text-red-600 hover:border-red-200 flex items-center justify-center shadow-sm" title="Hapus pesan" aria-label="Hapus pesan">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                        </button>` : ''}
                    </div>
                </div>
                ${renderReactions(msg, isMe)}
            </div>`;
        }

        function renderMessages(data) {
            if (!data.length) {
                chatBox.innerHTML = `<div class="m-auto text-center px-6 py-10 bg-white/85 rounded-2xl border border-gray-100 shadow-sm">
                    <div class="w-14 h-14 mx-auto rounded-full bg-[#ffd700]/30 flex items-center justify-center mb-3">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#800020" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </div>
                    <p class="text-sm font-bold text-gray-700">Belum ada pesan</p>
                    <p class="text-xs text-gray-400 mt-1">Kirim pesan pertama untuk memulai obrolan.</p>
                </div>`;
                return;
            }

            const parts = [];
            let lastDate = '';

            data.forEach(msg => {
                const key = dateKey(msg.waktu);
                if (key && key !== lastDate) {
                    parts.push(`<div class="flex justify-center my-2"><span class="bg-white/85 backdrop-blur border border-gray-200 text-gray-500 text-[10px] font-bold px-3 py-1 rounded-full shadow-sm">${escapeHtml(formatDateLabel(msg.waktu))}</span></div>`);
                    lastDate = key;
                }
                parts.push(renderMessage(msg));
            });

            chatBox.innerHTML = parts.join('');
        }

        async function fetchMessages(force = false) {
            if (!targetUserId || fetchInFlight) return;
            fetchInFlight = true;

            try {
                const response = await fetch(`ambilpesan.php?user1=${encodeURIComponent(myUserId)}&user2=${encodeURIComponent(targetUserId)}`, { cache: 'no-store' });
                const data = await response.json().catch(() => null);

                if (!response.ok || !Array.isArray(data)) {
                    throw new Error(data && data.error ? data.error : 'Gagal memuat pesan');
                }

                const signature = JSON.stringify(data);
                if (!force && signature === lastSignature) return;

                lastSignature = signature;
                currentMessages = data;

                const nearBottom = chatBox.scrollHeight - chatBox.clientHeight <= chatBox.scrollTop + 80;
                const previousScroll = chatBox.scrollTop;

                renderMessages(data);

                if (nearBottom || force) {
                    chatBox.scrollTop = chatBox.scrollHeight;
                } else {
                    chatBox.scrollTop = previousScroll;
                }
            } catch (error) {
                console.error('Gagal mengambil pesan:', error);
            } finally {
                fetchInFlight = false;
            }
        }

        function bukaReaksi(msgid) {
            reactingTo = Number(msgid);
            if (reactionBar) reactionBar.classList.remove('hidden');
        }

        function tutupReaksi() {
            reactingTo = null;
            if (reactionBar) reactionBar.classList.add('hidden');
        }

        function mulaiBalas(msgid) {
            const msg = currentMessages.find(m => Number(m.msgid) === Number(msgid));
            if (!msg) return;

            replyTo = Number(msgid);
            const name = Number(msg.pengirim_id) === Number(myUserId) ? 'Anda' : targetName;
            let snippet = msg.isi_pesan
                ? String(msg.isi_pesan).replace(/\s+/g, ' ').trim()
                : (msg.gambar ? '📷 Foto' : 'Pesan');
            if (snippet.length > 90) snippet = snippet.slice(0, 90) + '…';

            replyPreviewName.textContent = 'Membalas ' + name;
            replyPreviewText.textContent = snippet;
            replyPreview.classList.remove('hidden');
            tutupReaksi();
            chatInput.focus();
        }

        function batalBalas() {
            replyTo = null;
            if (replyPreview) replyPreview.classList.add('hidden');
            if (replyPreviewName) replyPreviewName.textContent = 'Membalas';
            if (replyPreviewText) replyPreviewText.textContent = '';
        }

        async function kirimReaksi(msgid, emoji) {
            if (!msgid || !emoji) return;

            try {
                const formData = new FormData();
                formData.append('msgid', msgid);
                formData.append('emoji', emoji);

                const response = await fetch('reaksi.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' }
                });
                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.ok) {
                    throw new Error(result.error || 'Gagal menyimpan reaksi');
                }

                lastSignature = '';
                await fetchMessages(false);
            } catch (error) {
                showToast(error.message || 'Gagal menyimpan reaksi');
            }
        }

        async function hapusPesan(msgid) {
            if (!msgid) return;
            if (!confirm('Hapus pesan ini untuk semua orang?')) return;

            try {
                const formData = new FormData();
                formData.append('msgid', msgid);

                const response = await fetch('hapuspesan.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' }
                });
                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.ok) {
                    throw new Error(result.error || 'Gagal menghapus pesan');
                }

                lastSignature = '';
                await fetchMessages(true);
                showToast('Pesan dihapus');
            } catch (error) {
                showToast(error.message || 'Gagal menghapus pesan');
            }
        }

        // Preview foto sebelum dikirim
        if (chatImage) {
            chatImage.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    if (this.files[0].size > 2 * 1024 * 1024) {
                        showToast('Ukuran foto maksimal 2MB');
                        this.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function (e) {
                        filePreviewImg.src = e.target.result;
                        filePreviewContainer.classList.remove('hidden');
                    };
                    reader.readAsDataURL(this.files[0]);
                }
            });

            removeFileBtn.addEventListener('click', function () {
                chatImage.value = '';
                filePreviewContainer.classList.add('hidden');
                filePreviewImg.src = '';
            });
        }

        // Enter untuk kirim, Shift+Enter untuk baris baru
        if (chatInput) {
            chatInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (this.value.trim() !== '' || (chatImage && chatImage.files.length > 0)) {
                        chatForm.dispatchEvent(new Event('submit', { cancelable: true }));
                    }
                }
            });

            chatInput.addEventListener('input', function () {
                this.style.height = '48px';
                this.style.height = Math.min(this.scrollHeight, 120) + 'px';
            });
        }

        if (cancelReplyBtn) cancelReplyBtn.addEventListener('click', batalBalas);
        if (cancelReactionBtn) cancelReactionBtn.addEventListener('click', tutupReaksi);

        // Isi pilihan emoji reaksi
        if (reactionOptions) {
            reactionOptions.innerHTML = EMOJIS.map(emoji => `<button type="button" data-emoji="${escapeHtml(emoji)}" class="reaction-choice h-9 rounded-xl hover:bg-[#ffd700]/30 text-xl leading-none transition hover:scale-110" aria-label="Reaksi ${escapeHtml(emoji)}">${escapeHtml(emoji)}</button>`).join('');

            reactionOptions.addEventListener('click', function (event) {
                const button = event.target.closest('[data-emoji]');
                if (!button || !reactingTo) return;
                const msgid = reactingTo;
                const emoji = button.dataset.emoji;
                tutupReaksi();
                kirimReaksi(msgid, emoji);
            });
        }

        // Daftar kontak mobile
        const mobileContacts = document.getElementById('mobileContacts');
        const mobileContactsBtn2 = document.getElementById('mobileContactsBtn2');
        const closeContactsBtn = document.getElementById('closeContactsBtn');

        function bukaKontak() {
            if (mobileContacts) mobileContacts.classList.remove('hidden');
        }
        function tutupKontak() {
            if (mobileContacts) mobileContacts.classList.add('hidden');
        }
        if (mobileContactsBtn2) mobileContactsBtn2.addEventListener('click', bukaKontak);
        if (closeContactsBtn) closeContactsBtn.addEventListener('click', tutupKontak);
        if (mobileContacts) {
            mobileContacts.addEventListener('click', function (event) {
                if (event.target.matches('[data-close-contacts]')) tutupKontak();
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                tutupKontak();
                tutupReaksi();
            }
        });

        // Kirim pesan baru
        if (chatForm) {
            chatForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (sending) return;

                const text = chatInput.value.trim();
                const file = chatImage && chatImage.files ? chatImage.files[0] : null;
                if (!text && !file) return;

                const sendBtn = document.getElementById('send-btn');
                sending = true;
                if (sendBtn) sendBtn.disabled = true;

                try {
                    const formData = new FormData();
                    formData.append('penerima_id', targetUserId);
                    formData.append('isi_pesan', text);
                    if (replyTo) formData.append('reply_to', replyTo);
                    if (file) formData.append('gambar', file);

                    const response = await fetch('kirimpesan.php', {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' }
                    });
                    const result = await response.json().catch(() => ({}));

                    if (!response.ok || !result.ok) {
                        throw new Error(result.error || 'Gagal mengirim pesan');
                    }

                    chatInput.value = '';
                    chatInput.style.height = '48px';
                    if (chatImage) chatImage.value = '';
                    if (filePreviewContainer) filePreviewContainer.classList.add('hidden');
                    if (filePreviewImg) filePreviewImg.src = '';
                    batalBalas();

                    lastSignature = '';
                    await fetchMessages(true);
                } catch (error) {
                    showToast(error.message || 'Gagal mengirim pesan');
                } finally {
                    sending = false;
                    if (sendBtn) sendBtn.disabled = false;
                    chatInput.focus();
                }
            });
        }

        // Muat pertama kali + polling real-time
        if (!targetUserId) {
            chatBox.innerHTML = `<div class="m-auto text-center px-6 py-10 bg-white/85 rounded-2xl border border-gray-100 shadow-sm">
                <div class="w-14 h-14 mx-auto rounded-full bg-[#ffd700]/30 flex items-center justify-center mb-3">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#800020" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <p class="text-sm font-bold text-gray-700">Pilih kontak</p>
                <p class="text-xs text-gray-400 mt-1">Buka daftar pesan untuk memulai obrolan.</p>
            </div>`;
        } else {
            fetchMessages(true);
            setInterval(() => {
                if (!document.hidden) fetchMessages(false);
            }, 2500);

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) fetchMessages(false);
            });
        }
    </script>
    <script src="push_client.js?v=1" defer></script>
</body>
</html>

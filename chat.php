<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$myId = isset($_SESSION['userid']) ? (int)$_SESSION['userid'] : (isset($_SESSION['UserID']) ? (int)$_SESSION['UserID'] : 0);
if ($myId <= 0) {
    header("Location: Login.php");
    exit;
}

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
$inisial = fn($n) => strtoupper(substr((string)$n, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .chat-container { height: calc(100vh - 4.5rem); }
        .scroll-hidden::-webkit-scrollbar { width: 6px; }
        .scroll-hidden::-webkit-scrollbar-thumb { background: #800020; border-radius: 10px; }
    </style>
</head>
<body class="bg-[#f8f6f0] h-screen overflow-hidden flex flex-col">

    <header class="text-white shadow h-16 flex items-center px-4 sm:px-6 gap-4" style="background-color:#800020;">
        <a href="Home.php" class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center transition-colors" title="Kembali">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <h1 class="text-xl font-bold" style="color:#ffd700;">Skajumart <span class="text-white font-medium">Chat</span></h1>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto p-4 flex gap-4 chat-container">

        <!-- Daftar kontak -->
        <aside class="w-1/3 bg-white rounded-2xl shadow-sm border border-[#ffd700]/70 overflow-y-auto scroll-hidden hidden md:block">
            <div class="p-4 border-b border-black/10 font-bold" style="color:#800020;">Semua Pesan</div>
            <?php if (empty($kontak)): ?>
                <p class="p-4 text-sm text-black/40">Belum ada kontak. Mulai chat dari halaman produk penjual.</p>
            <?php else: foreach ($kontak as $k): $aktif = ((int)$k['userid'] === $target); ?>
                <a href="chat.php?user=<?= (int)$k['userid'] ?>" class="p-4 border-b border-black/10 flex items-center gap-3 <?= $aktif ? 'bg-[#ffd700]/25 border-l-4' : '' ?>" <?= $aktif ? 'style="border-left-color:#800020;"' : '' ?>>
                    <div class="w-10 h-10 rounded-full text-white flex items-center justify-center font-bold shrink-0" style="background-color:#800020;"><?= $inisial($k['nama_lengkap']) ?></div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-sm font-bold text-black truncate"><?= htmlspecialchars($k['nama_lengkap']) ?></h3>
                        <p class="text-xs text-black/50 truncate">Klik untuk mengobrol</p>
                    </div>
                </a>
            <?php endforeach; endif; ?>
        </aside>

        <!-- Ruang chat -->
        <section class="flex-1 bg-white rounded-2xl shadow-sm border border-[#ffd700]/70 flex flex-col overflow-hidden relative">

            <div class="p-4 border-b border-black/10 flex items-center gap-3 bg-[#ffd700]/20">
                <div class="w-10 h-10 rounded-full text-white flex items-center justify-center font-bold" style="background-color:#800020;"><?= $inisial($targetNama) ?></div>
                <div>
                    <h2 class="text-sm font-bold text-black"><?= htmlspecialchars($targetNama) ?></h2>
                    <span class="text-xs font-medium flex items-center gap-1" style="color:#800020;"><span class="w-2 h-2 rounded-full block" style="background-color:#800020;"></span> <?= $target > 0 ? 'Siap mengobrol' : 'Pilih kontak dulu' ?></span>
                </div>
            </div>

            <div id="chat-box" class="flex-1 p-4 overflow-y-auto scroll-hidden flex flex-col gap-3 bg-[#f8f6f0]"></div>

            <?php if ($target > 0): ?>
            <div class="bg-white border-t border-black/10 p-3">
                <div id="file-preview" class="text-xs font-semibold hidden mb-2 px-2" style="color:#800020;">1 foto siap dikirim</div>
                <form id="chat-form" class="flex gap-2 items-end">
                    <label class="w-10 h-10 bg-black/5 hover:bg-[#ffd700]/40 rounded-lg flex items-center justify-center cursor-pointer text-black/60 transition-colors" title="Kirim foto">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        <input type="file" id="chat-image" accept="image/*" class="hidden">
                    </label>
                    <textarea id="chat-input" class="flex-1 border border-black/20 rounded-lg px-4 py-2 text-sm focus:outline-none resize-none h-10 min-h-[40px] max-h-[100px]" style="--tw-ring-color:#ffd700;" placeholder="Ketik pesan..."></textarea>
                    <button type="submit" class="text-white px-5 py-2 h-10 rounded-lg font-bold transition-colors text-sm" style="background-color:#800020;">Kirim</button>
                </form>
            </div>
            <?php endif; ?>
        </section>
    </main>

    <script>
        const myUserId = <?= (int)$myId ?>;
        const targetUserId = <?= (int)$target ?>;
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        const chatBox = document.getElementById('chat-box');
        const chatForm = document.getElementById('chat-form');
        const chatInput = document.getElementById('chat-input');
        const chatImage = document.getElementById('chat-image');
        const filePreview = document.getElementById('file-preview');

        if (chatImage) chatImage.addEventListener('change', () => {
            filePreview.classList.toggle('hidden', chatImage.files.length === 0);
        });

        if (chatInput) chatInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                chatForm.dispatchEvent(new Event('submit'));
            }
        });

        async function fetchMessages() {
            if (!targetUserId) return;
            try {
                const response = await fetch(`ambilpesan.php?user1=${myUserId}&user2=${targetUserId}`);
                // Baca sebagai teks lalu potong di akhir JSON (Live Server menyuntikkan script hot-reload di belakang respons)
                const teks = await response.text();
                const ujung = teks.lastIndexOf(']');
                const data = JSON.parse(ujung === -1 ? teks : teks.slice(0, ujung + 1));
                const nempel = chatBox.scrollHeight - chatBox.clientHeight <= chatBox.scrollTop + 10;
                chatBox.innerHTML = '';
                data.forEach(msg => {
                    const isMe = msg.pengirim_id == myUserId;
                    const img = msg.gambar ? `<img src="${esc(msg.gambar)}" class="w-full max-w-[200px] rounded-lg mb-2 object-cover" alt="Foto">` : '';
                    const teks = msg.isi_pesan ? esc(msg.isi_pesan).replace(/\n/g, '<br>') : '';
                    const jam = msg.waktu ? new Date(msg.waktu).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
                    chatBox.innerHTML += `
                        <div class="max-w-[75%] ${isMe ? 'self-end' : 'self-start bg-white border border-black/10'} rounded-2xl p-3 shadow-sm text-sm text-black break-words" ${isMe ? 'style="background-color:#fff7e6;"' : ''}>
                            ${img}${teks}
                            <span class="block text-[10px] text-black/40 mt-1 text-right">${jam}</span>
                        </div>`;
                });
                if (nempel) chatBox.scrollTop = chatBox.scrollHeight;
            } catch (error) {
                console.error("Gagal mengambil pesan:", error);
            }
        }

        if (chatForm) chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = chatInput.value.trim();
            const file = chatImage.files[0];
            if (!text && !file) return;

            const formData = new FormData();
            formData.append('penerima_id', targetUserId);
            formData.append('isi_pesan', text);
            if (file) formData.append('gambar', file);

            chatInput.value = '';
            chatImage.value = '';
            filePreview.classList.add('hidden');

            await fetch('kirimpesan.php', { method: 'POST', body: formData });
            await fetchMessages();
            chatBox.scrollTop = chatBox.scrollHeight;
        });

        fetchMessages().then(() => chatBox.scrollTop = chatBox.scrollHeight);
        setInterval(fetchMessages, 2500);
    </script>
</body>
</html>

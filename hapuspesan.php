<?php
/**
 * Hapus pesan chat + script tombol hapus.
 *
 * Aturan:
 * - Pengirim boleh menghapus pesannya sendiri.
 * - Admin boleh menghapus pesan apa pun di percakapannya.
 * - Penerima biasa tidak boleh menghapus pesan orang lain.
 *
 * Penghapusan bersifat permanen untuk kedua pihak.
 *
 * Dipakai dengan dua cara:
 * 1. Endpoint POST dari chat.php (msgid + CSRF).
 * 2. Script tombol hapus: <script src="hapuspesan.php?js=1" defer></script>
 *    (untuk chat.php versi lama yang belum punya tombol hapus).
 */

require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';

header('Cache-Control: no-store, no-cache, must-revalidate');

$myId = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);

$isAdmin = false;
if ($myId > 0) {
    try {
        $roleStmt = $conn->prepare("SELECT role FROM users WHERE userid = ? LIMIT 1");
        $roleStmt->execute([$myId]);
        $isAdmin = strtolower((string)$roleStmt->fetchColumn()) === 'admin';
    } catch (Throwable $e) {
        $isAdmin = false;
    }
}

// Script tombol hapus untuk chat.php versi lama.
if (isset($_GET['js'])) {
    header('Content-Type: application/javascript; charset=utf-8');

    if ($myId <= 0) {
        echo "/* Silakan login untuk menghapus pesan. */\n";
        exit;
    }
    ?>
(function () {
    'use strict';

    var IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    function tombolHapus(msgid) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ok7-del-btn w-7 h-7 rounded-full bg-white border border-gray-200 text-gray-500 hover:text-red-600 hover:border-red-200 flex items-center justify-center shadow-sm';
        btn.title = 'Hapus pesan';
        btn.setAttribute('aria-label', 'Hapus pesan');
        btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>';
        btn.addEventListener('click', function () {
            hapusPesan(msgid);
        });
        return btn;
    }

    function scan() {
        var wraps = document.querySelectorAll('#chat-box [data-msgid]');
        for (var i = 0; i < wraps.length; i++) {
            var w = wraps[i];
            if (w.querySelector('.ok7-del-btn')) continue;

            var isMe = w.classList.contains('items-end');
            if (!isMe && !IS_ADMIN) continue;

            var balas = w.querySelector('button[onclick^="mulaiBalas"]');
            if (!balas || !balas.parentNode) continue;

            balas.parentNode.appendChild(tombolHapus(w.getAttribute('data-msgid')));
        }
    }

    function hapusPesan(msgid) {
        if (!msgid) return;
        if (!window.confirm('Hapus pesan ini untuk semua orang?')) return;

        var fd = new FormData();
        fd.append('msgid', msgid);

        fetch('hapuspesan.php', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': CSRF }
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'Gagal menghapus pesan');
                }

                var el = document.querySelector('#chat-box [data-msgid="' + msgid + '"]');
                if (el && el.parentNode) el.parentNode.removeChild(el);

                if (typeof window.showToast === 'function') {
                    window.showToast('Pesan dihapus');
                }
            });
        }).catch(function (err) {
            var msg = err && err.message ? err.message : 'Gagal menghapus pesan';
            if (typeof window.showToast === 'function') {
                window.showToast(msg);
            } else {
                window.alert(msg);
            }
        });
    }

    function boot() {
        scan();

        var box = document.getElementById('chat-box');
        if (!box) return;

        new MutationObserver(scan).observe(box, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
    <?php
    exit;
}

header('Content-Type: application/json; charset=utf-8');

function hapusJson(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($myId <= 0) {
    hapusJson(['ok' => false, 'error' => 'Silakan login terlebih dahulu'], 401);
}
if (!csrf_verify()) {
    hapusJson(['ok' => false, 'error' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'], 419);
}

$msgid = (int)($_POST['msgid'] ?? 0);
if ($msgid <= 0) {
    hapusJson(['ok' => false, 'error' => 'Pesan tidak valid'], 422);
}

try {
    $stmt = $conn->prepare("SELECT msgid, pengirim_id, penerima_id, gambar FROM messages WHERE msgid = ? LIMIT 1");
    $stmt->execute([$msgid]);
    $msg = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$msg) {
        hapusJson(['ok' => false, 'error' => 'Pesan tidak ditemukan'], 404);
    }

    $pengirim = (int)$msg['pengirim_id'];
    $penerima = (int)$msg['penerima_id'];
    $isParticipant = ($pengirim === $myId || $penerima === $myId);

    if (!$isParticipant) {
        hapusJson(['ok' => false, 'error' => 'Pesan bukan bagian dari percakapanmu'], 403);
    }
    if (!$isAdmin && $pengirim !== $myId) {
        hapusJson(['ok' => false, 'error' => 'Kamu hanya bisa menghapus pesanmu sendiri'], 403);
    }

    $gambar = (string)($msg['gambar'] ?? '');

    $conn->beginTransaction();
    try {
        $delReactions = $conn->prepare("DELETE FROM message_reactions WHERE msgid = ?");
        $delReactions->execute([$msgid]);

        // Balasan yang menunjuk pesan ini jangan sampai menyimpan id yatim.
        $nullReplies = $conn->prepare("UPDATE messages SET reply_to = NULL WHERE reply_to = ?");
        $nullReplies->execute([$msgid]);

        $delMsg = $conn->prepare("DELETE FROM messages WHERE msgid = ?");
        $delMsg->execute([$msgid]);

        $conn->commit();
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }

    // Hapus file gambar hanya jika benar-benar berada di uploads/chat.
    if ($gambar !== '' && str_starts_with($gambar, 'uploads/chat/')) {
        $base = realpath(__DIR__ . '/uploads/chat');
        $file = realpath(__DIR__ . '/' . $gambar);
        if ($base !== false && $file !== false && str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            @unlink($file);
        }
    }

    hapusJson(['ok' => true, 'msgid' => $msgid]);
} catch (Throwable $e) {
    error_log('Gagal menghapus pesan: ' . $e->getMessage());
    hapusJson(['ok' => false, 'error' => 'Gagal menghapus pesan'], 500);
}

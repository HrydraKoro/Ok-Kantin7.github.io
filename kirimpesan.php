<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/upload_helper.php';

header('Content-Type: application/json; charset=utf-8');

function chatJson($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$myId = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
if ($myId <= 0) {
    chatJson(['ok' => false, 'error' => 'Silakan login terlebih dahulu'], 401);
}
if (!csrf_verify()) {
    chatJson(['ok' => false, 'error' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'], 419);
}

$penerima_id = (int)($_POST['penerima_id'] ?? 0);
$isi_pesan   = trim((string)($_POST['isi_pesan'] ?? ''));
$reply_to    = (int)($_POST['reply_to'] ?? 0);

if ($penerima_id <= 0 || $penerima_id === $myId) {
    chatJson(['ok' => false, 'error' => 'Penerima tidak valid'], 422);
}

try {
    $cekUser = $conn->prepare("SELECT userid FROM users WHERE userid = ? LIMIT 1");
    $cekUser->execute([$penerima_id]);
    if (!$cekUser->fetchColumn()) {
        chatJson(['ok' => false, 'error' => 'Penerima tidak ditemukan'], 404);
    }

    $path_gambar = null;

    if (isset($_FILES['gambar'])) {
        $uploadError = (int)($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_OK && $uploadError !== UPLOAD_ERR_NO_FILE) {
            chatJson(['ok' => false, 'error' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2MB.'], 422);
        }
    }

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $originalName = (string)$_FILES['gambar']['name'];
        $tmp = (string)($_FILES['gambar']['tmp_name'] ?? '');

        [$valid, $msgOrExt] = upload_validate_image($tmp, $originalName, 2 * 1024 * 1024);
        if (!$valid) {
            chatJson(['ok' => false, 'error' => $msgOrExt], 422);
        }
        $ext = $msgOrExt;

        if (!upload_ensure_dir(__DIR__ . '/uploads/chat/')) {
            chatJson(['ok' => false, 'error' => 'Gagal menyiapkan folder upload'], 500);
        }

        $nama_file = upload_random_name('chat_' . $myId, $ext);
        if (!move_uploaded_file($_FILES['gambar']['tmp_name'], __DIR__ . '/uploads/chat/' . $nama_file)) {
            chatJson(['ok' => false, 'error' => 'Gagal menyimpan foto'], 500);
        }
        $path_gambar = 'uploads/chat/' . $nama_file;
    }

    // Balasan hanya boleh menunjuk pesan di percakapan yang sama.
    $replyId = null;
    if ($reply_to > 0) {
        $cekReply = $conn->prepare("
            SELECT msgid FROM messages
            WHERE msgid = ?
              AND ((pengirim_id = ? AND penerima_id = ?) OR (pengirim_id = ? AND penerima_id = ?))
            LIMIT 1
        ");
        $cekReply->execute([$reply_to, $myId, $penerima_id, $penerima_id, $myId]);
        if ($cekReply->fetchColumn()) {
            $replyId = $reply_to;
        }
    }

    if ($isi_pesan === '' && $path_gambar === null) {
        chatJson(['ok' => false, 'error' => 'Pesan tidak boleh kosong'], 422);
    }

    $stmt = $conn->prepare("
        INSERT INTO messages (pengirim_id, penerima_id, isi_pesan, gambar, reply_to)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$myId, $penerima_id, $isi_pesan, $path_gambar, $replyId]);
    $newId = (int)$conn->lastInsertId();

    // Kirim response dulu, lalu notifikasi push ke penerima.
    echo json_encode(['ok' => true, 'msgid' => $newId], JSON_UNESCAPED_UNICODE);

    require_once __DIR__ . '/push_lib.php';
    session_write_close();
    $__pushMsgId = $newId;
    push_run_after_response(function () use ($conn, $__pushMsgId) {
        push_notify_chat($conn, $__pushMsgId);
    });
    exit;
} catch (Throwable $e) {
    chatJson(['ok' => false, 'error' => 'Gagal mengirim pesan'], 500);
}

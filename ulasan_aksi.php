<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';

$isAjax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

function ulasanJson(bool $ok, string $message, array $extra = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode(
        array_merge(['ok' => $ok, 'message' => $message], $extra),
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function ulasanRedirect(bool $ok, string $message, int $productid = 0): void
{
    $_SESSION['ulasan_flash'] = ['ok' => $ok, 'message' => $message];
    $target = $productid > 0 ? 'detailproduk.php?id=' . $productid . '#ulasan' : 'Home.php';
    header('Location: ' . $target);
    exit;
}

function ulasanRespond(bool $ok, string $message, array $extra = [], int $status = 200, int $productid = 0): void
{
    global $isAjax;
    if ($isAjax) {
        ulasanJson($ok, $message, $extra, $status);
    }
    ulasanRedirect($ok, $message, $productid);
}

function panjangTeks(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ulasanRespond(false, 'Metode tidak diizinkan.', [], 405);
}

$userid = $_SESSION['userid'] ?? $_SESSION['UserID'] ?? null;
$uid = $userid !== null ? (int)$userid : 0;

if ($uid <= 0) {
    if ($isAjax) {
        ulasanJson(false, 'Silakan login terlebih dahulu.', ['login' => true], 401);
    }
    header('Location: Login.php');
    exit;
}

$sessionToken = (string)($_SESSION['ulasan_csrf'] ?? '');
$postedToken = (string)($_POST['csrf'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    ulasanRespond(false, 'Sesi ulasan tidak valid. Muat ulang halaman lalu coba lagi.', [], 419);
}

$action = (string)($_POST['action'] ?? '');
$reviewid = (int)($_POST['reviewid'] ?? 0);

if ($reviewid <= 0) {
    ulasanRespond(false, 'Ulasan tidak ditemukan.', [], 400);
}

$stmt = $conn->prepare("
    SELECT r.reviewid, r.productid, r.userid, r.rating, r.komentar,
           s.userid AS penjual_id
    FROM reviews r
    JOIN products p ON p.productid = r.productid
    LEFT JOIN stores s ON s.storeid = p.storeid
    WHERE r.reviewid = ?
    LIMIT 1
");
$stmt->execute([$reviewid]);
$review = $stmt->fetch();

if (!$review) {
    ulasanRespond(false, 'Ulasan tidak ditemukan.', [], 404);
}

$productid = (int)$review['productid'];
$isAuthor = (int)$review['userid'] === $uid;

$me = $conn->prepare("SELECT role FROM users WHERE userid = ? LIMIT 1");
$me->execute([$uid]);
$myRole = (string)($me->fetchColumn() ?: '');
$isAdmin = $myRole === 'admin';
$isSeller = $isAdmin || ((int)($review['penjual_id'] ?? 0) === $uid);

switch ($action) {
    case 'edit_ulasan':
        if (!$isAuthor) {
            ulasanRespond(false, 'Hanya penulis yang bisa mengedit ulasan ini.', [], 403, $productid);
        }

        $rating = (int)($_POST['rating'] ?? 0);
        $komentar = trim((string)($_POST['komentar'] ?? ''));

        if ($rating < 1 || $rating > 5) {
            ulasanRespond(false, 'Pilih bintang 1–5.', [], 422, $productid);
        }
        if ($komentar === '') {
            ulasanRespond(false, 'Tulis ulasanmu dulu.', [], 422, $productid);
        }
        if (panjangTeks($komentar) > 1000) {
            ulasanRespond(false, 'Ulasan maksimal 1000 karakter.', [], 422, $productid);
        }

        $update = $conn->prepare("UPDATE reviews SET rating = ?, komentar = ?, diedit_pada = CURRENT_TIMESTAMP WHERE reviewid = ? AND userid = ?");
        $update->execute([$rating, $komentar, $reviewid, $uid]);

        ulasanRespond(true, 'Ulasan berhasil diperbarui.', [
            'reviewid' => $reviewid,
            'rating' => $rating,
            'komentar' => $komentar
        ], 200, $productid);
        break;

    case 'hapus_ulasan':
        if (!$isAuthor && !$isAdmin) {
            ulasanRespond(false, 'Kamu tidak boleh menghapus ulasan ini.', [], 403, $productid);
        }

        try {
            // FK review_likes/review_replies memakai ON DELETE CASCADE.
            $conn->prepare("DELETE FROM reviews WHERE reviewid = ?")->execute([$reviewid]);
        } catch (Throwable $error) {
            ulasanRespond(false, 'Gagal menghapus ulasan. Coba lagi.', [], 500, $productid);
        }

        ulasanRespond(true, 'Ulasan berhasil dihapus.', ['reviewid' => $reviewid], 200, $productid);
        break;

    case 'like_ulasan':
        $cek = $conn->prepare("SELECT likeid FROM review_likes WHERE reviewid = ? AND userid = ? LIMIT 1");
        $cek->execute([$reviewid, $uid]);
        $like = $cek->fetch();

        if ($like) {
            $conn->prepare("DELETE FROM review_likes WHERE likeid = ?")->execute([$like['likeid']]);
            $liked = false;
            $message = 'Like pada ulasan dibatalkan.';
        } else {
            $conn->prepare("INSERT IGNORE INTO review_likes (reviewid, userid) VALUES (?, ?)")
                ->execute([$reviewid, $uid]);
            $liked = true;
            $message = 'Ulasan disukai.';
        }

        $countStmt = $conn->prepare("SELECT COUNT(*) FROM review_likes WHERE reviewid = ?");
        $countStmt->execute([$reviewid]);
        $likes = (int)$countStmt->fetchColumn();

        ulasanRespond(true, $message, [
            'reviewid' => $reviewid,
            'liked' => $liked,
            'likes' => $likes
        ], 200, $productid);
        break;

    case 'simpan_balasan':
        if (!$isSeller) {
            ulasanRespond(false, 'Hanya penjual produk atau admin yang bisa membalas ulasan.', [], 403, $productid);
        }

        $isi = trim((string)($_POST['isi'] ?? ''));
        if ($isi === '') {
            ulasanRespond(false, 'Tulis balasan dulu.', [], 422, $productid);
        }
        if (panjangTeks($isi) > 500) {
            ulasanRespond(false, 'Balasan maksimal 500 karakter.', [], 422, $productid);
        }

        $cekBalasan = $conn->prepare("SELECT replyid FROM review_replies WHERE reviewid = ? LIMIT 1");
        $cekBalasan->execute([$reviewid]);
        $balasanLama = $cekBalasan->fetch();

        if ($balasanLama) {
            $conn->prepare("UPDATE review_replies SET isi = ?, diedit_pada = CURRENT_TIMESTAMP WHERE replyid = ?")
                ->execute([$isi, $balasanLama['replyid']]);
            $message = 'Balasan berhasil diperbarui.';
        } else {
            $conn->prepare("INSERT INTO review_replies (reviewid, userid, isi) VALUES (?, ?, ?)")
                ->execute([$reviewid, $uid, $isi]);
            $message = 'Balasan berhasil dikirim.';
        }

        ulasanRespond(true, $message, [
            'reviewid' => $reviewid,
            'isi' => $isi
        ], 200, $productid);
        break;

    case 'hapus_balasan':
        if (!$isSeller) {
            ulasanRespond(false, 'Hanya penjual produk atau admin yang bisa menghapus balasan.', [], 403, $productid);
        }

        $delete = $conn->prepare("DELETE FROM review_replies WHERE reviewid = ?");
        $delete->execute([$reviewid]);

        if ($delete->rowCount() <= 0) {
            ulasanRespond(false, 'Balasan tidak ditemukan.', [], 404, $productid);
        }

        ulasanRespond(true, 'Balasan berhasil dihapus.', ['reviewid' => $reviewid], 200, $productid);
        break;

    default:
        ulasanRespond(false, 'Aksi tidak dikenal.', [], 400, $productid);
}

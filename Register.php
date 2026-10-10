<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (isset($_SESSION['userid'])) {
    header("Location: Home.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || $username === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 4) {
        $error = 'Password minimal 4 karakter.';
    } else {
        try {
            $cek = $conn->prepare("SELECT userid FROM users WHERE username = ? OR email = ? LIMIT 1");
            $cek->execute([$username, $email]);
            
            if ($cek->fetch(PDO::FETCH_ASSOC)) {
                $error = 'Username atau email sudah dipakai.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'pembeli';
                
                $ins = $conn->prepare("INSERT INTO users (nama_lengkap, username, password, email, role) VALUES (?, ?, ?, ?, ?)");
                if ($ins->execute([$nama, $username, $hash, $email, $role])) {
                    header("Location: Login.php?daftar=sukses");
                    exit;
                } else {
                    $error = 'Pendaftaran gagal, coba lagi.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan sistem, silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <style>
        :root {
            --navy: #4a0013;
            --blue: #800020;
            --gold: #ffd700;
            --muted: rgba(0,0,0,.55);
            --border: rgba(0,0,0,.15);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            color: #000;
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, #fffdf5 0%, #f5e6c8 100%);
        }
        .card { width: min(100%, 430px); padding: 38px; background: #fff; border-radius: 18px; box-shadow: 0 18px 45px rgba(74, 0, 19, .14); }
        h1 { margin: 0 0 8px; color: var(--navy); text-align: center; }
        .subtitle { margin: 0 0 28px; color: var(--muted); font-size: 14px; text-align: center; }
        .field { margin-bottom: 16px; }
        label { display: block; margin-bottom: 7px; color: var(--navy); font-size: 14px; font-weight: 600; }
        input { width: 100%; padding: 13px 14px; font: inherit; border: 1px solid var(--border); border-radius: 9px; outline: none; }
        input:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(128, 0, 32, .13); }
        button { width: 100%; margin-top: 8px; padding: 14px; color: white; font: inherit; font-weight: 700; background: var(--blue); border: 0; border-radius: 9px; cursor: pointer; }
        button:hover { background: #4a0013; }
        p { color: var(--muted); font-size: 14px; text-align: center; }
        a { color: var(--blue); font-weight: 700; text-decoration: none; }
        .err { padding: 11px 13px; border-radius: 9px; font-size: 14px; margin-bottom: 16px; background: #fdecec; color: #b42318; border: 1px solid #f5c6c0; }
        @media (max-width: 480px) { .card { padding: 30px 22px; } }
    </style>
</head>
<body>
    <main class="card">
        <h1>Skajumart</h1>
        <p class="subtitle">Daftar untuk mulai belanja</p>
        <?php if ($error !== ''): ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form action="Register.php" method="post">
            <div class="field">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Masukkan nama lengkap" value="<?php echo htmlspecialchars($_POST['nama_lengkap'] ?? ''); ?>" required>
            </div>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Pilih username" autocomplete="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Masukkan email" autocomplete="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Minimal 4 karakter" autocomplete="new-password" required>
            </div>
            <button type="submit">Daftar</button>
        </form>
        <p>Sudah punya akun? <a href="Login.php">Login di sini</a></p>
    </main>
</body>
</html>

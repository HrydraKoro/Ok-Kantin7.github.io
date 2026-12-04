<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';
require_once __DIR__ . '/password_policy.php';

if (isset($_SESSION['userid'])) {
    header("Location: Home.php");
    exit;
}

$error = '';
$old = [
    'nama_lengkap' => '',
    'username'     => '',
    'email'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $old['username']     = trim($_POST['username'] ?? '');
    $old['email']        = trim($_POST['email'] ?? '');
    $password            = $_POST['password'] ?? '';
    $password_confirm    = $_POST['password_confirm'] ?? '';

    if (!csrf_verify()) {
        $error = "Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.";
    } elseif ($old['nama_lengkap'] === '' || $old['username'] === '' || $old['email'] === '' || $password === '' || $password_confirm === '') {
        $error = "Semua kolom wajib diisi!";
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = "Format alamat email tidak valid!";
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $old['username'])) {
        $error = "Username 3-30 karakter, hanya huruf, angka, titik, garis bawah, atau strip.";
    } elseif (!password_is_strong($password)) {
        $error = password_policy_message();
    } elseif ($password !== $password_confirm) {
        $error = "Konfirmasi kata sandi tidak cocok!";
    } else {
        try {
            $cek = $conn->prepare("SELECT userid FROM users WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1");
            $cek->execute([$old['username'], $old['email']]);
            if ($cek->fetch()) {
                $error = "Username atau email sudah terdaftar!";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare("INSERT INTO users (nama_lengkap, username, password, email, role) VALUES (?, ?, ?, ?, 'pembeli')");
                $ins->execute([$old['nama_lengkap'], $old['username'], $hash, $old['email']]);

                header("Location: Login.php?daftar=sukses");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan sistem, coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun - OK-KANTIN7</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
    :root {
      --primary-red: #800020;
      --primary-yellow: #FFD700;
      --accent-red-dark: #600018;
      --bg-cream: #FDFBF7;
      --text-dark: #1A1A1A;
      --text-gray: #666666;
      --border-color: #E8E8E8;
    }
    body { background-color: var(--bg-cream); color: var(--text-dark); min-height: 100vh; }
    .auth-navbar {
      display: flex; justify-content: space-between; align-items: center;
      padding: 24px 80px; background: #fff; border-bottom: 1px solid var(--border-color);
    }
    .brand-logo {
      display: flex; align-items: center; gap: 10px; font-size: 24px;
      font-weight: 800; color: var(--text-dark); text-decoration: none;
      white-space: nowrap; flex-shrink: 0;
    }
    .brand-logo i { color: var(--primary-red); }
    .brand-logo img { width: clamp(44px, 3.4vw, 48px); height: clamp(44px, 3.4vw, 48px); object-fit: contain; background: transparent; border-radius: 0; flex-shrink: 0; }
    .btn {
      display: inline-flex; align-items: center; justify-content: center;
      padding: 12px 24px; font-weight: 700; border-radius: 50px; border: none;
      cursor: pointer; transition: all .2s ease; text-decoration: none; gap: 8px; font-size: 14px;
    }
    .btn-yellow { background-color: var(--primary-yellow); color: #000; }
    .btn-yellow:hover { background-color: #e6c200; transform: translateY(-2px); }
    .btn-red { background-color: var(--primary-red); color: #fff; }
    .btn-red:hover { background-color: var(--accent-red-dark); transform: translateY(-2px); }
    .auth-container {
      display: flex; max-width: 1080px; margin: 40px auto; background: #fff;
      border-radius: 24px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,.06);
    }
    .auth-banner-left {
      flex: 1; background: linear-gradient(135deg, var(--primary-red) 0%, #4A0013 100%);
      padding: 60px; color: #fff; display: flex; flex-direction: column; justify-content: space-between;
    }
    .auth-banner-left .badge {
      background: rgba(255,255,255,.2); padding: 6px 16px; border-radius: 20px;
      font-size: 13px; font-weight: 700; display: inline-block; margin-bottom: 15px;
    }
    .auth-banner-left h1 { font-size: 38px; line-height: 1.2; font-weight: 800; margin-bottom: 15px; }
    .auth-banner-left p { opacity: .9; font-size: 15px; line-height: 1.6; }
    .auth-form-right { width: 480px; max-width: 100%; padding: 50px; }
    .auth-form-right h2 { font-size: 26px; margin-bottom: 6px; }
    .auth-form-right .sub { color: var(--text-gray); font-size: 14px; margin-bottom: 26px; }
    .form-group { margin-bottom: 18px; }
    .form-group label { display: block; font-weight: 700; margin-bottom: 8px; font-size: 14px; }
    .form-group input {
      width: 100%; padding: 14px 16px; border: 1px solid var(--border-color);
      border-radius: 10px; font-size: 14px; outline: none; font-family: inherit;
    }
    .form-group input:focus { border-color: var(--primary-red); }
    .form-group input.error-border { border-color: #b42318; }
    .pass-wrap { position: relative; }
    .pass-wrap input { padding-right: 46px; }
    .pass-toggle {
      position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
      background: none; border: none; cursor: pointer; color: var(--text-gray);
      font-size: 15px; padding: 0;
    }
    .pass-error-text { color: #b42318; font-size: 12px; font-weight: 600; margin-top: 6px; display: none; }
    .err-box {
      padding: 12px 14px; border-radius: 10px; font-size: 13px; font-weight: 600;
      margin-bottom: 20px; background: #fdecec; color: #b42318; border: 1px solid #f5c6c0;
    }
    .btn-submit { width: 100%; padding: 14px; border-radius: 10px; font-size: 16px; }
    .auth-switch { text-align: center; margin-top: 18px; font-size: 14px; color: var(--text-gray); }
    .auth-switch a { color: var(--primary-red); font-weight: 700; text-decoration: none; }
    @media (max-width: 900px) {
      .auth-navbar { padding: 16px 20px; gap: 12px; }
      .brand-logo { font-size: 20px; gap: 8px; }
      .auth-navbar .btn { padding: 10px 16px; font-size: 13px; }
      .auth-container { flex-direction: column; margin: 20px; }
      .auth-banner-left { padding: 36px 28px; }
      .auth-banner-left h1 { font-size: 26px; }
      .auth-form-right { width: 100%; padding: 36px 24px; }
    }
    @media (max-width: 480px) {
      .auth-navbar { gap: 8px; }
      .brand-logo { font-size: 18px; }
    }
  </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body>

  <header class="auth-navbar">
    <a href="Home.php" class="brand-logo">
      <?php if ($siteLogo !== ''): ?>
        <?= site_logo_img() ?>
      <?php else: ?>
        <i class="fa-solid fa-utensils"></i>
      <?php endif; ?>
      <span>OK-KANTIN7</span>
    </a>
    <a href="Login.php" data-back class="btn btn-yellow btn-lift"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
  </header>

  <main class="auth-container">
    <div class="auth-banner-left">
      <div>
        <span class="badge">FRESH &bull; HOT &bull; DELICIOUS</span>
        <h1>Buat Akun OK-KANTIN7</h1>
        <p>Daftar sekarang dan pesan makanan favoritmu tanpa perlu antre di kantin sekolah.</p>
      </div>
      <div style="font-size:12px; opacity:.8; text-align:center;">
        &copy; 2026 OK-KANTIN7. All Rights Reserved.
      </div>
    </div>

    <div class="auth-form-right">
      <h2>Daftar Akun</h2>
      <p class="sub">Lengkapi data di bawah untuk membuat akun baru.</p>

      <?php if ($error !== ''): ?>
        <div class="err-box"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form action="Register.php" method="post" onsubmit="return validateRegister()">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama_lengkap" placeholder="Contoh: Budi Santoso" autocomplete="name" required
            value="<?php echo htmlspecialchars($old['nama_lengkap']); ?>">
        </div>

        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" placeholder="Contoh: budi123" autocomplete="username" required
            value="<?php echo htmlspecialchars($old['username']); ?>">
        </div>

        <div class="form-group">
          <label>Alamat Email</label>
          <input type="email" name="email" placeholder="nama@email.com" autocomplete="email" required
            value="<?php echo htmlspecialchars($old['email']); ?>">
        </div>

        <div class="form-group">
          <label>Kata Sandi</label>
          <div class="pass-wrap">
            <input type="password" id="reg_password" name="password" placeholder="Minimal 8 karakter (huruf besar, kecil, angka)" autocomplete="new-password" required oninput="checkPassMatch()">
            <button type="button" class="pass-toggle" onclick="togglePass('reg_password', 'eyeIcon_reg')" aria-label="Tampilkan password">
              <i class="fa-solid fa-eye" id="eyeIcon_reg"></i>
            </button>
          </div>
          <div id="pass_policy_msg" class="pass-error-text">Password minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, serta angka.</div>
        </div>

        <div class="form-group">
          <label>Konfirmasi Kata Sandi</label>
          <div class="pass-wrap">
            <input type="password" id="reg_password_confirm" name="password_confirm" placeholder="Ulangi kata sandi" required oninput="checkPassMatch()">
            <button type="button" class="pass-toggle" onclick="togglePass('reg_password_confirm', 'eyeIcon_reg_conf')" aria-label="Tampilkan password">
              <i class="fa-solid fa-eye" id="eyeIcon_reg_conf"></i>
            </button>
          </div>
          <div id="pass_error_msg" class="pass-error-text">Kata sandi tidak cocok!</div>
        </div>

        <button type="submit" class="btn btn-red btn-submit btn-lift btn-shine" style="margin-top:8px;">
          Buat Akun Baru <i class="fa-solid fa-user-plus"></i>
        </button>
      </form>

      <p class="auth-switch">Sudah punya akun? <a href="Login.php">Masuk di sini</a></p>
    </div>
  </main>

  <script>
    function togglePass(inputId, iconId) {
      const input = document.getElementById(inputId);
      const icon = document.getElementById(iconId);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      icon.classList.toggle('fa-eye', !show);
      icon.classList.toggle('fa-eye-slash', show);
    }

    function checkPassMatch() {
      const pass1 = document.getElementById('reg_password').value;
      const pass2 = document.getElementById('reg_password_confirm').value;
      const errMsg = document.getElementById('pass_error_msg');
      const inputConf = document.getElementById('reg_password_confirm');

      if (pass2.length > 0 && pass1 !== pass2) {
        errMsg.style.display = 'block';
        inputConf.classList.add('error-border');
      } else {
        errMsg.style.display = 'none';
        inputConf.classList.remove('error-border');
      }
    }

    function validateRegister() {
      const pass1 = document.getElementById('reg_password').value;
      const pass2 = document.getElementById('reg_password_confirm').value;
      const policyMsg = document.getElementById('pass_policy_msg');
      const policyOk = pass1.length >= 8 && /[a-z]/.test(pass1) && /[A-Z]/.test(pass1) && /[0-9]/.test(pass1);

      if (!policyOk) {
        if (policyMsg) policyMsg.style.display = 'block';
        document.getElementById('reg_password').focus();
        document.getElementById('reg_password').classList.add('error-border');
        return false;
      }
      if (policyMsg) policyMsg.style.display = 'none';
      if (pass1 !== pass2) {
        document.getElementById('pass_error_msg').style.display = 'block';
        document.getElementById('reg_password_confirm').classList.add('error-border');
        document.getElementById('reg_password_confirm').focus();
        return false;
      }
      return true;
    }
  </script>
  <script src="password_strength.js?v=1" defer></script>
</body>
</html>

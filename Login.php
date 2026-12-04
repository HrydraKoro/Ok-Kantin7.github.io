<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/rate_limit.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';

if (isset($_SESSION['userid'])) {
    $roleNow = strtolower((string)($_SESSION['role'] ?? $_SESSION['Level'] ?? ''));
    header("Location: " . ($roleNow === 'admin' ? 'admin.php' : 'Home.php'));
    exit;
}

$error = '';
$oldUsername = '';

// Ambil pesan error dari redirect (PRG) agar tombol Back tidak memunculkan
// peringatan "Confirm Form Resubmission".
if (isset($_SESSION['login_error'])) {
    $error = (string)$_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
if (isset($_SESSION['login_old_username'])) {
    $oldUsername = (string)$_SESSION['login_old_username'];
    unset($_SESSION['login_old_username']);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $rateIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $rateId = $rateIp . '|' . strtolower($username);

    if (!csrf_verify()) {
        $error = "Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.";
    } elseif ($username === '' || $password === '') {
        $error = "Username atau password salah!";
    } elseif (rl_too_many('login', $rateId, 5, 900) || rl_too_many('login_ip', $rateIp, 20, 900)) {
        $error = "Terlalu banyak percobaan login. Coba lagi dalam 15 menit.";
    } else {
        try {
            $stmt = $conn->prepare("SELECT userid, nama_lengkap, username, password, email, role, COALESCE(dark_mode, FALSE) AS dark_mode FROM users WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1");
            $stmt->execute([$username, $username]);
            $data = $stmt->fetch();

            if ($data) {
                $stored = (string)$data['password'];
                $passOk = password_verify($password, $stored);

                // Migrasi akun lama: plaintext atau MD5 diubah ke password_hash saat login berhasil.
                if (!$passOk && $stored !== '' && empty(password_get_info($stored)['algo'])) {
                    $legacyOk = hash_equals($stored, $password)
                        || (strlen($stored) === 32 && hash_equals(strtolower($stored), md5($password)));
                    if ($legacyOk) {
                        $passOk = true;
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $conn->prepare("UPDATE users SET password = ? WHERE userid = ?")
                            ->execute([$newHash, $data['userid']]);
                    }
                }

                if (!$passOk) {
                    rl_hit('login', $rateId, 900, 5);
                    rl_hit('login_ip', $rateIp, 900, 20);
                    $error = "Username atau password salah!";
                } else {
                    // Naikkan biaya hash lama (mis. bcrypt cost 6) tanpa mengubah password.
                    if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                        $conn->prepare("UPDATE users SET password = ? WHERE userid = ?")
                            ->execute([password_hash($password, PASSWORD_DEFAULT), $data['userid']]);
                    }

                    // Cek blokir hanya setelah password terbukti benar.
                    $isBanned = false;
                    $banReason = '';
                    try {
                        $bq = $conn->prepare("SELECT is_banned, banned_reason FROM users WHERE userid = ? LIMIT 1");
                        $bq->execute([$data['userid']]);
                        $brow = $bq->fetch();
                        $isBanned = !empty($brow['is_banned']);
                        $banReason = trim((string)($brow['banned_reason'] ?? ''));
                    } catch (Throwable $e) {
                        // Kolom blokir belum tersedia; biarkan login berjalan normal.
                    }

                    if ($isBanned) {
                        $error = "Akun kamu telah diblokir oleh admin." . ($banReason !== '' ? " Alasan: {$banReason}" : " Hubungi admin sekolah untuk informasi lebih lanjut.");
                    } else {
                        rl_clear('login', $rateId);
                        rl_clear('login_ip', $rateIp);
                        session_regenerate_id(true);
                        unset($_SESSION['session_version']);

                        $_SESSION['UserID'] = $data['userid'];
                        $_SESSION['Username'] = $data['username'];
                        $_SESSION['Level'] = $data['role'];

                        $_SESSION['userid'] = $data['userid'];
                        $_SESSION['nama'] = $data['nama_lengkap'];
                        $_SESSION['nama_lengkap'] = $data['nama_lengkap'];
                        $_SESSION['username'] = $data['username'];
                        $_SESSION['email'] = $data['email'];
                        $_SESSION['role'] = $data['role'];
                        $_SESSION['dark_mode'] = strtolower((string)$data['role']) !== 'admin'
                            && !empty($data['dark_mode']);

                        if ($remember) {
                            setcookie('ingat_username', $data['username'], [
                                'expires' => time() + 7 * 86400,
                                'path' => '/',
                                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                                'httponly' => true,
                                'samesite' => 'Lax',
                            ]);
                        } else {
                            setcookie('ingat_username', '', time() - 3600, '/');
                        }

                        $roleLogin = strtolower((string)($data['role'] ?? ''));
                        header("Location: " . ($roleLogin === 'admin' ? 'admin.php' : 'Home.php'));
                        exit;
                    }
                }
            } else {
                rl_hit('login', $rateId, 900, 5);
                rl_hit('login_ip', $rateIp, 900, 20);
                $error = "Username atau password salah!";
            }
        } catch (PDOException $e) {
            error_log('Login gagal: ' . $e->getMessage());
            $error = "Terjadi kesalahan sistem, coba lagi.";
        }
    }

    if ($error !== '') {
        // Post/Redirect/Get: tampilkan error lewat GET supaya halaman login
        // tidak tersimpan sebagai hasil POST di riwayat browser.
        $_SESSION['login_error'] = $error;
        $_SESSION['login_old_username'] = $username;
        header('Location: Login.php', true, 303);
        exit;
    }
}

$ingat = $_COOKIE['ingat_username'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - OK-KANTIN7</title>
  <!-- Google Fonts & FontAwesome Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Plus Jakarta Sans', sans-serif;
    }

    :root {
      --primary-red: #800020;
      --primary-yellow: #FFD700;
      --accent-red-dark: #C0120F;
      --bg-cream: #FDFBF7;
      --text-dark: #1A1A1A;
      --text-gray: #666666;
      --border-color: #E8E8E8;
    }

    body {
      background-color: var(--bg-cream);
      color: var(--text-dark);
      min-height: 100vh;
    }

    /* Navbar Login */
    .auth-navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      padding: 24px 80px;
      background: #fff;
      border-bottom: 1px solid var(--border-color);
    }

    .brand-logo {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 24px;
      font-weight: 800;
      color: var(--text-dark);
      text-decoration: none;
      white-space: nowrap;
      flex-shrink: 0;
    }
    .guest-extra { display: inline; }

    .brand-logo i {
      color: var(--primary-red);
    }

    .brand-logo img {
      width: clamp(44px, 3.4vw, 48px);
      height: clamp(44px, 3.4vw, 48px);
      object-fit: contain;
      background: transparent;
      border-radius: 0;
      flex-shrink: 0;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 12px 24px;
      font-weight: 700;
      border-radius: 50px;
      border: none;
      cursor: pointer;
      transition: all 0.2s ease;
      text-decoration: none;
      gap: 8px;
      font-size: 14px;
    }

    .btn-yellow {
      background-color: var(--primary-yellow);
      color: #000;
    }

    .btn-yellow:hover {
      background-color: #e6c200;
      transform: translateY(-2px);
    }

    .btn-red {
      background-color: var(--primary-red);
      color: #fff;
    }

    .btn-red:hover {
      background-color: var(--accent-red-dark);
      transform: translateY(-2px);
    }

    /* Form Container Layout */
    .auth-container {
      display: flex;
      max-width: 1280px;
      margin: 40px auto;
      background: #fff;
      border-radius: 24px;
      overflow: hidden;
      box-shadow: 0 20px 40px rgba(0,0,0,0.06);
    }

    .auth-banner-left {
      flex: 1;
      background: linear-gradient(135deg, var(--primary-red) 0%, #4A0013 100%);
      padding: 60px;
      color: #fff;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .auth-back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      width: fit-content;
      margin-bottom: 18px;
      color: #fff;
      opacity: 0.88;
      font-size: 14px;
      font-weight: 700;
      text-decoration: none;
      transition: opacity .15s, transform .15s;
    }

    .auth-back-link:hover {
      opacity: 1;
      transform: translateX(-2px);
    }

    .auth-banner-left .badge {
      background: rgba(255,255,255,0.2);
      padding: 6px 16px;
      border-radius: 20px;
      font-size: 13px;
      font-weight: 700;
      display: inline-block;
      margin-bottom: 15px;
    }

    .auth-banner-left h1 {
      font-size: 42px;
      line-height: 1.2;
      font-weight: 800;
      margin-bottom: 15px;
    }

    .auth-banner-left p {
      opacity: 0.9;
      font-size: 15px;
      line-height: 1.6;
    }

    .delivery-illustration {
      width: 100%;
      text-align: center;
      margin-top: 30px;
    }

    .auth-form-right {
      width: 480px;
      max-width: 100%;
      padding: 60px 50px;
    }

    .auth-tabs {
      display: flex;
      background: #f0f0f0;
      border-radius: 12px;
      padding: 4px;
      margin-bottom: 30px;
    }

    .auth-tab-btn {
      flex: 1;
      padding: 12px;
      border: none;
      background: transparent;
      font-weight: 700;
      border-radius: 8px;
      cursor: pointer;
      color: var(--text-gray);
      transition: 0.2s;
      font-size: 14px;
    }

    .auth-tab-btn.active {
      background: #fff;
      color: var(--text-dark);
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      font-weight: 700;
      margin-bottom: 8px;
      font-size: 14px;
    }

    .form-group input {
      width: 100%;
      padding: 14px 16px;
      border: 1px solid var(--border-color);
      border-radius: 10px;
      font-size: 14px;
      outline: none;
      font-family: inherit;
    }

    .form-group input:focus {
      border-color: var(--primary-red);
    }

    .form-group input.error-border {
      border-color: #b42318;
    }

    .pass-wrap {
      position: relative;
    }

    .pass-wrap input {
      padding-right: 46px;
    }

    .pass-toggle {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: var(--text-gray);
      font-size: 15px;
      padding: 0;
    }

    .pass-error-text {
      color: #b42318;
      font-size: 12px;
      font-weight: 600;
      margin-top: 6px;
      display: none;
    }

    .form-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
      font-size: 13px;
    }

    .form-actions label {
      display: flex;
      align-items: center;
      gap: 7px;
      cursor: pointer;
      color: var(--text-gray);
    }

    .form-actions input[type=checkbox] {
      width: 16px;
      height: 16px;
      accent-color: var(--primary-red);
    }

    .form-actions a {
      color: var(--primary-red);
      text-decoration: none;
      font-weight: 600;
    }

    .btn-submit {
      width: 100%;
      padding: 14px;
      border-radius: 10px;
      font-size: 16px;
    }

    .err-box {
      padding: 12px 14px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 20px;
      background: #fdecec;
      color: #b42318;
      border: 1px solid #f5c6c0;
    }

    .ok-box {
      padding: 12px 14px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 20px;
      background: #fff8dd;
      color: #7a5b00;
      border: 1px solid var(--primary-yellow);
    }

    @media (max-width: 900px) {
      .auth-navbar {
        padding: 16px 20px;
      }

      .brand-logo {
        font-size: 20px;
        gap: 8px;
      }

      .auth-navbar .btn {
        padding: 10px 16px;
        font-size: 13px;
      }

      .auth-container {
        flex-direction: column;
        margin: 20px;
      }

      .auth-banner-left {
        padding: 36px 28px;
      }

      .auth-banner-left h1 {
        font-size: 28px;
      }

      .delivery-illustration {
        display: none;
      }

      .auth-form-right {
        width: 100%;
        padding: 36px 24px;
      }
    }
    @media (max-width: 480px) {
      .guest-extra { display: none; }
      .auth-navbar { gap: 8px; }
      .brand-logo { font-size: 18px; }
    }
  </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body>

  <!-- Navbar Login -->
  <header class="auth-navbar">
    <a href="Home.php" class="brand-logo">
      <?php if ($siteLogo !== ''): ?>
        <?= site_logo_img() ?>
      <?php else: ?>
        <i class="fa-solid fa-utensils"></i>
      <?php endif; ?>
      <span>OK-KANTIN7</span>
    </a>
    <a href="Home.php" class="btn btn-yellow btn-lift">
      Masuk<span class="guest-extra"> Sebagai Tamu</span> <i class="fa-solid fa-arrow-right"></i>
    </a>
  </header>

  <!-- Container Form Login -->
  <main class="auth-container">

    <!-- Banner Kiri -->
    <div class="auth-banner-left">
      <div>
        <a href="Home.php" data-back class="auth-back-link">
          <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
        <span class="badge">FRESH • HOT • DELICIOUS</span>
        <h1>Nikmati Kuliner Terbaik Bersama OK-KANTIN7</h1>
        <p>Pesan makanan favoritmu dari kantin sekolah, lalu ambil langsung di stan tanpa perlu antre.</p>
      </div>

      <div class="delivery-illustration anim-float">
        <svg viewBox="0 0 500 300" width="100%" height="220" xmlns="http://www.w3.org/2000/svg">
          <circle cx="250" cy="180" r="100" fill="rgba(255,255,255,0.1)"/>
          <path d="M120 220 L380 220" stroke="#fff" stroke-width="4" stroke-dasharray="10 10"/>
          <rect x="200" y="140" width="100" height="50" rx="10" fill="#FFD700"/>
          <circle cx="180" cy="210" r="30" fill="#222" stroke="#fff" stroke-width="6"/>
          <circle cx="320" cy="210" r="30" fill="#222" stroke="#fff" stroke-width="6"/>
          <path d="M220 140 L250 90 L290 140 Z" fill="#fff"/>
          <circle cx="260" cy="70" r="18" fill="#FFD700"/>
          <rect x="300" y="110" width="50" height="40" rx="5" fill="#fff"/>
          <text x="308" y="135" font-weight="bold" font-size="12" fill="#800020">FOOD</text>
        </svg>
      </div>

      <div style="font-size: 12px; opacity: 0.8; text-align: center;">
        © 2026 OK-KANTIN7. All Rights Reserved.
      </div>
    </div>

    <!-- Form Kanan -->
    <div class="auth-form-right">

      <div class="auth-tabs">
        <button type="button" class="auth-tab-btn active" id="tab-login-btn" onclick="toggleAuthTab('login')">Login</button>
        <button type="button" class="auth-tab-btn" id="tab-register-btn" onclick="toggleAuthTab('register')">Daftar Akun</button>
      </div>

      <!-- Form Login (tersambung ke database, sukses -> Home.php) -->
      <form id="form-login" action="Login.php" method="post">
        <?= csrf_field() ?>
        <?php if (!empty($error)): ?><div class="err-box"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'sukses'): ?>
          <div class="ok-box">Pendaftaran berhasil! Silakan login.</div>
        <?php endif; ?>

        <div class="form-group">
          <label>Username / Email</label>
          <input type="text" name="username" placeholder="Masukkan username atau email" autocomplete="username" required
            value="<?php echo htmlspecialchars($oldUsername !== '' ? $oldUsername : $ingat); ?>">
        </div>

        <div class="form-group">
          <label>Kata Sandi</label>
          <div class="pass-wrap">
            <input type="password" id="password_login" name="password" placeholder="••••••••" autocomplete="current-password" required>
            <button type="button" class="pass-toggle" onclick="togglePass('password_login', 'eyeIcon_login')" aria-label="Tampilkan password">
              <i class="fa-solid fa-eye" id="eyeIcon_login"></i>
            </button>
          </div>
        </div>

        <div class="form-actions">
          <label><input type="checkbox" name="remember" <?php echo $ingat !== '' ? 'checked' : ''; ?>> Ingat saya</label>
          <a href="minta_reset.php">Lupa Password?</a>
        </div>

        <button type="submit" class="btn btn-red btn-submit btn-lift btn-shine">
          Masuk Sekarang <i class="fa-solid fa-right-to-bracket"></i>
        </button>
      </form>

      <!-- Form Register (tersambung ke Register.php) -->
      <form id="form-register" action="Register.php" method="post" style="display: none;" onsubmit="return validateRegister()">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama_lengkap" placeholder="Contoh: Budi Santoso" autocomplete="name" required>
        </div>

        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" placeholder="Contoh: budi123" autocomplete="username" required>
        </div>

        <div class="form-group">
          <label>Alamat Email</label>
          <input type="email" name="email" placeholder="nama@email.com" autocomplete="email" required>
        </div>

        <!-- Password Utama -->
        <div class="form-group">
          <label>Kata Sandi</label>
          <div class="pass-wrap">
            <input type="password" id="reg_password" name="password" placeholder="Minimal 8 karakter (huruf besar, kecil, angka)" autocomplete="new-password" required minlength="8" oninput="checkPassMatch()">
            <button type="button" class="pass-toggle" onclick="togglePass('reg_password', 'eyeIcon_reg')" aria-label="Tampilkan password">
              <i class="fa-solid fa-eye" id="eyeIcon_reg"></i>
            </button>
          </div>
        </div>

        <!-- Konfirmasi Password -->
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

        <button type="submit" class="btn btn-yellow btn-submit btn-lift" style="color: #000;">
          Buat Akun Baru <i class="fa-solid fa-user-plus"></i>
        </button>
      </form>

    </div>

  </main>

  <script>
    // Toggle tab pendaftaran & login
    function toggleAuthTab(tabName) {
      const loginForm = document.getElementById('form-login');
      const registerForm = document.getElementById('form-register');
      const loginTabBtn = document.getElementById('tab-login-btn');
      const registerTabBtn = document.getElementById('tab-register-btn');

      if (tabName === 'login') {
        loginForm.style.display = 'block';
        registerForm.style.display = 'none';
        loginTabBtn.classList.add('active');
        registerTabBtn.classList.remove('active');
      } else {
        loginForm.style.display = 'none';
        registerForm.style.display = 'block';
        registerTabBtn.classList.add('active');
        loginTabBtn.classList.remove('active');
      }
    }

    // Fungsi Toggle tampilkan/sembunyikan password
    function togglePass(inputId, iconId) {
      const input = document.getElementById(inputId);
      const icon = document.getElementById(iconId);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      icon.classList.toggle('fa-eye', !show);
      icon.classList.toggle('fa-eye-slash', show);
    }

    // Pengecekan kecocokan konfirmasi password secara real-time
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

    // Validasi pencegah submit jika password tidak cocok
    function validateRegister() {
        const pass1 = document.getElementById('reg_password').value;
        const pass2 = document.getElementById('reg_password_confirm').value;

        const policyOk = pass1.length >= 8 && /[a-z]/.test(pass1) && /[A-Z]/.test(pass1) && /[0-9]/.test(pass1);
        if (!policyOk) {
            document.getElementById('reg_password').focus();
            document.getElementById('reg_password').classList.add('error-border');
            alert('Password minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, serta angka.');
            return false;
        }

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
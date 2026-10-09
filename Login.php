<?php
session_start();

require_once __DIR__ . '/koneksi.php';

if (isset($_SESSION['userid'])) {
    header("Location: Home.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username atau password salah!";
    } elseif (!isset($conn) || $conn->connect_error) {
        $error = "Koneksi database gagal!";
    } else {

        $stmt = $conn->prepare("SELECT userid, nama_lengkap, username, password, email, role FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $query = $stmt->get_result();

        if ($query->num_rows > 0) {
            $data = $query->fetch_assoc();

            $passOk = password_verify($password, (string)$data['password'])
                || hash_equals((string)$data['password'], (string)$password);

            if ($passOk) {
                // Kunci session versi lama (biar kode lain tetap jalan) + versi baru yang dipakai profile.php
                $_SESSION['UserID'] = $data['userid'];
                $_SESSION['Username'] = $data['username'];
                $_SESSION['Level'] = $data['role'];

                $_SESSION['userid'] = $data['userid'];
                $_SESSION['nama'] = $data['nama_lengkap'];
                $_SESSION['nama_lengkap'] = $data['nama_lengkap'];
                $_SESSION['username'] = $data['username'];
                $_SESSION['email'] = $data['email'];
                $_SESSION['role'] = $data['role'];

                header("Location: Home.php");
                exit;
            } else {
                $error = "Username atau password salah!";
            }
        } else {
            $error = "Username atau password salah!";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Login Sekolah</title>
	<link rel="stylesheet" href="lux.css?v=2">
	<style>
		:root {
			--navy: #4a0013;
			--blue: #800020;
			--gold: #ffd700;
			--light-blue: #fff7e6;
			--text: #000;
			--muted: rgba(0,0,0,.55);
			--border: rgba(0,0,0,.15);
		}

		* { box-sizing: border-box; }

		body {
			margin: 0;
			min-height: 100vh;
			display: ggrid;
			place-items: center;
			padding: 24px;
			color: var(--text);
			font-family: "Segoe UI", Arial, sans-serif;
			background: linear-gradient(135deg, #fffdf5 0%, #f5e6c8 100%);
		}

		.login-card {
			width: min(100%, 430px);
			padding: 42px 38px 34px;
			background: #ffffff;
			border: 1px solid rgba(255, 255, 255, 0.8);
			border-radius: 18px;
			box-shadow: 0 18px 45px rgba(74, 0, 19, 0.14);
		}

		.school-mark {
			width: 64px;
			height: 64px;
			display: grid;
			place-items: center;
			margin: 0 auto 20px;
			color: #ffffff;
			font-size: 28px;
			font-weight: 700;
			background: var(--blue);
			border-radius: 16px;
		}

		h1 {
			margin: 0;
			color: var(--navy);
			font-size: 28px;
			text-align: center;
		}

		.subtitle {
			margin: 8px 0 30px;
			color: var(--muted);
			font-size: 14px;
			text-align: center;
		}

		label {
			display: block;
			margin: 0 0 8px;
			color: var(--navy);
			font-size: 14px;
			font-weight: 600;
		}

		.field { margin-bottom: 18px; }

		input {
			width: 100%;
			padding: 13px 14px;
			color: var(--text);
			font: inherit;
			border: 1px solid var(--border);
			border-radius: 9px;
			outline: none;
			transition: border-color 0.2s, box-shadow 0.2s;
		}

		input:focus {
			border-color: var(--blue);
			box-shadow: 0 0 0 3px rgba(128, 0, 32, 0.13);
		}

		.password-wrap { position: relative; }
		.password-wrap input { padding-right: 48px; }

		.toggle-password {
			position: absolute;
			top: 50%;
			right: 10px;
			width: 34px;
			height: 34px;
			display: grid;
			place-items: center;
			padding: 0;
			color: var(--muted);
			background: transparent;
			border: 0;
			border-radius: 6px;
			cursor: pointer;
			transform: translateY(-50%);
		}

		.toggle-password:hover { color: var(--blue); background: var(--light-blue); }
		.toggle-password svg { width: 20px; height: 20px; }

		.login-button {
			width: 100%;
			margin-top: 8px;
			padding: 14px;
			color: #ffffff;
			font: inherit;
			font-weight: 700;
			background: var(--blue);
			border: 0;
			border-radius: 9px;
			cursor: pointer;
			transition: background 0.2s, transform 0.2s;
		}

		.login-button:hover { background: #4a0013; transform: translateY(-1px); }

		.register-text {
			margin: 24px 0 0;
			color: var(--muted);
			font-size: 14px;
			text-align: center;
		}

		.register-text a { color: var(--blue); font-weight: 700; text-decoration: none; }
		.register-text a:hover { text-decoration: underline; }

		@media (max-width: 480px) {
			.login-card { padding: 32px 22px 28px; }
		}
	</style>
</head>
<body>
	<main class="login-card">
		<h1>Skajumart</h1>
		<p class="subtitle">Masuk ke marketplace sekolah</p>

		<?php if (!empty($error)): ?>
			<div style="padding:11px 13px;border-radius:9px;font-size:14px;margin-bottom:16px;background:#fdecec;color:#b42318;border:1px solid #f5c6c0;"><?php echo htmlspecialchars($error); ?></div>
		<?php endif; ?>
		<?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'sukses'): ?>
			<div style="padding:11px 13px;border-radius:9px;font-size:14px;margin-bottom:16px;background:#e8f8ec;color:#157347;border:1px solid #bfe6c8;">Pendaftaran berhasil! Silakan login.</div>
		<?php endif; ?>

		<form action="Login.php" method="post">
			<div class="field">
				<label for="username">Username atau Email</label>
				<input type="text" id="username" name="username" placeholder="Masukkan username atau email" autocomplete="username" required>
			</div>

			<div class="field">
				<label for="password">Password</label>
				<div class="password-wrap">
					<input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
					<button class="toggle-password" type="button" aria-label="Tampilkan password" title="Tampilkan password">
						<svg class="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
							<circle cx="12" cy="12" r="3"></circle>
						</svg>
					</button>
				</div>
			</div>

			<button class="login-button" type="submit">Login</button>
		</form>

		<p class="register-text"><a href="minta_reset.php">Lupa password?</a></p>
		<p class="register-text">Belum punya akun? <a href="Register.php">Buat di sini</a></p>
	</main>

	<script>
		const passwordInput = document.getElementById('password');
		const toggleButton = document.querySelector('.toggle-password');
		const eyeIcon = document.querySelector('.eye-icon');

		toggleButton.addEventListener('click', () => {
			const isHidden = passwordInput.type === 'password';
			passwordInput.type = isHidden ? 'text' : 'password';
			toggleButton.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
			toggleButton.setAttribute('title', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
			eyeIcon.innerHTML = isHidden
				? '<path d="M3 3l18 18"></path><path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17.4 17.4 0 0 1-3.1 3.9"></path><path d="M6.6 6.6C3.8 8.4 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 4.1-.8"></path>'
				: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle>';
		});
	</script>
</body>
</html>

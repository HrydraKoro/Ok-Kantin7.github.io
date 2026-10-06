<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Sekolah</title>
    <style>
        :root { 
            --navy: #12304a; 
            --blue: #2f80ed; 
            --muted: #718096; 
            --border: #d9e5ef; }
        * { 
            box-sizing: border-box; }
        body { 
            margin: 0; 
            min-height: 100vh; 
            display: grid; 
            place-items: center; 
            padding: 24px; 
            color: #183247; 
            font-family: "Segoe UI", Arial, sans-serif; 
            background: linear-gradient(135deg, #f7fbff, #dceeff); }
        .card { width: min(100%, 430px); padding: 38px; background: #fff; border-radius: 18px; box-shadow: 0 18px 45px rgba(25, 69, 105, .14); }
        h1 { margin: 0 0 8px; color: var(--navy); text-align: center; }
        .subtitle { margin: 0 0 28px; color: var(--muted); font-size: 14px; text-align: center; }
        .field { margin-bottom: 16px; }
        label { display: block; margin-bottom: 7px; color: var(--navy); font-size: 14px; font-weight: 600; }
        input { width: 100%; padding: 13px 14px; font: inherit; border: 1px solid var(--border); border-radius: 9px; outline: none; }
        input:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(47, 128, 237, .13); }
        button { width: 100%; margin-top: 8px; padding: 14px; color: white; font: inherit; font-weight: 700; background: var(--blue); border: 0; border-radius: 9px; cursor: pointer; }
        p { color: var(--muted); font-size: 14px; text-align: center; }
        a { color: var(--blue); font-weight: 700; text-decoration: none; }
        @media (max-width: 480px) { .card { padding: 30px 22px; } }
    </style>
</head>
<body>
    <main class="card">
        <h1>Buat Akun</h1>
        <p class="subtitle">Daftar untuk mengakses portal sekolah</p>
        <form action="#" method="post">
            <div class="field">
                <label for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" placeholder="Masukkan nama lengkap" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Masukkan email" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Buat password" autocomplete="new-password" required>
            </div>
            <button type="submit">Register</button>
        </form>
        <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
    </main>
</body>
</html>
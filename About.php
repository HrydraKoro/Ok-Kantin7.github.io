<?php require_once __DIR__ . '/site_logo.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About - OK-KANTIN7</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --merah: #800020;
      --merah-gelap: #4a0013;
      --kuning: #ffd700;
      --bg: #111111;
      --bg-nav: #161616;
      --kartu: #1d1d1d;
      --teks: #ffffff;
      --teks-redup: #b5b5b5;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: "Plus Jakarta Sans", Arial, sans-serif;
      background: var(--bg);
      color: var(--teks);
    }

    /* ===== NAVBAR ===== */
    .navbar {
      background: var(--bg-nav);
      padding: 0 24px;
      height: 100px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .navbar .logo {
      display: flex; align-items: center; gap: 12px;
      color: #fff; text-decoration: none;
      font-size: 2rem; font-weight: 800; letter-spacing: -1px;
      white-space: nowrap; flex-shrink: 0;
    }
    .navbar .logo img { width: clamp(44px, 3.4vw, 48px); height: clamp(44px, 3.4vw, 48px); object-fit: contain; background: transparent; border-radius: 0; flex-shrink: 0; }
    .navbar nav { display: flex; gap: 26px; flex-wrap: wrap; justify-content: flex-end; }
    .navbar nav a {
      color: #fff; text-decoration: none; font-weight: 600; font-size: 1rem;
      padding: 8px 0; border-bottom: 3px solid transparent; white-space: nowrap;
    }
    .navbar nav a:hover { color: var(--kuning); }
    .navbar nav a.aktif { color: var(--kuning); border-bottom-color: var(--kuning); }

    /* ===== HERO ===== */
    .hero {
      max-width: 1200px;
      margin: 32px auto 0;
      padding: 64px 40px;
      border-radius: 40px;
      background: linear-gradient(135deg, var(--merah), var(--merah-gelap));
      text-align: center;
    }
    .hero small {
      color: var(--kuning); letter-spacing: 3px; font-weight: 700;
      text-transform: uppercase; font-size: .9rem;
    }
    .hero h1 { font-size: 3rem; margin: 12px 0; letter-spacing: -1px; }
    .hero p { max-width: 640px; margin: 0 auto; opacity: .92; line-height: 1.7; }

    /* ===== TOMBOL KEMBALI ===== */
    .bar-kembali {
      max-width: 1200px;
      margin: 24px auto 0;
      padding: 0 40px;
    }
    .btn-kembali {
      display: inline-flex; align-items: center; gap: 8px;
      background: var(--kartu); color: #fff;
      border: 1px solid #2a2a2a;
      padding: 10px 18px; border-radius: 999px;
      font-weight: 600; font-size: .95rem;
      text-decoration: none; cursor: pointer;
      font-family: inherit;
      transition: border-color .2s, transform .2s;
    }
    .btn-kembali:hover { border-color: var(--merah); transform: translateX(-3px); }

    /* ===== TENTANG PROYEK ===== */
    .proyek {
      max-width: 1200px;
      margin: 0 auto;
      padding: 56px 20px 0;
    }
    .proyek h2 { text-align: center; font-size: 2rem; margin-bottom: 8px; }
    .proyek .sub { text-align: center; color: var(--teks-redup); margin-bottom: 36px; }
    .proyek-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
    }
    .proyek-kartu {
      background: var(--kartu);
      border: 1px solid #2a2a2a;
      border-radius: 24px;
      padding: 26px 22px;
      transition: transform .2s, border-color .2s;
    }
    .proyek-kartu:hover { transform: translateY(-4px); border-color: var(--merah); }
    .proyek-kartu .nomor {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 38px; height: 38px;
      border-radius: 12px;
      background: var(--merah);
      color: var(--kuning);
      font-weight: 800;
      font-size: .9rem;
      margin-bottom: 14px;
    }
    .proyek-kartu h3 { font-size: 1.05rem; margin-bottom: 8px; }
    .proyek-kartu p, .proyek-kartu li {
      color: var(--teks-redup);
      font-size: .9rem;
      line-height: 1.7;
    }
    .proyek-kartu ul { list-style: none; display: grid; gap: 4px; }
    .proyek-kartu li::before { content: "•"; color: var(--kuning); margin-right: 8px; }
    .chip-row { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .chip {
      background: rgba(255, 215, 0, .1);
      border: 1px solid rgba(255, 215, 0, .35);
      color: var(--kuning);
      border-radius: 999px;
      padding: 4px 10px;
      font-size: .75rem;
      font-weight: 700;
    }
    .tautan-proyek {
      display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;
      margin-top: 28px;
    }
    .tautan-proyek a {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 10px 18px; border-radius: 999px;
      font-size: .88rem; font-weight: 700; text-decoration: none;
      transition: transform .2s, opacity .2s;
    }
    .tautan-proyek a:hover { transform: translateY(-2px); opacity: .9; }
    .tautan-proyek .utama { background: var(--kuning); color: #111; }
    .tautan-proyek .garis { border: 1px solid #3a3a3a; color: #fff; }

    /* ===== ANGGOTA ===== */
    .tim {
      max-width: 1200px;
      margin: 0 auto;
      padding: 56px 20px 72px;
    }
    .tim h2 { text-align: center; font-size: 2rem; margin-bottom: 8px; }
    .tim .sub { text-align: center; color: var(--teks-redup); margin-bottom: 40px; }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 24px;
    }
    .kartu {
      background: var(--kartu);
      border-radius: 24px;
      padding: 28px 20px;
      text-align: center;
      border: 1px solid #2a2a2a;
      transition: transform .2s, border-color .2s;
    }
    .kartu:hover { transform: translateY(-6px); border-color: var(--merah); }
    .foto {
      width: 150px; height: 150px;
      border-radius: 50%;
      margin: 0 auto 18px;
      border: 4px solid var(--kuning);
      background: #2a2a2a;
      overflow: hidden;
    }
    .foto img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .foto-inisial {
      width: 100%; height: 100%;
      display: flex; align-items: center; justify-content: center;
      font-size: 2.6rem; font-weight: 800; color: var(--kuning);
      background: #2a2a2a; letter-spacing: 2px;
    }
    .kartu h3 { font-size: 1.15rem; margin-bottom: 4px; }
    .kartu .peran {
      display: inline-block;
      background: var(--kuning); color: #111;
      font-weight: 700; font-size: .8rem;
      padding: 4px 12px; border-radius: 999px; margin: 6px 0 12px;
    }
    .kartu ul { list-style: none; color: var(--teks-redup); font-size: .92rem; line-height: 1.8; }

    footer {
      text-align: center; padding: 24px;
      color: var(--teks-redup); font-size: .9rem; border-top: 1px solid #222;
    }

    @media (max-width: 800px) {
      .navbar { height: auto; flex-direction: column; gap: 12px; padding: 16px; }
      .navbar nav { gap: 18px; flex-wrap: wrap; justify-content: center; }
      .hero { margin: 20px 12px 0; padding: 40px 20px; border-radius: 28px; }
      .hero h1 { font-size: 2rem; }
    }
  </style>
  <script src="kembali.js?v=1" defer></script>
</head>
<body>

  <!-- NAVBAR (link About ada di samping Bantuan) -->
  <header class="navbar">
    <a href="Home.php" class="logo">
      <?= site_logo_img() ?>
      OK-KANTIN7
    </a>
    <nav>
      <a href="Home.php">Home</a>
      <a href="mulaiberjalan.php">Keranjang</a>
      <a href="pesanan_saya.php">Pesanan Saya</a>
      <a href="bantuan.php">Bantuan</a>
      <a href="About.php" class="aktif">About</a>
      <a href="dokumentasi.php">Dokumentasi</a>
    </nav>
  </header>

  <!-- TOMBOL KEMBALI -->
  <div class="bar-kembali">
    <a href="Home.php" class="btn-kembali" data-back>&larr; Kembali</a>
  </div>

  <!-- HERO -->
  <section class="hero">
    <small>Tentang Kami</small>
    <h1>Kenalan dengan Tim OK-KANTIN7</h1>
    <p>Kami kelompok yang membuat website kantin sekolah ini supaya pesan makanan jadi lebih cepat dan praktis, tanpa antre.</p>
  </section>

  <!-- TENTANG PROYEK -->
  <section class="proyek" aria-labelledby="tentang-proyek">
    <h2 id="tentang-proyek">Tentang Proyek</h2>
    <p class="sub">Ringkasan tujuan, fitur, database, dan teknologi yang dipakai OK-KANTIN7.</p>

    <div class="proyek-grid">
      <article class="proyek-kartu">
        <span class="nomor">01</span>
        <h3>Tujuan</h3>
        <p>Mengurangi antrean di kantin sekolah dengan pemesanan online: siswa memesan dari kelas, membayar, lalu mengambil pesanan dengan kode unik saat jam istirahat.</p>
      </article>

      <article class="proyek-kartu">
        <span class="nomor">02</span>
        <h3>Fitur Utama</h3>
        <ul>
          <li>Katalog, pencarian, dan filter kategori.</li>
          <li>Keranjang, checkout, dan pembayaran.</li>
          <li>Chat penjual, ulasan, dan wishlist.</li>
          <li>Dashboard penjual dan panel admin.</li>
        </ul>
      </article>

      <article class="proyek-kartu">
        <span class="nomor">03</span>
        <h3>Alur Pesan</h3>
        <ul>
          <li>Pilih menu dari stan kantin.</li>
          <li>Checkout dan pilih metode bayar.</li>
          <li>Lacak status pesanan.</li>
          <li>Ambil pesanan dengan kode unik.</li>
        </ul>
      </article>

      <article class="proyek-kartu">
        <span class="nomor">04</span>
        <h3>Struktur Database</h3>
        <p>17 tabel PostgreSQL: <strong>users</strong>, <strong>stores</strong>, <strong>products</strong>, <strong>orders</strong>, <strong>order_items</strong>, <strong>payments</strong>, <strong>messages</strong>, <strong>reviews</strong>, <strong>reports</strong>, <strong>login_attempts</strong>, dan tabel pendukung lain.</p>
      </article>

      <article class="proyek-kartu">
        <span class="nomor">05</span>
        <h3>Teknologi &amp; Tools</h3>
        <p>PHP 8.2+, PostgreSQL/Supabase, Tailwind CSS, Apache/XAMPP, Git, VS Code, dan Chrome DevTools.</p>
        <div class="chip-row">
          <span class="chip">PHP</span>
          <span class="chip">PostgreSQL</span>
          <span class="chip">Tailwind</span>
          <span class="chip">Git</span>
        </div>
      </article>

      <article class="proyek-kartu">
        <span class="nomor">06</span>
        <h3>Keamanan</h3>
        <ul>
          <li>Password kuat dan hash <em>bcrypt</em>.</li>
          <li>CSRF token dan rate limit database.</li>
          <li>Upload tervalidasi, PHP diblokir.</li>
          <li>Sesi admin <em>HttpOnly</em> + <em>SameSite=Strict</em>.</li>
        </ul>
      </article>
    </div>

    <div class="tautan-proyek">
      <a href="dokumentasi.php" class="utama">Lihat Dokumentasi Lengkap &rarr;</a>
      <a href="bantuan.php" class="garis">Pusat Bantuan</a>
    </div>
  </section>

  <!-- ANGGOTA KELOMPOK -->
  <section class="tim">
    <h2>Anggota Kelompok</h2>
    <p class="sub">Kelas XI-1 &amp; RPL XI-2</p>

    <div class="grid">

      <!-- Anggota 1 -->
      <div class="kartu">
        <div class="foto"><img src="Foto kelompok/Farid.jpeg" alt="Foto Muhammad Farid Rais Akbar"></div>
        <h3>Muhammad Farid Rais Akbar</h3>
        <span class="peran">Backend Developer</span>
        <ul>
          <li>Kelas: RPL XI-2</li>
          <li>No. Absen: 01</li>
        </ul>
      </div>

      <!-- Anggota 2 -->
      <div class="kartu">
        <div class="foto"><img src="Foto kelompok/Risya.jpeg" alt="Foto Risya Febbianti Zikra"></div>
        <h3>Risya Febbianti Zikra</h3>
        <span class="peran">Web Designer</span>
        <ul>
          <li>Kelas: RPL XI-2</li>
          <li>No. Absen: 02</li>
        </ul>
      </div>

      <!-- Anggota 3 -->
      <div class="kartu">
        <div class="foto"><img src="Foto kelompok/mindi.jpeg" alt="Foto Mindy Febriola"></div>
        <h3>Mindy Febriola</h3>
        <span class="peran"> UI/UX Designer</span>
        <ul>
          <li>Kelas: RPL XI-2</li>
          <li>No. Absen: 03</li>
        </ul>
      </div>

      <!-- Anggota 4 -->
      <div class="kartu">
        <div class="foto"><img src="Foto kelompok/Ahmad.jpeg" alt="Foto Ahmad Faruqi"></div>
        <h3>Ahmad Faruqi</h3>
        <span class="peran">Database</span>
        <ul>
          <li>Kelas: RPL XI-2</li>
          <li>No. Absen: 04</li>
        </ul>
      </div>

      <!-- Anggota 5 -->
      <div class="kartu">
        <div class="foto"><img src="Foto kelompok/ping.jpeg" alt="Foto Ping mung"></div>
        <h3>Ping mung</h3>
        <span class="peran">Web Designer</span>
        <ul>
          <li>Kelas: RPL XI-2</li>
          <li>No. Absen: 31</li>
        </ul>
      </div>

      <!-- Salin blok kartu di atas kalau anggota kelompok lebih banyak -->

    </div>
  </section>

  <footer>
    &copy; 2026 OK-KANTIN7. Dibuat oleh kelompok kami.
    &nbsp;·&nbsp; <a href="dokumentasi.php" style="color:var(--kuning)">Dokumentasi</a>
    &nbsp;·&nbsp; <a href="bantuan.php" style="color:var(--kuning)">Bantuan</a>
  </footer>

</body>
</html>
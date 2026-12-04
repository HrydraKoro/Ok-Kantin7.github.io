# Panduan Presentasi OK-KANTIN7

Panduan ini disusun mengikuti aspek penilaian pada rubrik:
**A. Persiapan**, **B. Pelaksanaan Proyek**, dan **C. Pelaporan**.

Durasi yang disarankan: **10–15 menit** (7 menit demo + 3 menit penjelasan + tanya jawab).

## Sebelum Mulai

- [ ] Apache dan database aktif.
- [ ] Browser sudah terbuka di `http://localhost/Skajumart1/`.
- [ ] Tab tambahan: `dokumentasi.php`, `About.php`, dan `admin.php`.
- [ ] Akun demo siap: pembeli, penjual, admin.
- [ ] Produk contoh sudah ada dan stoknya cukup.
- [ ] Ukuran browser 100% (bukan zoom), lalu siapkan mode responsif.
- [ ] `php tools/security_smoke_test.php` sudah dijalankan dan lulus.

## Alur Presentasi

### 1. Pembukaan (1 menit)

Buka **landing page** (`/`).

> “OK-KANTIN7 adalah marketplace kantin sekolah. Masalahnya, siswa harus antre panjang saat jam istirahat. Solusinya, siswa memesan dari kelas, membayar, lalu mengambil pesanan dengan kode unik.”

Tunjukkan:
- Hero dan CTA “Mulai Jajan”.
- Statistik stan dan menu.
- Kategori dan etalase.

### 2. Aspek A — Persiapan (2 menit)

Buka **`dokumentasi.php`** bagian A.

> “Environment dipisahkan lewat `.env`, jadi nilai lokal dan produksi tidak mengubah kode. Di lokal saya memakai XAMPP, PHP 8.2, Apache, dan PostgreSQL Supabase. Tools yang dipakai: VS Code, Git, Tailwind CSS, Supabase, dan Chrome DevTools.”

Sebutkan:
- Variabel `.env` utama: `APP_ENV`, `APP_URL`, `DB_*`, `ADMIN_SETUP_TOKEN`, `MAIL_ENABLED`.
- Perintah migrasi: `php tools/migrate_security.php`.
- Build CSS: `npm run build:css`.

### 3. Aspek B1 — Struktur Database (2 menit)

Masih di `dokumentasi.php` bagian B1, atau buka `docs/DATABASE.md`.

> "Database memakai PostgreSQL dengan 17 tabel (16 tabel aplikasi + login_attempts). Relasi utamanya: users memiliki stores, stores memiliki products, products masuk ke order_items, dan orders memiliki payments. Ada juga tabel chat, ulasan, laporan, wishlist, dan login_attempts untuk rate limit."

Tunjukkan:
- ERD ringkas.
- Relasi `users → stores → products → orders → order_items`.
- Index untuk katalog, pesanan, chat, dan verifikasi stan.
- Stok dikurangi dengan `UPDATE ... WHERE stok >= ?` agar aman saat checkout bersamaan.

### 4. Aspek B2 — Navigasi & Link (1 menit)

Buka **Home.php**.

> “Navigasi utama ada di semua halaman publik: Beranda, Keranjang, Pesanan Saya, Bantuan, About, dan Dokumentasi. Halaman privat seperti profil, pesanan, dan admin otomatis mengarah ke login jika belum masuk.”

Tunjukkan:
- Menu desktop dan burger di mobile.
- Footer dengan link yang berfungsi.
- Breadcrumb di detail produk.
- Tombol “Bantuan” menuju Pusat Bantuan (FAQ), bukan langsung chat.

### 5. Aspek B3 — Content (1 menit)

Tunjukkan alur konten:
- **Landing** → **Home** → **Detail produk**.
- Pencarian dan filter kategori.
- Ulasan, rating, wishlist.
- **Keranjang** → **Checkout** → **Pesanan Saya**.
- **Chat** penjual dan admin.
- **Dashboard penjual** dan **panel admin**.

> “Konten dibagi per peran: pembeli, penjual, dan admin. Setiap peran punya menu dan halaman sendiri.”

### 6. Aspek B4 & B5 — Desain & Kombinasi Warna (1 menit)

Buka **About.php** dan **dokumentasi.php**.

> “Desain memakai card-based, sudut membulat, dan hierarki tipografi yang jelas. Palet utamanya maroon #800020, gold #FFD700, cream #FDFBF7, dan ink #1C1817. Warna ini konsisten di landing, katalog, detail produk, login, dan halaman dokumentasi.”

Tunjukkan:
- Mode terang/gelap di Home.
- Tampilan mobile.
- Palet warna di `dokumentasi.php` bagian B5.

### 7. Aspek C1 — Aplikasi Berjalan (2 menit)

Lakukan demo singkat:
1. Login sebagai pembeli.
2. Cari menu, buka detail, tambah ke keranjang.
3. Checkout, pilih metode bayar, lihat kode pengambilan.
4. Buka **Pesanan Saya**, tunjukkan status.
5. Login sebagai penjual/admin, tunjukkan upload produk dan kelola pesanan.

> “Alur berjalan dari katalog sampai pesanan. Stok berkurang saat checkout dan kembali jika pesanan dibatalkan. Halaman privat tidak bisa diakses tanpa sesi.”

### 8. Aspek C2 — Penyajian & Penutup (1 menit)

Buka **`dokumentasi.php`** bagian C.

> “Semua aspek penilaian sudah dirangkum di halaman ini: persiapan, database, navigasi, konten, desain, warna, dan hasil pengujian. Ada juga README dan dokumen pendukung di folder docs.”

Tutup dengan:
- Kelebihan: mempermudah pemesanan, mengurangi antrean, keamanan dasar kuat.
- Pengembangan: notifikasi real-time, pembayaran online penuh, dan aplikasi mobile.

## Pertanyaan yang Sering Ditanya

| Pertanyaan | Jawaban singkat |
|---|---|
| Kenapa memakai Supabase? | PostgreSQL cloud, dashboard SQL, backup, dan bisa diakses dari hosting. |
| Bagaimana mencegah stok minus? | Checkout memakai `UPDATE products SET stok = stok - ? WHERE productid = ? AND stok >= ?` dalam transaksi. |
| Bagaimana keamanan password? | `password_hash()` / `password_verify()`, password minimal 8 karakter dengan huruf besar, kecil, dan angka. |
| Bagaimana mencegah upload PHP? | Validasi MIME `finfo_file()`, whitelist ekstensi, nama acak, dan `.htaccess` memblokir eksekusi PHP. |
| Bagaimana mencegah brute force? | Tabel `login_attempts` menyimpan hitungan per IP/akun dan memblokir sementara. |
| Apakah bisa diakses tanpa login? | Landing, katalog, detail produk, About, Bantuan, dan Dokumentasi bisa. Halaman transaksi dan admin wajib login. |
| Bagaimana jika password berubah? | `session_version` dinaikkan, sehingga sesi lama otomatis logout. |
| Kenapa ada dua file SQL? | `database.sql` adalah dump lama MySQL; skema aktif PostgreSQL ada di `supabase_schema.sql` + migrasi. |

## Checklist Akhir

- [ ] Tidak ada error PHP di halaman yang didemokan.
- [ ] Semua gambar produk dan foto tim tampil.
- [ ] Link navigasi tidak ada yang mati.
- [ ] Form login/register menampilkan validasi.
- [ ] Checkout berhasil dan stok berubah.
- [ ] Panel admin bisa dibuka.
- [ ] Halaman dokumentasi tampil rapi.
- [ ] Siapkan backup database sebelum presentasi.

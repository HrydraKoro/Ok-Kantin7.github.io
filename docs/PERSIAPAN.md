# Persiapan — Environment & Tools

Dokumen ini menjelaskan konfigurasi perangkat lunak untuk lingkungan **lokal** dan **produksi**,
serta tools yang dipakai dalam pembuatan OK-KANTIN7.

## 1. Environment Lokal (Pengembangan)

| Komponen | Nilai |
|---|---|
| Sistem operasi | Windows 11 |
| Web server | Apache (XAMPP) |
| PHP | 8.2.12 (minimal 8.2) |
| Ekstensi PHP | `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `json` |
| Database | PostgreSQL di Supabase |
| Node.js | 26.x |
| npm | 11.x |
| Git | 2.56 |
| Editor | Visual Studio Code |
| Browser | Chrome / Edge + DevTools |

### Langkah menjalankan

1. Jalankan **Apache** dari XAMPP Control Panel.
2. Pastikan folder proyek berada di `C:\xampp\htdocs\Skajumart1`.
3. Salin `.env.example` menjadi `.env`.
4. Isi kredensial database Supabase pada `.env`.
5. Buka `http://localhost/Skajumart1/`.
6. Jalankan migrasi:

```bash
php tools/migrate_security.php
```

7. Jalankan pengujian:

```bash
php tools/security_smoke_test.php
```

## 2. Variabel `.env`

| Variabel | Fungsi | Contoh lokal |
|---|---|---|
| `APP_ENV` | Mode aplikasi | `local` |
| `APP_URL` | URL dasar untuk link reset password | `http://localhost/Skajumart1` |
| `DB_HOST` | Host PostgreSQL | `db.xxxx.supabase.co` |
| `DB_PORT` | Port database | `6543` |
| `DB_NAME` | Nama database | `postgres` |
| `DB_USER` | User database | `postgres` |
| `DB_PASS` | Password database | **isi sendiri, jangan di-commit** |
| `ADMIN_SETUP_TOKEN` | Token membuat admin pertama dari luar localhost | string acak panjang |
| `MAIL_ENABLED` | Aktifkan pengiriman email reset | `0` atau `1` |
| `MAIL_FROM` | Alamat pengirim email | `no-reply@domain-sekolah.example` |

> `.env` sudah masuk `.gitignore`. File ini **tidak boleh** ikut repository.
> Saat hosting, buat `.env` baru langsung di server.

## 3. Environment Produksi (Hosting)

| Komponen | Rekomendasi |
|---|---|
| Server | VPS Linux (Ubuntu 22.04 / Debian 12) atau shared hosting dengan PHP 8.2+ |
| Web server | Apache dengan `AllowOverride All`, atau Nginx + PHP-FPM |
| PHP | 8.2 atau 8.3, ekstensi sama seperti lokal |
| Database | PostgreSQL Supabase (port 6543 untuk pooler) |
| HTTPS | Wajib, gunakan Let's Encrypt / SSL hosting |
| Permission | Folder `755`, file `644`, `uploads/` dapat ditulis web server |
| `.env` | `APP_ENV=production`, `APP_URL=https://domain.com`, `MAIL_ENABLED=1` |

### Urutan deploy

```bash
# 1. Upload/clone proyek
# 2. Buat .env produksi
cp .env.example .env
nano .env

# 3. Permission
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 uploads

# 4. Migrasi database
php tools/migrate_security.php

# 5. Build CSS (jika mengubah Tailwind)
npm install
npm run build:css

# 6. Aktifkan HTTPS, lalu uji
```

## 4. Tools & Alasan Pemakaian

| Tool | Dipakai untuk | Alasan |
|---|---|---|
| VS Code | Menulis kode | Ringan, ekstensi PHP, Git, dan Tailwind |
| XAMPP | Apache + PHP lokal | Cepat disiapkan untuk proyek sekolah |
| Supabase | PostgreSQL cloud | Dashboard SQL, backup, dan akses dari mana saja |
| Tailwind CSS | Styling | Utility class, konsisten, mudah responsif |
| Git | Version control | Melacak perubahan dan memudahkan rollback |
| Chrome DevTools | Debug UI | Inspeksi layout, console, network, responsive |
| PHP CLI | Migrasi & test | Menjalankan skrip tanpa browser |
| Composer | Dependency PHP | Memastikan ekstensi `pdo_pgsql` tersedia |

## 5. Checklist Sebelum Presentasi

- [ ] Apache dan database aktif.
- [ ] `.env` terisi dan aplikasi bisa membuka `Home.php`.
- [ ] `php tools/migrate_security.php` sudah dijalankan.
- [ ] `php tools/security_smoke_test.php` lulus.
- [ ] Halaman `dokumentasi.php` bisa dibuka.
- [ ] Semua foto tim di `Foto kelompok/` tampil.
- [ ] Browser dalam mode responsif (mobile/desktop) siap.
- [ ] Akun demo untuk pembeli, penjual, dan admin sudah disiapkan.

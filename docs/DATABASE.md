# Struktur Database OK-KANTIN7

Aplikasi memakai **PostgreSQL** (Supabase). Total ada **17 tabel** pada schema `public`
(16 tabel aplikasi + `login_attempts` untuk keamanan).
Relasi utama memakai foreign key, dan sebagian besar relasi turunan memakai `ON DELETE CASCADE`
agar data ikut terhapus saat data induk dihapus.

> File `database.sql` dan `skajumart_backup.sql` adalah dump lama MySQL.
> Skema yang dipakai aplikasi saat ini adalah PostgreSQL: `supabase_schema.sql`
> ditambah migrasi `chat_migration.sql`, `report_migration.sql`, `ulasan_migration.sql`,
> dan `tools/migrate_security.php`.

## ERD Ringkas

```mermaid
erDiagram
    users ||--o{ stores : "memiliki"
    users ||--o{ orders : "membuat"
    users ||--o{ messages : "mengirim/menerima"
    users ||--o{ reviews : "menulis"
    users ||--o{ review_replies : "membalas"
    users ||--o{ review_likes : "menyukai"
    users ||--o{ wishlist : "menyimpan"
    users ||--o{ reports : "melaporkan"
    users ||--o{ message_reactions : "memberi reaksi"

    stores ||--o{ products : "menjual"
    categories ||--o{ products : "mengelompokkan"
    products ||--o{ product_images : "memiliki foto"
    products ||--o{ order_items : "dipesan"
    products ||--o{ reviews : "diulas"
    products ||--o{ wishlist : "difavoritkan"

    orders ||--o{ order_items : "berisi"
    orders ||--o{ payments : "dibayar"
    orders ||--o{ reviews : "dasar ulasan"

    reviews ||--o| review_replies : "balasan"
    reviews ||--o{ review_likes : "like"

    messages ||--o{ message_reactions : "reaksi"
    reports ||--o{ report_photos : "bukti foto"
```

## Daftar Tabel

### 1. `users` — akun pengguna

| Kolom | Tipe | Keterangan |
|---|---|---|
| `userid` | integer PK | ID pengguna |
| `nama_lengkap` | varchar(100) | Nama tampilan |
| `username` | varchar(50) UNIQUE | Username login |
| `password` | varchar(255) | Hash password (`password_hash`) |
| `email` | varchar(100) UNIQUE | Email |
| `no_hp` | varchar(20) | Nomor HP |
| `alamat` | text | Alamat |
| `foto_profil` | varchar(255) | Path foto profil |
| `role` | varchar | `pembeli`, `penjual`, `admin` |
| `tanggal_daftar` | timestamp | Waktu daftar |
| `reset_token` | varchar(64) | SHA-256 token reset |
| `reset_token_expires` | timestamp | Kedaluwarsa token |
| `googleid` | varchar | ID Google (opsional) |
| `is_banned` | boolean | Status blokir |
| `banned_reason` | text | Alasan blokir |
| `banned_at` | timestamptz | Waktu blokir |
| `session_version` | integer | Mencabut sesi lama setelah password berubah |

### 2. `stores` — stan penjual

| Kolom | Tipe | Keterangan |
|---|---|---|
| `storeid` | integer PK | ID stan |
| `userid` | integer FK → `users` | Pemilik stan |
| `nama_toko` | varchar(100) | Nama stan |
| `deskripsi` | text | Deskripsi |
| `alamat` | text | Lokasi stan |
| `logo` | varchar(255) | Logo stan |
| `tanggal_dibuat` | timestamp | Waktu dibuat |
| `foto_ktp` | varchar(255) | Bukti verifikasi |
| `foto_qris` | varchar(255) | QRIS pembayaran |
| `status_verifikasi` | varchar | Status verifikasi |
| `catatan_admin` | text | Catatan verifikasi |

### 3. `categories` — kategori menu

| Kolom | Tipe | Keterangan |
|---|---|---|
| `categoryid` | integer PK | ID kategori |
| `nama_kategori` | varchar(100) | Nama kategori |
| `deskripsi` | text | Deskripsi |
| `gambar` | varchar(255) | Gambar kategori |

### 4. `products` — produk/menu

| Kolom | Tipe | Keterangan |
|---|---|---|
| `productid` | integer PK | ID produk |
| `storeid` | integer FK → `stores` | Stan penjual |
| `categoryid` | integer FK → `categories` | Kategori |
| `nama_produk` | varchar(150) | Nama menu |
| `deskripsi` | text | Deskripsi |
| `harga` | numeric(15,2) | Harga |
| `stok` | integer | Stok tersedia |
| `berat` | integer | Berat (opsional) |
| `foto_produk` | varchar(255) | Foto utama |
| `status` | varchar | `aktif` / `nonaktif` |
| `alasan_hapus` | varchar(60) | Soft delete |
| `dihapus_pada` | timestamptz | Waktu soft delete |
| `tanggal_dibuat` | timestamp | Waktu dibuat |

### 5. `product_images` — foto tambahan produk

| Kolom | Tipe | Keterangan |
|---|---|---|
| `imageid` | integer PK | ID gambar |
| `productid` | integer FK → `products` | Produk |
| `nama_file` | varchar(255) | Path gambar |
| `foto_utama` | smallint | Penanda foto utama |

### 6. `orders` — pesanan

| Kolom | Tipe | Keterangan |
|---|---|---|
| `orderid` | integer PK | ID pesanan |
| `userid` | integer FK → `users` | Pembeli |
| `nomor_pesanan` | varchar(50) UNIQUE | Nomor pesanan |
| `total_harga` | numeric(15,2) | Total |
| `alamat_pengiriman` | text | Kelas/lokasi pengambilan |
| `metode_pembayaran` | varchar(50) | Metode bayar |
| `status` | varchar | `menunggu_pembayaran`, `dibayar`, `diproses`, `dikirim`, `selesai`, `dibatalkan` |
| `tanggal_pesanan` | timestamp | Waktu pesanan |
| `slot_waktu` | varchar | Slot pengambilan |
| `kode_pengambilan` | varchar | Kode unik ambil pesanan |

### 7. `order_items` — detail pesanan

| Kolom | Tipe | Keterangan |
|---|---|---|
| `order_itemid` | integer PK | ID detail |
| `orderid` | integer FK → `orders` | Pesanan |
| `productid` | integer FK → `products` | Produk |
| `jumlah` | integer | Jumlah |
| `harga` | numeric(15,2) | Harga saat pesan |
| `subtotal` | numeric(15,2) | Subtotal |

### 8. `payments` — pembayaran

| Kolom | Tipe | Keterangan |
|---|---|---|
| `paymentid` | integer PK | ID pembayaran |
| `orderid` | integer FK → `orders` | Pesanan |
| `metode_pembayaran` | varchar(50) | Metode |
| `jumlah_bayar` | numeric(15,2) | Jumlah |
| `bukti_pembayaran` | varchar(255) | Bukti transfer |
| `status` | varchar | `menunggu`, `diproses`, `berhasil`, `ditolak` |
| `tanggal_pembayaran` | timestamp | Waktu bayar |

### 9. `messages` — chat

| Kolom | Tipe | Keterangan |
|---|---|---|
| `msgid` | integer PK | ID pesan |
| `pengirim_id` | integer FK → `users` | Pengirim |
| `penerima_id` | integer FK → `users` | Penerima |
| `isi_pesan` | text | Isi pesan |
| `gambar` | varchar(255) | Lampiran |
| `status_baca` | boolean | Status baca |
| `waktu` | timestamp | Waktu kirim |
| `reaksi` | varchar | Reaksi lama (kompatibilitas) |
| `reply_to` | integer | Balasan ke `msgid` |

### 10. `message_reactions` — reaksi emoji

| Kolom | Tipe | Keterangan |
|---|---|---|
| `reactionid` | integer PK | ID reaksi |
| `msgid` | integer FK → `messages` | Pesan |
| `userid` | integer FK → `users` | Pemberi reaksi |
| `emoji` | varchar(16) | Emoji |
| `created_at` | timestamp | Waktu |

Unique: `(msgid, userid)` — satu reaksi per user per pesan.

### 11. `reviews` — ulasan produk

| Kolom | Tipe | Keterangan |
|---|---|---|
| `reviewid` | integer PK | ID ulasan |
| `productid` | integer FK → `products` | Produk |
| `userid` | integer FK → `users` | Pembeli |
| `orderid` | integer FK → `orders` | Pesanan |
| `rating` | integer | Rating |
| `komentar` | text | Komentar |
| `tanggal_review` | timestamp | Waktu |
| `diedit_pada` | timestamp | Waktu edit |

### 12. `review_replies` — balasan penjual

| Kolom | Tipe | Keterangan |
|---|---|---|
| `replyid` | integer PK | ID balasan |
| `reviewid` | integer FK → `reviews` UNIQUE | Ulasan |
| `userid` | integer FK → `users` | Penjual |
| `isi` | text | Isi balasan |
| `tanggal_reply` | timestamp | Waktu |
| `diedit_pada` | timestamp | Waktu edit |

### 13. `review_likes` — like ulasan

| Kolom | Tipe | Keterangan |
|---|---|---|
| `likeid` | integer PK | ID like |
| `reviewid` | integer FK → `reviews` | Ulasan |
| `userid` | integer FK → `users` | User |
| `tanggal_like` | timestamp | Waktu |

Unique: `(reviewid, userid)`.

### 14. `wishlist` — favorit

| Kolom | Tipe | Keterangan |
|---|---|---|
| `wishlistid` | integer PK | ID favorit |
| `userid` | integer FK → `users` | User |
| `productid` | integer FK → `products` | Produk |
| `tanggal_ditambahkan` | timestamp | Waktu |

Unique: `(userid, productid)`.

### 15. `reports` — laporan pengguna

| Kolom | Tipe | Keterangan |
|---|---|---|
| `reportid` | integer PK | ID laporan |
| `reporter_userid` | integer FK → `users` | Pelapor |
| `reported_userid` | integer FK → `users` | Terlapor |
| `productid` | integer FK → `products` | Produk terkait |
| `orderid` | integer FK → `orders` | Pesanan terkait |
| `kategori` | varchar(40) | Kategori laporan |
| `penjelasan` | text | Penjelasan |
| `status` | varchar | `menunggu`, `diproses`, `selesai`, `ditolak` |
| `admin_note` | text | Catatan admin |
| `handled_by` | integer FK → `users` | Admin penangan |
| `handled_at` | timestamptz | Waktu ditangani |
| `tanggal_report` | timestamptz | Waktu laporan |

### 16. `report_photos` — bukti laporan

| Kolom | Tipe | Keterangan |
|---|---|---|
| `photoid` | integer PK | ID foto |
| `reportid` | integer FK → `reports` | Laporan |
| `nama_file` | text | Path foto |

### Tabel keamanan: `login_attempts`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | ID |
| `action` | varchar(50) | Aksi (`login`, `reset`, dll.) |
| `identifier` | varchar(255) | Email/username/IP |
| `ip` | varchar(45) | Alamat IP |
| `count` | integer | Jumlah percobaan |
| `window_start` | timestamptz | Awal jendela waktu |
| `blocked_until` | timestamptz | Akhir blokir |

## Index Penting

| Index | Tabel | Fungsi |
|---|---|---|
| `idx_products_store_status` | `products` | Katalog per stan + status |
| `idx_products_status` | `products` | Filter produk aktif |
| `idx_orders_status` | `orders` | Filter status pesanan |
| `idx_orders_user_status` | `orders` | Riwayat pesanan user |
| `idx_messages_pair` | `messages` | Percakapan dua arah |
| `idx_messages_inbox` | `messages` | Inbox belum dibaca |
| `idx_messages_reply` | `messages` | Balasan pesan |
| `idx_stores_status_verifikasi` | `stores` | Verifikasi stan |
| `idx_users_role` | `users` | Filter role |
| `idx_login_attempts_lookup` | `login_attempts` | Cek rate limit |
| `idx_login_attempts_cleanup` | `login_attempts` | Bersihkan data lama |
| `idx_reports_status` | `reports` | Filter laporan |
| `idx_reports_reported` | `reports` | Laporan per terlapor |
| `idx_reports_reporter` | `reports` | Laporan per pelapor |
| `idx_report_photos_reportid` | `report_photos` | Foto per laporan |
| `idx_review_likes_reviewid` | `review_likes` | Like per ulasan |
| `idx_message_reactions_msgid` | `message_reactions` | Reaksi per pesan |

## Urutan Migrasi

```bash
# 1. Skema dasar PostgreSQL
#    Jalankan supabase_schema.sql di Supabase SQL Editor.

# 2. Migrasi fitur
#    chat_migration.sql
#    report_migration.sql
#    ulasan_migration.sql

# 3. Migrasi keamanan + index
php tools/migrate_security.php
```

## Aturan Integritas Data

- `users.email` dan `users.username` unik.
- `orders.nomor_pesanan` unik.
- Satu ulasan hanya boleh dari pembeli yang menyelesaikan pesanan.
- Satu balasan per ulasan (`review_replies.reviewid` UNIQUE).
- Satu like/reaksi per user per objek (`UNIQUE`).
- Stok dikurangi dengan query bersyarat `AND stok >= ?` agar tidak minus saat checkout bersamaan.
- Pesanan final (`dibatalkan`, `selesai`) tidak bisa diaktifkan kembali.

-- ========================================
-- SKAJUMART1 FULL DATABASE BACKUP (MySQL)
-- CloudBank MySQL/MariaDB Compatible
-- ========================================

-- ========== CREATE ALL TABLES ==========

-- CREATE TABLE categories
CREATE TABLE IF NOT EXISTS `categories` (
    `categoryid` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_kategori` VARCHAR(100) NOT NULL,
    `deskripsi` TEXT,
    `gambar` VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE users
CREATE TABLE IF NOT EXISTS `users` (
    `userid` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_lengkap` VARCHAR(255) NOT NULL,
    `username` VARCHAR(50) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `no_hp` VARCHAR(20),
    `alamat` TEXT,
    `foto_profil` VARCHAR(255),
    `role` VARCHAR(20) NOT NULL DEFAULT 'pembeli',
    `tanggal_daftar` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `reset_token` VARCHAR(255),
    `reset_token_expires` TIMESTAMP NULL,
    `googleid` VARCHAR(255),
    `is_banned` TINYINT DEFAULT 0,
    `banned_reason` TEXT,
    `banned_at` TIMESTAMP NULL,
    `session_version` INT DEFAULT 0,
    `dark_mode` TINYINT DEFAULT 0,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE stores
CREATE TABLE IF NOT EXISTS `stores` (
    `storeid` INT AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `nama_toko` VARCHAR(255) NOT NULL,
    `deskripsi` TEXT,
    `alamat` TEXT,
    `logo` VARCHAR(255),
    `tanggal_dibuat` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `foto_ktp` VARCHAR(255),
    `foto_qris` VARCHAR(255),
    `status_verifikasi` VARCHAR(20) DEFAULT 'menunggu',
    `catatan_admin` TEXT,
    FOREIGN KEY (userid) REFERENCES users(userid) ON DELETE CASCADE,
    INDEX idx_userid (userid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE products
CREATE TABLE IF NOT EXISTS `products` (
    `productid` INT AUTO_INCREMENT PRIMARY KEY,
    `storeid` INT NOT NULL,
    `categoryid` INT NOT NULL,
    `nama_produk` VARCHAR(255) NOT NULL,
    `deskripsi` TEXT,
    `harga` DECIMAL(12, 2) NOT NULL,
    `stok` INT DEFAULT 0,
    `berat` INT DEFAULT 0,
    `foto_produk` VARCHAR(255),
    `status` VARCHAR(20) DEFAULT 'aktif',
    `tanggal_dibuat` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `alasan_hapus` TEXT,
    `dihapus_pada` TIMESTAMP NULL,
    FOREIGN KEY (storeid) REFERENCES stores(storeid) ON DELETE CASCADE,
    FOREIGN KEY (categoryid) REFERENCES categories(categoryid),
    INDEX idx_storeid (storeid),
    INDEX idx_categoryid (categoryid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE product_images
CREATE TABLE IF NOT EXISTS `product_images` (
    `imageid` INT AUTO_INCREMENT PRIMARY KEY,
    `productid` INT NOT NULL,
    `nama_file` VARCHAR(255) NOT NULL,
    `foto_utama` TINYINT DEFAULT 0,
    FOREIGN KEY (productid) REFERENCES products(productid) ON DELETE CASCADE,
    INDEX idx_productid (productid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE orders
CREATE TABLE IF NOT EXISTS `orders` (
    `orderid` INT AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `nomor_pesanan` VARCHAR(50) UNIQUE NOT NULL,
    `total_harga` DECIMAL(12, 2) NOT NULL,
    `alamat_pengiriman` TEXT NOT NULL,
    `metode_pembayaran` VARCHAR(50) NOT NULL,
    `status` VARCHAR(50) DEFAULT 'menunggu',
    `tanggal_pesanan` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `slot_waktu` VARCHAR(50),
    `kode_pengambilan` VARCHAR(10),
    FOREIGN KEY (userid) REFERENCES users(userid) ON DELETE CASCADE,
    INDEX idx_userid (userid),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE order_items
CREATE TABLE IF NOT EXISTS `order_items` (
    `order_itemid` INT AUTO_INCREMENT PRIMARY KEY,
    `orderid` INT NOT NULL,
    `productid` INT NOT NULL,
    `jumlah` INT NOT NULL,
    `harga` DECIMAL(12, 2) NOT NULL,
    `subtotal` DECIMAL(12, 2) NOT NULL,
    FOREIGN KEY (orderid) REFERENCES orders(orderid) ON DELETE CASCADE,
    FOREIGN KEY (productid) REFERENCES products(productid),
    INDEX idx_orderid (orderid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE payments
CREATE TABLE IF NOT EXISTS `payments` (
    `paymentid` INT AUTO_INCREMENT PRIMARY KEY,
    `orderid` INT NOT NULL,
    `metode_pembayaran` VARCHAR(50) NOT NULL,
    `jumlah_bayar` DECIMAL(12, 2) NOT NULL,
    `bukti_pembayaran` VARCHAR(255),
    `status` VARCHAR(20) DEFAULT 'menunggu',
    `tanggal_pembayaran` TIMESTAMP NULL,
    FOREIGN KEY (orderid) REFERENCES orders(orderid) ON DELETE CASCADE,
    INDEX idx_orderid (orderid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE reviews
CREATE TABLE IF NOT EXISTS `reviews` (
    `reviewid` INT AUTO_INCREMENT PRIMARY KEY,
    `productid` INT NOT NULL,
    `userid` INT NOT NULL,
    `orderid` INT NOT NULL,
    `rating` INT NOT NULL,
    `komentar` TEXT,
    `tanggal_review` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `diedit_pada` TIMESTAMP NULL,
    FOREIGN KEY (productid) REFERENCES products(productid) ON DELETE CASCADE,
    FOREIGN KEY (userid) REFERENCES users(userid) ON DELETE CASCADE,
    FOREIGN KEY (orderid) REFERENCES orders(orderid) ON DELETE CASCADE,
    INDEX idx_productid (productid),
    INDEX idx_userid (userid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE messages
CREATE TABLE IF NOT EXISTS `messages` (
    `msgid` INT AUTO_INCREMENT PRIMARY KEY,
    `pengirim_id` INT NOT NULL,
    `penerima_id` INT NOT NULL,
    `isi_pesan` TEXT,
    `gambar` VARCHAR(255),
    `status_baca` INT,
    `waktu` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `reaksi` VARCHAR(50),
    `reply_to` INT NULL,
    FOREIGN KEY (pengirim_id) REFERENCES users(userid) ON DELETE CASCADE,
    FOREIGN KEY (penerima_id) REFERENCES users(userid) ON DELETE CASCADE,
    INDEX idx_pengirim (pengirim_id),
    INDEX idx_penerima (penerima_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE wishlist
CREATE TABLE IF NOT EXISTS `wishlist` (
    `wishlistid` INT AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `productid` INT NOT NULL,
    `tanggal_ditambahkan` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (userid) REFERENCES users(userid) ON DELETE CASCADE,
    FOREIGN KEY (productid) REFERENCES products(productid) ON DELETE CASCADE,
    UNIQUE KEY wishlist_user_product (userid, productid),
    INDEX idx_userid (userid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE login_attempts
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `action` VARCHAR(50) NOT NULL,
    `identifier` VARCHAR(255) NOT NULL,
    `ip` VARCHAR(45) NOT NULL,
    `count` INT DEFAULT 1,
    `window_start` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `blocked_until` TIMESTAMP NULL,
    INDEX idx_action_identifier (action, identifier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE message_reactions (empty)
CREATE TABLE IF NOT EXISTS `message_reactions` (
    `reactionid` INT AUTO_INCREMENT PRIMARY KEY,
    `msgid` INT NOT NULL,
    `userid` INT NOT NULL,
    `emoji` VARCHAR(16) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY message_reactions_msgid_userid_key (msgid, userid),
    FOREIGN KEY (msgid) REFERENCES messages(msgid) ON DELETE CASCADE,
    FOREIGN KEY (userid) REFERENCES users(userid) ON DELETE CASCADE,
    INDEX idx_msgid (msgid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE review_replies (empty)
CREATE TABLE IF NOT EXISTS `review_replies` (
    `replyid` INT AUTO_INCREMENT PRIMARY KEY,
    `reviewid` INT NOT NULL UNIQUE,
    `userid` INT NOT NULL,
    `isi` TEXT NOT NULL,
    `tanggal_reply` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `diedit_pada` TIMESTAMP NULL,
    FOREIGN KEY (reviewid) REFERENCES reviews(reviewid) ON DELETE CASCADE,
    FOREIGN KEY (userid) REFERENCES users(userid) ON DELETE CASCADE,
    INDEX idx_reviewid (reviewid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE review_likes (empty)
CREATE TABLE IF NOT EXISTS `review_likes` (
    `likeid` INT AUTO_INCREMENT PRIMARY KEY,
    `reviewid` INT NOT NULL,
    `userid` INT NOT NULL,
    `tanggal_like` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY review_likes_reviewid_userid_key (reviewid, userid),
    FOREIGN KEY (reviewid) REFERENCES reviews(reviewid) ON DELETE CASCADE,
    FOREIGN KEY (userid) REFERENCES users(userid) ON DELETE CASCADE,
    INDEX idx_reviewid (reviewid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE reports (empty)
CREATE TABLE IF NOT EXISTS `reports` (
    `reportid` INT AUTO_INCREMENT PRIMARY KEY,
    `reporter_userid` INT NOT NULL,
    `reported_userid` INT NOT NULL,
    `productid` INT NULL,
    `orderid` INT NULL,
    `kategori` VARCHAR(40) NOT NULL,
    `penjelasan` TEXT NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'menunggu',
    `admin_note` TEXT NULL,
    `handled_by` INT NULL,
    `handled_at` TIMESTAMP NULL,
    `tanggal_report` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_userid) REFERENCES users(userid) ON DELETE CASCADE,
    FOREIGN KEY (reported_userid) REFERENCES users(userid) ON DELETE CASCADE,
    FOREIGN KEY (productid) REFERENCES products(productid) ON DELETE SET NULL,
    FOREIGN KEY (orderid) REFERENCES orders(orderid) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_reporter (reporter_userid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CREATE TABLE report_photos (empty)
CREATE TABLE IF NOT EXISTS `report_photos` (
    `photoid` INT AUTO_INCREMENT PRIMARY KEY,
    `reportid` INT NOT NULL,
    `nama_file` TEXT NOT NULL,
    FOREIGN KEY (reportid) REFERENCES reports(reportid) ON DELETE CASCADE,
    INDEX idx_reportid (reportid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========== INSERT DATA ==========

INSERT INTO `categories` (`categoryid`, `nama_kategori`, `deskripsi`, `gambar`) VALUES
(1, 'Minuman', NULL, NULL),
(2, 'Makanan', NULL, NULL),
(4, 'Lainnya', NULL, NULL);

INSERT INTO `users` (`userid`, `nama_lengkap`, `username`, `password`, `email`, `no_hp`, `alamat`, `foto_profil`, `role`, `tanggal_daftar`, `reset_token`, `reset_token_expires`, `googleid`, `is_banned`, `banned_reason`, `banned_at`, `session_version`, `dark_mode`) VALUES
(3, 'Ahmad', 'Vallsky', '$2y$10$/aH6uN.z5al48o1wn88Np.WQnq7245HERiOpTwhzutl3p2q.T22O6', 'ahmad@gmail.com', '081372224350', 'tanjung uma batam', NULL, 'pembeli', '2026-09-28 09:16:21', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(4, 'Demo Pembeli', 'demo_pembeli', '$2y$10$QV8ndT0YkmeRDGHtVw3zq.F3iIbpmfMyc4nSeff5qWmvL7Jh0UQzq', 'farid@gmail.com', '085799872309', NULL, NULL, 'penjual', '2026-10-01 18:20:25', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(8, 'cihuy', 'cihuy', '$2y$10$h2OA.ACSJyZv0UNCxWdscOULcFTOQJFgUXABfa5ZVNB9uDXBvLNEG', 'cihuy@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-10-08 00:07:32.347909', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(9, 'JajanYUK', 'test', '$2y$10$CKBRigT/EEUjVvo82X0FnOdusp4YCFUFQ0Pd1KbaBBECcP0fP382W', 'test@gmail.com', '081325343', '', 'uploads/profil_9_1792717759.jpg', 'penjual', '2026-10-08 00:59:33.541904', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(10, 'risya febbian', 'risyafebbian397', '$2y$10$.UMbC5TfbPq5TClaLmKzCu07N5Duc9rZjAKMjXPgGZcMJgXorYQhq', 'risyafebbian@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-10-15 02:42:06.768166', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(11, 'risya', 'risya', '$2y$10$WSijWdQUrnWVWyr9cyPwNOILATELU3BSQC1NX23CR4s3gG5otgQbq', 'risyafebbian7@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-10-17 12:36:09.798568', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(12, 'phimu', 'lumpurlapindo@12', '$2y$10$lFmPubwMUSRij9XVfpUQYuyeltsGjXA83M7TnBrvcyfZEmvqhhXj2', 'phingmung09@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-10-22 15:13:29.587317', '898b51b543a21724670d976275fbcd0d7a6b1b09d3f498ba42e94b4d7fd80ed5', '2026-11-19 09:54:12', NULL, 0, NULL, NULL, 0, 0),
(13, 'risya', 'risyazikra', '$2y$10$/rKErC4BuO80Hq9AymYcJ.4ARrTT8RM0GXUyMI4wtGo8Xi6CSioPS', 'risyazikra224@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-10-22 15:23:09.665789', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(14, 'Mindy Febriola', 'Mindy', '$2y$10$gLelWprkmTjVnS09lRexGekxl3o2dlIlntlpEzeJdY0POh4N7ZSLi', 'Mindyfebriola@gmail.com', '0954272689', 'XI RPL 2', NULL, 'pembeli', '2026-10-22 15:35:16.630969', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(15, 'risya', 'zikra', '$2y$10$GGO5FKh9ZU2E2qB7WdV0we.qa3jmO8rEL4JW6KW/BAJGJDANLBN0q', 'zikrazikra@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-10-23 03:52:28.635901', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(19, 'Admin', 'admin', '$2y$10$/X1FfB.KHR7sehJ7fxIh2uPli1qwJ6Hp28rQCrhP3CJsbMfDj5rJa', 'admin@gmail.com', '081234567890', NULL, NULL, 'admin', '2026-11-19 05:04:39.739036', NULL, NULL, NULL, 0, NULL, NULL, 0, 0),
(36, 'Pembeli', 'Pembeli', '$2y$10$88aaI042JOGsHvxoii8La.wHWD97Gmead2i8z4DW7WtxBIrsG3u8S', 'Pembeli@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-11-29 13:39:20.80409', NULL, NULL, NULL, 0, NULL, NULL, 0, 0);

INSERT INTO `stores` (`storeid`, `userid`, `nama_toko`, `deskripsi`, `alamat`, `logo`, `tanggal_dibuat`, `foto_ktp`, `foto_qris`, `status_verifikasi`, `catatan_admin`) VALUES
(1, 9, 'Test Toko', NULL, NULL, NULL, '2026-10-08 01:14:54.959611', NULL, NULL, 'disetujui', NULL),
(2, 4, 'farid store jaya akun', NULL, NULL, NULL, '2026-11-09 03:54:57.463201', NULL, NULL, 'disetujui', NULL);

INSERT INTO `products` (`productid`, `storeid`, `categoryid`, `nama_produk`, `deskripsi`, `harga`, `stok`, `berat`, `foto_produk`, `status`, `tanggal_dibuat`, `alasan_hapus`, `dihapus_pada`) VALUES
(1, 1, 2, 'Roti Coklat Lumer', '', 5000.00, 8, 0, 'https://wjhvhcqcbpiwmacihnyt.supabase.co/storage/v1/object/public/produk/Piscok%20(1).jpeg', 'aktif', '2026-10-08 01:58:56.540906', NULL, NULL),
(2, 1, 2, 'Pisang coklat', 'Pisang  toping coklat', 10000.00, 13, 0, 'https://wjhvhcqcbpiwmacihnyt.supabase.co/storage/v1/object/public/produk/Piscok%20(2).jpeg', 'aktif', '2026-10-18 11:46:26.026627', NULL, NULL),
(3, 1, 2, 'Donat', 'Donat dengan taburan gula putih halus', 2000.00, 20, 0, 'uploads/produk/produk_9_1792684385_238.jpg', 'aktif', '2026-10-22 15:53:05.452136', NULL, NULL),
(4, 1, 2, 'popmie', 'Ready rasa (Kari ayam, Soto, Ayam Bawang, goreng spesial, pangsit jontor, Tori miso)', 8000.00, 24, 0, 'uploads/produk/produk_9_1792684601_424.jpeg', 'aktif', '2026-10-22 15:56:41.05794', NULL, NULL),
(6, 1, 1, 'Lemon Tea', '', 5000.00, 12, 0, 'uploads/produk/produk_9_1792684983_687.jpeg', 'aktif', '2026-10-22 16:03:02.971715', NULL, NULL),
(8, 1, 2, 'Es mambo', 'Ready Rasa (coklat, red velvet, strawberry, matcha, mangga, taro)', 2000.00, 19, 0, 'uploads/produk/produk_9_1792716989_886.jpeg', 'aktif', '2026-10-23 00:56:32.739442', NULL, NULL),
(9, 1, 2, 'rice bowl ayam geprek', '', 12000.00, 6, 0, 'uploads/produk/produk_9_1792717282_665.jpeg', 'aktif', '2026-10-23 01:01:25.229545', NULL, NULL),
(10, 1, 2, 'Nasi Kuning', '', 13000.00, 10, 0, 'uploads/produk/produk_9_1792718021_158.jpeg', 'aktif', '2026-10-23 01:13:43.300264', NULL, NULL);

INSERT INTO `product_images` (`imageid`, `productid`, `nama_file`, `foto_utama`) VALUES
(1, 1, 'uploads/produk/produk_9_1791424734_195.jpg', 1),
(2, 2, 'uploads/produk/produk_9_1792323985_871.jpg', 1),
(5, 3, 'uploads/produk/produk_9_1792684385_238.jpg', 1),
(6, 4, 'uploads/produk/produk_9_1792684601_424.jpeg', 1),
(8, 6, 'uploads/produk/produk_9_1792684983_687.jpeg', 1),
(10, 8, 'uploads/produk/produk_9_1792716989_886.jpeg', 1),
(11, 9, 'uploads/produk/produk_9_1792717282_665.jpeg', 1),
(12, 10, 'uploads/produk/produk_9_1792718021_158.jpeg', 1);

INSERT INTO `orders` (`orderid`, `userid`, `nomor_pesanan`, `total_harga`, `alamat_pengiriman`, `metode_pembayaran`, `status`, `tanggal_pesanan`, `slot_waktu`, `kode_pengambilan`) VALUES
(1, 8, 'SKJ-20261018112420-510', 10000.00, 'DKV 3', 'QRIS', 'selesai', '2026-10-18 11:24:20.941817', 'Istirahat 1', '4163'),
(2, 8, 'SKJ-20261018114810-564', 10000.00, 'DKV 1', 'QRIS', 'selesai', '2026-10-18 11:48:10.945527', 'Istirahat 1', '8407'),
(3, 9, 'SKJ-20261019024826-989', 10000.00, 'Kelas RPL 2 XI', 'COD', 'siap_diambil', '2026-10-19 02:48:26.777298', 'Istirahat 2', '1515'),
(4, 9, 'SKJ-20261019025018-121', 30000.00, 'DKV 2 XI', 'QRIS', 'selesai', '2026-10-19 02:50:18.638771', 'Istirahat 1', '7752'),
(5, 4, 'SKJ-20261023055346-680', 12000.00, 'Rice bowl nya di buang ya pak', 'QRIS', 'selesai', '2026-10-23 03:53:46.299437', 'Istirahat 1', '7849'),
(6, 4, 'SKJ-20261023061542-338', 8000.00, 'kelas xi rpl 2', 'Tunai di Kantin', 'selesai', '2026-10-23 04:15:41.513294', 'Istirahat 1', '6197'),
(7, 4, 'SKJ-20261028060858-211', 10000.00, 'Buang aja pak', 'QRIS', 'selesai', '2026-10-28 06:08:58.6087', 'Istirahat 1', '6916'),
(8, 4, 'SKJ-20261030014132-830', 12000.00, 'nggk pakai sayur', 'QRIS', 'selesai', '2026-10-30 01:41:32.037581', 'Istirahat 2', '4164'),
(9, 4, 'SKJ-20261030015906-174', 2000.00, 'RPL 2 Rasa Stroberi', 'QRIS', 'selesai', '2026-10-30 01:59:06.891504', 'Istirahat 1', '4096'),
(10, 4, 'SKJ-20261102020131-313', 2000.00, 'XI RPL 2', 'QRIS', 'selesai', '2026-11-02 02:01:31.154788', 'Istirahat 1', '5062'),
(11, 4, 'SKJ-20261109034043-712', 10000.00, 'xi rpl 2', 'QRIS', 'selesai', '2026-11-09 03:40:43.949915', 'Istirahat 2', '4632'),
(12, 4, 'SKJ-20261113050135-783', 2000.00, 'Kelas XI RPL 2', 'QRIS', 'selesai', '2026-11-13 04:01:35.841335', 'Istirahat 1', '3488'),
(13, 4, 'SKJ-20261113050809-587', 4000.00, 'kelas xii tkj 2', 'QRIS', 'selesai', '2026-11-13 04:08:09.517472', 'Sekarang', '2941'),
(15, 4, 'SKJ-20261116084931-760', 24000.00, 'Kelas X RPL 3', 'QRIS', 'selesai', '2026-11-16 07:49:35.268824', 'Istirahat 2', '6417');

INSERT INTO `order_items` (`order_itemid`, `orderid`, `productid`, `jumlah`, `harga`, `subtotal`) VALUES
(1, 1, 1, 2, 5000.00, 10000.00),
(2, 2, 2, 1, 10000.00, 10000.00),
(3, 3, 2, 1, 10000.00, 10000.00),
(4, 4, 2, 3, 10000.00, 30000.00),
(5, 5, 9, 1, 12000.00, 12000.00),
(6, 6, 4, 1, 8000.00, 8000.00),
(7, 7, 2, 1, 10000.00, 10000.00),
(8, 8, 9, 1, 12000.00, 12000.00),
(9, 9, 8, 1, 2000.00, 2000.00),
(10, 10, 8, 1, 2000.00, 2000.00),
(11, 11, 2, 1, 10000.00, 10000.00),
(12, 12, 8, 1, 2000.00, 2000.00),
(13, 13, 8, 2, 2000.00, 4000.00),
(15, 15, 9, 2, 12000.00, 24000.00);

INSERT INTO `payments` (`paymentid`, `orderid`, `metode_pembayaran`, `jumlah_bayar`, `bukti_pembayaran`, `status`, `tanggal_pembayaran`) VALUES
(1, 1, 'QRIS', 10000.00, NULL, 'menunggu', NULL),
(2, 2, 'QRIS', 10000.00, NULL, 'menunggu', NULL),
(3, 3, 'COD', 10000.00, NULL, 'menunggu', NULL),
(4, 4, 'QRIS', 30000.00, NULL, 'menunggu', NULL),
(5, 5, 'QRIS', 12000.00, NULL, 'menunggu', NULL),
(6, 6, 'Tunai di Kantin', 8000.00, NULL, 'menunggu', NULL),
(7, 7, 'QRIS', 10000.00, NULL, 'menunggu', NULL),
(8, 8, 'QRIS', 12000.00, NULL, 'menunggu', NULL),
(9, 9, 'QRIS', 2000.00, NULL, 'menunggu', NULL),
(10, 10, 'QRIS', 2000.00, NULL, 'menunggu', NULL),
(11, 11, 'QRIS', 10000.00, NULL, 'menunggu', NULL),
(12, 12, 'QRIS', 2000.00, NULL, 'menunggu', NULL),
(13, 13, 'QRIS', 4000.00, NULL, 'menunggu', NULL),
(15, 15, 'QRIS', 24000.00, NULL, 'menunggu', NULL);

INSERT INTO `reviews` (`reviewid`, `productid`, `userid`, `orderid`, `rating`, `komentar`, `tanggal_review`, `diedit_pada`) VALUES
(2, 9, 4, 5, 4, 'Enak banget wok', '2026-10-23 04:04:32.078925', NULL),
(3, 2, 4, 7, 4, 'gile', '2026-10-29 04:47:30.131838', NULL),
(4, 8, 4, 13, 4, 'enak banget', '2026-11-13 04:24:23.717232', NULL);

INSERT INTO `messages` (`msgid`, `pengirim_id`, `penerima_id`, `isi_pesan`, `gambar`, `status_baca`, `waktu`, `reaksi`, `reply_to`) VALUES
(1, 4, 9, '', NULL, NULL, '2026-11-11 07:05:37.000323', NULL, NULL),
(2, 4, 9, 'halo mas', NULL, NULL, '2026-11-11 07:05:55.040572', NULL, NULL),
(3, 4, 9, 'halo', NULL, NULL, '2026-11-11 07:06:25.360304', '👍', NULL),
(7, 4, 9, '', 'uploads/chat/chat_4_1794382831.jpg', NULL, '2026-11-11 07:40:31.498221', '😂', NULL),
(9, 19, 4, 'Halo', NULL, 1, '2026-11-19 05:54:46.992779', NULL, NULL),
(10, 19, 4, 'jawa', NULL, 1, '2026-11-19 05:56:28.062411', NULL, 9),
(12, 4, 19, 'woi', NULL, 1, '2026-11-19 07:33:48.593124', NULL, NULL),
(13, 4, 19, 'gelo', NULL, 1, '2026-11-19 07:33:59.64941', NULL, 10),
(14, 4, 19, 'admin lu dari ngawi ya?', NULL, 1, '2026-11-19 07:35:51.844785', NULL, NULL);

INSERT INTO `wishlist` (`wishlistid`, `userid`, `productid`, `tanggal_ditambahkan`) VALUES
(3, 4, 10, '2026-11-11 07:02:38.095326'),
(4, 4, 8, '2026-11-13 03:58:47.528571'),
(10, 4, 2, '2026-11-19 07:27:11.138434');

INSERT INTO `login_attempts` (`id`, `action`, `identifier`, `ip`, `count`, `window_start`, `blocked_until`) VALUES
(12, 'login', '::1|pembeli', '::1', 2, '2026-11-30 09:52:58.277374', NULL),
(15, 'login', '::1|pembeli@gmail.com', '::1', 1, '2026-11-30 11:27:34.830624', NULL),
(16, 'login_ip', '::1', '::1', 1, '2026-11-30 11:27:35.810141', NULL),
(17, 'admin_login', '::1|admin|admin@gmail.com', '::1', 1, '2026-11-30 11:28:22.122117', NULL),
(18, 'admin_login_ip', '::1', '::1', 1, '2026-11-30 11:28:23.124171', NULL);

-- ========== END OF BACKUP ==========

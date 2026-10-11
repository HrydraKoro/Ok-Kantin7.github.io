-- Membuat database (jika belum ada) dan langsung menggunakannya
CREATE DATABASE IF NOT EXISTS `skajumart`;
USE `skajumart`;

-- Struktur dari tabel categories
CREATE TABLE categories (
  categoryid int(11) NOT NULL,
  nama_kategori varchar(100) NOT NULL,
  deskripsi text DEFAULT NULL,
  gambar varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel categories
INSERT INTO categories (categoryid, nama_kategori, deskripsi, gambar) VALUES
(5, 'Makanan', 'Jajanan dan makanan', NULL),
(6, 'Minuman', 'Minuman segar', NULL),
(7, 'Alat Tulis', 'Kebutuhan sekolah', NULL),
(8, 'Lainnya', 'Produk lainnya', NULL),
(9, 'Pakaian', 'Pakaian sekolah', NULL),
(10, 'Sepatu', 'Sepatu sekolah', NULL);

-- Struktur dari tabel messages
CREATE TABLE messages (
  msgid int(11) NOT NULL,
  pengirim_id int(11) NOT NULL,
  penerima_id int(11) NOT NULL,
  isi_pesan text DEFAULT NULL,
  gambar varchar(255) DEFAULT NULL,
  waktu datetime DEFAULT current_timestamp(),
  dibaca tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel messages
INSERT INTO messages (msgid, pengirim_id, penerima_id, isi_pesan, gambar, waktu, dibaca) VALUES
(3, 5, 4, 'permisi', NULL, '2026-10-08 15:43:03', 1),
(4, 5, 4, 'permisi', NULL, '2026-10-08 15:43:07', 1),
(6, 5, 4, 'misi??', NULL, '2026-10-08 15:48:06', 1),
(7, 5, 4, 'tes', NULL, '2026-10-08 15:49:53', 1),
(8, 5, 4, 'tes', NULL, '2026-10-08 15:49:55', 1),
(9, 5, 4, 'tes', NULL, '2026-10-08 15:51:23', 1),
(10, 4, 5, 'iya?', NULL, '2026-10-08 15:51:33', 1),
(11, 5, 4, 'tes', NULL, '2026-10-08 15:51:43', 1),
(12, 5, 4, 'tes', NULL, '2026-10-08 15:53:31', 1),
(13, 5, 4, 'tes?', NULL, '2026-10-08 15:55:49', 1),
(15, 4, 5, 'tes', NULL, '2026-10-08 15:58:12', 1),
(16, 6, 4, 'halo?', NULL, '2026-10-09 07:40:25', 1),
(17, 6, 4, 'ini bukti pembayaran saya ya', 'uploads/chat/1791506647_aa7fabd4.jpg', '2026-10-09 07:44:07', 1),
(18, 7, 4, 'permisi?', NULL, '2026-10-09 08:19:05', 1),
(19, 7, 4, 'ini bukti transaksinya', 'uploads/chat/1791508772_af22bd56.jpg', '2026-10-09 08:19:32', 1);

-- Struktur dari tabel orders
CREATE TABLE orders (
  orderid int(11) NOT NULL,
  userid int(11) NOT NULL,
  nomor_pesanan varchar(50) NOT NULL,
  total_harga decimal(15,2) NOT NULL DEFAULT 0.00,
  alamat_pengiriman text NOT NULL,
  metode_pembayaran varchar(50) DEFAULT NULL,
  status enum('menunggu_pembayaran','dibayar','diproses','dikirim','selesai','dibatalkan') DEFAULT 'menunggu_pembayaran',
  tanggal_pesanan datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel orders
INSERT INTO orders (orderid, userid, nomor_pesanan, total_harga, alamat_pengiriman, metode_pembayaran, status, tanggal_pesanan) VALUES
(3, 4, 'SKJ-20261008103218-201', 7000.00, '11 XRPL', 'COD', 'selesai', '2026-10-08 15:32:18'),
(5, 6, 'SKJ-20261009023953-150', 7000.00, 'Kelas XI RPL 2', 'COD', 'menunggu_pembayaran', '2026-10-09 07:39:53'),
(6, 7, 'SKJ-20261009031828-446', 7000.00, 'Kelas XI RPL 2', 'COD', 'menunggu_pembayaran', '2026-10-09 08:18:28'),
(7, 4, 'SKJ-20261009033613-450', 7000.00, 'Kelas XI RPL 2', 'COD', 'menunggu_pembayaran', '2026-10-09 08:36:13');

-- Struktur dari tabel order_items
CREATE TABLE order_items (
  order_itemid int(11) NOT NULL,
  orderid int(11) NOT NULL,
  productid int(11) NOT NULL,
  jumlah int(11) NOT NULL,
  harga decimal(15,2) NOT NULL,
  subtotal decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel order_items
INSERT INTO order_items (order_itemid, orderid, productid, jumlah, harga, subtotal) VALUES
(3, 3, 3, 1, 7000.00, 7000.00),
(5, 5, 3, 1, 7000.00, 7000.00),
(6, 6, 3, 1, 7000.00, 7000.00),
(7, 7, 3, 1, 7000.00, 7000.00);

-- Struktur dari tabel payments
CREATE TABLE payments (
  paymentid int(11) NOT NULL,
  orderid int(11) NOT NULL,
  metode_pembayaran varchar(50) NOT NULL,
  jumlah_bayar decimal(15,2) NOT NULL,
  bukti_pembayaran varchar(255) DEFAULT NULL,
  status enum('menunggu','diproses','berhasil','ditolak') DEFAULT 'menunggu',
  tanggal_pembayaran datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel payments
INSERT INTO payments (paymentid, orderid, metode_pembayaran, jumlah_bayar, bukti_pembayaran, status, tanggal_pembayaran) VALUES
(3, 3, 'COD', 7000.00, NULL, 'menunggu', NULL),
(4, 5, 'COD', 7000.00, NULL, 'menunggu', NULL),
(5, 6, 'COD', 7000.00, NULL, 'menunggu', NULL),
(6, 7, 'COD', 7000.00, NULL, 'menunggu', NULL);

-- Struktur dari tabel products
CREATE TABLE products (
  productid int(11) NOT NULL,
  storeid int(11) NOT NULL,
  categoryid int(11) NOT NULL,
  nama_produk varchar(150) NOT NULL,
  deskripsi text DEFAULT NULL,
  harga decimal(15,2) NOT NULL DEFAULT 0.00,
  stok int(11) NOT NULL DEFAULT 0,
  berat int(11) DEFAULT 0,
  foto_produk varchar(255) DEFAULT NULL,
  status enum('aktif','nonaktif') DEFAULT 'aktif',
  tanggal_dibuat datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel products
INSERT INTO products (productid, storeid, categoryid, nama_produk, deskripsi, harga, stok, berat, foto_produk, status, tanggal_dibuat) VALUES
(3, 3, 5, 'Roti mas Amba', 'Pembuatan terpecaya \r\n-Gandum dari ngawi\r\n-Gula dari pembuat mas amba', 7000.00, 46, 0, 'uploads/produk/produk_4_1791172211_777.jpg', 'aktif', '2026-10-05 10:50:11'),
(4, 3, 5, 'Roti coklat lumer', 'Coklat Murni dan manis', 5000.00, 55, 0, 'uploads/produk/produk_4_1791509003_592.jpg', 'aktif', '2026-10-09 08:23:24');

-- Struktur dari tabel product_images
CREATE TABLE product_images (
  imageid int(11) NOT NULL,
  productid int(11) NOT NULL,
  nama_file varchar(255) NOT NULL,
  foto_utama tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel product_images
INSERT INTO product_images (imageid, productid, nama_file, foto_utama) VALUES
(4, 3, 'uploads/produk/produk_4_1791172211_777.jpg', 1),
(5, 4, 'uploads/produk/produk_4_1791509003_592.jpg', 1);

-- Struktur dari tabel reviews
CREATE TABLE reviews (
  reviewid int(11) NOT NULL,
  productid int(11) NOT NULL,
  userid int(11) NOT NULL,
  orderid int(11) NOT NULL,
  rating int(11) NOT NULL,
  komentar text DEFAULT NULL,
  tanggal_review datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel reviews
INSERT INTO reviews (reviewid, productid, userid, orderid, rating, komentar, tanggal_review) VALUES
(1, 3, 4, 3, 5, 'enak vuy', '2026-10-09 08:35:31');

-- Struktur dari tabel stores
CREATE TABLE stores (
  storeid int(11) NOT NULL,
  userid int(11) NOT NULL,
  nama_toko varchar(100) NOT NULL,
  deskripsi text DEFAULT NULL,
  alamat text DEFAULT NULL,
  logo varchar(255) DEFAULT NULL,
  tanggal_dibuat datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel stores
INSERT INTO stores (storeid, userid, nama_toko, deskripsi, alamat, logo, tanggal_dibuat) VALUES
(3, 4, 'Toko Demo Pembeli', NULL, NULL, NULL, '2026-10-05 10:50:11');

-- Struktur dari tabel users
CREATE TABLE users (
  userid int(11) NOT NULL,
  nama_lengkap varchar(100) NOT NULL,
  username varchar(50) NOT NULL,
  password varchar(255) NOT NULL,
  email varchar(100) NOT NULL,
  no_hp varchar(20) DEFAULT NULL,
  alamat text DEFAULT NULL,
  foto_profil varchar(255) DEFAULT NULL,
  role enum('pembeli','penjual','admin') DEFAULT 'pembeli',
  tanggal_daftar datetime DEFAULT current_timestamp(),
  reset_token varchar(64) DEFAULT NULL,
  reset_token_expires datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel users
INSERT INTO users (userid, nama_lengkap, username, password, email, no_hp, alamat, foto_profil, role, tanggal_daftar, reset_token, reset_token_expires) VALUES
(3, 'Ahmad', 'Vallsky', '$2y$10$/aH6uN.z5al48o1wn88Np.WQnq7245HERiOpTwhzutl3p2q.T22O6', 'ahmad@gmail.com', '081372224350', 'tanjung uma batam', NULL, 'pembeli', '2026-09-28 09:16:21', NULL, NULL),
(4, 'Demo Pembeli', 'demo_pembeli', '$2y$10$QV8ndT0YkmeRDGHtVw3zq.F3iIbpmfMyc4nSeff5qWmvL7Jh0UQzq', 'pembeli@demo.id', '08137842945424', NULL, NULL, 'penjual', '2026-10-01 18:20:25', NULL, NULL),
(5, 'riziireng', 'iriajadek', '$2y$10$1kb3KNV2BSQ9PT/TGa1JF.ssTd3qk47hMgPcy0PpOy6wZ/hT.3w2.', 'alfarizi@gmail.com', NULL, 'Kelas XI RPL 2', NULL, 'pembeli', '2026-10-08 15:42:39', NULL, NULL),
(6, 'vallsky', 'vanholllano', '$2y$10$CpIo5nia1JSms5.lA/ofD.U4Q4ECuY9hxrjqTmUFcvQ8mrIafIhK6', 'ahmadsky@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-10-09 07:38:08', NULL, NULL),
(7, 'tes', 'testes', '$2y$10$Sc7CSALuBsavLqDbZqjWlez4qG1RzPWq2ZtvXFI0oSHPOQD.DCw8q', 'tes@gmail.com', NULL, NULL, NULL, 'pembeli', '2026-10-09 08:17:01', NULL, NULL);

-- Struktur dari tabel wishlist
CREATE TABLE wishlist (
  wishlistid int(11) NOT NULL,
  userid int(11) NOT NULL,
  productid int(11) NOT NULL,
  tanggal_ditambahkan datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data untuk tabel wishlist
INSERT INTO wishlist (wishlistid, userid, productid, tanggal_ditambahkan) VALUES
(3, 4, 3, '2026-10-09 08:35:51');

-- Indeks untuk tabel categories
ALTER TABLE categories
  ADD PRIMARY KEY (categoryid);

-- Indeks untuk tabel messages
ALTER TABLE messages
  ADD PRIMARY KEY (msgid),
  ADD KEY pengirim (pengirim_id),
  ADD KEY penerima (penerima_id);

-- Indeks untuk tabel orders
ALTER TABLE orders
  ADD PRIMARY KEY (orderid),
  ADD UNIQUE KEY nomor_pesanan (nomor_pesanan),
  ADD KEY userid (userid);

-- Indeks untuk tabel order_items
ALTER TABLE order_items
  ADD PRIMARY KEY (order_itemid),
  ADD KEY orderid (orderid),
  ADD KEY productid (productid);

-- Indeks untuk tabel payments
ALTER TABLE payments
  ADD PRIMARY KEY (paymentid),
  ADD KEY orderid (orderid);

-- Indeks untuk tabel products
ALTER TABLE products
  ADD PRIMARY KEY (productid),
  ADD KEY storeid (storeid),
  ADD KEY categoryid (categoryid);

-- Indeks untuk tabel product_images
ALTER TABLE product_images
  ADD PRIMARY KEY (imageid),
  ADD KEY productid (productid);

-- Indeks untuk tabel reviews
ALTER TABLE reviews
  ADD PRIMARY KEY (reviewid),
  ADD KEY productid (productid),
  ADD KEY userid (userid),
  ADD KEY orderid (orderid);

-- Indeks untuk tabel stores
ALTER TABLE stores
  ADD PRIMARY KEY (storeid),
  ADD KEY userid (userid);

-- Indeks untuk tabel users
ALTER TABLE users
  ADD PRIMARY KEY (userid),
  ADD UNIQUE KEY username (username),
  ADD UNIQUE KEY email (email);

-- Indeks untuk tabel wishlist
ALTER TABLE wishlist
  ADD PRIMARY KEY (wishlistid),
  ADD UNIQUE KEY userid (userid,productid),
  ADD KEY productid (productid);

-- AUTO_INCREMENT untuk tabel categories
ALTER TABLE categories
  MODIFY categoryid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

-- AUTO_INCREMENT untuk tabel messages
ALTER TABLE messages
  MODIFY msgid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

-- AUTO_INCREMENT untuk tabel orders
ALTER TABLE orders
  MODIFY orderid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

-- AUTO_INCREMENT untuk tabel order_items
ALTER TABLE order_items
  MODIFY order_itemid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

-- AUTO_INCREMENT untuk tabel payments
ALTER TABLE payments
  MODIFY paymentid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

-- AUTO_INCREMENT untuk tabel products
ALTER TABLE products
  MODIFY productid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

-- AUTO_INCREMENT untuk tabel product_images
ALTER TABLE product_images
  MODIFY imageid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

-- AUTO_INCREMENT untuk tabel reviews
ALTER TABLE reviews
  MODIFY reviewid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

-- AUTO_INCREMENT untuk tabel stores
ALTER TABLE stores
  MODIFY storeid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

-- AUTO_INCREMENT untuk tabel users
ALTER TABLE users
  MODIFY userid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

-- AUTO_INCREMENT untuk tabel wishlist
ALTER TABLE wishlist
  MODIFY wishlistid int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

-- Ketidakleluasaan untuk tabel messages
ALTER TABLE messages
  ADD CONSTRAINT messages_ibfk_1 FOREIGN KEY (pengirim_id) REFERENCES users (userid) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT messages_ibfk_2 FOREIGN KEY (penerima_id) REFERENCES users (userid) ON DELETE CASCADE ON UPDATE CASCADE;

-- Ketidakleluasaan untuk tabel orders
ALTER TABLE orders
  ADD CONSTRAINT orders_ibfk_1 FOREIGN KEY (userid) REFERENCES users (userid) ON DELETE CASCADE ON UPDATE CASCADE;

-- Ketidakleluasaan untuk tabel order_items
ALTER TABLE order_items
  ADD CONSTRAINT order_items_ibfk_1 FOREIGN KEY (orderid) REFERENCES orders (orderid) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT order_items_ibfk_2 FOREIGN KEY (productid) REFERENCES products (productid) ON UPDATE CASCADE;

-- Ketidakleluasaan untuk tabel payments
ALTER TABLE payments
  ADD CONSTRAINT payments_ibfk_1 FOREIGN KEY (orderid) REFERENCES orders (orderid) ON DELETE CASCADE ON UPDATE CASCADE;

-- Ketidakleluasaan untuk tabel products
ALTER TABLE products
  ADD CONSTRAINT products_ibfk_1 FOREIGN KEY (storeid) REFERENCES stores (storeid) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT products_ibfk_2 FOREIGN KEY (categoryid) REFERENCES categories (categoryid) ON UPDATE CASCADE;

-- Ketidakleluasaan untuk tabel product_images
ALTER TABLE product_images
  ADD CONSTRAINT product_images_ibfk_1 FOREIGN KEY (productid) REFERENCES products (productid) ON DELETE CASCADE ON UPDATE CASCADE;

-- Ketidakleluasaan untuk tabel reviews
ALTER TABLE reviews
  ADD CONSTRAINT reviews_ibfk_1 FOREIGN KEY (productid) REFERENCES products (productid) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT reviews_ibfk_2 FOREIGN KEY (userid) REFERENCES users (userid) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT reviews_ibfk_3 FOREIGN KEY (orderid) REFERENCES orders (orderid) ON DELETE CASCADE ON UPDATE CASCADE;

-- Ketidakleluasaan untuk tabel stores
ALTER TABLE stores
  ADD CONSTRAINT stores_ibfk_1 FOREIGN KEY (userid) REFERENCES users (userid) ON DELETE CASCADE ON UPDATE CASCADE;

-- Ketidakleluasaan untuk tabel wishlist
ALTER TABLE wishlist
  ADD CONSTRAINT wishlist_ibfk_1 FOREIGN KEY (userid) REFERENCES users (userid) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT wishlist_ibfk_2 FOREIGN KEY (productid) REFERENCES products (productid) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

-- ========================================
-- SKAJUMART1 FULL DATABASE BACKUP
-- Supabase PostgreSQL
-- ========================================

-- ========== DATA DARI 12 TABLE YANG ADA ==========
INSERT INTO public.categories (categoryid, nama_kategori, deskripsi, gambar) VALUES (1, 'Minuman', null, null), (2, 'Makanan', null, null), (4, 'Lainnya', null, null);
INSERT INTO public.login_attempts (id, action, identifier, ip, count, window_start, blocked_until) VALUES (12, 'login', '::1|pembeli', '::1', 2, '2026-11-30 09:52:58.277374+00', null), (15, 'login', '::1|pembeli@gmail.com', '::1', 1, '2026-11-30 11:27:34.830624+00', null), (16, 'login_ip', '::1', '::1', 1, '2026-11-30 11:27:35.810141+00', null), (17, 'admin_login', '::1|admin|admin@gmail.com', '::1', 1, '2026-11-30 11:28:22.122117+00', null), (18, 'admin_login_ip', '::1', '::1', 1, '2026-11-30 11:28:23.124171+00', null);
INSERT INTO public.messages (msgid, pengirim_id, penerima_id, isi_pesan, gambar, status_baca, waktu, reaksi, reply_to) VALUES (1, 4, 9, '', null, null, '2026-11-11 07:05:37.000323', null, null), (2, 4, 9, 'halo mas', null, null, '2026-11-11 07:05:55.040572', null, null), (3, 4, 9, 'halo', null, null, '2026-11-11 07:06:25.360304', '👍', null), (7, 4, 9, '', 'uploads/chat/chat_4_1794382831.jpg', null, '2026-11-11 07:40:31.498221', '😂', null), (9, 19, 4, 'Halo', null, true, '2026-11-19 05:54:46.992779', null, null), (10, 19, 4, 'jawa', null, true, '2026-11-19 05:56:28.062411', null, 9), (12, 4, 19, 'woi', null, true, '2026-11-19 07:33:48.593124', null, null), (13, 4, 19, 'gelo', null, true, '2026-11-19 07:33:59.64941', null, 10), (14, 4, 19, 'admin lu dari ngawi ya?', null, true, '2026-11-19 07:35:51.844785', null, null);
INSERT INTO public.order_items (order_itemid, orderid, productid, jumlah, harga, subtotal) VALUES (1, 1, 1, 2, '5000.00', '10000.00'), (2, 2, 2, 1, '10000.00', '10000.00'), (3, 3, 2, 1, '10000.00', '10000.00'), (4, 4, 2, 3, '10000.00', '30000.00'), (5, 5, 9, 1, '12000.00', '12000.00'), (6, 6, 4, 1, '8000.00', '8000.00'), (7, 7, 2, 1, '10000.00', '10000.00'), (8, 8, 9, 1, '12000.00', '12000.00'), (9, 9, 8, 1, '2000.00', '2000.00'), (10, 10, 8, 1, '2000.00', '2000.00'), (11, 11, 2, 1, '10000.00', '10000.00'), (12, 12, 8, 1, '2000.00', '2000.00'), (13, 13, 8, 2, '2000.00', '4000.00'), (15, 15, 9, 2, '12000.00', '24000.00');
INSERT INTO public.orders (orderid, userid, nomor_pesanan, total_harga, alamat_pengiriman, metode_pembayaran, status, tanggal_pesanan, slot_waktu, kode_pengambilan) VALUES (1, 8, 'SKJ-20261018112420-510', '10000.00', 'DKV 3', 'QRIS', 'selesai', '2026-10-18 11:24:20.941817', 'Istirahat 1', '4163'), (2, 8, 'SKJ-20261018114810-564', '10000.00', 'DKV 1', 'QRIS', 'selesai', '2026-10-18 11:48:10.945527', 'Istirahat 1', '8407'), (3, 9, 'SKJ-20261019024826-989', '10000.00', 'Kelas RPL 2 XI', 'COD', 'siap_diambil', '2026-10-19 02:48:26.777298', 'Istirahat 2', '1515'), (4, 9, 'SKJ-20261019025018-121', '30000.00', 'DKV 2 XI', 'QRIS', 'selesai', '2026-10-19 02:50:18.638771', 'Istirahat 1', '7752'), (5, 4, 'SKJ-20261023055346-680', '12000.00', 'Rice bowl nya di buang ya pak', 'QRIS', 'selesai', '2026-10-23 03:53:46.299437', 'Istirahat 1', '7849'), (6, 4, 'SKJ-20261023061542-338', '8000.00', 'kelas xi rpl 2', 'Tunai di Kantin', 'selesai', '2026-10-23 04:15:41.513294', 'Istirahat 1', '6197'), (7, 4, 'SKJ-20261028060858-211', '10000.00', 'Buang aja pak', 'QRIS', 'selesai', '2026-10-28 06:08:58.6087', 'Istirahat 1', '6916'), (8, 4, 'SKJ-20261030014132-830', '12000.00', 'nggk pakai sayur', 'QRIS', 'selesai', '2026-10-30 01:41:32.037581', 'Istirahat 2', '4164'), (9, 4, 'SKJ-20261030015906-174', '2000.00', 'RPL 2 Rasa Stroberi', 'QRIS', 'selesai', '2026-10-30 01:59:06.891504', 'Istirahat 1', '4096'), (10, 4, 'SKJ-20261102020131-313', '2000.00', 'XI RPL 2', 'QRIS', 'selesai', '2026-11-02 02:01:31.154788', 'Istirahat 1', '5062'), (11, 4, 'SKJ-20261109034043-712', '10000.00', 'xi rpl 2', 'QRIS', 'selesai', '2026-11-09 03:40:43.949915', 'Istirahat 2', '4632'), (12, 4, 'SKJ-20261113050135-783', '2000.00', 'Kelas XI RPL 2', 'QRIS', 'selesai', '2026-11-13 04:01:35.841335', 'Istirahat 1', '3488'), (13, 4, 'SKJ-20261113050809-587', '4000.00', 'kelas xii tkj 2', 'QRIS', 'selesai', '2026-11-13 04:08:09.517472', 'Sekarang', '2941'), (15, 4, 'SKJ-20261116084931-760', '24000.00', 'Kelas X RPL 3', 'QRIS', 'selesai', '2026-11-16 07:49:35.268824', 'Istirahat 2', '6417');
INSERT INTO public.payments (paymentid, orderid, metode_pembayaran, jumlah_bayar, bukti_pembayaran, status, tanggal_pembayaran) VALUES (1, 1, 'QRIS', '10000.00', null, 'menunggu', null), (2, 2, 'QRIS', '10000.00', null, 'menunggu', null), (3, 3, 'COD', '10000.00', null, 'menunggu', null), (4, 4, 'QRIS', '30000.00', null, 'menunggu', null), (5, 5, 'QRIS', '12000.00', null, 'menunggu', null), (6, 6, 'Tunai di Kantin', '8000.00', null, 'menunggu', null), (7, 7, 'QRIS', '10000.00', null, 'menunggu', null), (8, 8, 'QRIS', '12000.00', null, 'menunggu', null), (9, 9, 'QRIS', '2000.00', null, 'menunggu', null), (10, 10, 'QRIS', '2000.00', null, 'menunggu', null), (11, 11, 'QRIS', '10000.00', null, 'menunggu', null), (12, 12, 'QRIS', '2000.00', null, 'menunggu', null), (13, 13, 'QRIS', '4000.00', null, 'menunggu', null), (15, 15, 'QRIS', '24000.00', null, 'menunggu', null);
INSERT INTO public.product_images (imageid, productid, nama_file, foto_utama) VALUES (1, 1, 'uploads/produk/produk_9_1791424734_195.jpg', 1), (2, 2, 'uploads/produk/produk_9_1792323985_871.jpg', 1), (5, 3, 'uploads/produk/produk_9_1792684385_238.jpg', 1), (6, 4, 'uploads/produk/produk_9_1792684601_424.jpeg', 1), (8, 6, 'uploads/produk/produk_9_1792684983_687.jpeg', 1), (10, 8, 'uploads/produk/produk_9_1792716989_886.jpeg', 1), (11, 9, 'uploads/produk/produk_9_1792717282_665.jpeg', 1), (12, 10, 'uploads/produk/produk_9_1792718021_158.jpeg', 1);
INSERT INTO public.products (productid, storeid, categoryid, nama_produk, deskripsi, harga, stok, berat, foto_produk, status, tanggal_dibuat, alasan_hapus, dihapus_pada) VALUES (1, 1, 2, 'Roti Coklat Lumer', '', '5000.00', 8, 0, 'https://wjhvhcqcbpiwmacihnyt.supabase.co/storage/v1/object/public/produk/Piscok%20(1).jpeg', 'aktif', '2026-10-08 01:58:56.540906', null, null), (2, 1, 2, 'Pisang coklat', 'Pisang  toping coklat', '10000.00', 13, 0, 'https://wjhvhcqcbpiwmacihnyt.supabase.co/storage/v1/object/public/produk/Piscok%20(2).jpeg', 'aktif', '2026-10-18 11:46:26.026627', null, null), (3, 1, 2, 'Donat', 'Donat dengan taburan gula putih halus', '2000.00', 20, 0, 'uploads/produk/produk_9_1792684385_238.jpg', 'aktif', '2026-10-22 15:53:05.452136', null, null), (4, 1, 2, 'popmie', 'Ready rasa (Kari ayam, Soto, Ayam Bawang, goreng spesial, pangsit jontor, Tori miso)', '8000.00', 24, 0, 'uploads/produk/produk_9_1792684601_424.jpeg', 'aktif', '2026-10-22 15:56:41.05794', null, null), (6, 1, 1, 'Lemon Tea', '', '5000.00', 12, 0, 'uploads/produk/produk_9_1792684983_687.jpeg', 'aktif', '2026-10-22 16:03:02.971715', null, null), (8, 1, 2, 'Es mambo', 'Ready Rasa (coklat, red velvet, strawberry, matcha, mangga, taro)', '2000.00', 19, 0, 'uploads/produk/produk_9_1792716989_886.jpeg', 'aktif', '2026-10-23 00:56:32.739442', null, null), (9, 1, 2, 'rice bowl ayam geprek', '', '12000.00', 6, 0, 'uploads/produk/produk_9_1792717282_665.jpeg', 'aktif', '2026-10-23 01:01:25.229545', null, null), (10, 1, 2, 'Nasi Kuning', '', '13000.00', 10, 0, 'uploads/produk/produk_9_1792718021_158.jpeg', 'aktif', '2026-10-23 01:13:43.300264', null, null);
INSERT INTO public.reviews (reviewid, productid, userid, orderid, rating, komentar, tanggal_review, diedit_pada) VALUES (2, 9, 4, 5, 4, 'Enak banget wok', '2026-10-23 04:04:32.078925', null), (3, 2, 4, 7, 4, 'gile', '2026-10-29 04:47:30.131838', null), (4, 8, 4, 13, 4, 'enak banget', '2026-11-13 04:24:23.717232', null);
INSERT INTO public.stores (storeid, userid, nama_toko, deskripsi, alamat, logo, tanggal_dibuat, foto_ktp, foto_qris, status_verifikasi, catatan_admin) VALUES (1, 9, 'Test Toko', null, null, null, '2026-10-08 01:14:54.959611', null, null, 'disetujui', null), (2, 4, 'farid store jaya akun', null, null, null, '2026-11-09 03:54:57.463201', null, null, 'disetujui', null);
INSERT INTO public.users (userid, nama_lengkap, username, password, email, no_hp, alamat, foto_profil, role, tanggal_daftar, reset_token, reset_token_expires, googleid, is_banned, banned_reason, banned_at, session_version, dark_mode) VALUES (3, 'Ahmad', 'Vallsky', '$2y$10$/aH6uN.z5al48o1wn88Np.WQnq7245HERiOpTwhzutl3p2q.T22O6', 'ahmad@gmail.com', '081372224350', 'tanjung uma batam', null, 'pembeli', '2026-09-28 09:16:21', null, null, null, false, null, null, 0, false), (4, 'Demo Pembeli', 'demo_pembeli', '$2y$10$QV8ndT0YkmeRDGHtVw3zq.F3iIbpmfMyc4nSeff5qWmvL7Jh0UQzq', 'farid@gmail.com', '085799872309', null, null, 'penjual', '2026-10-01 18:20:25', null, null, null, false, null, null, 0, false), (8, 'cihuy', 'cihuy', '$2y$10$h2OA.ACSJyZv0UNCxWdscOULcFTOQJFgUXABfa5ZVNB9uDXBvLNEG', 'cihuy@gmail.com', null, null, null, 'pembeli', '2026-10-08 00:07:32.347909', null, null, null, false, null, null, 0, false), (9, 'JajanYUK', 'test', '$2y$10$CKBRigT/EEUjVvo82X0FnOdusp4YCFUFQ0Pd1KbaBBECcP0fP382W', 'test@gmail.com', '081325343', '', 'uploads/profil_9_1792717759.jpg', 'penjual', '2026-10-08 00:59:33.541904', null, null, null, false, null, null, 0, false), (10, 'risya febbian', 'risyafebbian397', '$2y$10$.UMbC5TfbPq5TClaLmKzCu07N5Duc9rZjAKMjXPgGZcMJgXorYQhq', 'risyafebbian@gmail.com', null, null, null, 'pembeli', '2026-10-15 02:42:06.768166', null, null, null, false, null, null, 0, false), (11, 'risya', 'risya', '$2y$10$WSijWdQUrnWVWyr9cyPwNOILATELU3BSQC1NX23CR4s3gG5otgQbq', 'risyafebbian7@gmail.com', null, null, null, 'pembeli', '2026-10-17 12:36:09.798568', null, null, null, false, null, null, 0, false), (12, 'phimu', 'lumpurlapindo@12', '$2y$10$lFmPubwMUSRij9XVfpUQYuyeltsGjXA83M7TnBrvcyfZEmvqhhXj2', 'phingmung09@gmail.com', null, null, null, 'pembeli', '2026-10-22 15:13:29.587317', '898b51b543a21724670d976275fbcd0d7a6b1b09d3f498ba42e94b4d7fd80ed5', '2026-11-19 09:54:12', null, false, null, null, 0, false), (13, 'risya', 'risyazikra', '$2y$10$/rKErC4BuO80Hq9AymYcJ.4ARrTT8RM0GXUyMI4wtGo8Xi6CSioPS', 'risyazikra224@gmail.com', null, null, null, 'pembeli', '2026-10-22 15:23:09.665789', null, null, null, false, null, null, 0, false), (14, 'Mindy Febriola', 'Mindy', '$2y$10$gLelWprkmTjVnS09lRexGekxl3o2dlIlntlpEzeJdY0POh4N7ZSLi', 'Mindyfebriola@gmail.com', '0954272689', 'XI RPL 2', null, 'pembeli', '2026-10-22 15:35:16.630969', null, null, null, false, null, null, 0, false), (15, 'risya', 'zikra', '$2y$10$GGO5FKh9ZU2E2qB7WdV0we.qa3jmO8rEL4JW6KW/BAJGJDANLBN0q', 'zikrazikra@gmail.com', null, null, null, 'pembeli', '2026-10-23 03:52:28.635901', null, null, null, false, null, null, 0, false), (19, 'Admin', 'admin', '$2y$10$/X1FfB.KHR7sehJ7fxIh2uPli1qwJ6Hp28rQCrhP3CJsbMfDj5rJa', 'admin@gmail.com', '081234567890', null, null, 'admin', '2026-11-19 05:04:39.739036', null, null, null, false, null, null, 0, false), (36, 'Pembeli', 'Pembeli', '$2y$10$88aaI042JOGsHvxoii8La.wHWD97Gmead2i8z4DW7WtxBIrsG3u8S', 'Pembeli@gmail.com', null, null, null, 'pembeli', '2026-11-29 13:39:20.80409', null, null, null, false, null, null, 0, false);
INSERT INTO public.wishlist (wishlistid, userid, productid, tanggal_ditambahkan) VALUES (3, 4, 10, '2026-11-11 07:02:38.095326'), (4, 4, 8, '2026-11-13 03:58:47.528571'), (10, 4, 2, '2026-11-19 07:27:11.138434');

-- ========== TABLE KOSONG - STRUCTURE ONLY ==========

-- MESSAGE REACTIONS (Table kosong)
CREATE TABLE IF NOT EXISTS public.message_reactions (
    reactionid SERIAL PRIMARY KEY,
    msgid INTEGER NOT NULL REFERENCES public.messages(msgid) ON DELETE CASCADE,
    userid INTEGER NOT NULL REFERENCES public.users(userid) ON DELETE CASCADE,
    emoji VARCHAR(16) NOT NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT message_reactions_msgid_userid_key UNIQUE (msgid, userid)
);

CREATE INDEX IF NOT EXISTS idx_message_reactions_msgid ON public.message_reactions (msgid);

-- REVIEW REPLIES (Table kosong)
CREATE TABLE IF NOT EXISTS public.review_replies (
    replyid INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
    reviewid INTEGER NOT NULL UNIQUE REFERENCES public.reviews(reviewid) ON DELETE CASCADE,
    userid INTEGER NOT NULL REFERENCES public.users(userid) ON DELETE CASCADE,
    isi TEXT NOT NULL,
    tanggal_reply TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diedit_pada TIMESTAMP WITHOUT TIME ZONE NULL
);

-- REVIEW LIKES (Table kosong)
CREATE TABLE IF NOT EXISTS public.review_likes (
    likeid INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
    reviewid INTEGER NOT NULL REFERENCES public.reviews(reviewid) ON DELETE CASCADE,
    userid INTEGER NOT NULL REFERENCES public.users(userid) ON DELETE CASCADE,
    tanggal_like TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT review_likes_reviewid_userid_key UNIQUE (reviewid, userid)
);

CREATE INDEX IF NOT EXISTS idx_review_likes_reviewid ON public.review_likes(reviewid);

-- REPORTS (Table kosong)
CREATE TABLE IF NOT EXISTS public.reports (
    reportid INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
    reporter_userid INTEGER NOT NULL REFERENCES public.users(userid) ON DELETE CASCADE,
    reported_userid INTEGER NOT NULL REFERENCES public.users(userid) ON DELETE CASCADE,
    productid INTEGER REFERENCES public.products(productid) ON DELETE SET NULL,
    orderid INTEGER REFERENCES public.orders(orderid) ON DELETE SET NULL,
    kategori VARCHAR(40) NOT NULL,
    penjelasan TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu' CHECK (status IN ('menunggu','diproses','selesai','ditolak')),
    admin_note TEXT,
    handled_by INTEGER REFERENCES public.users(userid) ON DELETE SET NULL,
    handled_at TIMESTAMPTZ,
    tanggal_report TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_reports_status ON public.reports(status);
CREATE INDEX IF NOT EXISTS idx_reports_reported ON public.reports(reported_userid);
CREATE INDEX IF NOT EXISTS idx_reports_reporter ON public.reports(reporter_userid);

-- REPORT PHOTOS (Table kosong)
CREATE TABLE IF NOT EXISTS public.report_photos (
    photoid INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
    reportid INTEGER NOT NULL REFERENCES public.reports(reportid) ON DELETE CASCADE,
    nama_file TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_report_photos_reportid ON public.report_photos(reportid);

-- ========== ALTER TABLE (Add missing columns) ==========

-- Chat reply feature
ALTER TABLE public.messages
    ADD COLUMN IF NOT EXISTS reply_to INTEGER NULL;

-- ========== ENABLE ROW LEVEL SECURITY ==========

ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.stores ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.products ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.product_images ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.orders ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.order_items ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.payments ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.reviews ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.review_replies ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.review_likes ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.messages ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.wishlist ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.login_attempts ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.message_reactions ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.reports ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.report_photos ENABLE ROW LEVEL SECURITY;

-- ========== END OF BACKUP ==========

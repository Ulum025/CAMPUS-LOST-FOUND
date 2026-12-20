-- Seed data: Campus Lost & Found (sesuai desain Figma & dokumen analisis)
USE `campus_lost_found`;

-- 1. Categories
INSERT IGNORE INTO `categories` (`category_id`, `category_name`) VALUES
(1, 'Aksesoris'),
(2, 'Elektronik'),
(3, 'Dokumen'),
(4, 'Perlengkapan'),
(5, 'Tas'),
(6, 'Lainnya');

-- 2. Users (Password demo: admin123 & mahasiswa123)
INSERT IGNORE INTO `users` (`user_id`, `name`, `email`, `password_hash`, `role`) VALUES
(1, 'Admin Kampus', 'admin@ums.ac.id', '$2y$12$WzDa/GdxzBu8XOeuRLGa9OVZuEHpc9XaMvnBj09.DePLFkkPEwWUK', 'admin'),
(2, 'Raka Pratama', 'mahasiswa@ums.ac.id', '$2y$12$YBVJTudUH3WSay8pdJ8OY.b2/BeshKH3D1FUPCQViON4qas0MR7CK', 'student'),
(3, 'Alya Maheswari', 'alya@ums.ac.id', '$2y$12$YBVJTudUH3WSay8pdJ8OY.b2/BeshKH3D1FUPCQViON4qas0MR7CK', 'student'),
(4, 'Dewi Anggraini', 'dewi@ums.ac.id', '$2y$12$YBVJTudUH3WSay8pdJ8OY.b2/BeshKH3D1FUPCQViON4qas0MR7CK', 'student');

-- 3. Reports (5 barang temuan utama di Katalog + contoh operasional dari Figma)
INSERT IGNORE INTO `reports`
(`report_id`, `user_id`, `category_id`, `report_type`, `item_name`, `description`, `private_details`, `location`, `report_date`, `status`, `public_code`, `finder_name`, `storage_location`)
VALUES
(1, 1, 1, 'found', 'Dompet Hitam',
 'Dompet berwarna hitam bahan kulit sintetis ditemukan di area ruang kelas.',
 'Berisi 2 kartu ATM dan kartu mahasiswa atas nama inisial R.P., ada stiker kecil di lipatan dalam.',
 'Ruang Kelas A3', '2026-01-12 10:15:00', 'published', 'FND-0101', 'Mahasiswa UMS', 'Pos Induk · Loker A1'),

(2, 1, 4, 'found', 'Botol Minum',
 'Botol minum warna biru metalik dengan tutup ulir.',
 'Ada goresan halus di bagian bawah botol dan stiker nama pudar.',
 'Perpustakaan', '2026-01-12 13:20:00', 'published', 'FND-0102', 'Petugas Perpus', 'Pos Induk · Rak B2'),

(3, 1, 1, 'found', 'Kunci',
 'Seikat kunci motor dengan gantungan kulit berwarna hitam.',
 'Terdiri dari 1 kunci motor Honda dan 2 kunci gembok kecil.',
 'Gedung A', '2026-01-11 15:45:00', 'published', 'FND-0103', 'Satpam Gedung A', 'Pos Keamanan · Papan Kunci'),

(4, 1, 2, 'found', 'Headset',
 'Headset nirkabel warna putih dengan bantalan telinga empuk.',
 'Ada goresan kecil di engsel kiri dan baterai tersisa 40%.',
 'Lobby', '2026-01-10 09:30:00', 'published', 'FND-0104', 'Dian Saras', 'Pos Induk · Lemari Elektronik'),

(5, 1, 5, 'found', 'Tas Ransel',
 'Tas ransel hitam berbahan kanvas dengan tali bahu empuk.',
 'Di saku depan terdapat charger type-C dan buku catatan kecil.',
 'Gedung B', '2026-01-09 16:10:00', 'published', 'FND-0105', 'Petugas Kebersihan', 'Pos Induk · Rak Tas'),

(6, 2, 2, 'lost', 'Laptop ASUS Zenbook',
 'Laptop tipis warna silver ukuran 14 inci tertinggal setelah praktikum.',
 'Terdapat stiker fakultas di pojok kanan bawah dan sleeve abu-abu.',
 'Lab Komputer B', '2025-05-24 11:00:00', 'pending', 'LST-0248', NULL, NULL),

(7, 4, 4, 'found', 'Botol minum biru',
 'Botol minum biru ukuran 750ml tertinggal di meja baca lantai 2.',
 'Tutup botol berwarna hitam dengan tali pegangan.',
 'Perpustakaan Pusat', '2025-05-24 14:20:00', 'pending', 'FND-0247', 'Dewi Anggraini', 'Pos Perpustakaan'),

(8, 1, 2, 'found', 'Earbuds putih',
 'Earbuds TWS warna putih lengkap dengan charging case.',
 'Nomor seri bagian dalam tutup case: TW-88412-ID.',
 'Gedung C - Lobi', '2025-05-23 10:05:00', 'claim', 'FND-0246', 'Petugas Lobi C', 'Pos Induk · Lemari Elektronik'),

(9, 2, 1, 'lost', 'Dompet kulit coklat',
 'Dompet kulit warna coklat tua hilang saat jam istirahat siang.',
 'Berisi KTM, SIM C, dan beberapa struk belanja.',
 'Kantin Pusat', '2025-05-23 12:30:00', 'published', 'LST-0245', NULL, NULL),

(10, 3, 3, 'lost', 'Kartu Mahasiswa (KTM)',
 'Kartu Tanda Mahasiswa UMS terjatuh di sekitar area parkir motor.',
 'NIM L300240011 atas nama Umi Sari.',
 'Area Parkir FEB', '2025-05-22 08:45:00', 'returned', 'LST-0244', NULL, NULL);

-- 4. Report_Photos (3 sudut foto untuk barang temuan terpublikasi)
INSERT IGNORE INTO `report_photos` (`photo_id`, `report_id`, `photo_url`, `uploaded_by`, `angle`) VALUES
(1, 1, 'assets/images/imgFotoDompetHitam.png', 1, 'front'),
(2, 1, 'assets/images/imgFotoDompetHitam.png', 1, 'back'),
(3, 1, 'assets/images/imgFotoDompetHitam.png', 1, 'side'),
(4, 2, 'assets/images/imgFotoBotolMinum.png', 1, 'front'),
(5, 2, 'assets/images/imgFotoBotolMinum.png', 1, 'back'),
(6, 2, 'assets/images/imgFotoBotolMinum.png', 1, 'side'),
(7, 3, 'assets/images/imgFotoKunci.png', 1, 'front'),
(8, 3, 'assets/images/imgFotoKunci.png', 1, 'back'),
(9, 3, 'assets/images/imgFotoKunci.png', 1, 'side'),
(10, 4, 'assets/images/imgFotoHeadset.png', 1, 'front'),
(11, 4, 'assets/images/imgFotoHeadset.png', 1, 'back'),
(12, 4, 'assets/images/imgFotoHeadset.png', 1, 'side'),
(13, 5, 'assets/images/imgFotoTasRansel.png', 1, 'front'),
(14, 5, 'assets/images/imgFotoTasRansel.png', 1, 'back'),
(15, 5, 'assets/images/imgFotoTasRansel.png', 1, 'side'),
(16, 7, 'assets/images/imgFotoBotolMinum.png', 1, 'front'),
(17, 8, 'assets/images/imgFotoHeadset.png', 1, 'front');

-- 5. Claims
INSERT IGNORE INTO `claims`
(`claim_id`, `report_id`, `user_id`, `claim_description`, `brand`, `color`, `serial_number`, `proof_of_ownership`, `claim_status`, `pickup_at`, `pickup_location`)
VALUES
(1, 8, 3, 'Earbuds putih milik saya yang tertinggal di lobi Gedung C setelah seminar.', 'SoundCore', 'Putih', 'TW-88412-ID',
 '{"file":"struk-nota.jpg","path":"assets/images/items/struk-nota.jpg","size":"23 KB","note":"Pembelian resmi April 2025"}',
 'pending', '2025-05-26 10:00:00', 'Pos Induk Lost & Found (Gedung Rektorat)'),
(2, 1, 2, 'Dompet hitam berisi KTM dan 2 kartu ATM atas nama Raka Pratama.', 'Eiger', 'Hitam', '-',
 '{"file":"ktm-raka.jpg","size":"145 KB","note":"Foto KTM dan kartu identitas"}',
 'approved', '2026-01-14 09:30:00', 'Pos Induk Lost & Found (Gedung Rektorat)');

-- 6. Verifications
INSERT IGNORE INTO `verifications`
(`verification_id`, `admin_id`, `report_id`, `claim_id`, `verification_type`, `verification_status`, `notes`, `check_method`)
VALUES
(1, 1, 1, NULL, 'report', 'approved', 'Barang diterima lengkap dengan 3 foto sudut dan disimpan di Loker A1.', 'physical'),
(2, 1, 9, NULL, 'report', 'approved', 'Laporan kehilangan valid dan dipublikasikan ke papan informasi.', 'document');

-- 7. Notifications
INSERT IGNORE INTO `notifications` (`notification_id`, `user_id`, `report_id`, `message`, `is_read`) VALUES
(1, 2, 6, 'Laporan kehilangan Laptop ASUS Zenbook (LST-0248) sedang menunggu verifikasi petugas.', 0),
(2, 2, 9, 'Laporan kehilangan Dompet kulit coklat (LST-0245) telah dipublikasikan.', 0),
(3, 3, 8, 'Pengajuan klaim untuk Earbuds putih (FND-0246) sedang diperiksa oleh petugas.', 0),
(4, 1, 6, 'Laporan kehilangan baru LST-0248 (Laptop ASUS Zenbook) menunggu verifikasi.', 0),
(5, 1, 7, 'Laporan penemuan baru FND-0247 (Botol minum biru) menunggu verifikasi.', 0),
(6, 1, 8, 'Klaim baru masuk dari Alya Maheswari untuk Earbuds putih (FND-0246).', 0);

-- =====================================================================
-- Database: Pembukuan Potong Ayam Damartek
-- Untuk MySQL 8 / MariaDB 10.4 ke atas. Impor lewat phpMyAdmin (tab Import).
-- Berisi struktur tabel + DATA CONTOH (fiktif) bulan Desember 2026.
-- Akun awal: lihat README.md. Wajib ganti sandi saat pertama masuk.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS biaya_operasional;
DROP TABLE IF EXISTS kerugian;
DROP TABLE IF EXISTS penjualan;
DROP TABLE IF EXISTS kulakan;
DROP TABLE IF EXISTS pelanggan;
DROP TABLE IF EXISTS pemasok;
DROP TABLE IF EXISTS pengguna;

SET FOREIGN_KEY_CHECKS = 1;

-- Pengguna aplikasi. peran: admin (pemilik) atau kasir (karyawan)
CREATE TABLE pengguna (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  peran VARCHAR(10) NOT NULL DEFAULT 'kasir' CHECK (peran IN ('admin', 'kasir')),
  aktif TINYINT NOT NULL DEFAULT 1,
  harus_ganti_sandi TINYINT NOT NULL DEFAULT 1,
  terakhir_login DATETIME NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pemasok: peternak atau penjual ayam/bebek
CREATE TABLE pemasok (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(30) NOT NULL DEFAULT '',
  alamat VARCHAR(255) NOT NULL DEFAULT '',
  catatan VARCHAR(255) NOT NULL DEFAULT '',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pelanggan: warung, rumah makan, pedagang pasar, eceran
CREATE TABLE pelanggan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(30) NOT NULL DEFAULT '',
  alamat VARCHAR(255) NOT NULL DEFAULT '',
  catatan VARCHAR(255) NOT NULL DEFAULT '',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kulakan: satu kali pembelian ayam/bebek = satu kelompok stok.
-- Modal = berat_beli_kg x harga_beli_per_kg + biaya_potong + biaya_transport + biaya_lain
-- HPP per kg = modal / berat_hasil_kg (berat daging yang bisa dijual setelah dipotong)
CREATE TABLE kulakan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  tanggal DATE NOT NULL,
  jenis VARCHAR(10) NOT NULL CHECK (jenis IN ('ayam', 'bebek')),
  kondisi VARCHAR(10) NOT NULL DEFAULT 'hidup' CHECK (kondisi IN ('hidup', 'karkas')),
  pemasok_id INT UNSIGNED NULL,
  jumlah_ekor INT NOT NULL DEFAULT 0,
  berat_beli_kg DECIMAL(10,2) NOT NULL,
  harga_beli_per_kg BIGINT NOT NULL,
  biaya_potong BIGINT NOT NULL DEFAULT 0,
  biaya_transport BIGINT NOT NULL DEFAULT 0,
  biaya_lain BIGINT NOT NULL DEFAULT 0,
  berat_hasil_kg DECIMAL(10,2) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif', 'selesai')),
  catatan VARCHAR(255) NOT NULL DEFAULT '',
  dibuat_oleh INT UNSIGNED NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pemasok_id) REFERENCES pemasok(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Penjualan per kg, selalu diambil dari satu kulakan (supaya stok dan laba per kulakan tepat)
CREATE TABLE penjualan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  no_nota VARCHAR(20) NOT NULL,
  tanggal DATE NOT NULL,
  kulakan_id INT UNSIGNED NOT NULL,
  pelanggan_id INT UNSIGNED NULL,
  barang VARCHAR(60) NOT NULL DEFAULT 'Daging potong',
  berat_kg DECIMAL(10,2) NOT NULL,
  harga_per_kg BIGINT NOT NULL,
  total BIGINT NOT NULL,
  dibayar BIGINT NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NOT NULL DEFAULT '',
  dibuat_oleh INT UNSIGNED NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kulakan_id) REFERENCES kulakan(id) ON DELETE RESTRICT,
  FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kerugian: busuk, susut timbangan, mati, hilang. Nilainya = berat x HPP kulakan
CREATE TABLE kerugian (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tanggal DATE NOT NULL,
  kulakan_id INT UNSIGNED NOT NULL,
  jenis_rugi VARCHAR(10) NOT NULL DEFAULT 'busuk' CHECK (jenis_rugi IN ('busuk', 'susut', 'mati', 'hilang')),
  berat_kg DECIMAL(10,2) NOT NULL,
  catatan VARCHAR(255) NOT NULL DEFAULT '',
  dibuat_oleh INT UNSIGNED NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kulakan_id) REFERENCES kulakan(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Biaya operasional harian yang tidak menempel ke satu kulakan
CREATE TABLE biaya_operasional (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tanggal DATE NOT NULL,
  kategori VARCHAR(40) NOT NULL,
  jumlah BIGINT NOT NULL,
  catatan VARCHAR(255) NOT NULL DEFAULT '',
  dibuat_oleh INT UNSIGNED NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_kulakan_tanggal ON kulakan (tanggal);
CREATE INDEX idx_kulakan_status ON kulakan (status);
CREATE INDEX idx_penjualan_tanggal ON penjualan (tanggal);
CREATE INDEX idx_penjualan_kulakan ON penjualan (kulakan_id);
CREATE INDEX idx_penjualan_nota ON penjualan (no_nota);
CREATE INDEX idx_kerugian_tanggal ON kerugian (tanggal);
CREATE INDEX idx_kerugian_kulakan ON kerugian (kulakan_id);
CREATE INDEX idx_biaya_tanggal ON biaya_operasional (tanggal);

-- =====================================================================
-- DATA CONTOH (fiktif). Hapus atau kosongkan tabel bila mulai dipakai sungguhan,
-- kecuali tabel pengguna.
-- =====================================================================

-- Sandi awal: admin = admin123, kasir = kasir123 (wajib diganti saat pertama masuk)
INSERT INTO pengguna (id, nama, username, password_hash, peran, aktif, harus_ganti_sandi) VALUES
(1, 'Pemilik', 'admin', '$2y$10$iaPh3Qt81.mmRpKaWyBbRO9Ocb51Y9ckvhn6diK86dqlTrYsCxPKi', 'admin', 1, 1),
(2, 'Karyawan Kasir', 'kasir', '$2y$10$z9eS37MzaTwPRObDo.iEtuqA5O3ggulYnAH2sZpppVhW5UGgtQAgu', 'kasir', 1, 1);

INSERT INTO pemasok (id, nama, telepon, alamat, catatan) VALUES
(1, 'Peternakan Sumber Rejeki', '0812-0000-1101', 'Desa Contoh, Kec. Contoh', 'Ayam broiler hidup'),
(2, 'Pak Darto (peternak bebek)', '0812-0000-1102', 'Dusun Contoh', 'Bebek pedaging hidup'),
(3, 'CV Karkas Makmur', '0812-0000-1103', 'Pasar Induk Contoh', 'Ayam karkas sudah potong');

INSERT INTO pelanggan (id, nama, telepon, alamat, catatan) VALUES
(1, 'Warung Makan Bu Sri', '0813-0000-2201', 'Jl. Contoh No. 1', 'Langganan bebek'),
(2, 'Rumah Makan Pak Joko', '0813-0000-2202', 'Jl. Contoh No. 2', 'Ambil pagi'),
(3, 'Pedagang Pasar Wage', '0813-0000-2203', 'Los daging Pasar Wage', 'Boleh tempo 1 minggu'),
(4, 'Ibu Rina', '0813-0000-2204', 'Perumahan Contoh', 'Eceran'),
(5, 'Katering Sehati', '0813-0000-2205', 'Jl. Contoh No. 5', 'Pesanan katering');

-- Kulakan 1 = contoh hitungan di README: bebek 10 kg @ Rp30.000, jadi 7 kg daging, 1 kg busuk
INSERT INTO kulakan (id, kode, tanggal, jenis, kondisi, pemasok_id, jumlah_ekor, berat_beli_kg, harga_beli_per_kg, biaya_potong, biaya_transport, biaya_lain, berat_hasil_kg, status, catatan, dibuat_oleh) VALUES
(1, 'K-20261201-01', '2026-12-01', 'bebek', 'hidup', 2, 5, 10.00, 30000, 20000, 10000, 0, 7.00, 'selesai', 'Contoh hitungan di README', 1),
(2, 'K-20261203-01', '2026-12-03', 'ayam', 'hidup', 1, 25, 50.00, 22000, 75000, 25000, 0, 37.50, 'selesai', '', 1),
(3, 'K-20261208-01', '2026-12-08', 'ayam', 'karkas', 3, 15, 30.00, 34000, 0, 20000, 0, 30.00, 'aktif', 'Beli karkas, tidak dipotong lagi', 1),
(4, 'K-20261210-01', '2026-12-10', 'bebek', 'hidup', 2, 12, 24.00, 31000, 48000, 15000, 0, 16.80, 'aktif', '', 1),
(5, 'K-20261212-01', '2026-12-12', 'ayam', 'hidup', 1, 20, 40.00, 22500, 60000, 20000, 0, 30.00, 'aktif', '', 2);

INSERT INTO penjualan (no_nota, tanggal, kulakan_id, pelanggan_id, barang, berat_kg, harga_per_kg, total, dibayar, catatan, dibuat_oleh) VALUES
('J-20261201-001', '2026-12-01', 1, 1,    'Daging potong', 4.00, 60000, 240000, 240000, '', 2),
('J-20261202-001', '2026-12-02', 1, NULL, 'Daging potong', 2.00, 60000, 120000, 120000, '', 2),
('J-20261203-001', '2026-12-03', 2, 2,    'Daging potong', 15.00, 38000, 570000, 570000, '', 2),
('J-20261204-001', '2026-12-04', 2, 5,    'Daging potong', 12.00, 37500, 450000, 450000, '', 2),
('J-20261204-002', '2026-12-04', 2, NULL, 'Daging potong', 4.50, 40000, 180000, 180000, '', 2),
('J-20261205-001', '2026-12-05', 2, 1,    'Daging potong', 4.50, 38000, 171000, 171000, '', 2),
('J-20261208-001', '2026-12-08', 3, 2,    'Utuh (karkas)', 10.00, 40000, 400000, 400000, '', 2),
('J-20261209-001', '2026-12-09', 3, 3,    'Daging potong', 8.00, 39000, 312000, 200000, 'Sisa dibayar Senin', 2),
('J-20261210-001', '2026-12-10', 3, NULL, 'Daging potong', 4.00, 42000, 168000, 168000, '', 2),
('J-20261210-002', '2026-12-10', 4, 1,    'Daging potong', 6.00, 62000, 372000, 372000, '', 2),
('J-20261211-001', '2026-12-11', 4, 4,    'Daging potong', 2.00, 65000, 130000, 130000, '', 2),
('J-20261212-001', '2026-12-12', 4, 5,    'Daging potong', 2.00, 62000, 124000, 0, 'Bayar akhir bulan', 2),
('J-20261212-002', '2026-12-12', 5, 2,    'Daging potong', 8.00, 39000, 312000, 312000, '', 2),
('J-20261212-003', '2026-12-12', 5, NULL, 'Daging potong', 4.00, 41000, 164000, 164000, '', 2);

INSERT INTO kerugian (tanggal, kulakan_id, jenis_rugi, berat_kg, catatan, dibuat_oleh) VALUES
('2026-12-03', 1, 'busuk', 1.00, 'Tidak laku 2 hari, bau', 2),
('2026-12-05', 2, 'susut', 1.50, 'Selisih timbangan dan air', 2),
('2026-12-11', 3, 'busuk', 0.50, 'Sebagian berlendir', 2);

INSERT INTO biaya_operasional (tanggal, kategori, jumlah, catatan, dibuat_oleh) VALUES
('2026-12-02', 'Plastik & kemasan', 45000, 'Plastik kiloan 2 pak', 1),
('2026-12-05', 'Upah karyawan', 150000, 'Upah mingguan', 1),
('2026-12-07', 'Listrik & air', 85000, '', 1),
('2026-12-09', 'Es batu', 30000, '', 2),
('2026-12-10', 'Gas / bahan bakar', 40000, 'Gas untuk air panas cabut bulu', 1),
('2026-12-12', 'Upah karyawan', 150000, 'Upah mingguan', 1);

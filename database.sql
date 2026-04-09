-- Sistem Informasi Sparepart Otomotif (PHP Native + MySQL)
-- Import via phpMyAdmin: tab Import -> pilih file ini -> Go

CREATE DATABASE IF NOT EXISTS kelereng_sparepart
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE kelereng_sparepart;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS pembelian;
DROP TABLE IF EXISTS produk;
DROP TABLE IF EXISTS metode_pembayaran;
DROP TABLE IF EXISTS brand;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1) users
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  email VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- 2) kategori
CREATE TABLE kategori (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB;

-- 3) brand
CREATE TABLE brand (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_brand VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_brand_nama (nama_brand)
) ENGINE=InnoDB;

-- 4) produk
CREATE TABLE produk (
  kode_produk VARCHAR(20) NOT NULL,
  nama_produk VARCHAR(150) NOT NULL,
  tipe_kendaraan ENUM('mobil','motor') NOT NULL,
  kategori_id INT UNSIGNED NOT NULL,
  brand_id INT UNSIGNED NOT NULL,
  harga BIGINT UNSIGNED NOT NULL,
  stok INT UNSIGNED NOT NULL DEFAULT 0,
  gambar VARCHAR(255) NULL,
  PRIMARY KEY (kode_produk),
  KEY idx_produk_kategori (kategori_id),
  KEY idx_produk_brand (brand_id),
  CONSTRAINT fk_produk_kategori
    FOREIGN KEY (kategori_id) REFERENCES kategori(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_produk_brand
    FOREIGN KEY (brand_id) REFERENCES brand(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5) metode pembayaran (master, seperti umum di marketplace)
CREATE TABLE metode_pembayaran (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(40) NOT NULL,
  nama_metode VARCHAR(120) NOT NULL,
  kategori ENUM(
    'transfer_bank',
    'e_wallet',
    'cod',
    'qris',
    'minimarket',
    'kartu_kredit',
    'lainnya'
  ) NOT NULL DEFAULT 'lainnya',
  keterangan TEXT NULL,
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_metode_kode (kode)
) ENGINE=InnoDB;

-- 6) pembelian
CREATE TABLE pembelian (
  id_pembelian BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  kode_produk VARCHAR(20) NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  total_bayar BIGINT UNSIGNED NOT NULL,
  metode_pembayaran_id INT UNSIGNED NOT NULL,
  tanggal_transaksi TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('pending','diproses','selesai') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (id_pembelian),
  KEY idx_pembelian_user (user_id),
  KEY idx_pembelian_produk (kode_produk),
  KEY idx_pembelian_metode (metode_pembayaran_id),
  CONSTRAINT fk_pembelian_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pembelian_produk
    FOREIGN KEY (kode_produk) REFERENCES produk(kode_produk)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pembelian_metode
    FOREIGN KEY (metode_pembayaran_id) REFERENCES metode_pembayaran(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Dummy data
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@demo.local', '$2y$10$cuSuf7VU3BYwf9aYQPTvieZ3aHnyufFN48aALHFtlDpxPd5o0o.lq', 'admin'),
('customer', 'customer@demo.local', '$2y$10$R/jBy0eSEKbc/LBaaaDEP.DYYOmzoR42CwAeY5KSQC/AjC4e8iXPq', 'customer');

INSERT INTO kategori (nama_kategori) VALUES
('Oli & Pelumas'),
('Filter'),
('Rem'),
('Kelistrikan'),
('Ban & Velg');

INSERT INTO brand (nama_brand) VALUES
('Toyota'),
('Honda'),
('Yamaha'),
('Suzuki'),
('Shell');

INSERT INTO produk (kode_produk, nama_produk, tipe_kendaraan, kategori_id, brand_id, harga, stok, gambar) VALUES
('PRD-0001', 'Oli Mesin 10W-40 1L', 'motor', 1, 5, 65000, 120, NULL),
('PRD-0002', 'Filter Oli Mobil', 'mobil', 2, 1, 85000, 50, NULL),
('PRD-0003', 'Kampas Rem Depan', 'motor', 3, 3, 120000, 35, NULL),
('PRD-0004', 'Aki Kering 12V', 'mobil', 4, 2, 650000, 15, NULL),
('PRD-0005', 'Ban Tubeless 80/90-14', 'motor', 5, 4, 320000, 20, NULL);

INSERT INTO metode_pembayaran (kode, nama_metode, kategori, keterangan, urutan, aktif) VALUES
('transfer_bca', 'Transfer Bank BCA', 'transfer_bank', 'Transfer ke rekening BCA CV Kelereng. Konfirmasi via WA setelah transfer.', 10, 1),
('transfer_mandiri', 'Transfer Bank Mandiri', 'transfer_bank', 'Transfer ke rekening Mandiri. Sertakan nomor order di berita transfer.', 20, 1),
('transfer_bni', 'Transfer Bank BNI', 'transfer_bank', 'Transfer ke rekening BNI.', 30, 1),
('ewallet_ovo', 'OVO', 'e_wallet', 'Pembayaran via saldo OVO / OVO PayLater (jika tersedia).', 40, 1),
('ewallet_gopay', 'GoPay', 'e_wallet', 'Pembayaran via aplikasi Gojek / GoPay.', 50, 1),
('ewallet_dana', 'DANA', 'e_wallet', 'Pembayaran via aplikasi DANA.', 60, 1),
('ewallet_shopeepay', 'ShopeePay', 'e_wallet', 'Pembayaran via ShopeePay / SPayLater.', 70, 1),
('qris_umum', 'QRIS', 'qris', 'Scan kode QRIS di aplikasi e-wallet atau m-banking kamu.', 80, 1),
('retail_alfamart', 'Alfamart / Alfamidi / Lawson', 'minimarket', 'Bayar tunai di gerai mitra dengan kode pembayaran (dikirim setelah checkout).', 90, 1),
('retail_indomaret', 'Indomaret / i.saku', 'minimarket', 'Bayar tunai di Indomaret dengan kode pembayaran.', 100, 1),
('cod', 'COD (Bayar di tempat)', 'cod', 'Bayar tunai saat barang diantar. Biaya COD dapat dikenakan.', 110, 1),
('kartu_ccdc', 'Kartu kredit / debit', 'kartu_kredit', 'Visa, Mastercard, JCB (proses via payment gateway).', 120, 1);

INSERT INTO pembelian (user_id, kode_produk, jumlah, total_bayar, metode_pembayaran_id, status) VALUES
(2, 'PRD-0001', 2, 130000, 1, 'pending'),
(2, 'PRD-0003', 1, 120000, 5, 'diproses');

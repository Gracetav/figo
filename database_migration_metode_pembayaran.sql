-- Tambah metode pembayaran (upgrade DB yang sudah jalan tanpa fitur ini).
-- Jalankan sekali di phpMyAdmin. Abaikan error "Duplicate column" jika kolom sudah ada.

SET @db := DATABASE();

CREATE TABLE IF NOT EXISTS metode_pembayaran (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data metode seperti umumnya di marketplace Indonesia (idempotent per kode)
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
('kartu_ccdc', 'Kartu kredit / debit', 'kartu_kredit', 'Visa, Mastercard, JCB (proses via payment gateway).', 120, 1)
ON DUPLICATE KEY UPDATE
  nama_metode = VALUES(nama_metode),
  kategori = VALUES(kategori),
  keterangan = VALUES(keterangan),
  urutan = VALUES(urutan);

-- Kolom FK di pembelian
SET @col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pembelian' AND COLUMN_NAME = 'metode_pembayaran_id'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE pembelian ADD COLUMN metode_pembayaran_id INT UNSIGNED NULL AFTER total_bayar',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @mid := (SELECT id FROM metode_pembayaran ORDER BY urutan ASC, id ASC LIMIT 1);
UPDATE pembelian SET metode_pembayaran_id = @mid WHERE metode_pembayaran_id IS NULL;

ALTER TABLE pembelian MODIFY metode_pembayaran_id INT UNSIGNED NOT NULL;

SET @fk := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'pembelian' AND CONSTRAINT_NAME = 'fk_pembelian_metode'
);
SET @sqlfk := IF(@fk = 0,
  'ALTER TABLE pembelian ADD CONSTRAINT fk_pembelian_metode FOREIGN KEY (metode_pembayaran_id) REFERENCES metode_pembayaran(id) ON UPDATE CASCADE ON DELETE RESTRICT',
  'SELECT 1');
PREPARE f FROM @sqlfk; EXECUTE f; DEALLOCATE PREPARE f;

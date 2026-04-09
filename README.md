# Sistem Informasi Sparepart (PHP Native + MySQL + Bootstrap)

## Akun Demo
- **Admin**
  - username: `admin`
  - password: `admin123`
- **Customer**
  - username: `customer`
  - password: `customer123`

## Cara Import Database (phpMyAdmin / XAMPP)
1. Jalankan Apache & MySQL di XAMPP.
2. Buka phpMyAdmin: `http://localhost/phpmyadmin`
3. Klik menu **Import**
4. Pilih file `database.sql` (di folder project ini)
5. Klik **Go**

### Upgrade database lama (tambah metode pembayaran)
Jika project sudah dipakai sebelum ada fitur metode bayar, jalankan skrip SQL **`database_migration_metode_pembayaran.sql`** sekali di phpMyAdmin (tab SQL / Import). Lewati baris yang error “duplicate column” jika kolom sudah ada.

Master **metode pembayaran** mencakup pola umum toko online: transfer bank, e-wallet, QRIS, minimarket, COD, kartu. Admin mengelola di **Metode bayar**. Di katalog, tombol **Beli** memakai metode aktif pertama (atur urutan di admin); pilihan lengkap ada di halaman **detail** produk.

## Cara Menjalankan Project (XAMPP)
1. Pastikan folder project berada di `C:\xampp\htdocs\kelereng-sparepart`
2. Jalankan Apache & MySQL di XAMPP.
3. Buka: `http://localhost/kelereng-sparepart/`
4. Login menggunakan akun demo.

## Struktur Folder
- `config/` konfigurasi & koneksi database (PDO)
- `includes/` layout (navbar/sidebar) + helper auth
- `auth/` login & logout
- `admin/` dashboard + CRUD produk + metode bayar + konfirmasi pembelian
- `customer/` dashboard + katalog produk + transaksi pembelian
- `assets/` Bootstrap custom CSS/JS dan `uploads/` untuk gambar produk


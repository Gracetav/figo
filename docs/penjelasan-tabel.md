# Penjelasan Singkat Tabel (Database `kelereng_sparepart`)

## `users`
Menyimpan akun untuk login.
- **Relasi**: `users (1) -> (M) pembelian` melalui `pembelian.user_id`
- **Kolom penting**:
  - `role`: membedakan **admin** dan **customer**
  - `password`: hash password (bcrypt)

## `kategori`
Master data kategori sparepart (contoh: Rem, Filter, Oli).
- **Relasi**: `kategori (1) -> (M) produk` melalui `produk.kategori_id`

## `brand`
Master data brand/pabrikan (contoh: Honda, Toyota, dll).
- **Relasi**: `brand (1) -> (M) produk` melalui `produk.brand_id`

## `produk`
Menyimpan data sparepart/barang yang dijual.
- **Primary Key**: `kode_produk` (format bebas, contoh `PRD-0001`)
- **Relasi**:
  - `produk (M) -> (1) kategori`
  - `produk (M) -> (1) brand`
  - `produk (1) -> (M) pembelian`
- **Kolom penting**:
  - `tipe_kendaraan`: `mobil` / `motor`
  - `harga`: BIGINT (aman untuk harga besar)
  - `stok`: jumlah stok yang tersedia

## `pembelian`
Menyimpan transaksi pembelian customer.
- **Relasi**:
  - `pembelian (M) -> (1) users` melalui `user_id`
  - `pembelian (M) -> (1) produk` melalui `kode_produk`
- **Kolom penting**:
  - `status`: `pending` (baru) → `diproses` → `selesai`
  - `total_bayar`: hasil `harga * jumlah`
  - `tanggal_transaksi`: waktu transaksi (TIMESTAMP)


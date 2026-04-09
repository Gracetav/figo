# New Feature: Delete Pembelian (Transaksi) di Admin

**Goal:** Tambah tombol HAPUS di admin/pembelian/index.php untuk admin hapus transaksi tertentu.

## Plan:
1. Buat `admin/pembelian/delete.php` - handle POST delete + redirect.
2. Update `admin/pembelian/index.php` - tambah tombol delete per row dengan confirm JS.
3. Update TODO progress.

**Security:** CSRF token, require_role('admin'), flash message.

**DB:** DELETE FROM pembelian WHERE id_pembelian=?

## Code Preview:
delete.php mirip admin/brand/delete.php pattern.

Proceed? 

**Files Created/Edited:**
- ✅ admin/pembelian/delete.php (konfirmasi page dengan detail transaksi)
- ✅ admin/pembelian/index.php (tambah tombol Hapus per row dengan JS confirm)

**Test:** Login admin → admin/pembelian/ → klik Hapus → konfirmasi → deleted + flash success.


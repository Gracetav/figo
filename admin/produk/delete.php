<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';

require_role('admin');

$kode = (string)($_GET['kode'] ?? '');
if ($kode === '') {
    header('Location: ' . BASE_URL . 'admin/produk/index.php');
    exit;
}

$stmt = db()->prepare("SELECT kode_produk, nama_produk, gambar FROM produk WHERE kode_produk = ? LIMIT 1");
$stmt->execute([$kode]);
$produk = $stmt->fetch();
if (!$produk) {
    flash_set('global', 'Produk tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'admin/produk/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['global'] = 'CSRF token tidak valid.';
    } else {
        try {
            $del = db()->prepare("DELETE FROM produk WHERE kode_produk = ?");
            $del->execute([$kode]);
            if (!empty($produk['gambar'])) {
                $oldPath = __DIR__ . '/../../assets/uploads/' . $produk['gambar'];
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            flash_set('global', 'Produk berhasil dihapus.', 'success');
            header('Location: ' . BASE_URL . 'admin/produk/index.php');
            exit;
        } catch (PDOException $e) {
            // Biasanya gagal karena sudah direferensikan pembelian (FK RESTRICT)
            $errors['global'] = 'Gagal menghapus. Produk ini masih dipakai di transaksi pembelian.';
        }
    }
}

$title = 'Hapus Produk';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Hapus Produk</div>
          <div class="text-secondary small">Konfirmasi penghapusan data.</div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/produk/index.php">Kembali</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['global']) ?></div>
          <?php endif; ?>

          <div class="alert alert-warning rounded-4">
            Kamu yakin ingin menghapus produk <strong><?= htmlspecialchars($produk['nama_produk']) ?></strong>
            (kode: <code><?= htmlspecialchars($produk['kode_produk']) ?></code>)?
          </div>

          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <button class="btn btn-danger rounded-pill" type="submit">Ya, Hapus</button>
            <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/produk/index.php">Batal</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>


<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/util.php';

require_role('admin');

$id = (int)($_GET['id_pembelian'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . 'admin/pembelian/index.php');
    exit;
}

$stmt = db()->prepare("SELECT pb.*, pr.nama_produk FROM pembelian pb JOIN produk pr ON pr.kode_produk = pb.kode_produk WHERE pb.id_pembelian=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    flash_set('global', 'Transaksi tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'admin/pembelian/index.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['global'] = 'CSRF token tidak valid.';
    } else {
        try {
            $stmt = db()->prepare('DELETE FROM pembelian WHERE id_pembelian=?');
            $stmt->execute([$id]);
            flash_set('global', 'Transaksi berhasil dihapus.', 'success');
            header('Location: ' . BASE_URL . 'admin/pembelian/index.php');
            exit;
        } catch (PDOException $e) {
            $errors['global'] = 'Gagal menghapus transaksi.';
        }
    }
}

$title = 'Hapus Transaksi Pembelian';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Hapus Transaksi</div>
          <div class="text-secondary small">Konfirmasi penghapusan #<?= (int)$row['id_pembelian'] ?>.</div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/pembelian/index.php">← Kembali</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-danger border-0 rounded-3"><?= htmlspecialchars($errors['global']) ?></div>
          <?php endif; ?>

          <div class="alert alert-warning border-0 rounded-3 mb-4">
            <h6 class="alert-heading mb-2">Yakin hapus transaksi ini?</h6>
            <div class="mb-2">
              <strong>ID:</strong> #<?= (int)$row['id_pembelian'] ?><br>
              <strong>Produk:</strong> <?= htmlspecialchars($row['nama_produk']) ?><br>
              <strong>Total:</strong> <?= rupiah((int)$row['total_bayar']) ?>
            </div>
            <div class="text-warning small">
              Penghapusan bersifat permanen dan tidak bisa dibatalkan.
            </div>
          </div>

          <form method="post" class="row g-3 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <div class="col-auto">
              <button class="btn btn-danger rounded-pill px-4" type="submit">
                <svg class="me-1" width="16" height="16" fill="currentColor"><path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/></svg>
                Ya, Hapus Transaksi
              </button>
            </div>
            <div class="col-auto">
              <a href="<?= BASE_URL ?>admin/pembelian/index.php" class="btn btn-outline-secondary rounded-pill px-4">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>

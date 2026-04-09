<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';

require_role('admin');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . 'admin/metode/index.php');
    exit;
}

$stmt = db()->prepare("SELECT id, nama_metode FROM metode_pembayaran WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    flash_set('global', 'Metode tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'admin/metode/index.php');
    exit;
}

$cntStmt = db()->prepare("SELECT COUNT(*) AS c FROM pembelian WHERE metode_pembayaran_id=?");
$cntStmt->execute([$id]);
$used = (int)$cntStmt->fetch()['c'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('global', 'CSRF token tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/metode/index.php');
        exit;
    }
    if ($used > 0) {
        flash_set('global', 'Metode tidak bisa dihapus karena sudah dipakai transaksi. Nonaktifkan saja di halaman edit.', 'danger');
        header('Location: ' . BASE_URL . 'admin/metode/index.php');
        exit;
    }
    try {
        $del = db()->prepare("DELETE FROM metode_pembayaran WHERE id=?");
        $del->execute([$id]);
        flash_set('global', 'Metode pembayaran dihapus.', 'success');
    } catch (PDOException $e) {
        flash_set('global', 'Gagal menghapus metode.', 'danger');
    }
    header('Location: ' . BASE_URL . 'admin/metode/index.php');
    exit;
}

$title = 'Hapus Metode Pembayaran';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Hapus metode pembayaran</div>
          <div class="text-secondary small"><?= htmlspecialchars((string)$row['nama_metode']) ?></div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/metode/index.php">Batal</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if ($used > 0): ?>
            <p class="mb-3">Metode ini dipakai <strong><?= $used ?></strong> transaksi. Penghapusan diblokir. Gunakan <strong>Edit → nonaktifkan</strong> agar tidak muncul di checkout.</p>
            <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>admin/metode/edit.php?id=<?= $id ?>">Ke halaman edit</a>
          <?php else: ?>
            <p class="mb-3">Yakin ingin menghapus metode ini? Tindakan tidak bisa dibatalkan.</p>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <button class="btn btn-danger rounded-pill" type="submit">Ya, hapus</button>
              <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/metode/index.php">Batal</a>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>

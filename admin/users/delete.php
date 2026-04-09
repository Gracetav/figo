<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';

require_role('admin');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . 'admin/users/index.php');
    exit;
}

$stmt = db()->prepare('SELECT id, username, email FROM users WHERE id=?');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    flash_set('global', 'Pengguna tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'admin/users/index.php');
    exit;
}

$me = current_user();
if ($me && (int)$me['id'] === $id) {
    flash_set('global', 'Tidak bisa menghapus akun yang sedang login.', 'danger');
    header('Location: ' . BASE_URL . 'admin/users/index.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['global'] = 'CSRF token tidak valid.';
    } else {
        try {
            $del = db()->prepare('DELETE FROM users WHERE id=?');
            $del->execute([$id]);
            flash_set('global', 'Pengguna berhasil dihapus.', 'success');
            header('Location: ' . BASE_URL . 'admin/users/index.php');
            exit;
        } catch (PDOException $e) {
            $errors['global'] = 'Gagal menghapus. User ini masih punya data pembelian.';
        }
    }
}

$title = 'Hapus Pengguna';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Hapus Pengguna</div>
          <div class="text-secondary small">Konfirmasi penghapusan akun.</div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/users/index.php">Kembali</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['global']) ?></div>
          <?php endif; ?>
          <div class="alert alert-warning rounded-4">
            Yakin hapus pengguna <strong><?= htmlspecialchars($row['username']) ?></strong>
            (<span class="text-secondary"><?= htmlspecialchars($row['email']) ?></span>)?
          </div>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <button class="btn btn-danger rounded-pill" type="submit">Ya, Hapus</button>
            <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/users/index.php">Batal</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>

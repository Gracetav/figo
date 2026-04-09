<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';

require_role('admin');

$errors = [];
$nama = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['global'] = 'CSRF token tidak valid.';
    }
    $nama = trim((string)($_POST['nama_brand'] ?? ''));
    if ($nama === '') {
        $errors['nama_brand'] = 'Nama brand wajib diisi.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO brand (nama_brand) VALUES (?)");
            $stmt->execute([$nama]);
            flash_set('global', 'Brand berhasil ditambahkan.', 'success');
            header('Location: ' . BASE_URL . 'admin/brand/index.php');
            exit;
        } catch (PDOException $e) {
            $errors['global'] = 'Gagal menambah brand. Nama brand harus unik.';
        }
    }
}

$title = 'Tambah Brand';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Tambah Brand</div>
          <div class="text-secondary small">Input master brand/pabrikan baru.</div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/brand/index.php">Kembali</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['global']) ?></div>
          <?php endif; ?>
          <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="mb-3">
              <label class="form-label">Nama Brand</label>
              <input class="form-control <?= isset($errors['nama_brand']) ? 'is-invalid' : '' ?>" name="nama_brand" value="<?= htmlspecialchars($nama) ?>">
              <?php if (isset($errors['nama_brand'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['nama_brand']) ?></div><?php endif; ?>
            </div>
            <button class="btn btn-dark rounded-pill" type="submit">Simpan</button>
            <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/brand/index.php">Batal</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>


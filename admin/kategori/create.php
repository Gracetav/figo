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
    $nama = trim((string)($_POST['nama_kategori'] ?? ''));
    if ($nama === '') {
        $errors['nama_kategori'] = 'Nama kategori wajib diisi.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
            $stmt->execute([$nama]);
            flash_set('global', 'Kategori berhasil ditambahkan.', 'success');
            header('Location: ' . BASE_URL . 'admin/kategori/index.php');
            exit;
        } catch (PDOException $e) {
            $errors['global'] = 'Gagal menambah kategori. Nama kategori harus unik.';
        }
    }
}

$title = 'Tambah Kategori';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Tambah Kategori</div>
          <div class="text-secondary small">Input master kategori baru.</div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/kategori/index.php">Kembali</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['global']) ?></div>
          <?php endif; ?>
          <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="mb-3">
              <label class="form-label">Nama Kategori</label>
              <input class="form-control <?= isset($errors['nama_kategori']) ? 'is-invalid' : '' ?>" name="nama_kategori" value="<?= htmlspecialchars($nama) ?>">
              <?php if (isset($errors['nama_kategori'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['nama_kategori']) ?></div><?php endif; ?>
            </div>
            <button class="btn btn-dark rounded-pill" type="submit">Simpan</button>
            <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/kategori/index.php">Batal</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>


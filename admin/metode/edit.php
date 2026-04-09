<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/metode_pembayaran.php';

require_role('admin');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . 'admin/metode/index.php');
    exit;
}

$stmt = db()->prepare("SELECT * FROM metode_pembayaran WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    flash_set('global', 'Metode tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'admin/metode/index.php');
    exit;
}

$katLabels = metode_pembayaran_kategori_labels();
$allowedKat = array_keys($katLabels);

$errors = [];
$kode = (string)$row['kode'];
$nama = (string)$row['nama_metode'];
$kategori = (string)$row['kategori'];
$keterangan = (string)($row['keterangan'] ?? '');
$urutan = (int)$row['urutan'];
$aktif = (int)$row['aktif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['global'] = 'CSRF token tidak valid.';
    }
    $kode = strtolower(trim((string)($_POST['kode'] ?? '')));
    $nama = trim((string)($_POST['nama_metode'] ?? ''));
    $kategori = (string)($_POST['kategori'] ?? '');
    $keterangan = trim((string)($_POST['keterangan'] ?? ''));
    $urutan = (int)($_POST['urutan'] ?? 0);
    $aktif = isset($_POST['aktif']) ? 1 : 0;

    if ($kode === '' || !preg_match('/^[a-z][a-z0-9_]{1,38}$/', $kode)) {
        $errors['kode'] = 'Kode wajib 2–40 karakter: huruf kecil, angka, underscore (awal huruf).';
    }
    if ($nama === '') {
        $errors['nama_metode'] = 'Nama metode wajib diisi.';
    }
    if (!in_array($kategori, $allowedKat, true)) {
        $errors['kategori'] = 'Kategori tidak valid.';
    }
    if ($urutan < 0 || $urutan > 32767) {
        $errors['urutan'] = 'Urutan antara 0 dan 32767.';
    }

    if (!$errors) {
        try {
            $chk = db()->prepare("SELECT id FROM metode_pembayaran WHERE kode=? AND id<>?");
            $chk->execute([$kode, $id]);
            if ($chk->fetch()) {
                $errors['global'] = 'Kode sudah dipakai metode lain.';
            }
        } catch (PDOException $e) {
            $errors['global'] = 'Gagal validasi.';
        }
    }

    if (!$errors) {
        try {
            $upd = db()->prepare("
              UPDATE metode_pembayaran
              SET kode=?, nama_metode=?, kategori=?, keterangan=?, urutan=?, aktif=?
              WHERE id=?
            ");
            $upd->execute([$kode, $nama, $kategori, $keterangan === '' ? null : $keterangan, $urutan, $aktif, $id]);
            flash_set('global', 'Metode pembayaran berhasil diupdate.', 'success');
            header('Location: ' . BASE_URL . 'admin/metode/index.php');
            exit;
        } catch (PDOException $e) {
            $errors['global'] = 'Gagal menyimpan.';
        }
    }
}

$title = 'Edit Metode Pembayaran';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Edit metode pembayaran</div>
          <div class="text-secondary small">ID: #<?= $id ?></div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/metode/index.php">Kembali</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['global']) ?></div>
          <?php endif; ?>
          <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label class="form-label">Kode unik</label>
                <input class="form-control <?= isset($errors['kode']) ? 'is-invalid' : '' ?>" name="kode" value="<?= htmlspecialchars($kode) ?>">
                <?php if (isset($errors['kode'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['kode']) ?></div><?php endif; ?>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label">Urutan tampil</label>
                <input type="number" min="0" max="32767" class="form-control <?= isset($errors['urutan']) ? 'is-invalid' : '' ?>" name="urutan" value="<?= (int)$urutan ?>">
                <?php if (isset($errors['urutan'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['urutan']) ?></div><?php endif; ?>
              </div>
              <div class="col-12">
                <label class="form-label">Nama tampilan</label>
                <input class="form-control <?= isset($errors['nama_metode']) ? 'is-invalid' : '' ?>" name="nama_metode" value="<?= htmlspecialchars($nama) ?>">
                <?php if (isset($errors['nama_metode'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['nama_metode']) ?></div><?php endif; ?>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label">Kategori</label>
                <select name="kategori" class="form-select <?= isset($errors['kategori']) ? 'is-invalid' : '' ?>">
                  <?php foreach ($katLabels as $val => $lab): ?>
                    <option value="<?= htmlspecialchars($val) ?>" <?= $kategori === $val ? 'selected' : '' ?>><?= htmlspecialchars($lab) ?></option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['kategori'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['kategori']) ?></div><?php endif; ?>
              </div>
              <div class="col-12 col-md-6 d-flex align-items-end">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="aktif" id="aktif" value="1" <?= $aktif ? 'checked' : '' ?>>
                  <label class="form-check-label" for="aktif">Aktif (tampil di checkout)</label>
                </div>
              </div>
              <div class="col-12">
                <label class="form-label">Petunjuk / keterangan</label>
                <textarea class="form-control" name="keterangan" rows="3"><?= htmlspecialchars($keterangan) ?></textarea>
              </div>
            </div>
            <div class="mt-4">
              <button class="btn btn-dark rounded-pill" type="submit">Update</button>
              <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/metode/index.php">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/metode_pembayaran.php';

require_role('admin');

$katLabels = metode_pembayaran_kategori_labels();
$allowedKat = array_keys($katLabels);

$errors = [];
$kode = '';
$nama = '';
$kategori = 'transfer_bank';
$keterangan = '';
$urutan = 100;
$aktif = 1;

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
            $stmt = db()->prepare("
              INSERT INTO metode_pembayaran (kode, nama_metode, kategori, keterangan, urutan, aktif)
              VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$kode, $nama, $kategori, $keterangan === '' ? null : $keterangan, $urutan, $aktif]);
            flash_set('global', 'Metode pembayaran berhasil ditambahkan.', 'success');
            header('Location: ' . BASE_URL . 'admin/metode/index.php');
            exit;
        } catch (PDOException $e) {
            $errors['global'] = 'Gagal menyimpan. Pastikan kode unik.';
        }
    }
}

$title = 'Tambah Metode Pembayaran';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Tambah metode pembayaran</div>
          <div class="text-secondary small">Contoh kode: <code>transfer_bri</code>, <code>ewallet_linkaja</code>.</div>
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
                <input class="form-control <?= isset($errors['kode']) ? 'is-invalid' : '' ?>" name="kode" value="<?= htmlspecialchars($kode) ?>" placeholder="transfer_bca">
                <?php if (isset($errors['kode'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['kode']) ?></div><?php endif; ?>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label">Urutan tampil</label>
                <input type="number" min="0" max="32767" class="form-control <?= isset($errors['urutan']) ? 'is-invalid' : '' ?>" name="urutan" value="<?= (int)$urutan ?>">
                <?php if (isset($errors['urutan'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['urutan']) ?></div><?php endif; ?>
              </div>
              <div class="col-12">
                <label class="form-label">Nama tampilan</label>
                <input class="form-control <?= isset($errors['nama_metode']) ? 'is-invalid' : '' ?>" name="nama_metode" value="<?= htmlspecialchars($nama) ?>" placeholder="Transfer Bank BCA">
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
                <label class="form-label">Petunjuk / keterangan <span class="text-secondary fw-normal">(opsional)</span></label>
                <textarea class="form-control" name="keterangan" rows="3" placeholder="Nomor rekening, biaya admin, batas waktu transfer..."><?= htmlspecialchars($keterangan) ?></textarea>
              </div>
            </div>
            <div class="mt-4">
              <button class="btn btn-dark rounded-pill" type="submit">Simpan</button>
              <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/metode/index.php">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>

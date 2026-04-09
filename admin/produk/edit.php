<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/util.php';

require_role('admin');

$kode = (string)($_GET['kode'] ?? '');
if ($kode === '') {
    header('Location: ' . BASE_URL . 'admin/produk/index.php');
    exit;
}

$stmt = db()->prepare("SELECT * FROM produk WHERE kode_produk = ? LIMIT 1");
$stmt->execute([$kode]);
$produk = $stmt->fetch();
if (!$produk) {
    flash_set('global', 'Produk tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'admin/produk/index.php');
    exit;
}

$kategori = db()->query("SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC")->fetchAll();
$brands = db()->query("SELECT id, nama_brand FROM brand ORDER BY nama_brand ASC")->fetchAll();

$errors = [];
$data = [
    'nama_produk' => (string)$produk['nama_produk'],
    'tipe_kendaraan' => (string)$produk['tipe_kendaraan'],
    'kategori_id' => (string)$produk['kategori_id'],
    'brand_id' => (string)$produk['brand_id'],
    'harga' => (string)$produk['harga'],
    'stok' => (string)$produk['stok'],
];

function handle_upload_edit(?array $file): ?string
{
    if (!$file || empty($file['name'])) {
        return null;
    }
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        return null;
    }

    $newName = 'prd_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $destDir = __DIR__ . '/../../assets/uploads';
    $dest = $destDir . '/' . $newName;
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0777, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }
    return $newName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['global'] = 'CSRF token tidak valid. Silakan coba lagi.';
    }

    foreach (array_keys($data) as $k) {
        $data[$k] = trim((string)($_POST[$k] ?? ''));
    }

    if ($data['nama_produk'] === '') $errors['nama_produk'] = 'Nama produk wajib diisi.';
    if (!in_array($data['tipe_kendaraan'], ['mobil', 'motor'], true)) $errors['tipe_kendaraan'] = 'Tipe kendaraan tidak valid.';
    if ((int)$data['kategori_id'] <= 0) $errors['kategori_id'] = 'Kategori wajib dipilih.';
    if ((int)$data['brand_id'] <= 0) $errors['brand_id'] = 'Brand wajib dipilih.';
    if (!ctype_digit($data['harga']) || (int)$data['harga'] <= 0) $errors['harga'] = 'Harga wajib angka > 0.';
    if (!ctype_digit($data['stok']) || (int)$data['stok'] < 0) $errors['stok'] = 'Stok wajib angka >= 0.';

    $newGambar = null;
    if (!$errors && !empty($_FILES['gambar']['name'])) {
        $newGambar = handle_upload_edit($_FILES['gambar']);
        if ($newGambar === null) {
            $errors['gambar'] = 'Upload gambar gagal (maks 2MB, jpg/jpeg/png/webp).';
        }
    }

    if (!$errors) {
        $gambarFinal = $produk['gambar'];
        if ($newGambar !== null) {
            $gambarFinal = $newGambar;
            if (!empty($produk['gambar'])) {
                $oldPath = __DIR__ . '/../../assets/uploads/' . $produk['gambar'];
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        }

        $stmt = db()->prepare("UPDATE produk SET nama_produk=?, tipe_kendaraan=?, kategori_id=?, brand_id=?, harga=?, stok=?, gambar=? WHERE kode_produk=?");
        $stmt->execute([
            $data['nama_produk'],
            $data['tipe_kendaraan'],
            (int)$data['kategori_id'],
            (int)$data['brand_id'],
            (int)$data['harga'],
            (int)$data['stok'],
            $gambarFinal,
            $kode,
        ]);
        flash_set('global', 'Produk berhasil diupdate.', 'success');
        header('Location: ' . BASE_URL . 'admin/produk/index.php');
        exit;
    }
}

$title = 'Edit Produk';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Edit Produk</div>
          <div class="text-secondary small">Kode: <span class="badge text-bg-dark"><?= htmlspecialchars($kode) ?></span></div>
        </div>
        <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/produk/index.php">Kembali</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body p-4">
          <?php if (!empty($errors['global'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['global']) ?></div>
          <?php endif; ?>

          <form method="post" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="row g-3">
              <div class="col-12 col-md-8">
                <label class="form-label">Nama Produk</label>
                <input class="form-control <?= isset($errors['nama_produk']) ? 'is-invalid' : '' ?>" name="nama_produk" value="<?= htmlspecialchars($data['nama_produk']) ?>">
                <?php if (isset($errors['nama_produk'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['nama_produk']) ?></div><?php endif; ?>
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label">Tipe Kendaraan</label>
                <select class="form-select <?= isset($errors['tipe_kendaraan']) ? 'is-invalid' : '' ?>" name="tipe_kendaraan">
                  <option value="mobil" <?= $data['tipe_kendaraan'] === 'mobil' ? 'selected' : '' ?>>Mobil</option>
                  <option value="motor" <?= $data['tipe_kendaraan'] === 'motor' ? 'selected' : '' ?>>Motor</option>
                </select>
                <?php if (isset($errors['tipe_kendaraan'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['tipe_kendaraan']) ?></div><?php endif; ?>
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label">Kategori</label>
                <select class="form-select <?= isset($errors['kategori_id']) ? 'is-invalid' : '' ?>" name="kategori_id">
                  <option value="">-- Pilih --</option>
                  <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int)$k['id'] ?>" <?= (string)$k['id'] === (string)$data['kategori_id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($k['nama_kategori']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['kategori_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['kategori_id']) ?></div><?php endif; ?>
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label">Brand</label>
                <select class="form-select <?= isset($errors['brand_id']) ? 'is-invalid' : '' ?>" name="brand_id">
                  <option value="">-- Pilih --</option>
                  <?php foreach ($brands as $b): ?>
                    <option value="<?= (int)$b['id'] ?>" <?= (string)$b['id'] === (string)$data['brand_id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($b['nama_brand']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['brand_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['brand_id']) ?></div><?php endif; ?>
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label">Harga</label>
                <input class="form-control <?= isset($errors['harga']) ? 'is-invalid' : '' ?>" name="harga" value="<?= htmlspecialchars($data['harga']) ?>">
                <?php if (isset($errors['harga'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['harga']) ?></div><?php endif; ?>
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label">Stok</label>
                <input class="form-control <?= isset($errors['stok']) ? 'is-invalid' : '' ?>" name="stok" value="<?= htmlspecialchars($data['stok']) ?>">
                <?php if (isset($errors['stok'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['stok']) ?></div><?php endif; ?>
              </div>

              <div class="col-12 col-md-4">
                <label class="form-label">Gambar</label>
                <input type="file" class="form-control <?= isset($errors['gambar']) ? 'is-invalid' : '' ?>" name="gambar" accept=".jpg,.jpeg,.png,.webp">
                <?php if (isset($errors['gambar'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['gambar']) ?></div><?php endif; ?>
                <div class="form-text">Kosongkan jika tidak ingin mengganti gambar.</div>
              </div>

              <div class="col-12">
                <div class="d-flex align-items-center gap-3">
                  <div class="text-secondary small">Gambar saat ini:</div>
                  <?php if (!empty($produk['gambar'])): ?>
                    <img class="img-thumb" src="<?= BASE_URL ?>assets/uploads/<?= htmlspecialchars($produk['gambar']) ?>" alt="gambar">
                  <?php else: ?>
                    <div class="text-secondary small">Tidak ada.</div>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div class="d-flex gap-2 mt-4">
              <button class="btn btn-dark rounded-pill" type="submit">Update</button>
              <a class="btn btn-light rounded-pill" href="<?= BASE_URL ?>admin/produk/index.php">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>


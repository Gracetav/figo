<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/util.php';
require_once __DIR__ . '/../../includes/metode_pembayaran.php';

require_role('customer');

$metodeList = metode_pembayaran_aktif();
$defaultMetodeId = (int)($metodeList[0]['id'] ?? 0);

$kode = trim((string)($_GET['kode'] ?? ''));
if ($kode === '') {
    header('Location: ' . BASE_URL . 'customer/produk/index.php');
    exit;
}

$stmt = db()->prepare("
  SELECT pr.*, k.nama_kategori, b.nama_brand
  FROM produk pr
  JOIN kategori k ON k.id = pr.kategori_id
  JOIN brand b ON b.id = pr.brand_id
  WHERE pr.kode_produk = ?
  LIMIT 1
");
$stmt->execute([$kode]);
$p = $stmt->fetch();
if (!$p) {
    flash_set('global', 'Produk tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'customer/produk/index.php');
    exit;
}

$stok = (int)$p['stok'];
$title = (string)$p['nama_produk'] . ' — Detail';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_customer.php'; ?>
  <div class="content">
    <div class="container py-4">
      <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="<?= BASE_URL ?>customer/produk/index.php">Daftar Sparepart</a></li>
          <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($p['nama_produk']) ?></li>
        </ol>
      </nav>

      <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
        <div class="row g-0">
          <div class="col-12 col-lg-6 bg-light text-center">
            <?php if (!empty($p['gambar'])): ?>
              <div class="product-detail-image-wrapper">
                <img src="<?= BASE_URL ?>assets/uploads/<?= htmlspecialchars($p['gambar']) ?>"
                     class="product-detail-img" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
              </div>
            <?php else: ?>
              <div class="d-flex align-items-center justify-content-center text-secondary product-detail-placeholder h-100">
                Tidak ada gambar
              </div>
            <?php endif; ?>
          </div>
          <div class="col-12 col-lg-6">
            <div class="p-4 p-lg-5">
              <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="badge text-bg-dark"><?= htmlspecialchars($p['kode_produk']) ?></span>
                <span class="badge text-bg-secondary text-capitalize"><?= htmlspecialchars($p['tipe_kendaraan']) ?></span>
              </div>
              <h1 class="h3 mb-3"><?= htmlspecialchars($p['nama_produk']) ?></h1>
              <div class="text-secondary small mb-4">
                <span class="me-2"><?= htmlspecialchars($p['nama_kategori']) ?></span>
                <span class="text-muted">•</span>
                <span class="ms-2"><?= htmlspecialchars($p['nama_brand']) ?></span>
              </div>

              <div class="d-flex flex-wrap align-items-end gap-3 mb-4">
                <div>
                  <div class="text-secondary small">Harga satuan</div>
                  <div class="h2 mb-0"><?= htmlspecialchars(rupiah((int)$p['harga'])) ?></div>
                </div>
                <div>
                  <div class="text-secondary small">Stok</div>
                  <div class="fs-5 fw-semibold <?= $stok <= 0 ? 'text-danger' : '' ?>"><?= $stok ?> unit</div>
                </div>
              </div>

              <hr class="my-4">

              <h2 class="h6 text-secondary mb-3">Checkout</h2>
              <form method="post" action="<?= BASE_URL ?>customer/produk/confirm.php" class="checkout-form-detail" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="kode_produk" value="<?= htmlspecialchars($p['kode_produk']) ?>">
                <input type="hidden" name="from" value="detail">
                <?php
                  $selectedMetodeId = $defaultMetodeId;
                  require __DIR__ . '/../../includes/partial_metode_checkout.php';
                ?>
                <div class="row g-3 align-items-end mt-1">
                  <div class="col-auto">
                    <label class="form-label mb-1">Jumlah</label>
                    <input type="number" min="1" max="<?= max(1, $stok) ?>" class="form-control" style="width:7rem" name="jumlah" value="1" <?= $stok <= 0 ? 'disabled' : '' ?>>
                  </div>
                  <div class="col-12 col-sm-auto">
                    <button class="btn btn-dark rounded-pill px-4" type="submit" <?= ($stok <= 0 || !$metodeList) ? 'disabled' : '' ?>>
                      Lanjutkan
                    </button>
                  </div>
                </div>
              </form>
              <?php if ($stok <= 0): ?>
                <p class="text-danger small mt-2 mb-0">Stok habis. Coba produk lain.</p>
              <?php elseif (!$metodeList): ?>
                <p class="text-warning small mt-2 mb-0">Metode pembayaran belum tersedia. Hubungi admin.</p>
              <?php endif; ?>

              <div class="mt-4">
                <a class="btn btn-outline-secondary rounded-pill" href="<?= BASE_URL ?>customer/produk/index.php">← Kembali ke daftar</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>

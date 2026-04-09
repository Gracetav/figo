<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/util.php';
require_once __DIR__ . '/../../includes/metode_pembayaran.php';

require_role('customer');

$from = (string)($_POST['from'] ?? '');
$kodePost = trim((string)($_POST['kode_produk'] ?? ''));

function redirect_produk_error(string $from, string $kode): void
{
    if ($from === 'detail' && $kode !== '') {
        header('Location: ' . BASE_URL . 'customer/produk/detail.php?kode=' . urlencode($kode));
    } else {
        header('Location: ' . BASE_URL . 'customer/produk/index.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'customer/produk/index.php');
    exit;
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash_set('global', 'CSRF token tidak valid.', 'danger');
    redirect_produk_error($from, $kodePost);
}

$kode = $kodePost;
$jumlah = (int)($_POST['jumlah'] ?? 0);
$metodeId = (int)($_POST['metode_pembayaran_id'] ?? 0);
$userId = (int)(current_user()['id'] ?? 0);

if ($kode === '' || $jumlah <= 0 || $userId <= 0 || $metodeId <= 0) {
    flash_set('global', 'Data pembelian tidak valid.', 'danger');
    redirect_produk_error($from, $kodePost);
}

// Ambil data produk
$stmt = db()->prepare("
  SELECT pr.*, k.nama_kategori, b.nama_brand
  FROM produk pr
  JOIN kategori k ON k.id = pr.kategori_id
  JOIN brand b ON b.id = pr.brand_id
  WHERE pr.kode_produk = ?
  LIMIT 1
");
$stmt->execute([$kode]);
$produk = $stmt->fetch();
if (!$produk) {
    flash_set('global', 'Produk tidak ditemukan.', 'danger');
    redirect_produk_error($from, $kodePost);
}

$stok = (int)$produk['stok'];
if ($jumlah > $stok) {
    flash_set('global', 'Jumlah pembelian melebihi stok tersedia.', 'danger');
    redirect_produk_error($from, $kodePost);
}

$harga = (int)$produk['harga'];
$total = $harga * $jumlah;

// Ambil data metode pembayaran
$metodeList = metode_pembayaran_aktif();
$metodeSelected = null;
foreach ($metodeList as $m) {
    if ((int)$m['id'] === $metodeId) {
        $metodeSelected = $m;
        break;
    }
}
if (!$metodeSelected) {
    flash_set('global', 'Metode pembayaran tidak valid.', 'danger');
    redirect_produk_error($from, $kodePost);
}

$title = 'Konfirmasi Pembelian — ' . htmlspecialchars($produk['nama_produk']);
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
          <li class="breadcrumb-item"><a href="<?= BASE_URL ?>customer/produk/detail.php?kode=<?= urlencode($kode) ?>"><?= htmlspecialchars($produk['nama_produk']) ?></a></li>
          <li class="breadcrumb-item active" aria-current="page">Konfirmasi Pembelian</li>
        </ol>
      </nav>

      <div class="row">
        <div class="col-lg-8">
          <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-4">
            <div class="card-header bg-primary text-white">
              <h5 class="card-title mb-0">Detail Pembelian</h5>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-4">
                  <?php if (!empty($produk['gambar'])): ?>
                    <img src="<?= BASE_URL ?>assets/uploads/<?= htmlspecialchars($produk['gambar']) ?>"
                         class="img-fluid rounded" alt="<?= htmlspecialchars($produk['nama_produk']) ?>">
                  <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 200px;">
                      <span class="text-secondary">Tidak ada gambar</span>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="col-md-8">
                  <h4 class="mb-2"><?= htmlspecialchars($produk['nama_produk']) ?></h4>
                  <p class="text-secondary small mb-3">
                    Kode: <strong><?= htmlspecialchars($produk['kode_produk']) ?></strong> |
                    Kategori: <?= htmlspecialchars($produk['nama_kategori']) ?> |
                    Brand: <?= htmlspecialchars($produk['nama_brand']) ?>
                  </p>
                  <div class="row g-2">
                    <div class="col-sm-6">
                      <div class="border rounded p-2">
                        <small class="text-secondary">Harga Satuan</small>
                        <div class="fw-bold"><?= rupiah($harga) ?></div>
                      </div>
                    </div>
                    <div class="col-sm-6">
                      <div class="border rounded p-2">
                        <small class="text-secondary">Jumlah</small>
                        <div class="fw-bold"><?= $jumlah ?> unit</div>
                      </div>
                    </div>
                    <div class="col-12">
                      <div class="border rounded p-2 bg-light">
                        <small class="text-secondary">Total Bayar</small>
                        <div class="fw-bold fs-5 text-primary"><?= rupiah($total) ?></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-header bg-success text-white">
              <h5 class="card-title mb-0">Metode Pembayaran</h5>
            </div>
            <div class="card-body">
              <div class="d-flex align-items-center">
                <div class="me-3">
                  <span class="badge bg-secondary fs-6 px-3 py-2"><?= htmlspecialchars($metodeSelected['nama_metode']) ?></span>
                </div>
                <div>
                  <?php if (!empty($metodeSelected['keterangan'])): ?>
                    <small class="text-secondary"><?= htmlspecialchars($metodeSelected['keterangan']) ?></small>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card border-0 rounded-4 shadow-sm sticky-top" style="top: 20px;">
            <div class="card-header bg-warning text-dark">
              <h5 class="card-title mb-0">Konfirmasi Pembelian</h5>
            </div>
            <div class="card-body">
              <p class="mb-3">Pastikan detail pembelian sudah benar sebelum melanjutkan.</p>
              <form method="post" action="<?= BASE_URL ?>customer/produk/buy.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="kode_produk" value="<?= htmlspecialchars($kode) ?>">
                <input type="hidden" name="jumlah" value="<?= $jumlah ?>">
                <input type="hidden" name="metode_pembayaran_id" value="<?= $metodeId ?>">
                <input type="hidden" name="from" value="<?= htmlspecialchars($from) ?>">
                <div class="d-grid gap-2">
                  <button type="submit" class="btn btn-success btn-lg">Konfirmasi & Bayar</button>
                  <a href="<?= BASE_URL ?>customer/produk/detail.php?kode=<?= urlencode($kode) ?>" class="btn btn-outline-secondary">Kembali</a>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>
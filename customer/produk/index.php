<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/util.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_once __DIR__ . '/../../includes/metode_pembayaran.php';

require_role('customer');

$metodeList = metode_pembayaran_aktif();
$defaultMetodeId = (int)($metodeList[0]['id'] ?? 0);
$defaultMetodeNama = (string)($metodeList[0]['nama_metode'] ?? '');

$p = pagination_read(9, 50);
$q = trim((string)($_GET['q'] ?? ''));
$tipe = (string)($_GET['tipe'] ?? '');
if (!in_array($tipe, ['', 'mobil', 'motor'], true)) {
    $tipe = '';
}

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(pr.kode_produk LIKE ? OR pr.nama_produk LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($tipe !== '') {
    $where[] = 'pr.tipe_kendaraan = ?';
    $params[] = $tipe;
}

$sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = db()->prepare("SELECT COUNT(*) AS c FROM produk pr $sqlWhere");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetch()['c'];
$totalPages = pagination_total_pages($totalRows, $p['per_page']);
pagination_clamp_redirect($p['page'], $totalPages, $totalRows);

$stmt = db()->prepare("
  SELECT pr.*, k.nama_kategori, b.nama_brand
  FROM produk pr
  JOIN kategori k ON k.id = pr.kategori_id
  JOIN brand b ON b.id = pr.brand_id
  $sqlWhere
  ORDER BY pr.kode_produk DESC
  LIMIT " . (int)$p['per_page'] . " OFFSET " . (int)$p['offset'] . "
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Daftar Sparepart';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_customer.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Daftar Sparepart</div>
          <div class="text-secondary small">Pilih produk dan lakukan pembelian.</div>
        </div>
        <a class="btn btn-outline-dark rounded-pill" href="<?= BASE_URL ?>customer/pembelian/index.php">Status Pembelian</a>
          <?php if (cart_count() > 0): ?>
            <a class="btn btn-warning rounded-pill" href="<?= BASE_URL ?>customer/checkout.php">Checkout Keranjang (<?= cart_count() ?>)</a>
          <?php endif; ?>
      </div>

      <div class="card border-0 rounded-4 shadow-sm mb-3">
        <div class="card-body">
          <form class="row g-2" method="get">
            <input type="hidden" name="page" value="1">
            <div class="col-12 col-md-6">
              <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari kode / nama produk...">
            </div>
            <div class="col-12 col-md-3">
              <select class="form-select" name="tipe">
                <option value="" <?= $tipe==='' ? 'selected' : '' ?>>Semua tipe</option>
                <option value="mobil" <?= $tipe==='mobil' ? 'selected' : '' ?>>Mobil</option>
                <option value="motor" <?= $tipe==='motor' ? 'selected' : '' ?>>Motor</option>
              </select>
            </div>
            <div class="col-12 col-md-auto">
              <select class="form-select" name="per_page" onchange="this.form.submit()">
                <?php foreach ([9, 18, 36] as $n): ?>
                  <option value="<?= $n ?>" <?= $p['per_page'] === $n ? 'selected' : '' ?>><?= $n ?> / halaman</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-auto">
              <button class="btn btn-dark w-100" type="submit">Filter</button>
            </div>
            <div class="col-12 col-md-auto">
              <a class="btn btn-light w-100" href="<?= BASE_URL ?>customer/produk/index.php">Reset</a>
            </div>
          </form>
        </div>
      </div>

      <div class="row g-3">
        <?php if (!$rows): ?>
          <div class="col-12">
            <div class="alert alert-secondary rounded-4 mb-0">Produk tidak ditemukan.</div>
          </div>
        <?php else: foreach ($rows as $r): ?>
          <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-0 rounded-4 shadow-sm h-100">
              <?php if (!empty($r['gambar'])): ?>
                <img src="<?= BASE_URL ?>assets/uploads/<?= htmlspecialchars($r['gambar']) ?>" class="card-img-top rounded-top-4" style="height:190px;object-fit:cover;" alt="gambar">
              <?php else: ?>
                <div class="rounded-top-4 bg-light d-flex align-items-center justify-content-center text-secondary" style="height:190px;">
                  Tidak ada gambar
                </div>
              <?php endif; ?>
              <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-2">
                  <a class="fw-semibold text-dark text-decoration-none" href="<?= BASE_URL ?>customer/produk/detail.php?kode=<?= urlencode($r['kode_produk']) ?>">
                    <?= htmlspecialchars($r['nama_produk']) ?>
                  </a>
                  <span class="badge text-bg-dark"><?= htmlspecialchars($r['kode_produk']) ?></span>
                </div>
                <div class="text-secondary small">
                  <?= htmlspecialchars($r['nama_kategori']) ?> • <?= htmlspecialchars($r['nama_brand']) ?> • <?= htmlspecialchars($r['tipe_kendaraan']) ?>
                </div>
                <div class="d-flex align-items-center justify-content-between mt-3">
                  <div class="h5 mb-0"><?= htmlspecialchars(rupiah((int)$r['harga'])) ?></div>
                  <div class="small text-secondary">Stok: <strong><?= (int)$r['stok'] ?></strong></div>
                </div>

                <hr class="my-3">
                <div class="mb-2">
                  <a class="btn btn-outline-dark btn-sm rounded-pill" href="<?= BASE_URL ?>customer/produk/detail.php?kode=<?= urlencode($r['kode_produk']) ?>">Detail</a>
                </div>
                <form method="post" action="<?= BASE_URL ?>customer/produk/buy.php" class="row g-2" novalidate>
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="kode_produk" value="<?= htmlspecialchars($r['kode_produk']) ?>">
                  <input type="hidden" name="metode_pembayaran_id" value="<?= $defaultMetodeId ?>">
                  <div class="col-7">
                    <input type="number" min="1" class="form-control" name="jumlah" value="1" <?= ((int)$r['stok'] <= 0) ? 'disabled' : '' ?>>
                  </div>
                  <div class="col-5 d-grid">
                    <button class="btn btn-dark rounded-pill" type="submit" <?= (((int)$r['stok'] <= 0) || $defaultMetodeId <= 0) ? 'disabled' : '' ?>>
                      Beli
                    </button>
                  </div>
                </form>
                <?php if ($defaultMetodeId > 0 && $defaultMetodeNama !== ''): ?>
                  <p class="mp-pay-inline-hint mb-0 mt-1">Bayar pakai: <?= htmlspecialchars($defaultMetodeNama) ?> — ubah di halaman <a href="<?= BASE_URL ?>customer/produk/detail.php?kode=<?= urlencode($r['kode_produk']) ?>">detail</a>.</p>
                <?php elseif ($defaultMetodeId <= 0): ?>
                  <p class="text-warning small mb-0 mt-1">Belum ada metode bayar aktif.</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
      <?php pagination_render_nav($p, $totalRows, $totalPages); ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>


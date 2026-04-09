<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/util.php';
require_once __DIR__ . '/../../includes/pagination.php';

require_role('admin');

$p = pagination_read(10, 50);
$q = trim((string)($_GET['q'] ?? ''));
$params = [];
$where = '';
if ($q !== '') {
    $where = "WHERE pr.kode_produk LIKE ? OR pr.nama_produk LIKE ?";
    $params = ['%' . $q . '%', '%' . $q . '%'];
}

$countStmt = db()->prepare("SELECT COUNT(*) AS c FROM produk pr $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetch()['c'];
$totalPages = pagination_total_pages($totalRows, $p['per_page']);
pagination_clamp_redirect($p['page'], $totalPages, $totalRows);

$stmt = db()->prepare("
  SELECT pr.*, k.nama_kategori, b.nama_brand
  FROM produk pr
  JOIN kategori k ON k.id = pr.kategori_id
  JOIN brand b ON b.id = pr.brand_id
  $where
  ORDER BY pr.kode_produk DESC
  LIMIT " . (int)$p['per_page'] . " OFFSET " . (int)$p['offset'] . "
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Produk';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Data Produk</div>
          <div class="text-secondary small">Kelola data sparepart/barang.</div>
        </div>
        <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>admin/produk/create.php">Tambah Produk</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body">
          <form class="row g-2 mb-3" method="get">
            <input type="hidden" name="page" value="1">
            <div class="col-12 col-md-6">
              <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari kode / nama produk...">
            </div>
            <div class="col-12 col-md-auto">
              <button class="btn btn-outline-dark w-100" type="submit">Cari</button>
            </div>
            <div class="col-12 col-md-auto">
              <select class="form-select" name="per_page" onchange="this.form.submit()">
                <?php foreach ([10, 20, 50] as $n): ?>
                  <option value="<?= $n ?>" <?= $p['per_page'] === $n ? 'selected' : '' ?>><?= $n ?> / halaman</option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if ($q !== ''): ?>
              <div class="col-12 col-md-auto">
                <a class="btn btn-light w-100" href="<?= BASE_URL ?>admin/produk/index.php">Reset</a>
              </div>
            <?php endif; ?>
          </form>

          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead>
                <tr>
                  <th>Gambar</th>
                  <th>Kode</th>
                  <th>Nama</th>
                  <th>Tipe</th>
                  <th>Kategori</th>
                  <th>Brand</th>
                  <th>Harga</th>
                  <th>Stok</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="9" class="text-center text-secondary">Data belum ada.</td></tr>
              <?php else: foreach ($rows as $r): ?>
                <tr>
                  <td>
                    <?php if (!empty($r['gambar'])): ?>
                      <img class="img-thumb" src="<?= BASE_URL ?>assets/uploads/<?= htmlspecialchars($r['gambar']) ?>" alt="gambar">
                    <?php else: ?>
                      <div class="img-thumb d-flex align-items-center justify-content-center text-secondary small">N/A</div>
                    <?php endif; ?>
                  </td>
                  <td><span class="badge text-bg-dark"><?= htmlspecialchars($r['kode_produk']) ?></span></td>
                  <td class="fw-semibold"><?= htmlspecialchars($r['nama_produk']) ?></td>
                  <td><?= htmlspecialchars($r['tipe_kendaraan']) ?></td>
                  <td><?= htmlspecialchars($r['nama_kategori']) ?></td>
                  <td><?= htmlspecialchars($r['nama_brand']) ?></td>
                  <td><?= htmlspecialchars(rupiah((int)$r['harga'])) ?></td>
                  <td><?= (int)$r['stok'] ?></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-dark rounded-pill" href="<?= BASE_URL ?>admin/produk/edit.php?kode=<?= urlencode($r['kode_produk']) ?>">Edit</a>
                    <a class="btn btn-sm btn-outline-danger rounded-pill" href="<?= BASE_URL ?>admin/produk/delete.php?kode=<?= urlencode($r['kode_produk']) ?>">Hapus</a>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
          <?php pagination_render_nav($p, $totalRows, $totalPages); ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>


<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';

require_role('admin');

$q = trim((string)($_GET['q'] ?? ''));
$params = [];
$where = '';
if ($q !== '') {
    $where = "WHERE nama_brand LIKE ?";
    $params = ['%' . $q . '%'];
}

$stmt = db()->prepare("SELECT * FROM brand $where ORDER BY nama_brand ASC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Brand';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Brand</div>
          <div class="text-secondary small">Master data brand/pabrikan.</div>
        </div>
        <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>admin/brand/create.php">Tambah Brand</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body">
          <form class="row g-2 mb-3" method="get">
            <div class="col-12 col-md-6">
              <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari nama brand...">
            </div>
            <div class="col-12 col-md-auto">
              <button class="btn btn-outline-dark w-100" type="submit">Cari</button>
            </div>
            <?php if ($q !== ''): ?>
              <div class="col-12 col-md-auto">
                <a class="btn btn-light w-100" href="<?= BASE_URL ?>admin/brand/index.php">Reset</a>
              </div>
            <?php endif; ?>
          </form>

          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Nama Brand</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="3" class="text-center text-secondary">Data belum ada.</td></tr>
              <?php else: foreach ($rows as $r): ?>
                <tr>
                  <td>#<?= (int)$r['id'] ?></td>
                  <td class="fw-semibold"><?= htmlspecialchars($r['nama_brand']) ?></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-dark rounded-pill" href="<?= BASE_URL ?>admin/brand/edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <a class="btn btn-sm btn-outline-danger rounded-pill" href="<?= BASE_URL ?>admin/brand/delete.php?id=<?= (int)$r['id'] ?>">Hapus</a>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>


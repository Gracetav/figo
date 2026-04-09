<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';

require_role('admin');

$p = pagination_read(10, 50);
$q = trim((string)($_GET['q'] ?? ''));

$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE username LIKE ? OR email LIKE ?';
    $like = '%' . $q . '%';
    $params = [$like, $like];
}

$countStmt = db()->prepare("SELECT COUNT(*) AS c FROM users $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetch()['c'];
$totalPages = pagination_total_pages($totalRows, $p['per_page']);
pagination_clamp_redirect($p['page'], $totalPages, $totalRows);

$stmt = db()->prepare("
  SELECT id, username, email, role, created_at
  FROM users
  $where
  ORDER BY id DESC
  LIMIT " . (int)$p['per_page'] . " OFFSET " . (int)$p['offset'] . "
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Pengguna';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Pengguna</div>
          <div class="text-secondary small">Kelola akun admin & customer.</div>
        </div>
        <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>admin/users/create.php">Tambah Pengguna</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body">
          <form class="row g-2 mb-3" method="get">
            <input type="hidden" name="page" value="1">
            <div class="col-12 col-md-6">
              <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari username / email...">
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
                <a class="btn btn-light w-100" href="<?= BASE_URL ?>admin/users/index.php">Reset</a>
              </div>
            <?php endif; ?>
          </form>

          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Username</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Dibuat</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-center text-secondary">Tidak ada data.</td></tr>
              <?php else: foreach ($rows as $r): ?>
                <tr>
                  <td>#<?= (int)$r['id'] ?></td>
                  <td class="fw-semibold"><?= htmlspecialchars($r['username']) ?></td>
                  <td><?= htmlspecialchars($r['email']) ?></td>
                  <td>
                    <span class="badge text-bg-<?= $r['role'] === 'admin' ? 'dark' : 'secondary' ?>"><?= htmlspecialchars($r['role']) ?></span>
                  </td>
                  <td class="small text-secondary"><?= htmlspecialchars($r['created_at']) ?></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-dark rounded-pill" href="<?= BASE_URL ?>admin/users/edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <a class="btn btn-sm btn-outline-danger rounded-pill" href="<?= BASE_URL ?>admin/users/delete.php?id=<?= (int)$r['id'] ?>">Hapus</a>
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

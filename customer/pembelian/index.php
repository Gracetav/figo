<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/util.php';
require_once __DIR__ . '/../../includes/pagination.php';

require_role('customer');

$userId = (int)(current_user()['id'] ?? 0);
$p = pagination_read(10, 50);

$countStmt = db()->prepare('SELECT COUNT(*) AS c FROM pembelian WHERE user_id=?');
$countStmt->execute([$userId]);
$totalRows = (int)$countStmt->fetch()['c'];
$totalPages = pagination_total_pages($totalRows, $p['per_page']);
pagination_clamp_redirect($p['page'], $totalPages, $totalRows);

$stmt = db()->prepare("
  SELECT pb.*, pr.nama_produk, mp.nama_metode AS nama_metode_bayar
  FROM pembelian pb
  JOIN produk pr ON pr.kode_produk = pb.kode_produk
  JOIN metode_pembayaran mp ON mp.id = pb.metode_pembayaran_id
  WHERE pb.user_id=?
  ORDER BY pb.id_pembelian DESC
  LIMIT " . (int)$p['per_page'] . " OFFSET " . (int)$p['offset'] . "
");
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$title = 'Status Pembelian';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_customer.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Status Pembelian</div>
          <div class="text-secondary small">Pantau proses pembelian kamu.</div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <form method="get" class="d-flex gap-2 align-items-center">
            <input type="hidden" name="page" value="1">
            <label class="small text-secondary mb-0">Per halaman</label>
            <select class="form-select form-select-sm" name="per_page" style="width:auto" onchange="this.form.submit()">
              <?php foreach ([10, 20, 50] as $n): ?>
                <option value="<?= $n ?>" <?= $p['per_page'] === $n ? 'selected' : '' ?>><?= $n ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>customer/produk/index.php">Belanja Lagi</a>
        </div>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Produk</th>
                  <th>Jumlah</th>
                  <th>Total</th>
                  <th>Bayar</th>
                  <th>Status</th>
                  <th>Tanggal</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-secondary">Belum ada pembelian.</td></tr>
              <?php else: foreach ($rows as $r): ?>
                <tr>
                  <td>#<?= (int)$r['id_pembelian'] ?></td>
                  <td class="fw-semibold"><?= htmlspecialchars($r['nama_produk']) ?></td>
                  <td><?= (int)$r['jumlah'] ?></td>
                  <td><?= htmlspecialchars(rupiah((int)$r['total_bayar'])) ?></td>
                  <td class="small"><?= htmlspecialchars($r['nama_metode_bayar'] ?? '-') ?></td>
                  <td>
                    <?php $badge = ['pending' => 'secondary', 'diproses' => 'warning', 'selesai' => 'success'][$r['status']] ?? 'secondary'; ?>
                    <span class="badge text-bg-<?= $badge ?>"><?= htmlspecialchars($r['status']) ?></span>
                  </td>
                  <td class="small text-secondary"><?= htmlspecialchars($r['tanggal_transaksi']) ?></td>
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


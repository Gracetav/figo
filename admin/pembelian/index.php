<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/util.php';
require_once __DIR__ . '/../../includes/pagination.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('global', 'CSRF token tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/pembelian/index.php');
        exit;
    }

    $id = (int)($_POST['id_pembelian'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    if ($id > 0 && in_array($status, ['pending','diproses','selesai'], true)) {
        $stmt = db()->prepare("UPDATE pembelian SET status=? WHERE id_pembelian=?");
        $stmt->execute([$status, $id]);
        if ($stmt->rowCount() !== 1) {
            flash_set('global', 'Gagal update status. Transaksi tidak ditemukan atau status sudah sama.', 'danger');
        } else {
            flash_set('global', 'Status pembelian berhasil diupdate.', 'success');
        }
    } else {
        flash_set('global', 'Data update tidak valid.', 'danger');
    }
    $rPage = max(1, (int)($_POST['return_page'] ?? 1));
    $rPer = (int)($_POST['return_per_page'] ?? 10);
    if ($rPer < 1 || $rPer > 50) {
        $rPer = 10;
    }
    header('Location: ' . BASE_URL . 'admin/pembelian/index.php?page=' . $rPage . '&per_page=' . $rPer);
    exit;
}

$search_id = trim($_GET['search_id'] ?? '');
$search_customer = trim($_GET['search_customer'] ?? '');
$search_produk = trim($_GET['search_produk'] ?? '');
$search_status = trim($_GET['search_status'] ?? '');

$p = pagination_read(10, 50);
$where = [];
$params = [];

if ($search_id !== '') {
    $where[] = 'pb.id_pembelian = ?';
    $params[] = (int)$search_id;
}
if ($search_customer !== '') {
    $where[] = '(u.username LIKE ? OR u.email LIKE ?)';
    $params[] = "%$search_customer%";
    $params[] = "%$search_customer%";
}
if ($search_produk !== '') {
    $where[] = 'pr.nama_produk LIKE ?';
    $params[] = "%$search_produk%";
}
if ($search_status !== '') {
    $where[] = 'pb.status = ?';
    $params[] = $search_status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$countSql = "SELECT COUNT(*) AS c FROM pembelian pb $whereSql";
// Jika ada filter yang membutuhkan join (seperti customer atau produk), join baru ditambahkan di countSql.
if ($search_customer !== '' || $search_produk !== '') {
    $countSql = "SELECT COUNT(*) AS c FROM pembelian pb 
                 LEFT JOIN users u ON u.id = pb.user_id 
                 LEFT JOIN produk pr ON pr.kode_produk = pb.kode_produk 
                 $whereSql";
}
$countStmt = db()->prepare($countSql);
$countStmt->execute($params);
$countRow = $countStmt->fetch();
$totalRows = (int)($countRow['c'] ?? 0);
$totalPages = pagination_total_pages($totalRows, $p['per_page']);
pagination_clamp_redirect($p['page'], $totalPages, $totalRows);

$query = "
  SELECT pb.*, u.username, u.email, pr.nama_produk, pr.kode_produk, mp.nama_metode AS nama_metode_bayar
  FROM pembelian pb
  LEFT JOIN users u ON u.id = pb.user_id
  LEFT JOIN produk pr ON pr.kode_produk = pb.kode_produk
  LEFT JOIN metode_pembayaran mp ON mp.id = pb.metode_pembayaran_id
  $whereSql
  ORDER BY pb.id_pembelian DESC
  LIMIT " . (int)$p['per_page'] . " OFFSET " . (int)$p['offset'] . "
";
$stmt = db()->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Konfirmasi Pembelian';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Konfirmasi Pembelian</div>
          <div class="text-secondary small">Update status pembelian customer.</div>
        </div>
        <form method="get" class="d-flex gap-2" style="max-width: 600px;">
          <input type="text" class="form-control form-control-sm" name="search_id" placeholder="ID Transaksi" value="<?= htmlspecialchars($search_id) ?>" style="width:120px">
          <input type="text" class="form-control form-control-sm" name="search_customer" placeholder="Customer" value="<?= htmlspecialchars($search_customer) ?>">
          <input type="text" class="form-control form-control-sm" name="search_produk" placeholder="Produk" value="<?= htmlspecialchars($search_produk) ?>">
          <select class="form-select form-select-sm" name="search_status" style="width:140px">
            <option value="">Semua Status</option>
            <option value="pending" <?= $search_status === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="diproses" <?= $search_status === 'diproses' ? 'selected' : '' ?>>Diproses</option>
            <option value="selesai" <?= $search_status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
          </select>
          <button type="submit" class="btn btn-outline-secondary btn-sm">Cari</button>
          <a href="<?= BASE_URL ?>admin/pembelian/index.php" class="btn btn-sm btn-outline-danger">Reset</a>
          <input type="hidden" name="per_page" value="<?= (int)$p['per_page'] ?>">
        </form>
        <form method="get" class="d-flex gap-2 align-items-center">
          <input type="hidden" name="page" value="1">
          <label class="small text-secondary mb-0">Per halaman</label>
          <?php foreach (['search_id' => $search_id, 'search_customer' => $search_customer, 'search_produk' => $search_produk, 'search_status' => $search_status, 'per_page' => $p['per_page']] as $k => $v): ?>
            <input type="hidden" name="<?= $k ?>" value="<?= htmlspecialchars($v) ?>">
          <?php endforeach; ?>
          <select class="form-select form-select-sm" name="per_page" style="width:auto" onchange="this.form.submit()">
            <?php foreach ([10, 20, 50] as $n): ?>
              <option value="<?= $n ?>" <?= $p['per_page'] === $n ? 'selected' : '' ?>><?= $n ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Customer</th>
                  <th>Produk</th>
                  <th>Jumlah</th>
                  <th>Total</th>
                  <th>Bayar</th>
                  <th>Status</th>
                  <th>Tanggal</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr>
                  <td colspan="9" class="text-center py-5">
                    <div class="text-secondary mb-2">Belum ada transaksi pembelian yang ditemukan.</div>
                    <?php if ($search_id || $search_customer || $search_produk || $search_status): ?>
                      <div class="small">Mungkin karena filter pencarian aktif. <a href="index.php" class="text-decoration-none">Reset Pencarian</a></div>
                    <?php else: ?>
                      <div class="small text-danger">Data di tabel <code>pembelian</code> kosong. Silakan pastikan Anda sudah melakukan transaksi atau mengimpor data dari <code>database.sql</code>.</div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php else: foreach ($rows as $r): ?>
                <tr>
                  <td>#<?= (int)$r['id_pembelian'] ?></td>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($r['username'] ?? 'User Terhapus')) ?></div>
                    <div class="small text-secondary"><?= htmlspecialchars((string)($r['email'] ?? '-')) ?></div>
                  </td>
                  <td><a href="<?= BASE_URL ?>admin/produk/edit.php?kode=<?= urlencode((string)($r['kode_produk'] ?? '')) ?>" class="text-decoration-none fw-semibold"><?= htmlspecialchars((string)($r['nama_produk'] ?? 'Produk Terhapus')) ?></a></td>
                  <td><?= (int)$r['jumlah'] ?></td>
                  <td><?= htmlspecialchars(rupiah((int)$r['total_bayar'])) ?></td>
                  <td class="small"><?= htmlspecialchars((string)($r['nama_metode_bayar'] ?? '-')) ?></td>
                  <td>
    <?php $badge = [
                          'pending' => 'secondary', 
                          'diproses' => 'warning', 
                          'selesai' => 'success'
                        ][$r['status']] ?? 'secondary'; ?>
                    <span class="badge text-bg-<?= $badge ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $r['status']))) ?> (<?= htmlspecialchars($r['status']) ?>)</span>
                  </td>
                  <td class="small text-secondary"><?= htmlspecialchars($r['tanggal_transaksi']) ?></td>
                  <td class="text-end">
                    <div class="btn-group" role="group">
                      <form method="post" class="d-inline" style="margin:0;">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="return_page" value="<?= (int)$p['page'] ?>">
                        <input type="hidden" name="return_per_page" value="<?= (int)$p['per_page'] ?>">
                        <input type="hidden" name="id_pembelian" value="<?= (int)$r['id_pembelian'] ?>">
                        <?php 
                          $statuses = ['pending', 'diproses', 'selesai'];
                          $idx = array_search($r['status'], $statuses);
                          $next_status = $statuses[($idx + 1) % 3];
                        ?>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="nextStatus(<?= (int)$r['id_pembelian'] ?>, '<?= $r['status'] ?>')" title="Next: <?= ucwords(str_replace('_', ' ', $next_status)) ?>">
                          <svg class="me-1" width="14" height="14" fill="currentColor"><path d="M5 12l5 5.09L5 18z"/></svg>
                          Next
                        </button>
                      </form>

                      <a href="<?= BASE_URL ?>admin/pembelian/delete.php?id_pembelian=<?= (int)$r['id_pembelian'] ?>" 
                         class="btn btn-sm btn-outline-danger rounded-pill-end" 
                         onclick="return confirm('Yakin hapus transaksi #<?= (int)$r['id_pembelian'] ?>?');">
                        <svg class="me-1" width="14" height="14" fill="currentColor"><path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/></svg>
                        Hapus
                      </a>
                    </div>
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

  <script>
  const statusFlow = ['pending', 'diproses', 'selesai'];
  
  function getNextStatus(current) {
    const idx = statusFlow.indexOf(current);
    return idx < 0 ? 'diproses' : statusFlow[(idx + 1) % statusFlow.length];
  }

  function nextStatus(id, currentStatus) {
    const next = getNextStatus(currentStatus);
    const csrf = '<?= csrf_token() ?>';
    const page = <?= (int)$p['page'] ?>;
    const perPage = <?= (int)$p['per_page'] ?>;

    if (confirm("Update '" + currentStatus.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()) + "' → '" + next.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()) + "'?")) {
      fetch('', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `csrf_token=${encodeURIComponent(csrf)}&id_pembelian=${id}&status=${next}&return_page=${page}&return_per_page=${perPage}`
      }).then(r => {
        if (r.ok) {
          location.reload();
        } else {
          alert('Gagal update status');
        }
      }).catch(e => alert('Network error'));
    }
  }
  </script>
</div>
<?php require_once __DIR__ . '/../../includes/layout_bottom.php'; ?>



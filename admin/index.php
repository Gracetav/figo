<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/util.php';

require_role('admin');

$countUsers = (int)db()->query("SELECT COUNT(*) AS c FROM users")->fetch()['c'];
$countProduk = (int)db()->query("SELECT COUNT(*) AS c FROM produk")->fetch()['c'];
$countPending = (int)db()->query("SELECT COUNT(*) AS c FROM pembelian WHERE status='pending'")->fetch()['c'];
$countDiproses = (int)db()->query("SELECT COUNT(*) AS c FROM pembelian WHERE status='diproses'")->fetch()['c'];

$title = 'Dashboard Admin';
require_once __DIR__ . '/../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Dashboard Admin</div>
          <div class="text-secondary small">Ringkasan data sistem sparepart.</div>
        </div>
        <div class="small text-secondary">Login sebagai: <strong><?= htmlspecialchars(current_user()['username'] ?? '') ?></strong></div>
      </div>

      <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card card-stat">
            <div class="card-body">
              <div class="text-secondary small">Total Users</div>
              <div class="h3 mb-0"><?= $countUsers ?></div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card card-stat">
            <div class="card-body">
              <div class="text-secondary small">Total Produk</div>
              <div class="h3 mb-0"><?= $countProduk ?></div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card card-stat">
            <div class="card-body">
              <div class="text-secondary small">Pending</div>
              <div class="h3 mb-0"><?= $countPending ?></div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card card-stat">
            <div class="card-body">
              <div class="text-secondary small">Diproses</div>
              <div class="h3 mb-0"><?= $countDiproses ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3 mt-1">
        <div class="col-12 col-xl-7">
          <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-body">
              <div class="fw-semibold mb-2">Pembelian Terbaru</div>
              <div class="table-responsive">
                <table class="table align-middle">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>User</th>
                      <th>Produk</th>
                      <th>Jumlah</th>
                      <th>Total</th>
                      <th>Bayar</th>
                      <th>Status</th>
                      <th>Tanggal</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php
                    $stmt = db()->query("
                      SELECT pb.id_pembelian, u.username, pr.nama_produk, pb.jumlah, pb.total_bayar, pb.status, pb.tanggal_transaksi,
                             mp.nama_metode AS nama_metode_bayar
                      FROM pembelian pb
                      LEFT JOIN users u ON u.id = pb.user_id
                      LEFT JOIN produk pr ON pr.kode_produk = pb.kode_produk
                      LEFT JOIN metode_pembayaran mp ON mp.id = pb.metode_pembayaran_id
                      ORDER BY pb.id_pembelian DESC
                      LIMIT 8
                    ");
                    $rows = $stmt->fetchAll();
                    if (!$rows):
                  ?>
                    <tr><td colspan="8" class="text-center text-secondary">Belum ada transaksi.</td></tr>
                  <?php else: foreach ($rows as $r): ?>
                    <tr>
                      <td>#<?= (int)$r['id_pembelian'] ?></td>
                      <td><?= htmlspecialchars($r['username']) ?></td>
                      <td><?= htmlspecialchars($r['nama_produk']) ?></td>
                      <td><?= (int)$r['jumlah'] ?></td>
                      <td><?= htmlspecialchars(rupiah((int)$r['total_bayar'])) ?></td>
                      <td class="small"><?= htmlspecialchars($r['nama_metode_bayar'] ?? '-') ?></td>
                      <td>
                        <?php
                          $badge = ['pending' => 'secondary', 'diproses' => 'warning', 'selesai' => 'success'][$r['status']] ?? 'secondary';
                        ?>
                        <span class="badge text-bg-<?= $badge ?>"><?= htmlspecialchars($r['status']) ?></span>
                      </td>
                      <td class="small text-secondary"><?= htmlspecialchars($r['tanggal_transaksi']) ?></td>
                    </tr>
                  <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>
              <a class="btn btn-outline-dark btn-sm rounded-pill" href="<?= BASE_URL ?>admin/pembelian/index.php">Kelola pembelian</a>
            </div>
          </div>
        </div>
        <div class="col-12 col-xl-5">
          <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-body">
              <div class="fw-semibold mb-2">Quick Actions</div>
              <div class="d-grid gap-2">
                <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>admin/produk/create.php">Tambah produk</a>
                <a class="btn btn-outline-dark rounded-pill" href="<?= BASE_URL ?>admin/produk/index.php">Lihat daftar produk</a>
                <a class="btn btn-outline-dark rounded-pill" href="<?= BASE_URL ?>admin/pembelian/index.php">Konfirmasi pembelian</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>


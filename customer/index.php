<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/util.php';

require_role('customer');

$userId = (int)(current_user()['id'] ?? 0);

$countProduk = (int)db()->query("SELECT COUNT(*) AS c FROM produk")->fetch()['c'];
$countPembelian = 0;
$countPending = 0;
$totalSpent = 0;

$stmt = db()->prepare("SELECT COUNT(*) AS c FROM pembelian WHERE user_id=?");
$stmt->execute([$userId]);
$countPembelian = (int)$stmt->fetch()['c'];

$stmt = db()->prepare("SELECT COUNT(*) AS c FROM pembelian WHERE user_id=? AND status='pending'");
$stmt->execute([$userId]);
$countPending = (int)$stmt->fetch()['c'];

$stmt = db()->prepare("SELECT COALESCE(SUM(total_bayar),0) AS s FROM pembelian WHERE user_id=?");
$stmt->execute([$userId]);
$totalSpent = (int)$stmt->fetch()['s'];

$title = 'Dashboard Customer';
require_once __DIR__ . '/../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../includes/sidebar_customer.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Dashboard Customer</div>
          <div class="text-secondary small">Selamat datang, <?= htmlspecialchars(current_user()['username'] ?? '') ?>.</div>
        </div>
        <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>customer/produk/index.php">
            Belanja Sparepart <?= cart_count() > 0 ? '<span class="badge text-bg-danger ms-1">'.cart_count().'</span>' : '' ?>
          </a>
          <?php if (cart_count() > 0): ?>
            <a class="btn btn-warning rounded-pill" href="<?= BASE_URL ?>customer/checkout.php">Checkout (<?= cart_count() ?>)</a>
          <?php endif; ?>
      </div>

      <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card card-stat">
            <div class="card-body">
              <div class="text-secondary small">Produk Tersedia</div>
              <div class="h3 mb-0"><?= $countProduk ?></div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card card-stat">
            <div class="card-body">
              <div class="text-secondary small">Total Pembelian</div>
              <div class="h3 mb-0"><?= $countPembelian ?></div>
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
              <div class="text-secondary small">Total Belanja</div>
              <div class="h3 mb-0"><?= htmlspecialchars(rupiah($totalSpent)) ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3 mt-1">
        <div class="col-12 col-xl-8">
          <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-body">
              <div class="fw-semibold mb-2">Pembelian Terbaru</div>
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
                  <?php
                    $stmt = db()->prepare("
                      SELECT pb.id_pembelian, pr.nama_produk, pb.jumlah, pb.total_bayar, pb.status, pb.tanggal_transaksi,
                             mp.nama_metode AS nama_metode_bayar
                      FROM pembelian pb
                      JOIN produk pr ON pr.kode_produk = pb.kode_produk
                      JOIN metode_pembayaran mp ON mp.id = pb.metode_pembayaran_id
                      WHERE pb.user_id=?
                      ORDER BY pb.id_pembelian DESC
                      LIMIT 8
                    ");
                    $stmt->execute([$userId]);
                    $rows = $stmt->fetchAll();
                    if (!$rows):
                  ?>
                    <tr><td colspan="7" class="text-center text-secondary">Belum ada pembelian.</td></tr>
                  <?php else: foreach ($rows as $r): ?>
                    <tr>
                      <td>#<?= (int)$r['id_pembelian'] ?></td>
                      <td><?= htmlspecialchars($r['nama_produk']) ?></td>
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
              <a class="btn btn-outline-dark btn-sm rounded-pill" href="<?= BASE_URL ?>customer/pembelian/index.php">Lihat semua</a>
            </div>
          </div>
        </div>
        <div class="col-12 col-xl-4">
          <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-body">
              <div class="fw-semibold mb-2">Tips</div>
              <div class="text-secondary small">
                - Pastikan stok tersedia sebelum membeli.<br>
                - Status akan berubah setelah admin memproses transaksi.<br>
                - Simpan bukti transaksi jika diperlukan.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>


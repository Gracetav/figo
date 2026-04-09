<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/metode_pembayaran.php';

require_role('admin');

$rows = db()->query("
  SELECT m.*,
    (SELECT COUNT(*) FROM pembelian p WHERE p.metode_pembayaran_id = m.id) AS cnt_pembelian
  FROM metode_pembayaran m
  ORDER BY m.urutan ASC, m.id ASC
")->fetchAll();

$labels = metode_pembayaran_kategori_labels();

$title = 'Metode Pembayaran';
require_once __DIR__ . '/../../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>
  <div class="content">
    <div class="container py-4">
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div>
          <div class="h4 mb-0">Metode pembayaran</div>
          <div class="text-secondary small">Master cara bayar seperti di toko online (transfer, e-wallet, QRIS, dll.).</div>
        </div>
        <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>admin/metode/create.php">Tambah metode</a>
      </div>

      <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>Urutan</th>
                  <th>Kode</th>
                  <th>Nama</th>
                  <th>Kategori</th>
                  <th>Status</th>
                  <th>Dipakai</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-secondary">Belum ada data. Import ulang <code>database.sql</code> atau jalankan migrasi.</td></tr>
              <?php else: foreach ($rows as $r): ?>
                <tr>
                  <td><?= (int)$r['urutan'] ?></td>
                  <td><code class="small"><?= htmlspecialchars((string)$r['kode']) ?></code></td>
                  <td class="fw-semibold"><?= htmlspecialchars((string)$r['nama_metode']) ?></td>
                  <td class="small"><?= htmlspecialchars($labels[(string)$r['kategori']] ?? (string)$r['kategori']) ?></td>
                  <td>
                    <?php if ((int)$r['aktif'] === 1): ?>
                      <span class="badge text-bg-success">Aktif</span>
                    <?php else: ?>
                      <span class="badge text-bg-secondary">Nonaktif</span>
                    <?php endif; ?>
                  </td>
                  <td class="small text-secondary"><?= (int)$r['cnt_pembelian'] ?> transaksi</td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-dark rounded-pill" href="<?= BASE_URL ?>admin/metode/edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <a class="btn btn-sm btn-outline-danger rounded-pill" href="<?= BASE_URL ?>admin/metode/delete.php?id=<?= (int)$r['id'] ?>">Hapus</a>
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

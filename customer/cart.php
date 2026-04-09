<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/util.php';

require_role('customer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('global', 'CSRF invalid.', 'danger');
    } else {
        $action = $_POST['action'] ?? '';
        $kode = trim($_POST['kode_produk'] ?? '');
        if ($kode !== '') {
            if ($action === 'remove') {
                remove_from_cart($kode);
                flash_set('global', 'Item dihapus dari keranjang.', 'success');
            }
        }
    }
    header('Location: ' . BASE_URL . 'customer/cart.php');
    exit;
}

$cartItems = cart_items();
$title = 'Keranjang Belanja';
require_once __DIR__ . '/../includes/layout_top.php';
?>
<?php require_once __DIR__ . '/../includes/topbar.php'; ?>
<div class="app-shell d-flex">
  <?php require_once __DIR__ . '/../includes/sidebar_customer.php'; ?>
  <div class="content">
    <div class="container py-4">
      <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="<?= BASE_URL ?>customer/">Dashboard</a></li>
          <li class="breadcrumb-item active">Keranjang</li>
        </ol>
      </nav>

      <?php if (empty($cartItems)): ?>
        <div class="card border-0 rounded-4 shadow-sm">
          <div class="card-body text-center py-5">
            <svg class="mb-3 text-secondary" width="80" height="80" fill="currentColor">
              <use href="#empty-cart"/>
            </svg>
            <h5 class="text-secondary">Keranjang kosong</h5>
            <p class="text-secondary">Tambahkan produk dari daftar sparepart.</p>
            <a class="btn btn-dark rounded-pill" href="<?= BASE_URL ?>customer/produk/index.php">Belanja Sekarang</a>
          </div>
        </div>
      <?php else: ?>
        <div class="card border-0 rounded-4 shadow-sm">
          <div class="card-header">
            <h5 class="mb-0">Keranjang (<?= count($cartItems) ?> item)</h5>
          </div>
          <div class="card-body">
            <?php $grandTotal = 0; ?>
            <?php foreach ($cartItems as $kode => $jumlah): ?>
              <?php
                $stmt = db()->prepare('SELECT * FROM produk WHERE kode_produk = ?');
                $stmt->execute([$kode]);
                $produk = $stmt->fetch();
              ?>
              <?php if ($produk): ?>
                <?php $subtotal = (int)$produk['harga'] * $jumlah; $grandTotal += $subtotal; ?>
                <div class="row align-items-center border-bottom pb-3 mb-3">
                  <div class="col-2">
                    <?php if (!empty($produk['gambar'])): ?>
                      <img src="<?= BASE_URL ?>assets/uploads/<?= htmlspecialchars($produk['gambar']) ?>" class="img-fluid rounded" style="height: 60px;">
                    <?php else: ?>
                      <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 60px; width: 60px;">
                        <small class="text-secondary">No img</small>
                      </div>
                    <?php endif; ?>
                  </div>
                  <div class="col">
                    <div class="fw-semibold"><?= htmlspecialchars($produk['nama_produk']) ?></div>
                    <small class="text-secondary">Stok: <?= (int)$produk['stok'] ?></small>
                  </div>
                  <div class="col-auto">
                    <div class="text-end">
                      <div class="fw-bold"><?= rupiah($subtotal) ?></div>
                      <form method="post" class="mt-1">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="kode_produk" value="<?= htmlspecialchars($kode) ?>">
                        <input type="hidden" name="action" value="remove">
                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus item ini?')">Hapus</button>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="row mt-3">
          <div class="col-md-8">
            <div class="card border-0 rounded-4 shadow-sm">
              <div class="card-body">
                <?php include __DIR__ . '/../includes/partial_metode_checkout.php'; ?>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card border-0 rounded-4 shadow-sm sticky-top" style="top: 20px;">
              <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Total: <?= rupiah($grandTotal) ?></h5>
              </div>
              <div class="card-body">
                <a href="<?= BASE_URL ?>customer/checkout.php" class="btn btn-success btn-lg w-100 rounded-pill mb-2">Checkout Sekarang</a>
                <a href="<?= BASE_URL ?>customer/produk/index.php" class="btn btn-outline-secondary w-100 rounded-pill">Lanjut Belanja</a>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>


<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/util.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/metode_pembayaran.php';

require_role('customer');

$cartItems = cart_items();
if (empty($cartItems)) {
    flash_set('global', 'Keranjang kosong.', 'warning');
    header('Location: ' . BASE_URL . 'customer/produk/index.php');
    exit;
}

$metodeList = metode_pembayaran_aktif();
if (empty($metodeList)) {
    flash_set('global', 'Tidak ada metode pembayaran aktif.', 'danger');
    header('Location: ' . BASE_URL . 'customer/produk/index.php');
    exit;
}

$total = 0;
foreach ($cartItems as $kode => $jumlah) {
    $stmt = db()->prepare('SELECT nama_produk, harga FROM produk WHERE kode_produk = ?');
    $stmt->execute([$kode]);
    $produk = $stmt->fetch();
    if ($produk) {
        $total += (int)$produk['harga'] * $jumlah;
    }
}

$title = 'Checkout Keranjang';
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
          <li class="breadcrumb-item active">Checkout</li>
        </ol>
      </nav>

      <div class="row">
        <div class="col-lg-8">
          <div class="card border-0 rounded-4 shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
              <h5 class="card-title mb-0">Keranjang Belanja (<?= count($cartItems) ?> item)</h5>
            </div>
            <div class="card-body">
              <?php foreach ($cartItems as $kode => $jumlah): ?>
                <?php
                  $stmt = db()->prepare('SELECT * FROM produk WHERE kode_produk = ?');
                  $stmt->execute([$kode]);
                  $produk = $stmt->fetch();
                ?>
                <?php if ($produk): ?>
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
                      <small class="text-secondary">Kode: <?= htmlspecialchars($kode) ?> | <?= $jumlah ?> x <?= rupiah((int)$produk['harga']) ?></small>
                    </div>
                    <div class="col-auto text-end">
                      <div class="fw-bold"><?= rupiah((int)$produk['harga'] * $jumlah) ?></div>
                    </div>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-header bg-success text-white">
              <h5 class="card-title mb-0">Metode Pembayaran</h5>
            </div>
            <div class="card-body">
              <?php include __DIR__ . '/../includes/partial_metode_checkout.php'; ?>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card border-0 rounded-4 shadow-sm sticky-top" style="top: 20px;">
            <div class="card-header bg-warning text-dark">
              <h5 class="card-title mb-0">Ringkasan</h5>
            </div>
            <div class="card-body">
              <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between">
                  <span>Total (<?= count($cartItems) ?> item)</span>
                  <span class="fw-bold fs-5"><?= rupiah($total) ?></span>
                </div>
              </div>
              <form method="post" action="<?= BASE_URL ?>customer/produk/buy.php" id="checkoutForm">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="checkout_cart" value="1">
                <input type="hidden" name="from" value="cart">
                <div class="alert alert-info small">
                  <strong>Penting:</strong> Pilih metode pembayaran, lalu klik checkout. Order akan pending konfirmasi admin.
                </div>
                <div class="d-grid">
                  <button type="submit" class="btn btn-success btn-lg">Checkout & Bayar</button>
                </div>
              </form>
              <div class="d-grid mt-2">
                <a href="<?= BASE_URL ?>customer/produk/index.php" class="btn btn-outline-secondary">Lanjut Belanja</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>


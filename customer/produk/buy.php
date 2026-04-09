<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/cart.php';
require_once __DIR__ . '/../../includes/util.php';

require_role('customer');

$checkout_cart = (string)($_POST['checkout_cart'] ?? '') === '1';
$from = (string)($_POST['from'] ?? '');
$kodePost = trim((string)($_POST['kode_produk'] ?? ''));

function redirect_produk_error(string $from, string $kode): void
{
    if ($from === 'detail' && $kode !== '') {
        header('Location: ' . BASE_URL . 'customer/produk/detail.php?kode=' . urlencode($kode));
    } else {
        header('Location: ' . BASE_URL . 'customer/produk/index.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'customer/produk/index.php');
    exit;
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash_set('global', 'CSRF token tidak valid.', 'danger');
    redirect_produk_error($from, $kodePost);
}

$userId = (int)(current_user()['id'] ?? 0);
$metodeId = (int)($_POST['metode_pembayaran_id'] ?? 0);

if ($userId <= 0 || $metodeId <= 0) {
    flash_set('global', 'Data tidak valid.', 'danger');
    header('Location: ' . BASE_URL . 'customer/produk/index.php');
    exit;
}

$pdo = db();
$successCount = 0;

try {
    $pdo->beginTransaction();

    $stMet = $pdo->prepare("SELECT id FROM metode_pembayaran WHERE id = ? AND aktif = 1");
    $stMet->execute([$metodeId]);
    if (!$stMet->fetch()) {
        throw new Exception('Metode pembayaran tidak valid atau tidak aktif.');
    }

    if ($checkout_cart) {
        // Process cart
        $cartItems = cart_items();
        if (empty($cartItems)) {
            throw new Exception('Keranjang kosong.');
        }

        foreach ($cartItems as $kode => $jumlah) {
            if ($jumlah <= 0) continue;

            $stmt = $pdo->prepare("SELECT harga, stok FROM produk WHERE kode_produk=? FOR UPDATE");
            $stmt->execute([$kode]);
            $produk = $stmt->fetch();

            if (!$produk || (int)$produk['stok'] < $jumlah) {
                throw new Exception("Stok tidak cukup untuk $kode.");
            }

            $harga = (int)$produk['harga'];
            $total = $harga * $jumlah;

            // Update stok
            $upd = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE kode_produk=?");
            $upd->execute([$jumlah, $kode]);

            // Insert pembelian
            $ins = $pdo->prepare("INSERT INTO pembelian (user_id, kode_produk, jumlah, total_bayar, metode_pembayaran_id, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $ins->execute([$userId, $kode, $jumlah, $total, $metodeId]);
            $successCount++;
        }

        clear_cart(); // Clear after success
    } else {
        // Single product (backward compat)
        $kode = $kodePost;
        $jumlah = (int)($_POST['jumlah'] ?? 0);

        if ($kode === '' || $jumlah <= 0) {
            throw new Exception('Data pembelian tidak valid.');
        }

        $stmt = $pdo->prepare("SELECT harga, stok FROM produk WHERE kode_produk=? FOR UPDATE");
        $stmt->execute([$kode]);
        $produk = $stmt->fetch();

        if (!$produk || (int)$produk['stok'] < $jumlah) {
            throw new Exception('Produk tidak ditemukan atau stok tidak cukup.');
        }

        $harga = (int)$produk['harga'];
        $total = $harga * $jumlah;

        $upd = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE kode_produk=?");
        $upd->execute([$jumlah, $kode]);

        $ins = $pdo->prepare("INSERT INTO pembelian (user_id, kode_produk, jumlah, total_bayar, metode_pembayaran_id, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $ins->execute([$userId, $kode, $jumlah, $total, $metodeId]);
        $successCount = 1;
    }

    $pdo->commit();
    $msg = $checkout_cart ? "Checkout $successCount item berhasil!" : 'Pembelian berhasil!';
    flash_set('global', $msg . ' Menunggu konfirmasi admin.', 'success');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('global', 'Error: ' . $e->getMessage(), 'danger');
}

header('Location: ' . BASE_URL . 'customer/pembelian/index.php');
exit;
?>


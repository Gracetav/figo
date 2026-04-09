<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/util.php';

require_role('admin');

$id = (int)($_POST['id_pembelian'] ?? 0);
$next_status = $_POST['status'] ?? '';

if ($id > 0 && in_array($next_status, ['pending', 'diproses', 'selesai'])) {
    $stmt = db()->prepare("UPDATE pembelian SET status = ? WHERE id_pembelian = ?");
    $stmt->execute([$next_status, $id]);
    
    if ($stmt->rowCount() === 1) {
        flash_set('global', 'Status berhasil diupdate ke ' . $next_status, 'success');
    } else {
        flash_set('global', 'Gagal update - transaksi tidak ditemukan atau status sama.', 'danger');
    }
} else {
    flash_set('global', 'Parameter tidak valid.', 'danger');
}

header('Location: ' . BASE_URL . 'admin/pembelian/index.php');
exit;

?>


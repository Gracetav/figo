<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/util.php';

/**
 * Jumlah item di cart (session-based)
 */
function cart_count(): int {
    return count(cart_items());
}

/**
 * Dapatkan semua items di cart
 * @return array<string, int> kode_produk => jumlah
 */
function cart_items(): array {
    if (!is_logged_in()) {
        return [];
    }
    return $_SESSION['cart'] ?? [];
}

/**
 * Tambah item ke cart
 */
function add_to_cart(string $kode_produk, int $jumlah = 1): bool {
    require_role('customer');
    if ($jumlah <= 0) return false;
    
    $items = cart_items();
    $items[$kode_produk] = ($items[$kode_produk] ?? 0) + $jumlah;
    
    // Cleanup zero qty
    foreach ($items as $k => $v) {
        if ($v <= 0) unset($items[$k]);
    }
    
    $_SESSION['cart'] = $items;
    return true;
}

/**
 * Hapus item dari cart
 */
function remove_from_cart(string $kode_produk): void {
    require_role('customer');
    $items = cart_items();
    unset($items[$kode_produk]);
    $_SESSION['cart'] = $items;
}

/**
 * Clear seluruh cart
 */
function clear_cart(): void {
    require_role('customer');
    unset($_SESSION['cart']);
}


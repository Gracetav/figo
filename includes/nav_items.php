<?php
declare(strict_types=1);

function nav_items_for_role(?string $role): array
{
    if ($role === 'admin') {
        return [
            ['label' => 'Dashboard', 'href' => BASE_URL . 'admin/index.php', 'match' => '/admin/index.php'],
            ['label' => 'Produk (CRUD)', 'href' => BASE_URL . 'admin/produk/index.php', 'match' => '/admin/produk'],
            ['label' => 'Kategori', 'href' => BASE_URL . 'admin/kategori/index.php', 'match' => '/admin/kategori'],
            ['label' => 'Brand', 'href' => BASE_URL . 'admin/brand/index.php', 'match' => '/admin/brand'],
            ['label' => 'Metode bayar', 'href' => BASE_URL . 'admin/metode/index.php', 'match' => '/admin/metode'],
            ['label' => 'Pengguna', 'href' => BASE_URL . 'admin/users/index.php', 'match' => '/admin/users'],
            ['label' => 'Konfirmasi Pembelian', 'href' => BASE_URL . 'admin/pembelian/index.php', 'match' => '/admin/pembelian'],
        ];
    }

    if ($role === 'customer') {
        return [
            ['label' => 'Dashboard', 'href' => BASE_URL . 'customer/index.php', 'match' => '/customer/index.php'],
            ['label' => 'Daftar Sparepart', 'href' => BASE_URL . 'customer/produk/index.php', 'match' => '/customer/produk'],
            ['label' => 'Status Pembelian', 'href' => BASE_URL . 'customer/pembelian/index.php', 'match' => '/customer/pembelian'],
        ];
    }

    return [];
}

function nav_active(string $match, string $path): string
{
    return str_contains($path, $match) ? 'active' : '';
}


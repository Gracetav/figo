<?php
declare(strict_types=1);

/**
 * @return list<string>
 */
function metode_pembayaran_kategori_sort(): array
{
    return [
        'transfer_bank',
        'e_wallet',
        'qris',
        'minimarket',
        'cod',
        'kartu_kredit',
        'lainnya',
    ];
}

/**
 * @return array<string, string>
 */
function metode_pembayaran_kategori_labels(): array
{
    return [
        'transfer_bank' => 'Transfer bank',
        'e_wallet' => 'E-wallet',
        'qris' => 'QRIS',
        'minimarket' => 'Minimarket & gerai',
        'cod' => 'Bayar di tempat',
        'kartu_kredit' => 'Kartu kredit / debit',
        'lainnya' => 'Lainnya',
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function metode_pembayaran_aktif(): array
{
    $stmt = db()->query("
      SELECT id, kode, nama_metode, kategori, keterangan, urutan
      FROM metode_pembayaran
      WHERE aktif = 1
      ORDER BY urutan ASC, id ASC
    ");
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * @param list<array<string, mixed>> $rows
 * @return array<string, array{label: string, items: list<array<string, mixed>>}>
 */
function metode_pembayaran_grouped(array $rows): array
{
    $labels = metode_pembayaran_kategori_labels();
    $out = [];
    foreach ($rows as $r) {
        $k = (string)($r['kategori'] ?? 'lainnya');
        if (!isset($out[$k])) {
            $out[$k] = [
                'label' => $labels[$k] ?? $k,
                'items' => [],
            ];
        }
        $out[$k]['items'][] = $r;
    }
    return $out;
}

/**
 * @return array{short: string, class: string}
 */
function metode_pembayaran_visual(string $kode, string $kategori): array
{
    $map = [
        'transfer_bca' => ['BCA', 'mp-pay-bca'],
        'transfer_mandiri' => ['M', 'mp-pay-mandiri'],
        'transfer_bni' => ['BNI', 'mp-pay-bni'],
        'ewallet_ovo' => ['OVO', 'mp-pay-ovo'],
        'ewallet_gopay' => ['GP', 'mp-pay-gopay'],
        'ewallet_dana' => ['D', 'mp-pay-dana'],
        'ewallet_shopeepay' => ['SP', 'mp-pay-spay'],
        'qris_umum' => ['QR', 'mp-pay-qris'],
        'retail_alfamart' => ['A', 'mp-pay-retail'],
        'retail_indomaret' => ['I', 'mp-pay-retail'],
        'cod' => ['COD', 'mp-pay-cod'],
        'kartu_ccdc' => ['CC', 'mp-pay-card'],
    ];
    if (isset($map[$kode])) {
        return ['short' => $map[$kode][0], 'class' => $map[$kode][1]];
    }
    $fallback = [
        'transfer_bank' => ['TRF', 'mp-pay-bank'],
        'e_wallet' => ['EW', 'mp-pay-ewallet'],
        'qris' => ['QR', 'mp-pay-qris'],
        'minimarket' => ['R', 'mp-pay-retail'],
        'cod' => ['COD', 'mp-pay-cod'],
        'kartu_kredit' => ['CC', 'mp-pay-card'],
        'lainnya' => ['$', 'mp-pay-other'],
    ];
    $c = $fallback[$kategori] ?? $fallback['lainnya'];

    return ['short' => $c[0], 'class' => $c[1]];
}

<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $metodeList */
/** @var int $selectedMetodeId */
/** @var string $inputName */

if (!isset($inputName) || $inputName === '') {
    $inputName = 'metode_pembayaran_id';
}
$selectedMetodeId = (int)($selectedMetodeId ?? 0);
$firstId = (int)($metodeList[0]['id'] ?? 0);
if ($selectedMetodeId <= 0) {
    $selectedMetodeId = $firstId;
}

$grouped = metode_pembayaran_grouped($metodeList);
$order = metode_pembayaran_kategori_sort();
?>
<div class="mp-pay-section">
  <div class="fw-semibold mb-2">Metode pembayaran</div>
  <?php if (!$metodeList): ?>
    <div class="alert alert-warning mb-0 small">Belum ada metode pembayaran aktif. Hubungi penjual.</div>
  <?php else: ?>
    <p class="text-secondary small mb-3 mb-md-4">Pilih salah satu — seperti di toko online pada umumnya.</p>
    <select name="<?= htmlspecialchars($inputName) ?>" class="form-select" required>
      <?php $shownCats = []; ?>
      <?php foreach ($order as $cat): ?>
        <?php if (empty($grouped[$cat]['items'])) {
            continue;
        } ?>
        <?php $shownCats[$cat] = true; ?>
        <?php $g = $grouped[$cat]; ?>
        <optgroup label="<?= htmlspecialchars($g['label']) ?>">
          <?php foreach ($g['items'] as $m): ?>
            <?php
              $mid = (int)$m['id'];
              $selected = $mid === $selectedMetodeId;
              $optionText = htmlspecialchars((string)$m['nama_metode']);
            ?>
            <option value="<?= $mid ?>" <?= $selected ? 'selected' : '' ?>>
              <?= $optionText ?>
            </option>
          <?php endforeach; ?>
        </optgroup>
      <?php endforeach; ?>
      <?php foreach ($grouped as $cat => $g): ?>
        <?php if (isset($shownCats[$cat]) || empty($g['items'])) {
            continue;
        } ?>
        <optgroup label="<?= htmlspecialchars($g['label']) ?>">
          <?php foreach ($g['items'] as $m): ?>
            <?php
              $mid = (int)$m['id'];
              $selected = $mid === $selectedMetodeId;
              $optionText = htmlspecialchars((string)$m['nama_metode']);
            ?>
            <option value="<?= $mid ?>" <?= $selected ? 'selected' : '' ?>>
              <?= $optionText ?>
            </option>
          <?php endforeach; ?>
        </optgroup>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>
</div>

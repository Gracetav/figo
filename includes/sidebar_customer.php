<?php
declare(strict_types=1);

require_once __DIR__ . '/nav_items.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
$items = nav_items_for_role('customer');
$sidebar_role_label = 'Area Customer';
?>
<div class="sidebar d-none d-lg-flex flex-column">
  <?php require_once __DIR__ . '/sidebar_brand.php'; ?>
  <nav class="nav nav-pills flex-column gap-1 flex-grow-1 px-2">
    <?php foreach ($items as $it): ?>
      <a class="nav-link <?= nav_active($it['match'], $path) ?>" href="<?= htmlspecialchars($it['href']) ?>">
        <?= htmlspecialchars($it['label']) ?>
      </a>
    <?php endforeach; ?>
    <hr class="border-white border-opacity-25 my-3">
    <a class="nav-link nav-link-logout" href="<?= BASE_URL ?>auth/logout.php">Keluar</a>
  </nav>
</div>

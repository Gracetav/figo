<?php
declare(strict_types=1);

require_once __DIR__ . '/nav_items.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
$role = current_user()['role'] ?? null;
$items = nav_items_for_role($role);
if ($role === 'customer') {
    require_once __DIR__ . '/cart.php';
}
?>
<nav class="navbar app-navbar navbar-expand-lg border-bottom sticky-top">
  <div class="container-fluid px-3 px-lg-4">
    <button class="btn btn-menu d-lg-none rounded-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasMenu" aria-controls="offcanvasMenu" aria-label="Buka menu">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M4 6h16M4 12h16M4 18h16"/>
      </svg>
    </button>
    <a class="navbar-brand d-flex align-items-center gap-2 ms-1 ms-lg-0" href="<?= BASE_URL ?>index.php">
      <span class="navbar-brand-icon rounded-3 d-inline-flex align-items-center justify-content-center" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M12 2L4 6v6c0 5 3.5 9.5 8 11 4.5-1.5 8-6 8-11V6l-8-4z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
        </svg>
      </span>
      <span class="fw-bold">Kelereng</span><span class="d-none d-sm-inline fw-semibold text-secondary">Sparepart</span>
    </a>
    <div class="ms-auto d-flex align-items-center gap-2 gap-md-3">
      <?php if (is_logged_in()): ?>
        <span class="badge app-role-badge rounded-pill d-none d-md-inline-flex align-items-center gap-1">
          <span class="text-uppercase small"><?= htmlspecialchars((string)$role) ?></span>
        </span>
        <span class="small text-secondary text-truncate d-none d-sm-inline" style="max-width: 10rem;" title="<?= htmlspecialchars(current_user()['username'] ?? '') ?>">
          <?= htmlspecialchars(current_user()['username'] ?? '') ?>
        </span>
        <a class="btn btn-sm btn-outline-secondary rounded-pill px-3" href="<?= BASE_URL ?>auth/logout.php">Keluar</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="offcanvas offcanvas-start app-offcanvas" tabindex="-1" id="offcanvasMenu" aria-labelledby="offcanvasMenuLabel">
  <div class="offcanvas-header border-bottom">
    <div>
      <div class="fw-bold" id="offcanvasMenuLabel">Kelereng Sparepart</div>
      <div class="small text-secondary"><?= $role ? htmlspecialchars((string)$role) : 'Guest' ?></div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body p-3">
    <div class="nav nav-pills flex-column gap-1">
      <?php foreach ($items as $it): ?>
        <a class="nav-link app-offcanvas-link <?= nav_active($it['match'], $path) ?>" href="<?= htmlspecialchars($it['href']) ?>">
          <?= htmlspecialchars($it['label']) ?>
        </a>
      <?php endforeach; ?>
      <hr class="my-3">
      <a class="nav-link text-danger" href="<?= BASE_URL ?>auth/logout.php">Keluar</a>
    </div>
  </div>
</div>

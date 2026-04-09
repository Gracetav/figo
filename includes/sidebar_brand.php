<?php
declare(strict_types=1);
/** @var string $sidebar_role_label */
?>
<div class="sidebar-brand mb-4 pb-3 border-bottom border-white border-opacity-10">
  <div class="d-flex align-items-center gap-3">
    <div class="sidebar-logo rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M12 2L4 6v6c0 5 3.5 9.5 8 11 4.5-1.5 8-6 8-11V6l-8-4z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
        <path d="M9 12l2 2 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>
    <div class="min-w-0">
      <div class="fw-bold text-white text-truncate">Kelereng</div>
      <div class="small text-white-50">Sparepart</div>
    </div>
  </div>
  <div class="small text-white-50 mt-3 ps-1"><?= htmlspecialchars($sidebar_role_label) ?></div>
</div>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/flash.php';

$user = current_user();
$flash = flash_get('global');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title ?? 'Sparepart Otomotif') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/app.css">
  <?= $extra_head ?? '' ?>
</head>
<body<?= !empty($body_class) ? ' class="' . htmlspecialchars((string)$body_class, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
<?php if ($flash): ?>
  <?php
    $flashType = $flash['type'] ?? 'success';
    if (!in_array($flashType, ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'], true)) {
        $flashType = 'success';
    }
  ?>
  <div id="globalFlash" class="global-flash position-fixed top-0 start-50 translate-middle-x mt-3 px-3 w-100" style="z-index: 1080; max-width: min(32rem, calc(100vw - 1.5rem)); pointer-events: none;">
    <div class="alert alert-<?= htmlspecialchars($flashType) ?> mb-0 shadow-sm border-0 py-2 px-3" role="alert" style="pointer-events: auto;">
      <?= htmlspecialchars($flash['message']) ?>
    </div>
  </div>
  <script>
    (function () {
      var el = document.getElementById('globalFlash');
      if (!el) return;
      setTimeout(function () {
        el.style.opacity = '0';
        setTimeout(function () { el.remove(); }, 320);
      }, 4200);
    })();
  </script>
<?php endif; ?>


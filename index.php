<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in()) {
    header('Location: ' . BASE_URL . 'auth/login.php');
    exit;
}

$user = current_user();
if (($user['role'] ?? '') === 'admin') {
    header('Location: ' . BASE_URL . 'admin/index.php');
    exit;
}

header('Location: ' . BASE_URL . 'customer/index.php');
exit;


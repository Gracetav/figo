<?php
declare(strict_types=1);

// Ubah sesuai konfigurasi MySQL kamu
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'kelereng_sparepart');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Base URL (otomatis) untuk folder project.
// Contoh di XAMPP: /kelereng-sparepart/
$__script = (string)($_SERVER['SCRIPT_NAME'] ?? '/');
$__parts = array_values(array_filter(explode('/', trim($__script, '/'))));
define('BASE_URL', isset($__parts[0]) ? ('/' . $__parts[0] . '/') : '/');
unset($__script, $__parts);


<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

function flash_set(string $key, string $message, string $type = 'success'): void
{
    $_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
}

function flash_get(string $key): ?array
{
    if (empty($_SESSION['flash'][$key])) {
        return null;
    }
    $val = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $val;
}


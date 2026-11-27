<?php
declare(strict_types=1);

// Router for PHP's built-in server: php -S 0.0.0.0:3000 -t public public/router.php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$publicRoot = realpath(__DIR__);
$file = realpath(__DIR__ . $path);

// Serve only real files inside public/. Never let a traversal path escape it.
if (
    $path !== '/'
    && $publicRoot !== false
    && $file !== false
    && is_file($file)
    && str_starts_with($file, $publicRoot . DIRECTORY_SEPARATOR)
) {
    return false;
}

require __DIR__ . '/index.php';

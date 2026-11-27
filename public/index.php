<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$router = require APP_PATH . '/routes.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = $_GET['r'] ?? '';
$path = is_string($path) ? $path : '';

if ($method === 'POST') {
    $csrfExempt = ['stripe/webhook'];
    if (!in_array($path, $csrfExempt, true)) {
        check_csrf();
    }
}

$router->dispatch($method, $path);

<?php
declare(strict_types=1);

if (defined('KVSPEED_BOOTSTRAPPED')) {
    return;
}
define('KVSPEED_BOOTSTRAPPED', true);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('VIEW_PATH', __DIR__ . '/views');
define('STORAGE_PATH', ROOT_PATH . '/storage');

require APP_PATH . '/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = APP_PATH . '/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$configFile = ROOT_PATH . '/config.php';
if (!is_file($configFile)) {
    setup_error('Create config.php before using the app — copy config.example.php and fill in your details.');
}

$config = require $configFile;
if (!is_array($config)) {
    setup_error('config.php did not return a configuration array.');
}

$config = array_replace_recursive(require APP_PATH . '/config-defaults.php', $config);
$GLOBALS['config'] = $config;

$timezone = (string) config('timezone', 'UTC');
if (in_array($timezone, timezone_identifiers_list(), true)) {
    date_default_timezone_set($timezone);
}

if (!is_dir(STORAGE_PATH)) {
    @mkdir(STORAGE_PATH, 0775, true);
}

error_reporting(E_ALL);
ini_set('display_errors', config('debug', false) ? '1' : '0');
ini_set('log_errors', '1');
if (is_dir(STORAGE_PATH) && is_writable(STORAGE_PATH)) {
    @ini_set('error_log', STORAGE_PATH . '/php-error.log');
}

if (!is_cli()) {
    ini_set('session.use_strict_mode', '1');
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $cookiePath = base_path();
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath !== '' ? $cookiePath : '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('kvspeed_session');
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

try {
    $db = new \App\Database(config('db'));
    $GLOBALS['db'] = $db;
} catch (\Throwable $error) {
    setup_error('The app could not connect to the database. Check the credentials in config.php.', $error);
}

try {
    \App\Seed::ensure($db);
} catch (\Throwable $error) {
    setup_error('The database is connected, but the tables are missing. Import database/schema.mysql.sql (or run php bin/install.php).', $error);
}

set_exception_handler(static function (\Throwable $error): void {
    error_log('[kvspeed] ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());

    if (is_cli()) {
        fwrite(STDERR, 'Error: ' . $error->getMessage() . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    $debug = (bool) config('debug', false);

    if ($debug) {
        echo '<!doctype html><meta charset="utf-8"><title>Error</title>';
        echo '<pre style="white-space:pre-wrap;padding:24px;background:#111;color:#f88;font:13px/1.5 monospace">';
        echo e((string) $error);
        echo '</pre>';
        exit;
    }

    try {
        view('errors/error', [
            'title'   => 'Something went wrong',
            'active'  => '',
            'code'    => 500,
            'message' => 'An unexpected error occurred. The details were logged for the site owner.',
        ], \App\Auth::check() ? 'layout' : 'layout-guest');
    } catch (\Throwable) {
        echo '<!doctype html><meta charset="utf-8"><title>Error</title><h1>Something went wrong</h1>';
    }
    exit;
});

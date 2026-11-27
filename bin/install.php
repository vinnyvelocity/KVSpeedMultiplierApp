<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This installer must be run from the command line.\n");
}

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEW_PATH', APP_PATH . '/views');
define('STORAGE_PATH', ROOT_PATH . '/storage');

require APP_PATH . '/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$configFile = ROOT_PATH . '/config.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "config.php not found.\nCopy config.example.php to config.php, fill in your database settings, then run this again.\n");
    exit(1);
}

$config = require $configFile;
if (!is_array($config)) {
    fwrite(STDERR, "config.php must return an array.\n");
    exit(1);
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

if (!\App\Crypto::configured()) {
    fwrite(STDERR, "Warning: app_key is empty or too short. Add a 64-character random key to config.php before saving API keys.\n");
}

$dbConfig = (array) config('db');
$driver = strtolower((string) ($dbConfig['driver'] ?? 'mysql'));

if ($driver !== 'sqlite') {
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;charset=utf8mb4',
            $dbConfig['host'] ?? 'localhost',
            (int) ($dbConfig['port'] ?? 3306)
        );
        $server = new PDO($dsn, (string) ($dbConfig['username'] ?? ''), (string) ($dbConfig['password'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $database = (string) ($dbConfig['database'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            throw new RuntimeException('The database name may only contain letters, numbers and underscores.');
        }
        $server->exec('CREATE DATABASE IF NOT EXISTS `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        echo "Database `{$database}` is ready.\n";
    } catch (Throwable $error) {
        echo "Could not create the database automatically: " . $error->getMessage() . "\n";
        echo "Continuing — the database must already exist and the user must have permission to use it.\n";
    }
}

try {
    $db = new \App\Database($dbConfig);
    \App\Schema::install($db);
    \App\Seed::ensure($db);
} catch (Throwable $error) {
    fwrite(STDERR, "Install failed: " . $error->getMessage() . "\n");
    fwrite(STDERR, "Check your config.php database settings and that the database user can create tables.\n");
    exit(1);
}

echo "Schema installed and defaults seeded.\n";
echo "Default prompt presets and " . count((require APP_PATH . '/data/defaults.php')['feeds']) . " curated feeds were added.\n";
echo "\nNext steps:\n";
echo "1. Point your web server at the /public folder (recommended), or rely on the included root .htaccess.\n";
echo "2. Open the app and create the first account — it automatically becomes the administrator.\n";
echo "3. Add your OpenRouter API key under Settings → AI & models.\n";
echo "4. Schedule feed refreshes: php " . ROOT_PATH . "/cron/fetch_feeds.php (hourly is plenty).\n";

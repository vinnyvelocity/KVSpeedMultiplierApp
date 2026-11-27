<?php
declare(strict_types=1);

/**
 * Small global helper layer used by controllers and views.
 */

function config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['config'] ?? [];

    if ($key === null) {
        return $config;
    }

    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function db(): \App\Database
{
    return $GLOBALS['db'];
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_cli(): bool
{
    return PHP_SAPI === 'cli';
}

/**
 * Path from the web root to the folder containing index.php ('' when at the root).
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($script), '/');
    return $base = ($dir === '.' ? '' : $dir);
}

function url(string $route = '', array $params = []): string
{
    $entry = base_path() . '/index.php';
    if ($route === '') {
        return $entry . ($params ? '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '');
    }
    $query = array_merge(['r' => $route], $params);
    return $entry . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function absolute_url(string $route = '', array $params = []): string
{
    $base = trim((string) config('app_url', ''));

    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = $scheme . '://' . $host . base_path();
    }

    $base = rtrim($base, '/');
    $entry = str_ends_with($base, '.php') ? $base : $base . '/index.php';
    if ($route === '') {
        return $entry;
    }
    return $entry . '?' . http_build_query(array_merge(['r' => $route], $params), '', '&', PHP_QUERY_RFC3986);
}

function asset(string $path): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function redirect_to(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function view(string $name, array $data = [], string $layout = 'layout'): void
{
    if (!is_file(VIEW_PATH . '/' . $name . '.php')) {
        http_response_code(500);
        exit('View not found: ' . e($name));
    }

    extract($data, EXTR_SKIP);

    ob_start();
    require VIEW_PATH . '/' . $name . '.php';
    $content = (string) ob_get_clean();

    require VIEW_PATH . '/' . $layout . '.php';
}

function partial(string $name, array $data = []): void
{
    $file = VIEW_PATH . '/partials/' . $name . '.php';
    if (!is_file($file)) {
        $file = VIEW_PATH . '/' . $name . '.php';
    }
    if (!is_file($file)) {
        return;
    }
    extract($data, EXTR_SKIP);
    require $file;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($messages) ? $messages : [];
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        abort(419, 'Your session expired before the form was submitted. Go back, refresh the page, and try again.');
    }
}

function auth_user(): ?array
{
    return \App\Auth::user();
}

function require_login(): array
{
    if (!\App\Auth::check()) {
        flash('info', 'Sign in to continue.');
        redirect('login');
    }
    return \App\Auth::user();
}

function member_active(?array $user = null): bool
{
    if (!(bool) config('membership.required', false)) {
        return true;
    }
    $user ??= \App\Auth::user();
    if (!$user) {
        return false;
    }
    return (int) ($user['is_admin'] ?? 0) === 1
        || in_array($user['membership_status'] ?? '', ['active', 'trialing'], true);
}

function require_member(): array
{
    $user = require_login();
    if (!member_active($user)) {
        flash('info', 'That area is part of ' . config('membership.plan_name', 'the membership') . '. Pick a plan to keep going.');
        redirect('billing');
    }
    return $user;
}

function is_admin(): bool
{
    $user = auth_user();
    return $user !== null && (int) ($user['is_admin'] ?? 0) === 1;
}

function require_admin(): array
{
    $user = require_login();
    if ((int) ($user['is_admin'] ?? 0) !== 1) {
        abort(403, 'This area is limited to the workspace administrator.');
    }
    return $user;
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [
        403 => 'Access denied',
        404 => 'Page not found',
        419 => 'Session expired',
        500 => 'Something went wrong',
    ];
    $title = $titles[$code] ?? 'Error';
    $layout = \App\Auth::check() ? 'layout' : 'layout-guest';

    if (is_file(VIEW_PATH . '/errors/error.php')) {
        view('errors/error', [
            'title' => $title,
            'active' => '',
            'code' => $code,
            'message' => $message,
        ], $layout);
    } else {
        echo '<!doctype html><meta charset="utf-8"><title>' . e($title) . '</title>'
            . '<h1>' . e($title) . '</h1><p>' . e($message) . '</p>';
    }
    exit;
}

/**
 * Friendly first-run failure page. Never prints credentials.
 */
function setup_error(string $message, ?\Throwable $error = null): never
{
    $debug = (bool) config('debug', false);
    $detail = ($debug && $error) ? $error->getMessage() : '';

    if (is_cli()) {
        fwrite(STDERR, "Setup required: {$message}\n" . ($detail ? "Detail: {$detail}\n" : ''));
        exit(1);
    }

    http_response_code(500);
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup required · KVSpeed Multiplier</title>
<style>
  :root { color-scheme: dark; }
  body { margin:0; min-height:100vh; display:grid; place-items:center; background:#0a0c0f; color:#e9edf1;
         font:15px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; padding:32px; }
  .card { max-width:640px; width:100%; background:#12161b; border:1px solid #232a32; border-radius:18px; padding:32px; }
  .badge { display:inline-block; background:#c8f95f; color:#0a0c0f; font-weight:800; font-size:12px;
           letter-spacing:.12em; padding:6px 10px; border-radius:8px; }
  h1 { font-size:26px; letter-spacing:-.02em; margin:20px 0 8px; }
  p { color:#a7b0ba; margin:0 0 18px; }
  ol { margin:0 0 22px; padding-left:20px; color:#d6dce3; }
  li { margin:8px 0; }
  code { background:#0c0f13; border:1px solid #29313a; border-radius:6px; padding:2px 6px; font-size:13px; color:#d9ff6b; }
  .detail { margin-top:18px; padding:12px 14px; border-radius:10px; background:#1b1113; border:1px solid #4a2529;
            color:#ffb4b4; font-family:ui-monospace, Menlo, Consolas, monospace; font-size:12.5px; white-space:pre-wrap; }
  a { color:#d9ff6b; }
</style>
</head>
<body>
<main class="card">
  <span class="badge">KVSPEED</span>
  <h1>Almost there — setup is not finished</h1>
  <p><?= e($message) ?></p>
  <ol>
    <li>Copy <code>config.example.php</code> to <code>config.php</code> and fill in your database credentials plus a random <code>app_key</code>.</li>
    <li>Create the database, then import <code>database/schema.mysql.sql</code> — or run <code>php bin/install.php</code> from the project folder.</li>
    <li>Make the <code>storage/</code> folder writable by PHP (chmod 775 is usually enough).</li>
  </ol>
  <p>Full instructions live in <a href="https://github.com/vinnyvelocity/KVSpeedMultiplierApp#install">the README</a>.</p>
  <?php if ($detail !== ''): ?><div class="detail"><?= e($detail) ?></div><?php endif; ?>
</main>
</body>
</html><?php
    exit;
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '—';
    }
    $diff = time() - $ts;

    if ($diff < 0) {
        return $diff > -86400 ? 'just now' : fmt_date($datetime);
    }
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return (string) floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return (string) floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return (string) floor($diff / 86400) . 'd ago';
    }
    return $diff > 15552000 ? fmt_date($datetime, 'M j, Y') : fmt_date($datetime, 'M j');
}

function fmt_date(?string $datetime, string $format = 'M j, Y'): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts === false ? '—' : date($format, $ts);
}

function money(float $amount): string
{
    if ($amount <= 0) {
        return '$0.00';
    }
    return '$' . number_format($amount, $amount < 1 ? 4 : 2);
}

function price_per_million(float|string|null $perToken): string
{
    $value = (float) ($perToken ?? 0);
    if ($value < 0) {
        return 'Variable';
    }
    if ($value === 0.0) {
        return 'Free';
    }
    $perMillion = $value * 1_000_000;
    if ($perMillion < 0.01) {
        return '<$0.01';
    }
    return '$' . number_format($perMillion, 2);
}

function context_label(int|string|null $tokens): string
{
    $n = (int) ($tokens ?? 0);
    if ($n >= 1_000_000) {
        return rtrim(rtrim(number_format($n / 1_000_000, 1), '0'), '.') . 'M';
    }
    if ($n >= 1000) {
        return rtrim(rtrim(number_format($n / 1000, 3), '0'), '.') . 'K';
    }
    return (string) $n;
}

function str_limit(?string $text, int $limit = 140): string
{
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text) ?? '');
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $initials !== '' ? $initials : 'K';
}

function first_name(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return $parts[0] ?? $name;
}

function profile_categories(): array
{
    return [
        'skill'    => 'Skill',
        'project'  => 'Project',
        'business' => 'Business',
        'content'  => 'Content & audience',
        'health'   => 'Health & energy',
        'other'    => 'Other',
    ];
}

function profile_statuses(): array
{
    return [
        'active' => 'Active',
        'paused' => 'Paused',
        'done'   => 'Completed',
    ];
}

function feed_categories(): array
{
    return ['Automation', 'AI & Breakthroughs', 'Productivity', 'Builder Signals'];
}

function chip_class(string $status): string
{
    return match ($status) {
        'active', 'done' => $status === 'active' ? 'chip--lime' : 'chip--blue',
        'paused', 'past_due', 'incomplete' => 'chip--amber',
        'canceled', 'inactive', 'unpaid' => 'chip--muted',
        'trialing' => 'chip--blue',
        default => 'chip--muted',
    };
}

function membership_label(string $status): string
{
    return match ($status) {
        'active' => 'Member',
        'trialing' => 'Trial',
        'past_due' => 'Payment due',
        'canceled' => 'Cancelled',
        'paused' => 'Paused',
        default => 'Free access',
    };
}

function ai_quota(?array $user = null): array
{
    $user ??= auth_user();
    $limit = max(1, (int) config('ai.max_requests_per_day', 30));
    $used = 0;
    if ($user && ($user['ai_calls_date'] ?? null) === date('Y-m-d')) {
        $used = (int) ($user['ai_calls_count'] ?? 0);
    }
    return [
        'limit'     => $limit,
        'used'      => $used,
        'remaining' => max(0, $limit - $used),
    ];
}

function ai_key_source(?array $user = null): string
{
    $user ??= auth_user();
    if ($user && !empty($user['api_key_enc']) && \App\Crypto::decrypt($user['api_key_enc']) !== null) {
        return 'user';
    }
    return trim((string) config('openrouter.api_key', '')) !== '' ? 'site' : 'none';
}

function humanize_url(string $url): string
{
    $host = parse_url($url, PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        return $url;
    }
    return preg_replace('/^www\./', '', $host) ?? $host;
}

function cost_display(float|string|null $cost): string
{
    // $0.00 rather than “Free”: router models can have variable prices and
    // a zero estimate does not always mean the request was free.
    return money((float) ($cost ?? 0));
}

function icon(string $name): string
{
    static $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.8"/><rect x="14" y="3" width="7" height="7" rx="1.8"/><rect x="3" y="14" width="7" height="7" rx="1.8"/><rect x="14" y="14" width="7" height="7" rx="1.8"/>',
        'bolt' => '<path d="M13 2 4.5 13.5H11l-1 8.5L19.5 10H13z"/>',
        'newspaper' => '<path d="M4 5h13v14H4z"/><path d="M17 8h3v9a2 2 0 0 1-2 2h-1"/><path d="M7 9h7M7 13h7M7 17h4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'sparkles' => '<path d="m12 3 1.7 5.3L19 10l-5.3 1.7L12 17l-1.7-5.3L5 10l5.3-1.7z"/><path d="m19 15 .8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5M11 18l-6-6 6-6"/>',
        'arrow-up-right' => '<path d="M7 17 17 7M7 7h10v10"/>',
        'external' => '<path d="M14 4h6v6"/><path d="M20 4l-8 8"/><path d="M20 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h5"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/>',
        'trash' => '<path d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M6 7l1 13a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-13"/>',
        'edit' => '<path d="M4 20h4L20 8a2.8 2.8 0 0 0-4-4L4 16z"/><path d="m14 6 4 4"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 19h16"/>',
        'refresh' => '<path d="M20 11a8 8 0 1 0-2.3 6.7"/><path d="M20 4v7h-7"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12 20 3M16 7l3 3M14 9l2 2"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'logout' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="m10 17 5-5-5-5M15 12H3"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'layers' => '<path d="M12 3 3 8l9 5 9-5z"/><path d="m3 13 9 5 9-5"/>',
        'check' => '<path d="M4 12l5 5L20 6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'play' => '<path d="M8 5l11 7-11 7z"/>',
        'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
        'alert' => '<path d="M12 4 2 21h20z"/><path d="M12 9v5M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'gauge' => '<path d="M4 17a8 8 0 1 1 16 0"/><path d="m12 13 4-4"/><circle cx="12" cy="17" r="1"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18"/>',
        'heart' => '<path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 0 0-7.1 7.1L12 21l8.8-8.3a5 5 0 0 0 0-7.1z"/>',
        'wand' => '<path d="m4 20 10-10M14 4l1 3 3 1-3 1-1 3-1-3-3-1 3-1z"/><path d="m19 12 .7 2.1L22 15l-2.3.9L19 18l-.7-2.1L16 15l2.3-.9z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'eye' => '<path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="2.5"/>',
        'filter' => '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v7c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12v7c0 1.7 3.6 3 8 3s8-1.3 8-3v-7"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 3 2.5 15 0 18M12 3c-2.5 3-2.5 15 0 18"/>',
    ];

    $paths = $icons[$name] ?? $icons['bolt'];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
}

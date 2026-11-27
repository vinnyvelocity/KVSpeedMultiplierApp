<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'KVSpeed Multiplier') ?> · <?= e(config('app_name')) ?></title>
    <meta name="description" content="KVSpeed turns skills, projects, and businesses into focused AI speed plans, then feeds you the automation breakthroughs worth acting on.">
    <meta name="theme-color" content="#0a0c0f">
    <link rel="icon" href="<?= asset('assets/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
</head>
<body class="public">
<header class="site-nav">
    <div class="site-nav-inner">
        <a class="brand" href="<?= url('') ?>">
            <span class="brand-mark">KV</span>
            <span class="brand-type"><strong>KVSpeed</strong><small>MULTIPLIER</small></span>
        </a>
        <nav class="site-links" aria-label="Site navigation">
            <a href="#how">How it works</a>
            <a href="#features">Features</a>
            <a href="#newsroom">Newsroom</a>
            <a href="#hosting">Hosting</a>
        </nav>
        <div class="site-actions">
            <a class="btn btn--ghost btn--small" href="<?= url('login') ?>">Sign in</a>
            <a class="btn btn--primary btn--small" href="<?= url('register') ?>">Start free</a>
        </div>
    </div>
</header>

<?= $content ?>

<footer class="site-foot">
    <div class="site-foot-inner">
        <a class="brand brand--small" href="<?= url('') ?>">
            <span class="brand-mark">KV</span>
            <span class="brand-type"><strong>KVSpeed</strong><small>MULTIPLIER</small></span>
        </a>
        <p>Your keys, your models, your data. No lock-in.</p>
        <div class="site-foot-links">
            <a href="<?= url('login') ?>">Sign in</a>
            <a href="<?= url('register') ?>">Create account</a>
        </div>
    </div>
</footer>

<script src="<?= asset('assets/app.js') ?>" defer></script>
</body>
</html>

<?php $user = auth_user(); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> · <?= e(config('app_name')) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#0a0c0f">
    <link rel="icon" href="<?= asset('assets/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
</head>
<body class="guest">
<div class="guest-shell">
    <a class="brand brand--guest" href="<?= url('') ?>">
        <span class="brand-mark">KV</span>
        <span class="brand-type"><strong>KVSpeed</strong><small>MULTIPLIER</small></span>
    </a>

    <div class="auth-card">
        <?php partial('flashes', ['messages' => flashes()]); ?>
        <?= $content ?>
    </div>

    <p class="guest-foot">For people who would rather multiply than grind.</p>
</div>
<script src="<?= asset('assets/app.js') ?>" defer></script>
</body>
</html>

<?php
$user = auth_user();
$active = $active ?? '';
$membershipStatus = (string) ($user['membership_status'] ?? 'inactive');
$navItems = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard'],
    'profiles'  => ['label' => 'Speed profiles', 'icon' => 'bolt', 'route' => 'profiles'],
    'news'      => ['label' => 'Newsroom', 'icon' => 'newspaper', 'route' => 'news'],
    'settings'  => ['label' => 'Settings', 'icon' => 'settings', 'route' => 'settings'],
    'billing'   => ['label' => 'Membership', 'icon' => 'card', 'route' => 'billing'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Workspace') ?> · <?= e(config('app_name')) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#0a0c0f">
    <link rel="icon" href="<?= asset('assets/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
</head>
<body class="app">
<a class="skip-link" href="#main">Skip to content</a>
<input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true">

<div class="shell">
    <aside class="sidebar">
        <div class="sidebar-head">
            <a class="brand" href="<?= url('dashboard') ?>">
                <span class="brand-mark">KV</span>
                <span class="brand-type"><strong>KVSpeed</strong><small>MULTIPLIER</small></span>
            </a>
            <label for="nav-toggle" class="nav-close" aria-label="Close navigation"><?= icon('close') ?></label>
        </div>

        <nav class="nav" aria-label="Main navigation">
            <p class="nav-label">Workspace</p>
            <?php foreach ($navItems as $key => $item): ?>
                <a class="nav-link <?= $active === $key ? 'is-active' : '' ?>" href="<?= url($item['route']) ?>">
                    <?= icon($item['icon']) ?><span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-foot">
            <a class="user-card" href="<?= url('settings', ['tab' => 'account']) ?>">
                <span class="avatar"><?= e(initials((string) $user['name'])) ?></span>
                <span class="user-meta">
                    <strong><?= e($user['name']) ?></strong>
                    <small><?= e($user['email']) ?></small>
                </span>
            </a>
            <div class="sidebar-actions">
                <span class="chip <?= member_active($user) ? 'chip--lime' : 'chip--amber' ?>">
                    <?= e(membership_label($membershipStatus)) ?>
                </span>
                <form method="post" action="<?= url('logout') ?>">
                    <?= csrf_field() ?>
                    <button class="icon-btn" type="submit" title="Sign out" aria-label="Sign out"><?= icon('logout') ?></button>
                </form>
            </div>
        </div>
    </aside>

    <label for="nav-toggle" class="nav-overlay" aria-hidden="true"></label>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <label for="nav-toggle" class="icon-btn menu-btn" aria-label="Open navigation"><?= icon('menu') ?></label>
                <span class="topbar-eyebrow"><?= e(config('app_name')) ?></span>
            </div>
            <div class="topbar-right">
                <span class="topbar-date"><?= date('D · M j') ?></span>
                <?php if (config('membership.required')): ?>
                    <a class="chip <?= member_active($user) ? 'chip--lime' : 'chip--amber' ?>" href="<?= url('billing') ?>">
                        <?= e(member_active($user) ? membership_label($membershipStatus) : 'Upgrade') ?>
                    </a>
                <?php else: ?>
                    <span class="chip chip--lime">All access</span>
                <?php endif; ?>
            </div>
        </header>

        <main id="main" class="content">
            <?php partial('flashes', ['messages' => flashes()]); ?>
            <?= $content ?>
        </main>

        <footer class="app-footer">
            <span><?= e(config('app_name')) ?></span>
            <span>Your speed, compounded.</span>
        </footer>
    </div>
</div>

<script src="<?= asset('assets/app.js') ?>" defer></script>
</body>
</html>

<?php
$tabs = [
    'ai'      => ['label' => 'AI & models', 'icon' => 'sparkles'],
    'presets' => ['label' => 'Prompt presets', 'icon' => 'wand'],
    'news'    => ['label' => 'News feeds', 'icon' => 'newspaper'],
    'account' => ['label' => 'Account', 'icon' => 'user'],
];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Settings</p>
        <h1>Make the workspace yours.</h1>
        <p class="page-sub">Connect a model, shape your prompts, and keep the newsroom pointed at things that matter.</p>
    </div>
    <?php if ((int) ($user['is_admin'] ?? 0) === 1): ?>
        <span class="chip chip--lime">Workspace admin</span>
    <?php endif; ?>
</div>

<nav class="tabs" aria-label="Settings sections">
    <?php foreach ($tabs as $key => $tabInfo): ?>
        <?php if ($key === 'news' && !is_admin()) { continue; } ?>
        <a class="tab <?= $tab === $key ? 'is-active' : '' ?>" href="<?= url('settings', ['tab' => $key]) ?>">
            <?= icon($tabInfo['icon']) ?><span><?= e($tabInfo['label']) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'ai'): ?>
    <?php partial('settings/ai', get_defined_vars()); ?>
<?php elseif ($tab === 'presets'): ?>
    <?php partial('settings/presets', get_defined_vars()); ?>
<?php elseif ($tab === 'news'): ?>
    <?php partial('settings/news', get_defined_vars()); ?>
<?php elseif ($tab === 'account'): ?>
    <?php partial('settings/account', get_defined_vars()); ?>
<?php endif; ?>

<section class="error-page">
    <p class="eyebrow"><?= e((string) ($code ?? 500)) ?></p>
    <h1><?= e($title ?? 'Something went wrong') ?></h1>
    <p class="page-sub"><?= e($message ?: 'Try heading back to your workspace.') ?></p>
    <div class="error-actions">
        <?php if (auth_user()): ?>
            <a class="btn btn--primary" href="<?= url('dashboard') ?>"><?= icon('arrow-left') ?> Back to dashboard</a>
            <a class="btn btn--ghost" href="<?= url('profiles') ?>">Speed profiles</a>
        <?php else: ?>
            <a class="btn btn--primary" href="<?= url('login') ?>">Sign in</a>
            <a class="btn btn--ghost" href="<?= url('') ?>">Back to home</a>
        <?php endif; ?>
    </div>
</section>

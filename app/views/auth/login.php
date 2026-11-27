<div class="auth-head">
    <p class="eyebrow">Welcome back</p>
    <h1>Sign in to your workspace</h1>
    <p class="page-sub">Pick up where you left off and put another plan in motion.</p>
</div>

<?php if (!empty($error)): ?>
    <div class="form-error"><?= icon('alert') ?><span><?= e($error) ?></span></div>
<?php endif; ?>

<form method="post" action="<?= url('login') ?>" class="auth-form">
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email ?? '') ?>" autocomplete="email" required autofocus>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn--primary btn--block" type="submit"><?= icon('arrow-right') ?> Sign in</button>
</form>

<p class="auth-switch">New here? <a href="<?= url('register') ?>">Create your workspace</a></p>

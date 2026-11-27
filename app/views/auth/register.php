<div class="auth-head">
    <p class="eyebrow">Start free</p>
    <h1>Create your workspace</h1>
    <p class="page-sub">One account, all your speed profiles. The first account becomes the workspace admin.</p>
</div>

<?php if (!empty($error)): ?>
    <div class="form-error"><?= icon('alert') ?><span><?= e($error) ?></span></div>
<?php endif; ?>

<form method="post" action="<?= url('register') ?>" class="auth-form">
    <?= csrf_field() ?>
    <div class="field">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="<?= e($name ?? '') ?>" autocomplete="name" required autofocus>
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email ?? '') ?>" autocomplete="email" required>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
        <span class="hint">At least 8 characters.</span>
    </div>
    <button class="btn btn--primary btn--block" type="submit"><?= icon('sparkles') ?> Create workspace</button>
</form>

<p class="auth-switch">Already have an account? <a href="<?= url('login') ?>">Sign in</a></p>

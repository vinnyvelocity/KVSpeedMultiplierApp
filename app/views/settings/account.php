<div class="settings-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Account details</h2>
                <p class="panel-sub">Used for sign-in and workspace admin.</p>
            </div>
            <span class="avatar avatar--large"><?= e(initials((string) $user['name'])) ?></span>
        </div>

        <form method="post" action="<?= url('settings/account') ?>" class="settings-form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="account-name">Name</label>
                <input type="text" id="account-name" name="name" value="<?= e($user['name']) ?>" maxlength="120" required>
            </div>
            <div class="field">
                <label for="account-email">Email</label>
                <input type="email" id="account-email" name="email" value="<?= e($user['email']) ?>" required>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save details</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Password</h2>
                <p class="panel-sub">Changing it signs nothing out — but update other devices when you can.</p>
            </div>
        </div>

        <form method="post" action="<?= url('settings/password') ?>" class="settings-form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="new_password">New password</label>
                    <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm</label>
                    <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" required>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn--ghost" type="submit"><?= icon('lock') ?> Update password</button>
            </div>
        </form>
    </section>
</div>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Membership</h2>
            <p class="panel-sub">One plan, one price, cancel whenever.</p>
        </div>
        <span class="chip <?= member_active($user) ? 'chip--lime' : 'chip--amber' ?>"><?= e(membership_label((string) $user['membership_status'])) ?></span>
    </div>
    <div class="membership-row">
        <div>
            <strong><?= e(config('membership.plan_name')) ?></strong>
            <p class="rail-text"><?= e(config('membership.price_label')) ?> · <?= (bool) config('membership.required') ? 'Membership is required to use the workspace.' : 'Membership gating is currently off — everyone has access.' ?></p>
        </div>
        <a class="btn btn--ghost" href="<?= url('billing') ?>"><?= icon('card') ?> Membership &amp; billing</a>
    </div>

    <?php if ((int) ($user['is_admin'] ?? 0) === 1): ?>
        <div class="panel-note">
            <?= icon('shield') ?>
            <p>You are the workspace admin. Admins keep access even when membership gating is on.</p>
        </div>
    <?php endif; ?>
</section>

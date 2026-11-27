<?php
$isActive = member_active($user);
$status = (string) ($user['membership_status'] ?? 'inactive');
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Membership</p>
        <h1><?= e(config('membership.plan_name')) ?>.</h1>
        <p class="page-sub">One recurring plan for the whole workspace. Stripe handles checkout, renewals and cancellations.</p>
    </div>
    <span class="chip <?= $isActive ? 'chip--lime' : 'chip--amber' ?>"><?= e(membership_label($status)) ?></span>
</div>

<?php if (!$gatingRequired): ?>
    <div class="banner">
        <span class="banner-icon"><?= icon('info') ?></span>
        <div class="banner-text">
            <strong>Membership gating is off.</strong>
            <p>Everyone with an account can use the workspace. Once Stripe is configured, set <code>membership.required</code> to <code>true</code> in <code>config.php</code> to enforce the plan.</p>
        </div>
    </div>
<?php endif; ?>

<div class="split split--billing">
    <section class="panel plan-card">
        <p class="eyebrow">The plan</p>
        <h2><?= e(config('membership.plan_name')) ?></h2>
        <p class="plan-price"><?= e(config('membership.price_label')) ?></p>
        <p class="rail-text">Built for one person who wants leverage, not another subscription graveyard.</p>

        <ul class="plan-features">
            <li><?= icon('check') ?> Unlimited speed profiles</li>
            <li><?= icon('check') ?> AI speed plans with your own OpenRouter models</li>
            <li><?= icon('check') ?> Curated automation newsroom and profile matches</li>
            <li><?= icon('check') ?> Custom prompt preset library</li>
            <li><?= icon('check') ?> Saved plans, exports and cost tracking</li>
        </ul>

        <?php if ($isActive): ?>
            <?php if (!empty($user['stripe_customer_id'])): ?>
                <form method="post" action="<?= url('billing/portal') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn--primary btn--block" type="submit" data-busy-label="Opening Stripe…"><?= icon('external') ?> Manage subscription</button>
                </form>
            <?php else: ?>
                <div class="panel-note">
                    <?= icon('check') ?>
                    <p>This account has access<?= (int) ($user['is_admin'] ?? 0) === 1 ? ' as the workspace admin' : '' ?>. No Stripe subscription is linked.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <form method="post" action="<?= url('billing/checkout') ?>">
                <?= csrf_field() ?>
                <button class="btn btn--primary btn--block" type="submit" data-busy-label="Opening checkout…" <?= $stripeEnabled ? '' : 'disabled' ?>>
                    <?= icon('card') ?> <?= $stripeEnabled ? 'Start membership' : 'Stripe not configured yet' ?>
                </button>
            </form>
            <?php if (!$stripeEnabled): ?>
                <p class="hint center">Add your Stripe keys below to turn checkout on.</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <div class="billing-side">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Subscription</h2>
                    <p class="panel-sub">Status synced from Stripe webhooks.</p>
                </div>
            </div>
            <dl class="stat-list">
                <div><dt>Status</dt><dd><span class="chip <?= e(chip_class($status)) ?> chip--tiny"><?= e(membership_label($status)) ?></span></dd></div>
                <div><dt>Plan</dt><dd><?= e(config('membership.plan_name')) ?></dd></div>
                <div><dt>Renews</dt><dd><?= !empty($user['current_period_end']) ? e(fmt_date((string) $user['current_period_end'], 'M j, Y')) : '—' ?></dd></div>
                <div><dt>Customer</dt><dd class="mono"><?= !empty($user['stripe_customer_id']) ? e(str_limit((string) $user['stripe_customer_id'], 22)) : 'Not linked' ?></dd></div>
            </dl>
            <?php if (!empty($user['stripe_subscription_id'])): ?>
                <p class="rail-label">Subscription ID</p>
                <p class="mono muted small"><?= e($user['stripe_subscription_id']) ?></p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Stripe setup</h2>
                    <p class="panel-sub"><?= $stripeEnabled ? 'Checkout is configured.' : 'A few steps to turn on billing.' ?></p>
                </div>
                <span class="status-pill <?= $stripeEnabled ? 'is-on' : 'is-off' ?>"><span class="status-dot"></span><?= $stripeEnabled ? 'Ready' : 'Not configured' ?></span>
            </div>

            <ol class="setup-list">
                <li>Create a recurring <strong>Price</strong> in Stripe and add its ID as <code>stripe.price_id</code>.</li>
                <li>Add <code>stripe.secret</code> (and optionally <code>stripe.publishable</code>) in <code>config.php</code>.</li>
                <li>Add a webhook endpoint pointing to the URL below.</li>
                <li>Copy the signing secret into <code>stripe.webhook_secret</code>.</li>
                <li>Set <code>membership.required</code> to <code>true</code> when you are ready to gate access.</li>
            </ol>

            <p class="rail-label">Webhook endpoint</p>
            <div class="code-row">
                <code id="webhook-url"><?= e($webhookUrl) ?></code>
                <button type="button" class="btn btn--ghost btn--tiny" data-copy="#webhook-url" data-label="Copy"><?= icon('copy') ?> Copy</button>
            </div>
            <p class="hint">Events: <span class="mono">checkout.session.completed</span>, <span class="mono">customer.subscription.*</span>, <span class="mono">invoice.payment_failed</span>, <span class="mono">invoice.paid</span>.</p>

            <div class="panel-note <?= $webhookConfigured ? '' : 'panel-note--warn' ?>">
                <?= icon($webhookConfigured ? 'shield' : 'alert') ?>
                <p><?= $webhookConfigured ? 'Webhook signature verification is on.' : 'Add a webhook signing secret to keep subscription status in sync automatically.' ?></p>
            </div>
        </section>
    </div>
</div>

<div class="page-head">
    <div>
        <p class="eyebrow">Workspace</p>
        <h1><?= e($greeting) ?>, <?= e(first_name((string) $user['name'])) ?>.</h1>
        <p class="page-sub"><?= date('l, F j') ?> — here is where your speed stands.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--primary" href="<?= url('profiles/new') ?>"><?= icon('plus') ?> New profile</a>
    </div>
</div>

<?php if ($keySource === 'none'): ?>
    <div class="banner">
        <span class="banner-icon"><?= icon('key') ?></span>
        <div class="banner-text">
            <strong>Connect OpenRouter to turn profiles into plans.</strong>
            <p>Add your API key once, then choose from the live model catalogue. You can also set a workspace-wide key in <code>config.php</code>.</p>
        </div>
        <a class="btn btn--primary btn--small" href="<?= url('settings', ['tab' => 'ai']) ?>">Add API key</a>
    </div>
<?php endif; ?>

<section class="stat-grid">
    <article class="stat">
        <span class="stat-label">Active profiles</span>
        <span class="stat-value"><?= e((string) $stats['active']) ?><span class="stat-suffix">/<?= e((string) $stats['profiles']) ?></span></span>
        <span class="stat-note"><?= $stats['profiles'] === 0 ? 'Nothing in motion yet' : 'Things you are pushing forward' ?></span>
    </article>
    <article class="stat">
        <span class="stat-label">Plans generated</span>
        <span class="stat-value"><?= e((string) $stats['runs']) ?></span>
        <span class="stat-note"><?= e(money((float) $stats['spend'])) ?> in model spend</span>
    </article>
    <article class="stat">
        <span class="stat-label">AI requests left</span>
        <span class="stat-value"><?= e((string) $stats['quota']['remaining']) ?><span class="stat-suffix">/<?= e((string) $stats['quota']['limit']) ?></span></span>
        <span class="stat-note">Resets at midnight</span>
    </article>
    <article class="stat">
        <span class="stat-label">New signals</span>
        <span class="stat-value"><?= e((string) $stats['news_week']) ?></span>
        <span class="stat-note">Newsroom items this week</span>
    </article>
</section>

<div class="split split--dash">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Your speed stack</h2>
                <p class="panel-sub">The profiles currently compounding.</p>
            </div>
            <a class="text-link" href="<?= url('profiles') ?>">All profiles <?= icon('arrow-right') ?></a>
        </div>

        <?php if ($profiles === []): ?>
            <div class="empty">
                <span class="empty-icon"><?= icon('bolt') ?></span>
                <h3>Start with one thing you want to speed up.</h3>
                <p>A skill, a project, a business. KVSpeed turns it into a brief, then a plan you can run.</p>
                <a class="btn btn--primary btn--small" href="<?= url('profiles/new', ['template' => 'consulting']) ?>"><?= icon('plus') ?> Create your first profile</a>
            </div>
        <?php else: ?>
            <div class="stack">
                <?php foreach (array_slice($profiles, 0, 5) as $profile): ?>
                    <a class="stack-row" href="<?= url('profiles/show', ['id' => $profile['id']]) ?>">
                        <span class="stack-icon"><?= icon($profile['category'] === 'content' ? 'newspaper' : ($profile['category'] === 'business' ? 'briefcase' : 'bolt')) ?></span>
                        <span class="stack-main">
                            <strong><?= e($profile['title']) ?></strong>
                            <small><?= e(profile_categories()[$profile['category']] ?? 'Profile') ?><?= $profile['goal'] ? ' · ' . e(str_limit($profile['goal'], 80)) : '' ?></small>
                        </span>
                        <span class="stack-meta">
                            <span class="chip <?= e(chip_class((string) $profile['status'])) ?> chip--tiny"><?= e(profile_statuses()[$profile['status']] ?? $profile['status']) ?></span>
                            <small><?= e((string) $profile['run_count']) ?> plan<?= (int) $profile['run_count'] === 1 ? '' : 's' ?><?= $profile['last_run'] ? ' · ' . e(time_ago((string) $profile['last_run'])) : '' ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <aside class="panel panel--rail">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Signals worth your time</h2>
                <p class="panel-sub">Matched to your active profiles.</p>
            </div>
        </div>

        <?php if ($signals === []): ?>
            <div class="empty empty--small">
                <span class="empty-icon"><?= icon('newspaper') ?></span>
                <h3>The newsroom is warming up.</h3>
                <p>Refresh feeds or wait for cron, then relevant items will appear here.</p>
                <a class="btn btn--ghost btn--small" href="<?= url('news') ?>">Open newsroom</a>
            </div>
        <?php else: ?>
            <div class="signals">
                <?php foreach ($signals as $signal): ?>
                    <a class="signal" href="<?= e($signal['url']) ?>" target="_blank" rel="noopener noreferrer">
                        <span class="signal-source"><?= e($signal['source_name']) ?> · <?= e(time_ago((string) $signal['published_at'])) ?></span>
                        <span class="signal-title"><?= e(str_limit($signal['title'], 110)) ?></span>
                        <?php if (!empty($signal['profile_title'])): ?>
                            <span class="signal-match"><?= icon('target') ?> <?= e($signal['profile_title']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <a class="text-link panel-foot-link" href="<?= url('news') ?>">Open the newsroom <?= icon('arrow-right') ?></a>
        <?php endif; ?>
    </aside>
</div>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Recent plans</h2>
            <p class="panel-sub">Your latest runs across every profile.</p>
        </div>
    </div>

    <?php if ($recentRuns === []): ?>
        <div class="empty empty--small">
            <span class="empty-icon"><?= icon('sparkles') ?></span>
            <h3>No plans yet.</h3>
            <p>Open a profile, pick a lens, and generate your first speed plan.</p>
            <a class="btn btn--ghost btn--small" href="<?= url('profiles') ?>">Choose a profile</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Plan</th><th>Profile</th><th>Model</th><th>Cost</th><th>When</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($recentRuns as $run): ?>
                    <tr>
                        <td>
                            <span class="table-title"><?= e($run['preset_label'] ?: 'Speed plan') ?></span>
                            <?php if ($run['status'] !== 'completed'): ?><span class="chip chip--red chip--tiny">Failed</span><?php endif; ?>
                        </td>
                        <td><a class="text-link" href="<?= url('profiles/show', ['id' => $run['profile_id']]) ?>"><?= e($run['profile_title']) ?></a></td>
                        <td><span class="mono muted"><?= e($run['model']) ?></span></td>
                        <td><span class="mono"><?= e(cost_display((float) $run['cost_usd'])) ?></span></td>
                        <td><span class="muted"><?= e(time_ago((string) $run['created_at'])) ?></span></td>
                        <td class="table-action"><a class="icon-btn" href="<?= url('profiles/show', ['id' => $run['profile_id'], 'run' => $run['id']]) ?>" title="Open plan"><?= icon('arrow-right') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

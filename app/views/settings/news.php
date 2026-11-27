<section class="stat-grid stat-grid--three">
    <article class="stat">
        <span class="stat-label">Feed sources</span>
        <span class="stat-value"><?= count($sources) ?></span>
        <span class="stat-note">Curated and custom</span>
    </article>
    <article class="stat">
        <span class="stat-label">Stored items</span>
        <span class="stat-value"><?= e(number_format($totalItems)) ?></span>
        <span class="stat-note">Deduplicated in your database</span>
    </article>
    <article class="stat">
        <span class="stat-label">Last refresh</span>
        <span class="stat-value stat-value--small"><?= $lastFetched ? e(time_ago((string) $lastFetched)) : 'Never' ?></span>
        <span class="stat-note">Runs at most every <?= e((string) $interval) ?> min</span>
    </article>
</section>

<div class="settings-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Scheduling</h2>
                <p class="panel-sub">Run the fetch job on a schedule, or trigger it by hand.</p>
            </div>
            <form method="post" action="<?= url('settings/feeds/fetch') ?>">
                <?= csrf_field() ?>
                <button class="btn btn--primary btn--small" type="submit" data-busy-label="Fetching…"><?= icon('refresh') ?> Fetch now</button>
            </form>
        </div>

        <p class="rail-text">Use your host's cron for reliability. The CLI job respects the refresh interval, so hourly is plenty.</p>
        <p class="rail-label">CLI cron</p>
        <div class="code-row">
            <code id="cron-cli">php <?= e($cliPath) ?></code>
            <button type="button" class="btn btn--ghost btn--tiny" data-copy="#cron-cli" data-label="Copy"><?= icon('copy') ?> Copy</button>
        </div>

        <div class="panel-divider"></div>
        <p class="rail-label">Web cron (if CLI is unavailable)</p>
        <?php if ($cronConfigured): ?>
            <div class="code-row">
                <code id="cron-url"><?= e($cronUrl) ?></code>
                <button type="button" class="btn btn--ghost btn--tiny" data-copy="#cron-url" data-label="Copy"><?= icon('copy') ?> Copy</button>
            </div>
            <p class="hint">This URL contains your cron token. Treat it like a password.</p>
        <?php else: ?>
            <p class="rail-text">Set a random <code>cron.token</code> in <code>config.php</code> to enable the token-protected web endpoint.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Add a source</h2>
                <p class="panel-sub">Any RSS or Atom feed works.</p>
            </div>
        </div>
        <form method="post" action="<?= url('settings/feeds/create') ?>" class="settings-form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="feed-name">Name</label>
                <input type="text" id="feed-name" name="name" maxlength="160" required placeholder="e.g. The Automation Lab">
            </div>
            <div class="field">
                <label for="feed-url">Feed URL</label>
                <input type="url" id="feed-url" name="url" maxlength="400" required placeholder="https://example.com/feed.xml">
            </div>
            <div class="field">
                <label for="feed-category">Category</label>
                <select id="feed-category" name="category">
                    <?php foreach (feed_categories() as $category): ?>
                        <option value="<?= e($category) ?>"><?= e($category) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= icon('plus') ?> Add source</button>
            </div>
        </form>
    </section>
</div>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Sources</h2>
            <p class="panel-sub">Toggle, rename, recategorise, or remove. Errors from the last fetch are shown inline.</p>
        </div>
    </div>

    <div class="source-list">
        <?php foreach ($sources as $source): ?>
            <form method="post" action="<?= url('settings/feeds/update') ?>" class="source-row">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $source['id'] ?>">
                <div class="source-main">
                    <input class="source-name" type="text" name="name" value="<?= e($source['name']) ?>" maxlength="160" required aria-label="Source name">
                    <div class="source-controls">
                        <select name="category" aria-label="Category">
                            <?php foreach (feed_categories() as $category): ?>
                                <option value="<?= e($category) ?>" <?= $source['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="checkbox checkbox--inline">
                            <input type="checkbox" name="enabled" value="1" <?= (int) $source['enabled'] === 1 ? 'checked' : '' ?>>
                            <span>Enabled</span>
                        </label>
                        <span class="source-url"><?= e(humanize_url((string) $source['url'])) ?></span>
                    </div>
                    <p class="source-status">
                        <span><?= e((string) $source['item_count']) ?> items</span>
                        <?php if (!empty($source['last_fetched_at'])): ?><span class="dot-sep">·</span><span><?= e(time_ago((string) $source['last_fetched_at'])) ?></span><?php endif; ?>
                        <?php if (!empty($source['last_status'])): ?><span class="dot-sep">·</span><span class="<?= str_contains((string) $source['last_status'], 'failed') || str_starts_with((string) $source['last_status'], 'HTTP') ? 'text-warn' : '' ?>"><?= e($source['last_status']) ?></span><?php endif; ?>
                    </p>
                </div>
                <div class="source-actions">
                    <button class="btn btn--ghost btn--tiny" type="submit" name="action" value="save"><?= icon('check') ?> Save</button>
                    <button class="btn btn--ghost btn--tiny btn--danger-text" type="submit" name="action" value="delete" data-confirm="Delete this source and all of its stored items?" aria-label="Delete source"><?= icon('trash') ?></button>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</section>

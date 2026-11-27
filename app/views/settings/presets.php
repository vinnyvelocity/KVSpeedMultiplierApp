<div class="settings-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Write a preset</h2>
                <p class="panel-sub">New presets become buttons on every speed profile.</p>
            </div>
        </div>

        <form method="post" action="<?= url('settings/presets/create') ?>" class="settings-form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="label">Label</label>
                <input type="text" id="label" name="label" maxlength="120" required placeholder="e.g. Pricing leverage">
            </div>
            <div class="field">
                <label for="template">Prompt template</label>
                <textarea id="template" name="template" rows="6" maxlength="6000" required placeholder="Give me three ways to raise my speed in {profile} without hiring…"></textarea>
                <span class="hint">Use <code>{profile}</code> for the full brief, or narrower placeholders like <code>{goal}</code>.</span>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= icon('plus') ?> Save preset</button>
            </div>
        </form>
    </section>

    <section class="panel panel--rail">
        <div class="panel-head">
            <h2 class="panel-title">Placeholders</h2>
        </div>
        <p class="rail-text">These are replaced with your profile's details when the prompt is built.</p>
        <div class="placeholder-list">
            <div><code>{profile}</code><span>The full brief: title, goal, current state, tags, deadline.</span></div>
            <div><code>{title}</code><span>Profile name.</span></div>
            <div><code>{goal}</code><span>What you are trying to achieve.</span></div>
            <div><code>{current}</code><span>How things work today.</span></div>
            <div><code>{category}</code><span>Skill, project, business, and so on.</span></div>
            <div><code>{tags}</code><span>Comma-separated tags.</span></div>
            <div><code>{deadline}</code><span>Target date, if set.</span></div>
            <div><code>{date}</code><span>Today's date.</span></div>
        </div>
        <div class="panel-note">
            <?= icon('info') ?>
            <p>If a template uses no placeholder at all, the full profile brief is appended automatically.</p>
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Your presets</h2>
            <p class="panel-sub"><?= count($userPresets) ?> custom preset<?= count($userPresets) === 1 ? '' : 's' ?>.</p>
        </div>
    </div>

    <?php if ($userPresets === []): ?>
        <div class="empty empty--small">
            <span class="empty-icon"><?= icon('wand') ?></span>
            <h3>No custom presets yet.</h3>
            <p>Duplicate a built-in preset below, or write one from scratch above.</p>
        </div>
    <?php else: ?>
        <div class="preset-editors">
            <?php foreach ($userPresets as $preset): ?>
                <form method="post" action="<?= url('settings/presets/update') ?>" class="preset-editor">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $preset['id'] ?>">
                    <div class="field">
                        <label>Label</label>
                        <input type="text" name="label" value="<?= e($preset['label']) ?>" maxlength="120" required>
                    </div>
                    <div class="field">
                        <label>Prompt template</label>
                        <textarea name="template" rows="4" maxlength="6000" required><?= e($preset['template']) ?></textarea>
                    </div>
                    <div class="preset-actions">
                        <button class="btn btn--primary btn--small" type="submit" name="action" value="save"><?= icon('check') ?> Save</button>
                        <button class="btn btn--ghost btn--small btn--danger-text" type="submit" name="action" value="delete" data-confirm="Delete this preset? This cannot be undone."><?= icon('trash') ?> Delete</button>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Built-in lenses</h2>
            <p class="panel-sub">Shared by the workspace. Duplicate one to customise it.</p>
        </div>
    </div>

    <div class="system-presets">
        <?php foreach ($systemPresets as $preset): ?>
            <div class="system-preset">
                <div class="system-preset-copy">
                    <strong><?= e($preset['label']) ?></strong>
                    <p><?= e(str_limit($preset['template'], 180)) ?></p>
                </div>
                <form method="post" action="<?= url('settings/presets/duplicate') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $preset['id'] ?>">
                    <button class="btn btn--ghost btn--small" type="submit"><?= icon('copy') ?> Duplicate</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</section>

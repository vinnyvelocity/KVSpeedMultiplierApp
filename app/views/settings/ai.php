<?php
$keyLabel = $keySource === 'user' ? 'Your key' : ($keySource === 'site' ? 'Workspace key' : 'Not connected');
?>
<?php if (!\App\Crypto::configured()): ?>
    <div class="form-error"><?= icon('alert') ?><span>Set a strong <code>app_key</code> in <code>config.php</code> before saving an API key. It is used to encrypt the key at rest.</span></div>
<?php endif; ?>

<?php if (!empty($modelsError)): ?>
    <div class="form-error"><?= icon('alert') ?><span><?= e($modelsError) ?></span></div>
<?php endif; ?>

<div class="settings-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">OpenRouter connection</h2>
                <p class="panel-sub">KVSpeed calls OpenRouter directly with your key.</p>
            </div>
            <span class="status-pill <?= $keySource === 'none' ? 'is-off' : 'is-on' ?>">
                <span class="status-dot"></span><?= e($keyLabel) ?>
            </span>
        </div>

        <p class="rail-text">
            <?php if ($keySource === 'user'): ?>
                Your requests use your own key. It is encrypted with AES-256-GCM and never shown again in full.
            <?php elseif ($keySource === 'site'): ?>
                Requests use the workspace key from <code>config.php</code>. Add your own key below to override it.
            <?php else: ?>
                Add a key from <a class="text-link" href="https://openrouter.ai/keys" target="_blank" rel="noopener noreferrer">openrouter.ai/keys <?= icon('external') ?></a>. Free models work without credits.
            <?php endif; ?>
        </p>

        <form method="post" action="<?= url('settings/ai') ?>" class="settings-form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="api_key">API key</label>
                <input type="password" id="api_key" name="api_key" autocomplete="new-password" spellcheck="false"
                       placeholder="<?= $maskedKey !== '' ? 'Saved: ' . e($maskedKey) . ' — leave blank to keep' : 'sk-or-v1-…' ?>">
                <span class="hint">Stored encrypted. Leave blank to keep the current key.</span>
            </div>

            <?php if ($keySource === 'user'): ?>
                <label class="checkbox">
                    <input type="checkbox" name="clear_key" value="1">
                    <span>Remove my key and fall back to the workspace key</span>
                </label>
            <?php endif; ?>

            <div class="field">
                <label for="default_model">Default model</label>
                <input type="text" id="default_model" name="default_model" value="<?= e($defaultModel) ?>" list="ai-model-list" autocomplete="off" spellcheck="false">
                <?php if ($models !== []): ?>
                    <datalist id="ai-model-list">
                        <?php foreach ($models as $model): ?>
                            <option value="<?= e($model['id']) ?>"><?= e($model['name']) ?><?= $model['free'] ? ' · free' : '' ?></option>
                        <?php endforeach; ?>
                    </datalist>
                <?php endif; ?>
                <span class="hint">Used for new plans. You can override it on any profile.</span>
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save AI settings</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Request budget</h2>
                <p class="panel-sub">Per-user, per-day protection.</p>
            </div>
        </div>

        <dl class="stat-list">
            <div><dt>Requests today</dt><dd><?= e((string) $quota['used']) ?> / <?= e((string) $quota['limit']) ?></dd></div>
            <div><dt>Remaining</dt><dd><?= e((string) $quota['remaining']) ?></dd></div>
            <div><dt>Spend today</dt><dd><?= e(cost_display($todaySpend)) ?></dd></div>
        </dl>

        <div class="panel-divider"></div>

        <form method="post" action="<?= url('settings/ai/test') ?>">
            <?= csrf_field() ?>
            <p class="rail-text">Send a 12-token test to confirm the key and default model work.</p>
            <button class="btn btn--ghost" type="submit" data-busy-label="Testing…" <?= $keySource === 'none' ? 'disabled' : '' ?>><?= icon('bolt') ?> Test connection</button>
        </form>

        <div class="panel-note">
            <?= icon('shield') ?>
            <p>Keys are encrypted before they touch the database and are never rendered back to the browser.</p>
        </div>
    </section>
</div>

<section class="panel" data-model-browser>
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Model catalogue</h2>
            <p class="panel-sub"><span data-model-count><?= count($models) ?></span> models from OpenRouter. Prices are USD per 1M tokens.</p>
        </div>
        <form method="post" action="<?= url('settings/models/refresh') ?>">
            <?= csrf_field() ?>
            <button class="btn btn--ghost btn--small" type="submit" data-busy-label="Refreshing…"><?= icon('refresh') ?> Refresh catalogue</button>
        </form>
    </div>

    <?php if ($models === []): ?>
        <div class="empty empty--small">
            <span class="empty-icon"><?= icon('layers') ?></span>
            <h3>No models cached yet.</h3>
            <p>Refresh the catalogue to browse OpenRouter models, or just paste a model ID manually.</p>
        </div>
    <?php else: ?>
        <div class="model-toolbar">
            <div class="search-inline search-inline--compact">
                <label class="sr-only" for="model-search">Search models</label>
                <span class="search-icon"><?= icon('search') ?></span>
                <input type="search" id="model-search" placeholder="Search by name, provider or ID…" data-model-search>
            </div>
            <div class="sort-group" role="group" aria-label="Sort models">
                <button type="button" class="sort-btn is-active" data-model-sort="az">A–Z</button>
                <button type="button" class="sort-btn" data-model-sort="newest">Newest</button>
                <button type="button" class="sort-btn" data-model-sort="free">Free first</button>
            </div>
        </div>

        <form method="post" action="<?= url('settings/default-model') ?>">
            <?= csrf_field() ?>
            <div class="table-wrap model-table-wrap">
                <table class="table model-table">
                    <thead>
                    <tr>
                        <th class="col-pick"><span class="sr-only">Choose</span></th>
                        <th>Model</th>
                        <th>Context</th>
                        <th>Input</th>
                        <th>Output</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($models as $model): ?>
                        <tr data-model-row
                            data-name="<?= e(mb_strtolower($model['name'])) ?>"
                            data-created="<?= (int) $model['created'] ?>"
                            data-free="<?= $model['free'] ? '1' : '0' ?>"
                            data-search="<?= e(mb_strtolower($model['id'] . ' ' . $model['name'] . ' ' . $model['provider'])) ?>">
                            <td class="col-pick">
                                <input type="radio" name="model" value="<?= e($model['id']) ?>"
                                       aria-label="Use <?= e($model['name']) ?> as default"
                                       <?= $defaultModel === $model['id'] ? 'checked' : '' ?>>
                            </td>
                            <td>
                                <span class="model-name"><?= e($model['name']) ?></span>
                                <span class="model-id"><?= e($model['id']) ?></span>
                            </td>
                            <td class="mono"><?= e(context_label($model['context'])) ?></td>
                            <td class="mono"><?= e(price_per_million($model['prompt'])) ?></td>
                            <td class="mono"><?= e(price_per_million($model['completion'])) ?></td>
                            <td><?= $model['free'] ? '<span class="chip chip--lime chip--tiny">Free</span>' : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="model-savebar">
                <span class="hint">Currently: <strong class="mono"><?= e($defaultModel) ?></strong> · select a row then save.</span>
                <button class="btn btn--primary btn--small" type="submit"><?= icon('check') ?> Set as default</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php
$firstPreset = $presets[0] ?? null;
$canRun = $keySource !== 'none' && (int) $quota['remaining'] > 0;
?>
<a class="back-link" href="<?= url('profiles') ?>"><?= icon('arrow-left') ?> All speed profiles</a>

<div class="page-head page-head--profile">
    <div>
        <div class="chip-row">
            <span class="chip chip--blue"><?= e(profile_categories()[$profile['category']] ?? 'Profile') ?></span>
            <span class="chip <?= e(chip_class((string) $profile['status'])) ?>"><?= e(profile_statuses()[$profile['status']] ?? $profile['status']) ?></span>
            <?php if (!empty($profile['deadline'])): ?>
                <span class="chip chip--muted chip--icon"><?= icon('calendar') ?> Target <?= e(fmt_date((string) $profile['deadline'], 'M j, Y')) ?></span>
            <?php endif; ?>
        </div>
        <h1><?= e($profile['title']) ?></h1>
        <p class="page-sub"><?= $profile['goal'] ? e($profile['goal']) : 'No goal set yet — edit the profile to sharpen the brief.' ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn--ghost" href="<?= url('profiles/edit', ['id' => $profile['id']]) ?>"><?= icon('edit') ?> Edit</a>
        <a class="btn btn--primary" href="#run"><?= icon('bolt') ?> Run a plan</a>
    </div>
</div>

<div class="split split--profile">
    <div class="workspace-main">
        <section class="panel run-panel" id="run">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Run the multiplier</h2>
                    <p class="panel-sub">Pick a lens. Your profile brief is filled in automatically.</p>
                </div>
                <span class="quota-note"><?= icon('clock') ?> <?= e((string) $quota['remaining']) ?> of <?= e((string) $quota['limit']) ?> requests left today</span>
            </div>

            <?php if ($keySource === 'none'): ?>
                <div class="inline-banner">
                    <span class="banner-icon"><?= icon('key') ?></span>
                    <div class="banner-text">
                        <strong>Add an OpenRouter key to generate plans.</strong>
                        <p>Your key is stored encrypted and only used for your requests.</p>
                    </div>
                    <a class="btn btn--primary btn--small" href="<?= url('settings', ['tab' => 'ai']) ?>">Connect OpenRouter</a>
                </div>
            <?php elseif (!$canRun): ?>
                <div class="inline-banner inline-banner--warning">
                    <span class="banner-icon"><?= icon('clock') ?></span>
                    <div class="banner-text">
                        <strong>Daily AI limit reached.</strong>
                        <p>Your request allowance resets at midnight. You can raise the limit in <code>config.php</code>.</p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= url('profiles/run', ['id' => $profile['id']]) ?>" class="run-form" data-run-form>
                <?= csrf_field() ?>
                <input type="hidden" name="preset_id" value="<?= $firstPreset ? (int) $firstPreset['id'] : 0 ?>">
                <input type="hidden" name="preset_label" value="<?= $firstPreset ? e($firstPreset['label']) : 'Custom plan' ?>">

                <?php if ($presets !== []): ?>
                    <div class="preset-grid" role="group" aria-label="Prompt presets">
                        <?php foreach ($presets as $index => $preset): ?>
                            <button type="button"
                                    class="preset <?= $index === 0 ? 'is-active' : '' ?>"
                                    data-preset="<?= (int) $preset['id'] ?>"
                                    data-label="<?= e($preset['label']) ?>"
                                    data-prompt="<?= e($preset['rendered']) ?>">
                                <?= icon('sparkles') ?><span><?= e($preset['label']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <label for="prompt">Prompt</label>
                    <textarea id="prompt" name="prompt" rows="10" required><?= $firstPreset ? e($firstPreset['rendered']) : '' ?></textarea>
                    <span class="hint">Presets fill this in. Edit freely — the profile brief travels with every prompt.</span>
                </div>

                <div class="run-options">
                    <div class="field">
                        <label for="model">Model</label>
                        <input type="text" id="model" name="model" value="<?= e($defaultModel) ?>" list="model-list" autocomplete="off" spellcheck="false">
                        <?php if ($models !== []): ?>
                            <datalist id="model-list">
                                <?php foreach ($models as $model): ?>
                                    <option value="<?= e($model['id']) ?>"><?= e($model['name']) ?><?= $model['free'] ? ' · free' : '' ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        <?php endif; ?>
                        <span class="hint">
                            <?php if ($models === []): ?>
                                Paste any OpenRouter model ID, or refresh the catalogue in Settings → AI &amp; models.
                            <?php else: ?>
                                Search the list or paste any model ID. Free models are marked.
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="run-submit">
                        <button class="btn btn--primary btn--large" type="submit" data-busy-label="Generating plan…" <?= $canRun ? '' : 'disabled' ?>>
                            <?= icon('sparkles') ?> Generate speed plan
                        </button>
                        <span class="hint">One request · saved to this profile</span>
                    </div>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Plan history</h2>
                    <p class="panel-sub"><?= count($runs) ?> saved plan<?= count($runs) === 1 ? '' : 's' ?> for this profile.</p>
                </div>
            </div>

            <?php if ($runs === []): ?>
                <div class="empty empty--small">
                    <span class="empty-icon"><?= icon('sparkles') ?></span>
                    <h3>No plans yet.</h3>
                    <p>Choose a lens above and generate the first one. Each run is kept here with its model and cost.</p>
                </div>
            <?php else: ?>
                <div class="runs">
                    <?php foreach ($runs as $run): ?>
                        <details class="run" <?= (int) $highlightRun === (int) $run['id'] ? 'open' : '' ?>>
                            <summary class="run-summary">
                                <span class="run-chevron"><?= icon('chevron-down') ?></span>
                                <span class="run-summary-main">
                                    <strong><?= e($run['preset_label'] ?: 'Speed plan') ?></strong>
                                    <small><?= e(fmt_date((string) $run['created_at'], 'M j, Y · H:i')) ?></small>
                                </span>
                                <span class="run-summary-meta">
                                    <?php if ($run['status'] === 'completed'): ?>
                                        <span class="mono run-cost"><?= e(cost_display((float) $run['cost_usd'])) ?></span>
                                    <?php else: ?>
                                        <span class="chip chip--red chip--tiny">Failed</span>
                                    <?php endif; ?>
                                    <span class="run-model" title="<?= e($run['model']) ?>"><?= e(str_limit($run['model'], 34)) ?></span>
                                </span>
                            </summary>

                            <div class="run-body">
                                <pre class="sr-only" id="run-<?= (int) $run['id'] ?>-raw"><?= e($run['status'] === 'completed' ? (string) $run['response'] : 'The request failed: ' . (string) $run['error']) ?></pre>

                                <div class="run-toolbar">
                                    <span class="run-tokens">
                                        <?php if ($run['status'] === 'completed'): ?>
                                            <?= icon('layers') ?> <?= e((string) ((int) $run['prompt_tokens'] + (int) $run['completion_tokens'])) ?> tokens
                                        <?php else: ?>
                                            <?= icon('alert') ?> Request failed
                                        <?php endif; ?>
                                    </span>
                                    <div class="run-actions">
                                        <button type="button" class="btn btn--ghost btn--tiny" data-copy="#run-<?= (int) $run['id'] ?>-raw" data-label="Copy">
                                            <?= icon('copy') ?> Copy
                                        </button>
                                        <a class="btn btn--ghost btn--tiny" href="<?= url('runs/download', ['id' => $run['id']]) ?>"><?= icon('download') ?> .md</a>
                                        <form method="post" action="<?= url('runs/delete') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $run['id'] ?>">
                                            <button type="submit" class="btn btn--ghost btn--tiny btn--danger-text" data-confirm="Delete this plan? This cannot be undone." title="Delete plan" aria-label="Delete plan"><?= icon('trash') ?></button>
                                        </form>
                                    </div>
                                </div>

                                <?php if ($run['status'] === 'completed'): ?>
                                    <div class="plan-body"><?= \App\Services\Markdown::render((string) $run['response']) ?></div>
                                <?php else: ?>
                                    <div class="form-error"><?= icon('alert') ?><span><?= e((string) $run['error']) ?></span></div>
                                <?php endif; ?>

                                <details class="prompt-used">
                                    <summary>Prompt sent</summary>
                                    <pre><?= e((string) $run['prompt']) ?></pre>
                                </details>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="workspace-rail">
        <section class="panel panel--rail">
            <div class="panel-head">
                <h2 class="panel-title">Profile pulse</h2>
            </div>
            <dl class="stat-list">
                <div><dt>Plans</dt><dd><?= e((string) ($runStats['runs'] ?? 0)) ?></dd></div>
                <div><dt>Tokens</dt><dd><?= e(number_format((int) ($runStats['tokens'] ?? 0))) ?></dd></div>
                <div><dt>Spend</dt><dd><?= e(cost_display((float) ($runStats['spend'] ?? 0))) ?></dd></div>
                <div><dt>Last run</dt><dd><?= $runStats['last_run'] ? e(time_ago((string) $runStats['last_run'])) : '—' ?></dd></div>
            </dl>
            <?php if (!empty($profile['current_state'])): ?>
                <div class="panel-divider"></div>
                <p class="rail-label">Current state</p>
                <p class="rail-text rail-text--pre"><?= nl2br(e((string) $profile['current_state'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($profile['tags'])): ?>
                <div class="profile-tags profile-tags--rail">
                    <?php foreach (explode(',', (string) $profile['tags']) as $tag): ?>
                        <span class="tag"><?= e(trim($tag)) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel panel--rail">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Signals for this profile</h2>
                    <p class="panel-sub">Newsroom items that mention your keywords.</p>
                </div>
            </div>

            <?php if ($keywords !== []): ?>
                <div class="keyword-row">
                    <?php foreach ($keywords as $keyword): ?><span class="tag"><?= e($keyword) ?></span><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($signals === []): ?>
                <p class="rail-text muted">No matches yet. New items will appear as the newsroom refreshes — add a few tags if this stays empty.</p>
            <?php else: ?>
                <div class="signals">
                    <?php foreach ($signals as $signal): ?>
                        <a class="signal" href="<?= e($signal['url']) ?>" target="_blank" rel="noopener noreferrer">
                            <span class="signal-source"><?= e($signal['source_name']) ?> · <?= e(time_ago((string) $signal['published_at'])) ?></span>
                            <span class="signal-title"><?= e(str_limit($signal['title'], 95)) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <a class="text-link panel-foot-link" href="<?= url('news') ?>">Open the newsroom <?= icon('arrow-right') ?></a>
            <?php endif; ?>
        </section>

        <section class="panel panel--rail panel--quiet">
            <h2 class="panel-title">Better questions</h2>
            <ul class="tip-list tip-list--compact">
                <li>Start with <strong>80/20 and 99/1</strong>, then run automation on the biggest constraint.</li>
                <li>Name the bottleneck in your current state — vague briefs produce vague plans.</li>
                <li>Ask for a 30-day sprint when you want actions instead of theory.</li>
                <li>Run the same lens twice after changing your profile to compare.</li>
            </ul>
        </section>
    </aside>
</div>

<?php $isEdit = !empty($isEdit); ?>
<a class="back-link" href="<?= $isEdit ? url('profiles/show', ['id' => $profile['id']]) : url('profiles') ?>">
    <?= icon('arrow-left') ?> <?= $isEdit ? 'Back to profile' : 'All speed profiles' ?>
</a>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= $isEdit ? 'Edit profile' : 'New profile' ?></p>
        <h1><?= $isEdit ? e($profile['title']) : 'What do you want to speed up?' ?></h1>
        <p class="page-sub">Give the model enough context to be specific. You can refine this any time.</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="form-error form-error--list">
        <?= icon('alert') ?>
        <div>
            <strong>Fix these before saving:</strong>
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    </div>
<?php endif; ?>

<div class="split split--form">
    <section class="panel">
        <form method="post" action="<?= $isEdit ? url('profiles/update') : url('profiles/create') ?>" class="profile-form">
            <?= csrf_field() ?>
            <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $profile['id'] ?>"><?php endif; ?>

            <div class="field">
                <label for="title">Profile name</label>
                <input type="text" id="title" name="title" value="<?= e($profile['title'] ?? '') ?>" maxlength="190" required placeholder="e.g. Productized consulting offer" autofocus>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <?php foreach (profile_categories() as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= ($profile['category'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach (profile_statuses() as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= ($profile['status'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="goal">Goal</label>
                <textarea id="goal" name="goal" rows="4" maxlength="4000" placeholder="What does faster look like? Be measurable if you can."><?= e($profile['goal'] ?? '') ?></textarea>
                <span class="hint">“Double delivery capacity without adding hours” beats “get faster”.</span>
            </div>

            <div class="field">
                <label for="current_state">Current state</label>
                <textarea id="current_state" name="current_state" rows="4" maxlength="4000" placeholder="How does it work today? What is slow, manual, or messy?"><?= e($profile['current_state'] ?? '') ?></textarea>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="tags">Tags</label>
                    <input type="text" id="tags" name="tags" value="<?= e($profile['tags'] ?? '') ?>" maxlength="255" placeholder="consulting, proposals, delivery">
                    <span class="hint">Used to match newsroom signals. Up to 8, comma separated.</span>
                </div>
                <div class="field">
                    <label for="deadline">Target date <span class="label-optional">optional</span></label>
                    <input type="date" id="deadline" name="deadline" value="<?= e($profile['deadline'] ?? '') ?>">
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn--ghost" href="<?= $isEdit ? url('profiles/show', ['id' => $profile['id']]) : url('profiles') ?>">Cancel</a>
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save changes' : 'Create profile' ?></button>
            </div>
        </form>

        <?php if ($isEdit): ?>
            <div class="danger-zone">
                <div>
                    <strong>Delete this profile</strong>
                    <p>This also removes every plan generated for it. It cannot be undone.</p>
                </div>
                <form method="post" action="<?= url('profiles/delete') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $profile['id'] ?>">
                    <button class="btn btn--danger" type="submit" data-confirm="Delete this profile and all of its plans? This cannot be undone."><?= icon('trash') ?> Delete profile</button>
                </form>
            </div>
        <?php endif; ?>
    </section>

    <aside class="panel panel--rail">
        <?php if (!$isEdit && !empty($templates)): ?>
            <div class="panel-head">
                <h2 class="panel-title">Start from a template</h2>
            </div>
            <div class="template-list">
                <?php foreach ($templates as $key => $template): ?>
                    <a class="template-link <?= ($selectedTemplate ?? '') === $key ? 'is-active' : '' ?>" href="<?= url('profiles/new', ['template' => $key]) ?>">
                        <span><?= icon('sparkles') ?></span>
                        <span><strong><?= e($template['label']) ?></strong><small><?= e($template['draft']['title']) ?></small></span>
                        <?= icon('arrow-right') ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="panel-divider"></div>
        <?php endif; ?>

        <h2 class="panel-title">Make the brief useful</h2>
        <ul class="tip-list">
            <li><strong>Name the constraint.</strong> Time, budget, skill, attention — say what is actually in the way.</li>
            <li><strong>Write the current state.</strong> The model can only remove friction it can see.</li>
            <li><strong>Add tags.</strong> They power profile-aware news matches in the newsroom.</li>
            <li><strong>Set a target date.</strong> Deadlines make plans concrete instead of inspirational.</li>
        </ul>
        <div class="panel-note">
            <?= icon('info') ?>
            <p>Every preset automatically includes this profile brief. No copy-pasting required.</p>
        </div>
    </aside>
</div>

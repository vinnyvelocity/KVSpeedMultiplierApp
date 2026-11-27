<div class="page-head">
    <div>
        <p class="eyebrow">Speed profiles</p>
        <h1>The things you want to accelerate.</h1>
        <p class="page-sub">Each profile is a brief: what you are doing now, where you want to go, and what is in the way.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--primary" href="<?= url('profiles/new') ?>"><?= icon('plus') ?> New profile</a>
    </div>
</div>

<div class="filter-tabs">
    <?php
    $filters = ['all' => 'All', 'active' => 'Active', 'paused' => 'Paused', 'done' => 'Completed'];
    foreach ($filters as $key => $label):
        $params = $key === 'all' ? [] : ['status' => $key];
        ?>
        <a class="filter-tab <?= $filter === $key ? 'is-active' : '' ?>" href="<?= url('profiles', $params) ?>">
            <?= e($label) ?><span><?= e((string) $counts[$key]) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($profiles === []): ?>
    <div class="empty empty--page">
        <span class="empty-icon"><?= icon('bolt') ?></span>
        <h3><?= $filter === 'all' ? 'No speed profiles yet.' : 'Nothing in this state.' ?></h3>
        <p><?= $filter === 'all' ? 'Start with one thing you want to move faster. You can add the rest later.' : 'Try another filter, or create a new profile.' ?></p>
        <div class="empty-actions">
            <a class="btn btn--primary" href="<?= url('profiles/new', ['template' => 'consulting']) ?>"><?= icon('plus') ?> Create a profile</a>
            <?php if ($filter !== 'all'): ?><a class="btn btn--ghost" href="<?= url('profiles') ?>">Show all</a><?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="profile-grid">
        <?php foreach ($profiles as $profile): ?>
            <article class="profile-card">
                <div class="profile-top">
                    <span class="chip chip--blue"><?= e(profile_categories()[$profile['category']] ?? 'Profile') ?></span>
                    <span class="chip <?= e(chip_class((string) $profile['status'])) ?>"><?= e(profile_statuses()[$profile['status']] ?? $profile['status']) ?></span>
                    <?php if (!empty($profile['deadline'])): ?>
                        <span class="chip chip--muted chip--icon"><?= icon('calendar') ?> <?= e(fmt_date((string) $profile['deadline'], 'M j')) ?></span>
                    <?php endif; ?>
                </div>

                <h2 class="profile-title"><a href="<?= url('profiles/show', ['id' => $profile['id']]) ?>"><?= e($profile['title']) ?></a></h2>
                <p class="profile-goal"><?= $profile['goal'] ? e(str_limit((string) $profile['goal'], 150)) : 'No goal written yet — open the profile and add one.' ?></p>

                <?php if (!empty($profile['tags'])): ?>
                    <div class="profile-tags">
                        <?php foreach (array_slice(explode(',', (string) $profile['tags']), 0, 3) as $tag): ?>
                            <span class="tag"><?= e(trim($tag)) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="profile-foot">
                    <span class="profile-meta"><?= icon('layers') ?> <?= e((string) $profile['run_count']) ?> plan<?= (int) $profile['run_count'] === 1 ? '' : 's' ?></span>
                    <span class="profile-meta"><?= icon('clock') ?> <?= $profile['last_run'] ? e(time_ago((string) $profile['last_run'])) : 'No runs yet' ?></span>
                    <a class="text-link" href="<?= url('profiles/show', ['id' => $profile['id']]) ?>">Open <?= icon('arrow-right') ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

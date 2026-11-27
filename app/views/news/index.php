<?php
$allCount = array_sum($categoryCounts);
$baseParams = [];
if ($query !== '') {
    $baseParams['q'] = $query;
}
if ($sourceId > 0) {
    $baseParams['source'] = $sourceId;
}
$pageParams = $baseParams;
if ($category !== '') {
    $pageParams['category'] = $category;
}
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Newsroom</p>
        <h1>Automation intelligence, curated.</h1>
        <p class="page-sub">Breakthroughs, tools and workflows worth stealing — pulled from sources that respect your time.</p>
    </div>
    <div class="page-actions">
        <form method="post" action="<?= url('news/fetch') ?>">
            <?= csrf_field() ?>
            <button class="btn btn--primary" type="submit" data-busy-label="Refreshing feeds…"><?= icon('refresh') ?> Refresh feeds</button>
        </form>
    </div>
</div>

<div class="news-toolbar">
    <div class="filter-tabs filter-tabs--wrap">
        <a class="filter-tab <?= $category === '' ? 'is-active' : '' ?>" href="<?= url('news', $baseParams) ?>">All<span><?= e((string) $allCount) ?></span></a>
        <?php foreach (feed_categories() as $cat): ?>
            <a class="filter-tab <?= $category === $cat ? 'is-active' : '' ?>" href="<?= url('news', array_merge($baseParams, ['category' => $cat])) ?>">
                <?= e($cat) ?><span><?= e((string) ($categoryCounts[$cat] ?? 0)) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form class="search-inline" method="get" action="<?= base_path() ?>/index.php">
        <input type="hidden" name="r" value="news">
        <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
        <label class="sr-only" for="q">Search news</label>
        <span class="search-icon"><?= icon('search') ?></span>
        <input type="search" id="q" name="q" value="<?= e($query) ?>" placeholder="Search headlines and summaries…">
        <label class="sr-only" for="source">Source</label>
        <select name="source" id="source">
            <option value="0">All sources</option>
            <?php foreach ($sources as $source): ?>
                <option value="<?= (int) $source['id'] ?>" <?= $sourceId === (int) $source['id'] ? 'selected' : '' ?>><?= e($source['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn--ghost btn--small" type="submit">Filter</button>
        <?php if ($query !== '' || $category !== '' || $sourceId > 0): ?>
            <a class="text-link" href="<?= url('news') ?>">Clear</a>
        <?php endif; ?>
    </form>
</div>

<p class="results-line">
    <?= e((string) $total) ?> item<?= $total === 1 ? '' : 's' ?>
    <?php if ($query !== ''): ?>for “<?= e($query) ?>”<?php endif; ?>
    <?php if ($lastFetched): ?><span class="dot-sep">·</span> feeds refreshed <?= e(time_ago((string) $lastFetched)) ?><?php endif; ?>
</p>

<?php if ($items === []): ?>
    <div class="empty empty--page">
        <span class="empty-icon"><?= icon('newspaper') ?></span>
        <h3><?= $total === 0 && $query === '' ? 'The newsroom is empty.' : 'No items match those filters.' ?></h3>
        <p><?= $total === 0 && $query === '' ? 'Refresh the feeds to pull the first batch. The app ships with 15 curated sources; no setup needed.' : 'Try a wider search, another category, or clear the filters.' ?></p>
        <div class="empty-actions">
            <?php if ($total === 0 && $query === ''): ?>
                <form method="post" action="<?= url('news/fetch') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn--primary" type="submit" data-busy-label="Refreshing feeds…"><?= icon('refresh') ?> Refresh now</button>
                </form>
            <?php else: ?>
                <a class="btn btn--ghost" href="<?= url('news') ?>">Clear filters</a>
            <?php endif; ?>
            <?php if (is_admin()): ?>
                <a class="btn btn--ghost" href="<?= url('settings', ['tab' => 'news']) ?>">Manage sources</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="news-grid">
        <?php foreach ($items as $item): ?>
            <?php partial('news-card', ['item' => $item]); ?>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="News pagination">
            <?php if ($page > 1): ?>
                <a class="btn btn--ghost btn--small" href="<?= url('news', array_merge($pageParams, ['page' => $page - 1])) ?>"><?= icon('arrow-left') ?> Newer</a>
            <?php else: ?>
                <span class="btn btn--ghost btn--small is-disabled"><?= icon('arrow-left') ?> Newer</span>
            <?php endif; ?>
            <span class="pagination-info">Page <?= e((string) $page) ?> of <?= e((string) $pages) ?></span>
            <?php if ($page < $pages): ?>
                <a class="btn btn--ghost btn--small" href="<?= url('news', array_merge($pageParams, ['page' => $page + 1])) ?>">Older <?= icon('arrow-right') ?></a>
            <?php else: ?>
                <span class="btn btn--ghost btn--small is-disabled">Older <?= icon('arrow-right') ?></span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

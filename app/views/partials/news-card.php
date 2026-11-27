<?php
$matchLabel = $matchLabel ?? null;
?>
<article class="news-card">
    <div class="news-meta">
        <span class="source-dot"></span>
        <span class="news-source"><?= e($item['source_name'] ?? 'Feed') ?></span>
        <span class="news-sep">·</span>
        <time datetime="<?= e($item['published_at'] ?? '') ?>"><?= e(time_ago($item['published_at'] ?? '')) ?></time>
        <?php if (!empty($item['source_category'])): ?>
            <span class="chip chip--muted chip--tiny"><?= e($item['source_category']) ?></span>
        <?php endif; ?>
        <?php if ($matchLabel): ?>
            <span class="chip chip--lime chip--tiny">Matches <?= e($matchLabel) ?></span>
        <?php endif; ?>
    </div>
    <h3 class="news-title">
        <a href="<?= e($item['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($item['title']) ?></a>
    </h3>
    <?php if (!empty($item['summary'])): ?>
        <p class="news-summary"><?= e($item['summary']) ?></p>
    <?php endif; ?>
</article>

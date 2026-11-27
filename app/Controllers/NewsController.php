<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\Feeds;

class NewsController
{
    public static function index(): void
    {
        require_member();

        $query = trim((string) ($_GET['q'] ?? ''));
        $category = (string) ($_GET['category'] ?? '');
        $sourceId = (int) ($_GET['source'] ?? 0);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        if (!in_array($category, feed_categories(), true)) {
            $category = '';
        }

        $where = ['fs.enabled = 1'];
        $params = [];

        if ($query !== '') {
            $where[] = '(fi.title LIKE ? OR fi.summary LIKE ?)';
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
        }
        if ($category !== '') {
            $where[] = 'fs.category = ?';
            $params[] = $category;
        }
        if ($sourceId > 0) {
            $where[] = 'fi.source_id = ?';
            $params[] = $sourceId;
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) db()->value(
            'SELECT COUNT(*) FROM feed_items fi JOIN feed_sources fs ON fs.id = fi.source_id WHERE ' . $whereSql,
            $params
        );

        $pages = max(1, (int) ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;

        $items = db()->all(
            'SELECT fi.*, fs.name AS source_name, fs.category AS source_category
             FROM feed_items fi
             JOIN feed_sources fs ON fs.id = fi.source_id
             WHERE ' . $whereSql . '
             ORDER BY fi.published_at DESC, fi.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );

        $sources = db()->all('SELECT id, name FROM feed_sources WHERE enabled = 1 ORDER BY name ASC');

        $categoryCounts = [];
        foreach (db()->all(
            'SELECT fs.category, COUNT(*) AS total
             FROM feed_items fi JOIN feed_sources fs ON fs.id = fi.source_id
             WHERE fs.enabled = 1 GROUP BY fs.category'
        ) as $row) {
            $categoryCounts[(string) $row['category']] = (int) $row['total'];
        }

        view('news/index', [
            'title'          => 'Newsroom',
            'active'         => 'news',
            'items'          => $items,
            'sources'        => $sources,
            'query'          => $query,
            'category'       => $category,
            'sourceId'       => $sourceId,
            'page'           => $page,
            'pages'          => $pages,
            'total'          => $total,
            'categoryCounts' => $categoryCounts,
            'lastFetched'    => db()->value('SELECT MAX(last_fetched_at) FROM feed_sources'),
        ]);
    }

    public static function fetch(): void
    {
        require_member();

        $last = (int) ($_SESSION['news_fetch_at'] ?? 0);
        if ($last > 0 && time() - $last < 45) {
            flash('info', 'Feeds were refreshed moments ago. Give it a minute before pulling again.');
            redirect('news');
        }
        $_SESSION['news_fetch_at'] = time();

        $result = Feeds::fetchAll(true);

        if ($result['skipped']) {
            flash('info', 'No enabled feeds are due right now.');
        } else {
            $message = 'Checked ' . $result['sources'] . ' source' . ($result['sources'] === 1 ? '' : 's')
                . ' — ' . $result['added'] . ' new item' . ($result['added'] === 1 ? '' : 's') . '.';
            flash('success', $message);

            if ($result['errors'] !== []) {
                flash('info', count($result['errors']) . ' source' . (count($result['errors']) === 1 ? '' : 's')
                    . ' could not be read. Status details are in Settings → News feeds.');
            }
        }

        redirect('news');
    }
}

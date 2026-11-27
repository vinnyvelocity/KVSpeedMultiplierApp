<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Fetches RSS/Atom feeds in parallel, stores deduplicated items, and finds
 * signals that match a speed profile's keywords.
 */
class Feeds
{
    /**
     * @return array{checked: int, sources: int, added: int, errors: array<int, string>, skipped: bool}
     */
    public static function fetchAll(bool $force = false): array
    {
        $sources = db()->all('SELECT * FROM feed_sources WHERE enabled = 1 ORDER BY name ASC');
        $interval = max(5, (int) config('feeds.interval_minutes', 60)) * 60;
        $now = time();
        $due = [];

        foreach ($sources as $source) {
            $last = $source['last_fetched_at'] ? strtotime((string) $source['last_fetched_at']) : 0;
            if ($force || !$last || ($now - $last) >= $interval) {
                $due[] = $source;
            }
        }

        if ($due === []) {
            return ['checked' => count($sources), 'sources' => 0, 'added' => 0, 'errors' => [], 'skipped' => true];
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $timeout = max(5, (int) config('feeds.timeout', 18));
        $multi = curl_multi_init();
        $jobs = [];

        foreach ($due as $source) {
            $ch = curl_init((string) $source['url']);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_USERAGENT      => (string) config('feeds.user_agent', 'KVSpeedMultiplier/1.0 RSS reader'),
                CURLOPT_ENCODING       => '',
                CURLOPT_HTTPHEADER     => [
                    'Accept: application/rss+xml, application/atom+xml, application/xml;q=0.9, text/xml;q=0.8, */*;q=0.5',
                ],
            ]);
            curl_multi_add_handle($multi, $ch);
            $jobs[] = ['source' => $source, 'handle' => $ch];
        }

        $running = null;
        do {
            $status = curl_multi_exec($multi, $running);
            if ($running) {
                curl_multi_select($multi, 1.0);
            }
            if ($status !== CURLM_OK) {
                break;
            }
        } while ($running > 0);

        $addedTotal = 0;
        $errors = [];
        $maxItems = max(5, (int) config('feeds.max_items_per_source', 25));
        $timestamp = date('Y-m-d H:i:s');

        foreach ($jobs as $job) {
            $ch = $job['handle'];
            $source = $job['source'];
            $body = (string) curl_multi_getcontent($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_multi_remove_handle($multi, $ch);
            curl_close($ch);

            $statusText = '';
            if ($curlError !== '') {
                $statusText = 'Connection failed: ' . $curlError;
            } elseif ($code < 200 || $code >= 300) {
                $statusText = 'HTTP ' . $code;
            } elseif (strlen($body) > 6_000_000) {
                $statusText = 'Feed too large to process.';
            } else {
                $items = self::parse($body);
                if ($items === []) {
                    $statusText = 'No readable items found.';
                } else {
                    $added = 0;
                    foreach (array_slice($items, 0, $maxItems) as $item) {
                        if (self::storeItem((int) $source['id'], $item, $timestamp)) {
                            $added++;
                        }
                    }
                    $addedTotal += $added;
                    $statusText = $added . ' new · ' . date('M j, H:i');
                }
            }

            if ($statusText === '' || str_contains($statusText, 'failed') || str_starts_with($statusText, 'HTTP') || str_starts_with($statusText, 'No readable') || str_starts_with($statusText, 'Feed too large')) {
                if ($statusText !== '') {
                    $errors[] = $source['name'] . ': ' . $statusText;
                }
            }

            db()->update('feed_sources', [
                'last_fetched_at' => date('Y-m-d H:i:s'),
                'last_status'     => mb_substr($statusText, 0, 240),
            ], 'id = ?', [(int) $source['id']]);
        }

        curl_multi_close($multi);

        // Keep the newsroom useful without letting the table grow forever.
        db()->delete('feed_items', 'published_at < ?', [date('Y-m-d H:i:s', strtotime('-180 days'))]);

        return [
            'checked' => count($sources),
            'sources' => count($due),
            'added'   => $addedTotal,
            'errors'  => $errors,
            'skipped' => false,
        ];
    }

    public static function latest(int $limit = 20, ?string $category = null): array
    {
        $sql = 'SELECT fi.*, fs.name AS source_name, fs.category AS source_category
                FROM feed_items fi
                JOIN feed_sources fs ON fs.id = fi.source_id
                WHERE fs.enabled = 1';
        $params = [];
        if ($category !== null && $category !== '') {
            $sql .= ' AND fs.category = ?';
            $params[] = $category;
        }
        $sql .= ' ORDER BY fi.published_at DESC, fi.id DESC LIMIT ' . max(1, min(100, $limit));

        return db()->all($sql, $params);
    }

    /**
     * News items whose title or summary mention this profile's keywords.
     */
    public static function relatedToProfile(array $profile, int $limit = 5): array
    {
        $keywords = self::keywords($profile);
        if ($keywords === []) {
            return [];
        }

        $sql = 'SELECT fi.*, fs.name AS source_name, fs.category AS source_category
                FROM feed_items fi
                JOIN feed_sources fs ON fs.id = fi.source_id
                WHERE fi.published_at >= ? AND fs.enabled = 1 AND (';
        $params = [date('Y-m-d H:i:s', strtotime('-75 days'))];
        $clauses = [];
        foreach ($keywords as $keyword) {
            $clauses[] = '(fi.title LIKE ? OR fi.summary LIKE ?)';
            $params[] = '%' . $keyword . '%';
            $params[] = '%' . $keyword . '%';
        }
        $sql .= implode(' OR ', $clauses) . ') ORDER BY fi.published_at DESC LIMIT ' . max(1, min(25, $limit));

        return db()->all($sql, $params);
    }

    /**
     * Extract a small set of distinctive search terms from a profile.
     *
     * @return string[]
     */
    public static function keywords(array $profile): array
    {
        $stop = [
            'about', 'after', 'again', 'being', 'build', 'built', 'business', 'could', 'doing',
            'every', 'first', 'from', 'goals', 'have', 'help', 'into', 'just', 'more', 'most',
            'much', 'need', 'other', 'over', 'project', 'really', 'should', 'skill', 'that',
            'their', 'them', 'then', 'there', 'these', 'thing', 'this', 'through', 'time',
            'using', 'want', 'with', 'work', 'would', 'your', 'speed', 'faster', 'increase',
            'increasing', 'system', 'systems', 'strategies', 'strategy',
        ];

        $terms = [];
        foreach (explode(',', (string) ($profile['tags'] ?? '')) as $tag) {
            $tag = mb_strtolower(trim($tag));
            if (mb_strlen($tag) >= 3 && !in_array($tag, $stop, true)) {
                $terms[$tag] = true;
            }
        }

        $words = preg_split('/[^a-z0-9]+/i', mb_strtolower((string) ($profile['title'] ?? ''))) ?: [];
        foreach ($words as $word) {
            if (mb_strlen($word) >= 5 && !in_array($word, $stop, true)) {
                $terms[$word] = true;
            }
        }

        $clean = [];
        foreach (array_keys($terms) as $term) {
            $term = preg_replace('/[^a-z0-9\- ]/', '', $term) ?? '';
            $term = trim($term);
            if ($term !== '' && mb_strlen($term) >= 3) {
                $clean[] = $term;
            }
        }

        return array_slice(array_values(array_unique($clean)), 0, 6);
    }

    private static function storeItem(int $sourceId, array $item, string $timestamp): bool
    {
        $title = trim((string) ($item['title'] ?? ''));
        $url = trim((string) ($item['url'] ?? ''));
        if ($title === '' || $url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $published = $item['published'] ?? '';
        $ts = $published !== '' ? strtotime($published) : false;
        if ($ts === false || $ts < 946684800) {
            $ts = time();
        }
        if ($ts > time() + 86400) {
            $ts = time();
        }

        $guid = trim((string) ($item['guid'] ?? ''));
        $fingerprint = sha1($guid !== '' ? $guid : $url);

        return db()->insertIgnore('feed_items', [
            'source_id'    => $sourceId,
            'fingerprint'  => $fingerprint,
            'title'        => mb_substr($title, 0, 500),
            'summary'      => self::cleanSummary((string) ($item['summary'] ?? '')),
            'url'          => mb_substr($url, 0, 1000),
            'published_at' => date('Y-m-d H:i:s', $ts),
            'created_at'   => $timestamp,
        ]);
    }

    /**
     * @return array<int, array{title: string, url: string, summary: string, guid: string, published: string}>
     */
    private static function parse(string $body): array
    {
        $body = trim($body);
        if ($body === '' || strlen($body) > 6_000_000) {
            return [];
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, \SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false) {
            return [];
        }

        $items = [];

        // RSS 2.0
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $entry) {
                $content = $entry->children('http://purl.org/rss/1.0/modules/content/');
                $dc = $entry->children('http://purl.org/dc/elements/1.1/');
                $summary = self::text($entry->description);
                if (trim($summary) === '') {
                    $summary = self::text($content->encoded);
                }
                $items[] = [
                    'title'     => self::text($entry->title),
                    'url'       => self::text($entry->link),
                    'summary'   => $summary,
                    'guid'      => self::text($entry->guid),
                    'published' => self::text($entry->pubDate) ?: self::text($dc->date),
                ];
            }
            return $items;
        }

        // Atom
        $entries = $xml->entry;
        if (!isset($entries) || count($entries) === 0) {
            $entries = $xml->children('http://www.w3.org/2005/Atom')->entry;
        }
        if (isset($entries) && count($entries) > 0) {
            foreach ($entries as $entry) {
                $url = '';
                foreach ($entry->link as $link) {
                    $attributes = $link->attributes();
                    $href = (string) ($attributes['href'] ?? '');
                    $rel = (string) ($attributes['rel'] ?? 'alternate');
                    if ($href !== '' && ($rel === 'alternate' || $rel === '')) {
                        $url = $href;
                        break;
                    }
                    if ($href !== '' && $url === '') {
                        $url = $href;
                    }
                }

                $summary = self::text($entry->summary);
                if (trim($summary) === '') {
                    $summary = self::text($entry->content);
                }

                $items[] = [
                    'title'     => self::text($entry->title),
                    'url'       => $url,
                    'summary'   => $summary,
                    'guid'      => self::text($entry->id),
                    'published' => self::text($entry->published) ?: self::text($entry->updated),
                ];
            }
            return $items;
        }

        // RSS 1.0 / RDF
        if (isset($xml->item)) {
            foreach ($xml->item as $entry) {
                $dc = $entry->children('http://purl.org/dc/elements/1.1/');
                $items[] = [
                    'title'     => self::text($entry->title),
                    'url'       => self::text($entry->link),
                    'summary'   => self::text($entry->description),
                    'guid'      => self::text($entry->guid),
                    'published' => self::text($dc->date),
                ];
            }
        }

        return $items;
    }

    private static function text(mixed $node): string
    {
        if ($node === null) {
            return '';
        }
        return trim((string) $node);
    }

    private static function cleanSummary(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe)[^>]*>.*?</\1>#is', ' ', $html) ?? '';
        $html = preg_replace('#<(br|/p|/div|/li|/h[1-6])[^>]*>#i', ' ', $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        if (mb_strlen($text) > 300) {
            $text = rtrim(mb_substr($text, 0, 299)) . '…';
        }
        return $text;
    }
}

<?php
declare(strict_types=1);

namespace App;

/**
 * Lazily seeds system prompt presets and the curated newsroom.
 * Idempotent, with a file lock so concurrent first requests cannot double-seed.
 */
class Seed
{
    public static function ensure(Database $db): void
    {
        if (self::alreadySeeded($db)) {
            return;
        }

        $lockPath = STORAGE_PATH . '/seed.lock';
        $lock = @fopen($lockPath, 'c');

        if ($lock !== false && flock($lock, LOCK_EX)) {
            try {
                if (!self::alreadySeeded($db)) {
                    self::run($db);
                }
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
            return;
        }

        self::run($db);
    }

    private static function alreadySeeded(Database $db): bool
    {
        $row = $db->one("SELECT v FROM app_meta WHERE k = 'seeded'");
        return $row !== null && (string) ($row['v'] ?? '') === '1';
    }

    private static function run(Database $db): void
    {
        $data = require APP_PATH . '/data/defaults.php';
        $now = date('Y-m-d H:i:s');

        $db->pdo->beginTransaction();
        try {
            foreach ($data['presets'] as $index => $preset) {
                $db->insert('prompt_presets', [
                    'user_id'    => null,
                    'label'      => $preset['label'],
                    'template'   => $preset['template'],
                    'is_system'  => 1,
                    'sort_order' => $index + 1,
                    'created_at' => $now,
                ]);
            }

            foreach ($data['feeds'] as $feed) {
                $db->insertIgnore('feed_sources', [
                    'name'        => $feed['name'],
                    'url'         => $feed['url'],
                    'category'    => $feed['category'],
                    'enabled'     => 1,
                    'created_at'  => $now,
                ]);
            }

            $db->insertIgnore('app_meta', ['k' => 'seeded', 'v' => '1']);
            $db->pdo->commit();
        } catch (\Throwable $error) {
            if ($db->pdo->inTransaction()) {
                $db->pdo->rollBack();
            }
            throw $error;
        }
    }
}

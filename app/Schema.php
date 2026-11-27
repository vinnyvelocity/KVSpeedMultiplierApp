<?php
declare(strict_types=1);

namespace App;

/**
 * Installs the SQL file matching the configured driver.
 */
class Schema
{
    public static function install(Database $db): void
    {
        $driver = $db->driver() === 'sqlite' ? 'sqlite' : 'mysql';
        $file = ROOT_PATH . '/database/schema.' . $driver . '.sql';
        if (!is_file($file)) {
            throw new \RuntimeException('Schema file is missing: ' . $file);
        }

        $sql = (string) file_get_contents($file);
        $lines = preg_split('/\R/', $sql) ?: [];
        $cleaned = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $cleaned[] = $line;
        }

        foreach (explode(';', implode("\n", $cleaned)) as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                $db->pdo->exec($statement);
            }
        }
    }
}

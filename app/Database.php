<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Thin PDO wrapper. Works with MySQL/MariaDB (production) and SQLite (local preview).
 * Application SQL sticks to portable syntax so both drivers behave the same.
 */
class Database
{
    public PDO $pdo;
    private string $driver;

    public function __construct(array $cfg)
    {
        $this->driver = strtolower((string) ($cfg['driver'] ?? 'mysql'));

        if ($this->driver === 'sqlite') {
            $path = (string) ($cfg['sqlite_path'] ?? (STORAGE_PATH . '/kvspeed.sqlite'));
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $this->pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $this->pdo->exec('PRAGMA foreign_keys = ON');
            $this->pdo->exec('PRAGMA journal_mode = WAL');
            $this->pdo->exec('PRAGMA busy_timeout = 5000');
            return;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $cfg['host'] ?? 'localhost',
            (int) ($cfg['port'] ?? 3306),
            $cfg['database'] ?? ''
        );

        $this->pdo = new PDO($dsn, (string) ($cfg['username'] ?? ''), (string) ($cfg['password'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
        $this->pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function q(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($params));
        return $stmt;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->q($sql, $params)->fetchAll();
    }

    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->q($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function value(string $sql, array $params = []): mixed
    {
        $row = $this->q($sql, $params)->fetch(PDO::FETCH_NUM);
        return $row === false ? null : $row[0];
    }

    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = 'INSERT INTO ' . $this->quote($table)
            . ' (' . implode(', ', array_map([$this, 'quote'], $columns)) . ')'
            . ' VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';

        $this->q($sql, array_values($data));
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Insert a row, silently skipping unique-key collisions.
     * Returns true when the row was actually written.
     */
    public function insertIgnore(string $table, array $data): bool
    {
        $columns = array_keys($data);
        $verb = $this->driver === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
        $sql = $verb . ' INTO ' . $this->quote($table)
            . ' (' . implode(', ', array_map([$this, 'quote'], $columns)) . ')'
            . ' VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';

        return $this->q($sql, array_values($data))->rowCount() > 0;
    }

    public function update(string $table, array $data, string $where, array $params = []): int
    {
        if ($data === []) {
            return 0;
        }
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = $this->quote($column) . ' = ?';
        }
        $sql = 'UPDATE ' . $this->quote($table) . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;

        return $this->q($sql, array_merge(array_values($data), $params))->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        return $this->q('DELETE FROM ' . $this->quote($table) . ' WHERE ' . $where, $params)->rowCount();
    }

    public function quote(string $identifier): string
    {
        $identifier = str_replace(['`', '"'], '', $identifier);
        return $this->driver === 'sqlite' ? '"' . $identifier . '"' : '`' . $identifier . '`';
    }
}

<?php
declare(strict_types=1);

namespace App;

/**
 * Session-backed authentication with conservative password handling.
 */
class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        $id = $_SESSION['uid'] ?? null;
        if (!$id) {
            return null;
        }

        $user = db()->one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$user) {
            unset($_SESSION['uid']);
            return null;
        }

        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function attempt(string $email, string $password): bool
    {
        $email = mb_strtolower(trim($email));
        $user = db()->one('SELECT * FROM users WHERE email = ?', [$email]);

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return false;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            db()->update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [(int) $user['id']]);
            $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        self::login($user);
        return true;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $user['id'];
        self::$user = $user;
        self::$loaded = true;
    }

    /**
     * @return array{0: bool, 1: string} success flag plus message
     */
    public static function register(string $name, string $email, string $password): array
    {
        $name = trim($name);
        $email = mb_strtolower(trim($email));

        if (mb_strlen($name) < 2) {
            return [false, 'Please enter your name.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [false, 'That email address does not look right.'];
        }
        if (strlen($password) < 8) {
            return [false, 'Use at least 8 characters for your password.'];
        }
        if (db()->one('SELECT id FROM users WHERE email = ?', [$email])) {
            return [false, 'An account with that email already exists.'];
        }

        $now = date('Y-m-d H:i:s');
        $isFirstUser = (int) db()->value('SELECT COUNT(*) FROM users') === 0;

        try {
            $id = db()->insert('users', [
                'name'            => $name,
                'email'           => $email,
                'password_hash'   => password_hash($password, PASSWORD_DEFAULT),
                'is_admin'        => $isFirstUser ? 1 : 0,
                'membership_status' => 'inactive',
                'ai_calls_count'  => 0,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        } catch (\PDOException) {
            return [false, 'That account could not be created. Please try again.'];
        }

        $user = db()->one('SELECT * FROM users WHERE id = ?', [$id]);
        if (!$user) {
            return [false, 'Your account was created, but sign-in failed. Try signing in.'];
        }

        self::login($user);
        return [true, 'Welcome to KVSpeed.'];
    }

    public static function logout(): void
    {
        unset($_SESSION['uid']);
        self::$user = null;
        self::$loaded = true;
        session_regenerate_id(true);
    }

    public static function refresh(): void
    {
        self::$loaded = false;
        self::$user = null;
        self::user();
    }

    public static function update(array $fields): void
    {
        $id = self::id();
        if (!$id || $fields === []) {
            return;
        }
        $fields['updated_at'] = date('Y-m-d H:i:s');
        db()->update('users', $fields, 'id = ?', [$id]);
        self::refresh();
    }
}

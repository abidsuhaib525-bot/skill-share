<?php
declare(strict_types=1);

/**
 * Visitor accounts.
 *
 * The product is open to anyone who signs up; every account shares the owner's
 * cookie session, so a visitor never needs their own Skillshare plan. Accounts
 * live in data/users.json, passwords only as password_hash() verifiers.
 */
final class Users
{
    private const SESSION   = 'ssdl_user';
    private const IDLE      = 30 * 86400;
    private const MAX_TRIES = 8;
    private const WINDOW    = 600;
    private const TRIES     = DATA_DIR . '/login_tries.json';

    private static ?array $rows = null;

    /* ---------- storage ---------- */

    public static function all(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }

        $file = DATA_DIR . '/users.json';
        if (!is_file($file)) {
            return self::$rows = [];
        }

        $raw = @file_get_contents($file);
        $rows = $raw ? json_decode($raw, true) : null;

        return self::$rows = is_array($rows) ? $rows : [];
    }

    private static function write(array $rows): void
    {
        @file_put_contents(
            DATA_DIR . '/users.json',
            json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
        self::$rows = $rows;
    }

    public static function find(string $email): ?array
    {
        $email = strtolower(trim($email));
        foreach (self::all() as $row) {
            if (strtolower((string)$row['email']) === $email) {
                return $row;
            }
        }
        return null;
    }

    public static function count(): int
    {
        return count(self::all());
    }

    /* ---------- signup / login ---------- */

    public static function register(string $name, string $email, string $password): array
    {
        $name  = trim($name);
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('email sahi nahi lag raha');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('password kam az kam 8 characters ka ho');
        }
        if (self::find($email) !== null) {
            throw new RuntimeException('ye email pehle se registered hai — login karein');
        }

        $row = [
            'name'    => $name !== '' ? $name : strstr($email, '@', true),
            'email'   => $email,
            'hash'    => password_hash($password, PASSWORD_DEFAULT),
            'created' => gmdate('c'),
        ];

        $rows = self::all();
        $rows[] = $row;
        self::write($rows);

        self::start();
        session_regenerate_id(true);
        $_SESSION['user']  = $email;
        $_SESSION['name']  = $row['name'];
        $_SESSION['seen']  = time();

        return $row;
    }

    public static function login(string $email, string $password): bool
    {
        $row = self::find($email);

        if ($row === null || !password_verify($password, (string)$row['hash'])) {
            self::noteFailure();
            return false;
        }

        self::start();
        session_regenerate_id(true);
        $_SESSION['user'] = $row['email'];
        $_SESSION['name'] = $row['name'];
        $_SESSION['seen'] = time();
        self::clearFailures();

        return true;
    }

    public static function current(): ?array
    {
        self::start();

        if (empty($_SESSION['user'])) {
            return null;
        }

        if (time() - (int)($_SESSION['seen'] ?? 0) > self::IDLE) {
            self::logout();
            return null;
        }

        $_SESSION['seen'] = time();

        return [
            'email' => (string)$_SESSION['user'],
            'name'  => (string)($_SESSION['name'] ?? $_SESSION['user']),
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool)($p['secure'] ?? false), (bool)($p['httponly'] ?? true));
        }
        session_destroy();
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name(self::SESSION);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** The app and every API action that touches the owner's cookies. */
    public static function ok(): bool
    {
        return self::current() !== null || Admin::user() !== null;
    }

    public static function requirePage(): array
    {
        $user = self::current();
        if ($user === null) {
            header('Location: /login?next=' . urlencode((string)($_SERVER['REQUEST_URI'] ?? '/app')), true, 303);
            exit;
        }
        return $user;
    }

    public static function requireJson(): void
    {
        if (self::ok()) {
            return;
        }

        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'login zaroori hai', 'login' => '/login']);
        exit;
    }

    /* ---------- throttle ---------- */

    public static function blockedFor(): int
    {
        $tries = self::recent();
        if (count($tries) < self::MAX_TRIES) {
            return 0;
        }
        return max(0, self::WINDOW - (time() - min($tries)));
    }

    private static function noteFailure(): void
    {
        $all = self::read();
        $ip  = self::ip();
        $all[$ip]   = self::recent();
        $all[$ip][] = time();
        @file_put_contents(self::TRIES, json_encode($all), LOCK_EX);
    }

    private static function clearFailures(): void
    {
        $all = self::read();
        unset($all[self::ip()]);
        @file_put_contents(self::TRIES, json_encode($all), LOCK_EX);
    }

    private static function recent(): array
    {
        $mine = self::read()[self::ip()] ?? [];
        return array_values(array_filter(
            is_array($mine) ? $mine : [],
            static fn(int $t): bool => (time() - $t) < self::WINDOW
        ));
    }

    private static function read(): array
    {
        if (!is_file(self::TRIES)) {
            return [];
        }
        $j = json_decode((string)@file_get_contents(self::TRIES), true);
        return is_array($j) ? $j : [];
    }

    private static function ip(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? 'local');
    }
}
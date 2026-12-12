<?php
declare(strict_types=1);

/**
 * Admin authentication.
 *
 * The owner is the only account: credentials live in data/config.json, the
 * password as a hash. The session is server-side, HttpOnly, SameSite=Lax, and
 * expires after eight idle hours. Failed logins are throttled per IP.
 */
final class Admin
{
    private const SESSION    = 'ssdl_admin';
    private const IDLE       = 8 * 3600;
    private const MAX_TRIES  = 5;
    private const WINDOW     = 600;
    private const TRIES_FILE = DATA_DIR . '/admin_tries.json';

    private const DEFAULT_EMAIL = 'abidsuhaib525@gmail.com';
    private const DEFAULT_PASS  = 'Suhaib@Abid__525';

    public static function credentials(): array
    {
        $cfg = Store::config();

        if (!isset($cfg['admin']['email'], $cfg['admin']['hash'])) {
            $cfg['admin'] = [
                'email' => self::DEFAULT_EMAIL,
                // never store the plain password, only a verifier
                'hash'  => password_hash(self::DEFAULT_PASS, PASSWORD_DEFAULT),
                'since' => gmdate('c'),
            ];
            Store::saveConfig($cfg);
        }

        return $cfg['admin'];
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

    public static function user(): ?array
    {
        self::start();

        if (empty($_SESSION['admin'])) {
            return null;
        }

        if (time() - (int)($_SESSION['seen'] ?? 0) > self::IDLE) {
            self::logout();
            return null;
        }

        $_SESSION['seen'] = time();

        return ['email' => (string)$_SESSION['admin'], 'at' => (int)($_SESSION['at'] ?? 0)];
    }

    public static function login(string $email, string $password): bool
    {
        $creds = self::credentials();

        $emailOk = hash_equals(strtolower($creds['email']), strtolower(trim($email)));
        $passOk  = password_verify($password, (string)$creds['hash']);

        if (!$emailOk || !$passOk) {
            self::noteFailure();
            return false;
        }

        self::start();
        session_regenerate_id(true);
        $_SESSION['admin'] = $creds['email'];
        $_SESSION['at']    = time();
        $_SESSION['seen']  = time();
        self::clearFailures();

        return true;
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

    public static function requireJson(): void
    {
        if (self::user() !== null) {
            return;
        }

        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'admin login chahiye', 'login' => '/admin']);
        exit;
    }

    /* ---- brute-force throttle ---- */

    public static function blockedFor(): int
    {
        $tries = self::recentTries();
        if (count($tries) < self::MAX_TRIES) {
            return 0;
        }
        $oldest = min($tries);
        return max(0, self::WINDOW - (time() - $oldest));
    }

    public static function noteFailure(): void
    {
        $all = self::readTries();
        $ip  = self::ip();
        $all[$ip] = array_values(array_filter(
            $all[$ip] ?? [],
            static fn(int $t): bool => (time() - $t) < self::WINDOW
        ));
        $all[$ip][] = time();
        @file_put_contents(self::TRIES_FILE, json_encode($all), LOCK_EX);
    }

    public static function clearFailures(): void
    {
        $all = self::readTries();
        unset($all[self::ip()]);
        @file_put_contents(self::TRIES_FILE, json_encode($all), LOCK_EX);
    }

    private static function recentTries(): array
    {
        $all = self::readTries();
        return array_values(array_filter(
            $all[self::ip()] ?? [],
            static fn(int $t): bool => (time() - $t) < self::WINDOW
        ));
    }

    private static function readTries(): array
    {
        if (!is_file(self::TRIES_FILE)) {
            return [];
        }
        $j = json_decode((string)@file_get_contents(self::TRIES_FILE), true);
        return is_array($j) ? $j : [];
    }

    private static function ip(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? 'local');
    }
}
<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('DATA_DIR', APP_ROOT . '/data');
define('CACHE_DIR', DATA_DIR . '/cache');
define('COOKIE_FILE', DATA_DIR . '/cookies.txt');
define('JAR_FILE', DATA_DIR . '/jar.txt');
define('CONFIG_FILE', DATA_DIR . '/config.json');

date_default_timezone_set('UTC');
ini_set('display_errors', '0');
error_reporting(E_ALL);

foreach ([DATA_DIR, CACHE_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

require APP_ROOT . '/app/Store.php';
require APP_ROOT . '/app/Admin.php';
require APP_ROOT . '/app/Users.php';
require APP_ROOT . '/app/Http.php';
require APP_ROOT . '/app/Resolver.php';
require APP_ROOT . '/app/ZipStream.php';
require APP_ROOT . '/app/Downloader.php';

function json_out(array $payload, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $message, int $code = 400, string $hint = ''): never
{
    json_out(['ok' => false, 'error' => $message, 'hint' => $hint], $code);
}

function http_client(): Http
{
    $cfg = Store::config();
    return new Http(COOKIE_FILE, $cfg['proxy'] ?? null, (int)($cfg['timeout'] ?? 30));
}
<?php
declare(strict_types=1);

/**
 * Router for the PHP built-in server.
 *
 * `php -S host:port -t . router.php` so that /admin works without the
 * trailing slash. Everything else falls through to the files on disk.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';

// normalise: "/admin", "/admin/", "/admin/index.php" all land on admin.php
$trim = rtrim($path, '/');

if ($trim === '/admin') {
    require __DIR__ . '/admin.php';
    return true;
}

// let the built-in server handle real files (php scripts included)
$file = __DIR__ . $trim;

if ($trim !== '' && is_file($file)) {
    return false;
}

if ($trim === '' || is_dir($file)) {
    foreach (['index.php', 'index.html'] as $index) {
        $candidate = rtrim($file, '/\\') . DIRECTORY_SEPARATOR . $index;
        if (is_file($candidate)) {
            require $candidate;
            return true;
        }
    }
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "404 not found\n";
return true;
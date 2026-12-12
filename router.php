<?php
declare(strict_types=1);

/**
 * Router for the PHP built-in server.
 *
 *   php -S 127.0.0.1:8090 -t . router.php
 *
 * Clean URLs: / /login /signup /logout /app /admin. Everything else falls
 * through to the files on disk.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$trim = rtrim($path, '/');
if ($trim === '') {
    $trim = '/';
}

$routes = [
    '/'        => 'landing.php',
    '/login'   => 'login.php',
    '/signup'  => 'login.php',
    '/logout'  => 'logout.php',
    '/app'     => 'app.php',
    '/admin'   => 'admin.php',
];

if (isset($routes[$trim])) {
    if ($trim === '/signup') {
        $_GET['mode'] = 'signup';
    }
    require __DIR__ . '/' . $routes[$trim];
    return true;
}

$file = __DIR__ . $trim;

if ($file !== __DIR__ . '/' && is_file($file)) {
    return false;
}

if (is_dir($file)) {
    foreach (['index.php', 'index.html'] as $index) {
        $candidate = rtrim($file, '/\\') . DIRECTORY_SEPARATOR . $index;
        if (is_file($candidate)) {
            require $candidate;
            return true;
        }
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><meta charset="utf-8"><title>404</title>'
   . '<body style="font:16px/1.6 system-ui;padding:60px;text-align:center">'
   . '<h1 style="font-size:2rem;margin:0 0 8px">404</h1>'
   . '<p style="color:#5d7166">Ye page nahi mila. <a href="/">Landing page</a></p>';
return true;
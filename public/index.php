<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (PHP_SAPI === 'cli-server' && $path === '/style.css') return false;

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/web.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf(), (string) ($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Your session expired. Go back, refresh and try again.');
}

$routes = [
    '/' => 'home', '/register' => 'register', '/login' => 'login', '/logout' => 'logout',
    '/quote' => 'quote', '/advisor' => 'advisor', '/retirement' => 'retirement',
    '/dashboard' => 'dashboard', '/policy' => 'policy', '/claim' => 'claim', '/family' => 'family',
    '/document' => 'document', '/admin' => 'admin', '/admin/products' => 'admin_products',
];

try {
    if (!isset($routes[$path])) not_found();
    require __DIR__ . "/../src/pages/{$routes[$path]}.php";
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo 'Something went wrong. Please try again.';
}

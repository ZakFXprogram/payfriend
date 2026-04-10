<?php
/**
 * Router for PHP built-in server.
 * Run: php -S localhost:8080 -t public public/router.php
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve static files directly
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// Route everything else through index.php
require __DIR__ . '/index.php';

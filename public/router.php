<?php
// Router for PHP's built-in server (does the job of .htaccess):
//   php -S localhost:8000 -t public public/router.php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Serve real files (CSS, images) directly
if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

if ($path === '/' || $path === '/index.php') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require __DIR__ . '/index.php';
    return true;
}

$_GET['c'] = trim($path, '/');
$_SERVER['SCRIPT_NAME'] = '/redirect.php';
require __DIR__ . '/redirect.php';

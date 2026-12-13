<?php
require_once __DIR__ . '/../src/functions.php';

$code = $_GET['c'] ?? '';

if (is_string($code) && preg_match('/^[A-Za-z0-9_-]{1,16}$/', $code) && ($row = find_by_code($code))) {
    register_click((int) $row['id']);
    // 302 so browsers don't cache the redirect and every click gets counted
    header('Cache-Control: no-store');
    header('Location: ' . $row['long_url'], true, 302);
    exit;
}

http_response_code(404);
$base = base_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link not found</title>
    <link rel="stylesheet" href="<?= e($base) ?>/assets/style.css">
</head>
<body>
<main class="container not-found">
    <h1>404</h1>
    <p>This short link doesn't exist or has been removed.</p>
    <a href="<?= e($base) ?>/" class="btn">Create a short link</a>
</main>
</body>
</html>

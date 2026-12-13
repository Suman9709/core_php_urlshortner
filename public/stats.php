<?php
// JSON endpoint used by the home page to refresh click counts without reloading
require_once __DIR__ . '/../src/functions.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$stats = total_stats();
$items = [];
foreach (recent_urls(10) as $row) {
    $items[$row['short_code']] = (int) $row['clicks'];
}

echo json_encode([
    'links'  => (int) $stats['links'],
    'clicks' => (int) $stats['clicks'],
    'items'  => $items,
]);

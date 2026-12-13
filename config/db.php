<?php

function load_env(string $path): void
{
    if (!is_file($path)) {
        http_response_code(500);
        exit('Missing .env file. Copy .env.example to .env and add your database details.');
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue; // skip blanks, comments and invalid lines
        }
        [$key, $value] = explode('=', $line, 2);
        $value = trim($value);
        // Remove surrounding quotes: DB_PASS="secret" or 'secret'
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $_ENV[trim($key)] = $value;
    }
}

/** Read a setting from .env, with a default if it's missing. */
function env(string $key, string $default = ''): string
{
    return $_ENV[$key] ?? $default;
}

load_env(__DIR__ . '/../.env');

define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', (int) env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'url_shortener'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS'));

// Length of generated short codes (6 chars of base62 = ~56 billion combinations)
const CODE_LENGTH = 6;

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Check config/db.php. (' . htmlspecialchars($e->getMessage()) . ')');
        }
    }

    return $pdo;
}

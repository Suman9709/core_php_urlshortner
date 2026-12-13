<?php
require_once __DIR__ . '/../config/db.php';

/** Escape output for HTML. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Base URL of the public folder, e.g. http://localhost:8000 or http://localhost/urlshortner_php/public */
function base_url(): string
{
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? null) == 443;
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

    return $scheme . '://' . $host . $dir;
}

/** Only accept absolute http/https URLs. */
function is_valid_url(string $url): bool
{
    if (strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

/** Random base62 code using a cryptographically secure generator. */
function generate_code(int $length = CODE_LENGTH): string
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $max   = strlen($chars) - 1;
    $code  = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $max)];
    }
    return $code;
}

/** Custom aliases: 3–16 letters, digits, - or _. */
function is_valid_alias(string $alias): bool
{
    $reserved = ['assets', 'index', 'redirect', 'router', 'stats', 'admin', 'api'];
    return preg_match('/^[A-Za-z0-9_-]{3,16}$/', $alias) && !in_array(strtolower($alias), $reserved, true);
}

function find_by_code(string $code): ?array
{
    $stmt = db()->prepare('SELECT * FROM urls WHERE short_code = ? LIMIT 1');
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

function find_by_long_url(string $url): ?array
{
    $stmt = db()->prepare('SELECT * FROM urls WHERE long_url = ? LIMIT 1');
    $stmt->execute([$url]);
    return $stmt->fetch() ?: null;
}

/**
 * Create a short link and return its short code.
 * Without an alias, the same long URL reuses its existing code.
 * @throws InvalidArgumentException when the alias is already taken
 */
function create_short_url(string $longUrl, string $alias = ''): string
{
    if ($alias !== '') {
        if (find_by_code($alias)) {
            throw new InvalidArgumentException('That custom alias is already taken.');
        }
        $stmt = db()->prepare('INSERT INTO urls (long_url, short_code) VALUES (?, ?)');
        $stmt->execute([$longUrl, $alias]);
        return $alias;
    }

    if ($existing = find_by_long_url($longUrl)) {
        return $existing['short_code'];
    }

    // Retry on the (very unlikely) chance of a collision with the UNIQUE index
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $code = generate_code();
        try {
            $stmt = db()->prepare('INSERT INTO urls (long_url, short_code) VALUES (?, ?)');
            $stmt->execute([$longUrl, $code]);
            return $code;
        } catch (PDOException $ex) {
            if ($ex->errorInfo[1] != 1062) { // 1062 = duplicate key
                throw $ex;
            }
        }
    }
    throw new RuntimeException('Could not generate a unique code. Please try again.');
}

function register_click(int $id): void
{
    $stmt = db()->prepare('UPDATE urls SET clicks = clicks + 1, last_clicked = NOW() WHERE id = ?');
    $stmt->execute([$id]);
}

function recent_urls(int $limit = 10): array
{
    $stmt = db()->prepare('SELECT * FROM urls ORDER BY created_at DESC, id DESC LIMIT ?');
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function total_stats(): array
{
    return db()->query('SELECT COUNT(*) AS links, COALESCE(SUM(clicks), 0) AS clicks FROM urls')->fetch();
}

/* ---------- CSRF protection ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

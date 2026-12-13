<?php
// ------------------------------------------------------------
//  Database settings: change these to match your MySQL setup
// ------------------------------------------------------------
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'url_shortener';
const DB_USER = 'root';
const DB_PASS = 'Begusarai@1';          // XAMPP default is empty; put your Workbench password here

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

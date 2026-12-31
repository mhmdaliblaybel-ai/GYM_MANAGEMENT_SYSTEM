<?php
/**
 * db.php
 * Creates ONE PDO connection to MySQL that every page re-uses ($pdo).
 * PDO + prepared statements protect the application against SQL injection.
 */
require_once __DIR__ . '/config.php';

try {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw exceptions on SQL errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as associative arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    // Friendly message instead of a raw PHP error
    $detail = DEBUG_MODE ? htmlspecialchars($e->getMessage()) : '';
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database error</title></head>'
       . '<body style="background:#0b0b0d;color:#eee;font-family:Arial;padding:40px">'
       . '<h1 style="color:#f5a623">Database connection failed</h1>'
       . '<p>1. Start <b>Apache</b> and <b>MySQL</b> in the XAMPP Control Panel.</p>'
       . '<p>2. Import <code>database/02_create_tables.sql</code> then <code>database/03_insert_data.sql</code> in phpMyAdmin.</p>'
       . '<p>3. Check the credentials in <code>config.php</code>.</p>'
       . '<p style="color:#888">' . $detail . '</p></body></html>';
    exit;
}

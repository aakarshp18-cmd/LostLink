<?php
/**
 * LostLink - Database Configuration & Connection (PDO)
 * Configured for local XAMPP MySQL server.
 */

define('DB_HOST', 'localhost');
define('DB_PORT', getenv('LOSTLINK_DB_PORT') ?: '3306');
define('DB_NAME', 'lostlink');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Compute base URL path dynamically so assets and links work at
 * http://localhost/lostlink/ or any subpath/port.
 */
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    // If inside /admin/, strip /admin/script.php to get project root URL
    if (strpos($scriptName, '/admin/') !== false) {
        $base = substr($scriptName, 0, strpos($scriptName, '/admin/'));
    } else {
        $base = rtrim(dirname($scriptName), '/');
    }
    define('BASE_URL', $base === '' ? '' : $base);
}

/**
 * Get shared PDO database connection instance.
 *
 * @return PDO
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('LostLink DB Connection Error: ' . $e->getMessage());
        http_response_code(500);
        exit(
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#0a0f0d;color:#f0fdf4;display:flex;align-items:center;justify-content:center;min-height:100svh;margin:0;}'
            . '.box{background:#111915;padding:2rem;border-radius:14px;box-shadow:0 12px 30px rgba(16,185,129,.14);max-width:520px;border:1px solid #24382e;}'
            . 'h1{margin-top:0;color:#4ade80;font-size:1.35rem;}code{background:#1a2720;color:#86efac;padding:2px 6px;border-radius:4px;}</style></head>'
            . '<body><div class="box"><h1>Database Connection Required</h1>'
            . '<p>LostLink could not connect to the MySQL database <code>lostlink</code>.</p>'
            . '<p>Please ensure <strong>Apache</strong> and <strong>MySQL</strong> are running in XAMPP and import <code>database/lostlink.sql</code> via phpMyAdmin.</p>'
            . '</div></body></html>'
        );
    }
}

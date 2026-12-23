<?php
/**
 * Database Connection (PDO - MySQL primary, with automatic local SQLite fallback when MySQL is stopped)
 * Update DB_HOST, DB_NAME, DB_USER, DB_PASS for your XAMPP or cPanel environment.
 */

$isLocalhost = PHP_SAPI === 'cli' || preg_match('/^(127\.0\.0\.1|localhost)(:\d+)?$/i', $_SERVER['HTTP_HOST'] ?? '');

if ($isLocalhost) {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
    define('DB_NAME', getenv('DB_NAME') ?: 'salescorporation');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
} else {
    // ByetHost Production (davindersalesco.byethost32.com)
    define('DB_HOST', getenv('DB_HOST') ?: 'sql300.byethost32.com');
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
    define('DB_NAME', getenv('DB_NAME') ?: 'b32_43747626_trader'); // Match DB name created in VistaPanel
    define('DB_USER', getenv('DB_USER') ?: 'b32_43747626');
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'YOUR_BYETHOST_PASSWORD');
}
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (in_array('mysql', PDO::getAvailableDrivers(), true)) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        } catch (PDOException $e) {
            error_log('MySQL unavailable (' . $e->getMessage() . '), checking local SQLite fallback.');
        }
    }

    // Automatic local SQLite fallback for instant localhost preview without MySQL running
    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $sqlitePath = __DIR__ . DIRECTORY_SEPARATOR . 'local_dev.sqlite';
        $needsSeed = !file_exists($sqlitePath) || filesize($sqlitePath) === 0;
        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        if ($needsSeed) {
            seedSqliteFromSql($pdo, dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database.sql');
        }
        return $pdo;
    }

    http_response_code(500);
    exit('Database connection error. Please start MySQL and check config/database.php.');
}

function seedSqliteFromSql(PDO $pdo, string $sqlFile): void
{
    if (!is_file($sqlFile)) {
        return;
    }
    $sql = file_get_contents($sqlFile);
    // Strip MySQL-only statements & convert MySQL DDL syntax to SQLite
    $sql = preg_replace('/^--.*$/m', '', $sql);
    $sql = preg_replace('/^SET\s+[^;]+;/im', '', $sql);
    $sql = preg_replace('/^CREATE\s+DATABASE\s+[^;]+;/im', '', $sql);
    $sql = preg_replace('/^USE\s+[^;]+;/im', '', $sql);
    $sql = preg_replace('/^DROP\s+TABLE\s+IF\s+EXISTS\s+[^;]+;/im', '', $sql);
    $sql = preg_replace('/\bINT\s+UNSIGNED\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
    $sql = preg_replace('/\bINT\s+UNSIGNED\b/i', 'INTEGER', $sql);
    $sql = preg_replace('/\bTINYINT\(1\)\b/i', 'INTEGER', $sql);
    $sql = preg_replace('/\bENUM\([^)]+\)/i', 'TEXT', $sql);
    $sql = preg_replace('/\bMEDIUMTEXT\b/i', 'TEXT', $sql);
    $sql = preg_replace('/\bON\s+UPDATE\s+CURRENT_TIMESTAMP\b/i', '', $sql);
    $sql = preg_replace('/,\s*PRIMARY\s+KEY\s*\([^)]+\)/i', '', $sql);
    $sql = preg_replace('/,\s*(?:UNIQUE\s+)?KEY\s+`[^`]+`\s*\([^)]+\)/i', '', $sql);
    $sql = preg_replace('/,\s*CONSTRAINT\s+`[^`]+`\s+FOREIGN\s+KEY\s*\([^)]+\)\s+REFERENCES\s+`[^`]+`\s*\([^)]+\)(?:\s+ON\s+DELETE\s+(?:CASCADE|SET\s+NULL))?/i', '', $sql);
    $sql = preg_replace('/\)\s*ENGINE=InnoDB[^;]*;/i', ');', $sql);
    $sql = str_replace("\\'", "''", $sql);

    // Execute statements individually
    $stmts = array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sql)));
    foreach ($stmts as $stmt) {
        if ($stmt !== '') {
            $pdo->exec($stmt . ';');
        }
    }
}

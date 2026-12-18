<?php
/**
 * Database connection (PDO singleton).
 * Usage: $pdo = Database::get();
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            try {
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
                ]);
                // Use the same timezone as PHP so NOW() and timestamps match date()
                self::$pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $e) {
                http_response_code(500);
                $msg = APP_DEBUG ? $e->getMessage() : 'Database connection failed.';
                if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/')) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $msg]);
                } else {
                    echo '<div style="font-family:sans-serif;max-width:640px;margin:60px auto;padding:24px;border:1px solid #f5c2c7;background:#f8d7da;border-radius:12px">'
                       . '<h2>Database connection failed</h2><p>' . htmlspecialchars($msg) . '</p>'
                       . '<p>Make sure MySQL is running in the XAMPP Control Panel and that you imported '
                       . '<code>database/marketplace_database.sql</code> in phpMyAdmin.</p></div>';
                }
                exit;
            }
        }
        return self::$pdo;
    }
}

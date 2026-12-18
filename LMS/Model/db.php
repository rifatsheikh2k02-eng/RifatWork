<?php
/**
 * Database connection (PDO singleton).
 * All queries in the models use prepared statements through this connection.
 */
defined('LMS_APP') or exit('No direct script access.');

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            try {
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                // Keep MySQL NOW() in the same time zone as PHP.
                self::$pdo->exec("SET time_zone = '" . (new DateTime())->format('P') . "'");
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                http_response_code(500);
                if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/')) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
                } else {
                    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database error</title></head>'
                       . '<body style="font-family:system-ui;max-width:640px;margin:60px auto;line-height:1.6">'
                       . '<h1>Cannot connect to the database</h1>'
                       . '<p>Make sure MySQL is running in the XAMPP Control Panel and that you imported '
                       . '<code>database/lms_database.sql</code> in phpMyAdmin. '
                       . 'Database settings are in <code>config/config.php</code>.</p></body></html>';
                }
                exit;
            }
        }
        return self::$pdo;
    }
}

/** Base class for every model: shared PDO handle and small query helpers. */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    protected function fetch(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function value(string $sql, array $params = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value === false ? null : $value;
    }

    protected function run(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    protected function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);
        return (int) $this->db->lastInsertId();
    }

    public function beginTransaction(): void { $this->db->beginTransaction(); }
    public function commit(): void { $this->db->commit(); }
    public function rollBack(): void { if ($this->db->inTransaction()) { $this->db->rollBack(); } }
}

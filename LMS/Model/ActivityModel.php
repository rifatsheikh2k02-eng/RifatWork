<?php
/**
 * System activity log (written by log_activity() in config/helpers.php).
 */
defined('LMS_APP') or exit('No direct script access.');

class ActivityModel extends BaseModel
{
    public function recent(int $limit = 10): array
    {
        return $this->fetchAll('
            SELECT l.*, u.name AS user_name, u.role AS user_role
            FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
            ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $limit);
    }

    /** Filterable log for the admin activity page. */
    public function search(string $q = '', string $role = '', int $limit = 300): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(l.action LIKE ? OR l.details LIKE ? OR u.name LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if ($role !== '') {
            $where[] = 'u.role = ?';
            $params[] = $role;
        }
        return $this->fetchAll('
            SELECT l.*, u.name AS user_name, u.role AS user_role
            FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
            ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $limit, $params);
    }

    public function countToday(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM activity_logs WHERE created_at >= CURDATE()');
    }
}

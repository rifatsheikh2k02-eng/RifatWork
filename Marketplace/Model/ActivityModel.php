<?php
class ActivityModel extends BaseModel
{
    public function latest(int $limit = 100, string $action = ''): array
    {
        $sql = 'SELECT a.*, u.full_name, u.role FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id';
        $params = [];
        if ($action !== '') {
            $sql .= ' WHERE a.action = ?';
            $params[] = $action;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . (int)$limit);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function actions(): array
    {
        return $this->db->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
    }
}

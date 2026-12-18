<?php
class NotificationModel extends BaseModel
{
    public function create(int $userId, string $type, string $message, string $link = ''): void
    {
        $this->db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $type, mb_substr($message, 0, 255), $link !== '' ? $link : null]);
    }

    public function latest(int $userId, int $limit = 10): array
    {
        $stmt = $this->db->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?');
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public function markRead(int $userId, ?int $id = null): void
    {
        if ($id) {
            $this->db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id = ?')->execute([$userId, $id]);
        } else {
            $this->db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
        }
    }
}

<?php
/**
 * Announcements (global or per course) and per-user notifications.
 */
defined('LMS_APP') or exit('No direct script access.');

class AnnouncementModel extends BaseModel
{
    private const SELECT = '
        SELECT a.*, u.name AS author_name, u.role AS author_role, c.code AS course_code, c.title AS course_title
        FROM announcements a
        LEFT JOIN users u ON u.id = a.author_id
        LEFT JOIN courses c ON c.id = a.course_id';

    public function find(int $id): ?array
    {
        return $this->fetch(self::SELECT . ' WHERE a.id = ?', [$id]);
    }

    /**
     * Announcements a user may read:
     *  - admin: everything
     *  - teacher: global for all/teachers + any announcement in own courses
     *  - student: global for all/students + announcements of approved courses
     */
    public function visibleTo(array $user, int $limit = 0, ?int $courseId = null): array
    {
        $params = [];
        if ($user['role'] === 'admin') {
            $where = '1 = 1';
        } elseif ($user['role'] === 'teacher') {
            $where = '((a.course_id IS NULL AND a.audience IN ("all", "teachers")) OR c.teacher_id = ? OR a.author_id = ?)';
            array_push($params, (int) $user['teacher_id'], (int) $user['id']);
        } else {
            $where = '((a.course_id IS NULL AND a.audience IN ("all", "students"))
                       OR a.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ? AND status = "approved"))';
            $params[] = (int) $user['student_id'];
        }
        if ($courseId) {
            $where .= ' AND a.course_id = ?';
            $params[] = $courseId;
        }
        $sql = self::SELECT . ' WHERE ' . $where . ' ORDER BY a.created_at DESC, a.id DESC' . ($limit ? ' LIMIT ' . (int) $limit : '');
        return $this->fetchAll($sql, $params);
    }

    public function create(array $d): int
    {
        return $this->insert('INSERT INTO announcements (author_id, course_id, title, body, audience) VALUES (?, ?, ?, ?, ?)',
            [$d['author_id'], $d['course_id'] ?: null, $d['title'], $d['body'], $d['audience']]);
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM announcements WHERE id = ?', [$id]);
    }

    /** User ids that should be notified about a global announcement. */
    public function audienceUserIds(string $audience, int $exceptUserId): array
    {
        $roles = match ($audience) {
            'students' => ['student'],
            'teachers' => ['teacher'],
            default    => ['student', 'teacher'],
        };
        $marks = implode(',', array_fill(0, count($roles), '?'));
        $rows = $this->fetchAll("SELECT id FROM users WHERE status = 'active' AND role IN ($marks) AND id <> ?", [...$roles, $exceptUserId]);
        return array_map('intval', array_column($rows, 'id'));
    }

    // ----------------------------------------------------------- notifications

    public function notifications(int $userId, int $limit = 10): array
    {
        return $this->fetchAll('SELECT id, message, link, is_read, created_at FROM notifications WHERE user_id = ?
                                ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit, [$userId]);
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public function markRead(int $userId, ?int $id = null): void
    {
        if ($id) {
            $this->run('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$id, $userId]);
        } else {
            $this->run('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
        }
    }
}

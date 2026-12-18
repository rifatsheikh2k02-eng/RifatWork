<?php
/**
 * Courses, categories, enrollments and course materials.
 */
defined('LMS_APP') or exit('No direct script access.');

class CourseModel extends BaseModel
{
    private const SELECT = '
        SELECT c.*, cat.name AS category_name, u.name AS teacher_name, t.user_id AS teacher_user_id,
               (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = "approved") AS enrolled_count,
               (SELECT COUNT(*) FROM course_materials m WHERE m.course_id = c.id) AS material_count
        FROM courses c
        LEFT JOIN categories cat ON cat.id = c.category_id
        LEFT JOIN teachers t ON t.id = c.teacher_id
        LEFT JOIN users u ON u.id = t.user_id';

    // ------------------------------------------------------------------ courses

    public function find(int $id): ?array
    {
        return $this->fetch(self::SELECT . ' WHERE c.id = ?', [$id]);
    }

    /**
     * Search and filter courses.
     * $f keys: q, category (id), sort (newest|title|popular), scope (all|mine|enrolled|teaching),
     *          student_id, teacher_id, include_drafts (bool)
     */
    public function search(array $f = []): array
    {
        $where = [];
        $params = [];
        if (!empty($f['q'])) {
            $where[] = '(c.title LIKE ? OR c.code LIKE ? OR c.description LIKE ? OR u.name LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($f['category'])) {
            $where[] = 'c.category_id = ?';
            $params[] = (int) $f['category'];
        }
        if (($f['scope'] ?? '') === 'teaching' && !empty($f['teacher_id'])) {
            $where[] = 'c.teacher_id = ?';
            $params[] = (int) $f['teacher_id'];
        } elseif (empty($f['include_drafts'])) {
            $where[] = 'c.status = "published"';
        }

        $select = self::SELECT;
        if (!empty($f['student_id'])) {
            $select = str_replace('FROM courses c', ', en.status AS enrollment_status FROM courses c', $select)
                    . ' LEFT JOIN enrollments en ON en.course_id = c.id AND en.student_id = ?';
            array_unshift($params, (int) $f['student_id']);
            if (($f['scope'] ?? '') === 'enrolled') {
                $where[] = 'en.status IN ("approved", "pending")';
            }
        }

        $order = match ($f['sort'] ?? 'newest') {
            'title'   => 'c.title ASC',
            'popular' => 'enrolled_count DESC, c.title ASC',
            'code'    => 'c.code ASC',
            default   => 'c.created_at DESC, c.id DESC',
        };
        $sql = $select . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $order;
        return $this->fetchAll($sql, $params);
    }

    public function create(array $d): int
    {
        return $this->insert(
            'INSERT INTO courses (code, title, description, category_id, teacher_id, image, credit_hours, capacity, requires_approval, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [strtoupper($d['code']), $d['title'], $d['description'], $d['category_id'] ?: null, $d['teacher_id'] ?: null,
             $d['image'] ?? null, $d['credit_hours'], $d['capacity'], $d['requires_approval'], $d['status']]
        );
    }

    public function update(int $id, array $d): void
    {
        $this->run(
            'UPDATE courses SET code = ?, title = ?, description = ?, category_id = ?, teacher_id = ?, image = ?,
                    credit_hours = ?, capacity = ?, requires_approval = ?, status = ? WHERE id = ?',
            [strtoupper($d['code']), $d['title'], $d['description'], $d['category_id'] ?: null, $d['teacher_id'] ?: null,
             $d['image'] ?? null, $d['credit_hours'], $d['capacity'], $d['requires_approval'], $d['status'], $id]
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM courses WHERE id = ?', [$id]);
    }

    public function codeExists(string $code, int $exceptId = 0): bool
    {
        return (bool) $this->value('SELECT COUNT(*) FROM courses WHERE code = ? AND id <> ?', [strtoupper($code), $exceptId]);
    }

    public function categories(): array
    {
        return $this->fetchAll('SELECT id, name FROM categories ORDER BY name');
    }

    public function addCategory(string $name): int
    {
        $existing = $this->value('SELECT id FROM categories WHERE name = ?', [$name]);
        return $existing ? (int) $existing : $this->insert('INSERT INTO categories (name) VALUES (?)', [$name]);
    }

    /** Courses a teacher owns (teacher) or every course (admin, $teacherId = null). */
    public function listForOwner(?int $teacherId): array
    {
        if ($teacherId === null) {
            return $this->fetchAll(self::SELECT . ' ORDER BY c.code');
        }
        return $this->fetchAll(self::SELECT . ' WHERE c.teacher_id = ? ORDER BY c.code', [$teacherId]);
    }

    public function countAll(?string $status = null): int
    {
        return (int) ($status
            ? $this->value('SELECT COUNT(*) FROM courses WHERE status = ?', [$status])
            : $this->value('SELECT COUNT(*) FROM courses'));
    }

    /** Approved enrollments per course for the dashboard bar chart. */
    public function enrollmentChart(?int $teacherId = null, int $limit = 6): array
    {
        $sql = 'SELECT c.code, c.title, COUNT(e.id) AS total
                FROM courses c LEFT JOIN enrollments e ON e.course_id = c.id AND e.status = "approved"'
             . ($teacherId ? ' WHERE c.teacher_id = ?' : '')
             . ' GROUP BY c.id, c.code, c.title ORDER BY total DESC, c.code LIMIT ' . (int) $limit;
        return $this->fetchAll($sql, $teacherId ? [$teacherId] : []);
    }

    // ------------------------------------------------------------- enrollments

    public function enrollment(int $studentId, int $courseId): ?array
    {
        return $this->fetch('SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?', [$studentId, $courseId]);
    }

    public function findEnrollment(int $id): ?array
    {
        return $this->fetch('
            SELECT e.*, c.title AS course_title, c.code AS course_code, c.teacher_id, s.user_id AS student_user_id, u.name AS student_name
            FROM enrollments e
            JOIN courses c ON c.id = e.course_id
            JOIN students s ON s.id = e.student_id
            JOIN users u ON u.id = s.user_id
            WHERE e.id = ?', [$id]);
    }

    public function isEnrolled(int $studentId, int $courseId): bool
    {
        return (bool) $this->value('SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND course_id = ? AND status = "approved"',
            [$studentId, $courseId]);
    }

    /** Create or re-open an enrollment request. */
    public function enroll(int $studentId, int $courseId, string $status): void
    {
        $this->run('
            INSERT INTO enrollments (student_id, course_id, status, decided_at) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), enrolled_at = CURRENT_TIMESTAMP, decided_at = VALUES(decided_at)',
            [$studentId, $courseId, $status, $status === 'approved' ? date('Y-m-d H:i:s') : null]);
    }

    public function unenroll(int $studentId, int $courseId): void
    {
        $this->run('DELETE FROM enrollments WHERE student_id = ? AND course_id = ?', [$studentId, $courseId]);
    }

    public function setEnrollmentStatus(int $id, string $status): void
    {
        $this->run('UPDATE enrollments SET status = ?, decided_at = NOW() WHERE id = ?', [$status, $id]);
    }

    public function enrolledStudents(int $courseId, string $status = 'approved'): array
    {
        return $this->fetchAll('
            SELECT e.id AS enrollment_id, e.status, e.enrolled_at, s.id AS student_id, s.student_no, s.department, s.semester,
                   u.id AS user_id, u.name, u.email
            FROM enrollments e
            JOIN students s ON s.id = e.student_id
            JOIN users u ON u.id = s.user_id
            WHERE e.course_id = ? AND e.status = ?
            ORDER BY u.name', [$courseId, $status]);
    }

    /** User ids of approved students in a course (for notifications). */
    public function studentUserIds(int $courseId): array
    {
        return array_map('intval', array_column($this->fetchAll('
            SELECT s.user_id FROM enrollments e JOIN students s ON s.id = e.student_id
            WHERE e.course_id = ? AND e.status = "approved"', [$courseId]), 'user_id'));
    }

    /** Enrollment requests, optionally only for one teacher's courses and/or a status. */
    public function enrollmentRequests(?int $teacherId = null, string $status = 'pending'): array
    {
        $params = [];
        $where = [];
        if ($status !== 'all') {
            $where[] = 'e.status = ?';
            $params[] = $status;
        }
        if ($teacherId) {
            $where[] = 'c.teacher_id = ?';
            $params[] = $teacherId;
        }
        return $this->fetchAll('
            SELECT e.id, e.status, e.enrolled_at, e.decided_at, c.id AS course_id, c.code, c.title AS course_title,
                   u.name AS student_name, u.email AS student_email, s.student_no
            FROM enrollments e
            JOIN courses c ON c.id = e.course_id
            JOIN students s ON s.id = e.student_id
            JOIN users u ON u.id = s.user_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
            ' ORDER BY FIELD(e.status, "pending", "approved", "rejected"), e.enrolled_at DESC', $params);
    }

    public function countEnrollments(string $status = 'approved', ?int $teacherId = null): int
    {
        if ($teacherId) {
            return (int) $this->value('SELECT COUNT(*) FROM enrollments e JOIN courses c ON c.id = e.course_id
                                       WHERE e.status = ? AND c.teacher_id = ?', [$status, $teacherId]);
        }
        return (int) $this->value('SELECT COUNT(*) FROM enrollments WHERE status = ?', [$status]);
    }

    /** Distinct students taught by a teacher. */
    public function countTeacherStudents(int $teacherId): int
    {
        return (int) $this->value('SELECT COUNT(DISTINCT e.student_id) FROM enrollments e JOIN courses c ON c.id = e.course_id
                                   WHERE e.status = "approved" AND c.teacher_id = ?', [$teacherId]);
    }

    /** Courses a student is enrolled in (approved). */
    public function studentCourses(int $studentId): array
    {
        return $this->fetchAll(self::SELECT . ' JOIN enrollments en ON en.course_id = c.id
            WHERE en.student_id = ? AND en.status = "approved" ORDER BY c.code', [$studentId]);
    }

    // --------------------------------------------------------------- materials

    public function materials(int $courseId): array
    {
        return $this->fetchAll('
            SELECT m.*, u.name AS uploader FROM course_materials m LEFT JOIN users u ON u.id = m.uploaded_by
            WHERE m.course_id = ? ORDER BY m.created_at DESC, m.id DESC', [$courseId]);
    }

    public function findMaterial(int $id): ?array
    {
        return $this->fetch('SELECT * FROM course_materials WHERE id = ?', [$id]);
    }

    public function addMaterial(array $d): int
    {
        return $this->insert('
            INSERT INTO course_materials (course_id, uploaded_by, title, description, original_name, stored_name, mime_type, file_size)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['course_id'], $d['uploaded_by'], $d['title'], $d['description'] ?: null, $d['original_name'],
             $d['stored_name'], $d['mime_type'], $d['file_size']]);
    }

    public function deleteMaterial(int $id): void
    {
        $this->run('DELETE FROM course_materials WHERE id = ?', [$id]);
    }

    /** Stored file names of everything attached to a course (to clean up files when a course is deleted). */
    public function courseFiles(int $courseId): array
    {
        return [
            'materials'   => array_column($this->fetchAll('SELECT stored_name FROM course_materials WHERE course_id = ?', [$courseId]), 'stored_name'),
            'assignments' => array_column($this->fetchAll('SELECT s.stored_name FROM assignment_submissions s
                              JOIN assignments a ON a.id = s.assignment_id WHERE a.course_id = ?', [$courseId]), 'stored_name'),
        ];
    }
}

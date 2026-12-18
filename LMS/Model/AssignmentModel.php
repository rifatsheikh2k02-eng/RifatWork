<?php
/**
 * Assignments and assignment submissions.
 */
defined('LMS_APP') or exit('No direct script access.');

class AssignmentModel extends BaseModel
{
    private const SELECT = '
        SELECT a.*, c.code AS course_code, c.title AS course_title, c.teacher_id,
               (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS submission_count,
               (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.marks IS NULL) AS ungraded_count
        FROM assignments a JOIN courses c ON c.id = a.course_id';

    public function find(int $id): ?array
    {
        return $this->fetch(self::SELECT . ' WHERE a.id = ?', [$id]);
    }

    public function forCourse(int $courseId): array
    {
        return $this->fetchAll(self::SELECT . ' WHERE a.course_id = ? ORDER BY a.due_date ASC', [$courseId]);
    }

    /** Assignments for a teacher's courses (or all, for admin when $teacherId is null). */
    public function forOwner(?int $teacherId, ?int $courseId = null): array
    {
        $where = [];
        $params = [];
        if ($teacherId !== null) {
            $where[] = 'c.teacher_id = ?';
            $params[] = $teacherId;
        }
        if ($courseId) {
            $where[] = 'a.course_id = ?';
            $params[] = $courseId;
        }
        return $this->fetchAll(self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY a.due_date DESC', $params);
    }

    /** Assignments in a student's approved courses, with that student's submission state. */
    public function forStudent(int $studentId, ?int $courseId = null): array
    {
        $params = [$studentId, $studentId];
        $extra = '';
        if ($courseId) {
            $extra = ' AND a.course_id = ?';
            $params[] = $courseId;
        }
        return $this->fetchAll('
            SELECT a.*, c.code AS course_code, c.title AS course_title,
                   sub.id AS submission_id, sub.submitted_at, sub.is_late, sub.marks, sub.feedback
            FROM assignments a
            JOIN courses c ON c.id = a.course_id
            JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status = "approved"
            LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = ?
            WHERE 1 = 1' . $extra . '
            ORDER BY (sub.id IS NULL AND a.due_date >= NOW()) DESC, a.due_date ASC', $params);
    }

    public function create(array $d): int
    {
        return $this->insert('
            INSERT INTO assignments (course_id, created_by, title, description, due_date, max_marks, allow_late)
            VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$d['course_id'], $d['created_by'], $d['title'], $d['description'], $d['due_date'], $d['max_marks'], $d['allow_late']]);
    }

    public function update(int $id, array $d): void
    {
        $this->run('
            UPDATE assignments SET course_id = ?, title = ?, description = ?, due_date = ?, max_marks = ?, allow_late = ?
            WHERE id = ?',
            [$d['course_id'], $d['title'], $d['description'], $d['due_date'], $d['max_marks'], $d['allow_late'], $id]);
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM assignments WHERE id = ?', [$id]);
    }

    // ------------------------------------------------------------- submissions

    public function submissions(int $assignmentId): array
    {
        return $this->fetchAll('
            SELECT sub.*, s.student_no, u.name AS student_name, u.email AS student_email
            FROM assignment_submissions sub
            JOIN students s ON s.id = sub.student_id
            JOIN users u ON u.id = s.user_id
            WHERE sub.assignment_id = ?
            ORDER BY sub.submitted_at DESC', [$assignmentId]);
    }

    public function findSubmission(int $id): ?array
    {
        return $this->fetch('
            SELECT sub.*, a.title AS assignment_title, a.max_marks, a.course_id, c.teacher_id, s.user_id AS student_user_id,
                   u.name AS student_name
            FROM assignment_submissions sub
            JOIN assignments a ON a.id = sub.assignment_id
            JOIN courses c ON c.id = a.course_id
            JOIN students s ON s.id = sub.student_id
            JOIN users u ON u.id = s.user_id
            WHERE sub.id = ?', [$id]);
    }

    public function studentSubmission(int $assignmentId, int $studentId): ?array
    {
        return $this->fetch('SELECT * FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?', [$assignmentId, $studentId]);
    }

    /** Insert a new submission or replace the file of an ungraded one. Returns the previous stored file name, if any. */
    public function saveSubmission(int $assignmentId, int $studentId, array $file, string $comments, bool $late): ?string
    {
        $existing = $this->studentSubmission($assignmentId, $studentId);
        if ($existing) {
            $this->run('
                UPDATE assignment_submissions SET original_name = ?, stored_name = ?, file_size = ?, comments = ?,
                       submitted_at = NOW(), is_late = ? WHERE id = ?',
                [$file['original'], $file['stored'], $file['size'], $comments ?: null, (int) $late, $existing['id']]);
            return $existing['stored_name'];
        }
        $this->run('
            INSERT INTO assignment_submissions (assignment_id, student_id, original_name, stored_name, file_size, comments, submitted_at, is_late)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)',
            [$assignmentId, $studentId, $file['original'], $file['stored'], $file['size'], $comments ?: null, (int) $late]);
        return null;
    }

    public function grade(int $submissionId, float $marks, string $feedback, int $graderId): void
    {
        $this->run('UPDATE assignment_submissions SET marks = ?, feedback = ?, graded_by = ?, graded_at = NOW() WHERE id = ?',
            [$marks, $feedback ?: null, $graderId, $submissionId]);
    }

    public function submissionFiles(int $assignmentId): array
    {
        return array_column($this->fetchAll('SELECT stored_name FROM assignment_submissions WHERE assignment_id = ?', [$assignmentId]), 'stored_name');
    }

    // ------------------------------------------------------------------ stats

    public function countAll(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM assignments');
    }

    public function countSubmissions(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM assignment_submissions');
    }

    public function countUngradedForTeacher(int $teacherId): int
    {
        return (int) $this->value('
            SELECT COUNT(*) FROM assignment_submissions sub
            JOIN assignments a ON a.id = sub.assignment_id JOIN courses c ON c.id = a.course_id
            WHERE sub.marks IS NULL AND c.teacher_id = ?', [$teacherId]);
    }

    public function recentSubmissionsForTeacher(int $teacherId, int $limit = 6): array
    {
        return $this->fetchAll('
            SELECT sub.id, sub.submitted_at, sub.is_late, sub.marks, a.id AS assignment_id, a.title, a.max_marks,
                   c.code, u.name AS student_name
            FROM assignment_submissions sub
            JOIN assignments a ON a.id = sub.assignment_id
            JOIN courses c ON c.id = a.course_id
            JOIN students s ON s.id = sub.student_id
            JOIN users u ON u.id = s.user_id
            WHERE c.teacher_id = ?
            ORDER BY (sub.marks IS NULL) DESC, sub.submitted_at DESC LIMIT ' . (int) $limit, [$teacherId]);
    }

    /** Upcoming, not yet submitted assignments for a student. */
    public function pendingForStudent(int $studentId, int $limit = 5): array
    {
        return $this->fetchAll('
            SELECT a.id, a.title, a.due_date, a.max_marks, c.code
            FROM assignments a
            JOIN courses c ON c.id = a.course_id
            JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status = "approved"
            LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = ?
            WHERE sub.id IS NULL AND a.due_date >= NOW()
            ORDER BY a.due_date ASC LIMIT ' . (int) $limit, [$studentId, $studentId]);
    }

    public function countPendingForStudent(int $studentId): int
    {
        return (int) $this->value('
            SELECT COUNT(*) FROM assignments a
            JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status = "approved"
            LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = ?
            WHERE sub.id IS NULL AND a.due_date >= NOW()', [$studentId, $studentId]);
    }
}

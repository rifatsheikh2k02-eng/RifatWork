<?php
/**
 * Results: per student per course totals built from graded assignments and
 * best quiz attempts. The results table is refreshed whenever marks change.
 */
defined('LMS_APP') or exit('No direct script access.');

class ResultModel extends BaseModel
{
    /** Recalculate and store the result row for one student in one course. */
    public function recalculate(int $studentId, int $courseId): void
    {
        $a = $this->fetch('
            SELECT COALESCE(SUM(sub.marks), 0) AS marks, COALESCE(SUM(a.max_marks), 0) AS total
            FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id
            WHERE sub.student_id = ? AND a.course_id = ? AND sub.marks IS NOT NULL', [$studentId, $courseId]);

        // Best submitted attempt per quiz.
        $q = $this->fetch('
            SELECT COALESCE(SUM(best.score), 0) AS marks, COALESCE(SUM(best.total_marks), 0) AS total FROM (
                SELECT MAX(qa.score) AS score, MAX(qa.total_marks) AS total_marks
                FROM quiz_attempts qa JOIN quizzes qz ON qz.id = qa.quiz_id
                WHERE qa.student_id = ? AND qz.course_id = ? AND qa.status = "submitted"
                GROUP BY qa.quiz_id
            ) best', [$studentId, $courseId]);

        $earned = (float) $a['marks'] + (float) $q['marks'];
        $possible = (float) $a['total'] + (float) $q['total'];
        if ($possible <= 0) {
            $this->run('DELETE FROM results WHERE student_id = ? AND course_id = ?', [$studentId, $courseId]);
            return;
        }
        $percentage = round($earned / $possible * 100, 2);
        $this->run('
            INSERT INTO results (student_id, course_id, assignment_marks, assignment_total, quiz_marks, quiz_total, percentage, grade)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE assignment_marks = VALUES(assignment_marks), assignment_total = VALUES(assignment_total),
                quiz_marks = VALUES(quiz_marks), quiz_total = VALUES(quiz_total), percentage = VALUES(percentage), grade = VALUES(grade)',
            [$studentId, $courseId, $a['marks'], $a['total'], $q['marks'], $q['total'], $percentage, grade_for($percentage)]);
    }

    /** Recalculate every student with activity in a course (used after deleting an assignment or quiz). */
    public function recalculateCourse(int $courseId): void
    {
        $ids = $this->fetchAll('
            SELECT student_id FROM enrollments WHERE course_id = ?
            UNION SELECT student_id FROM results WHERE course_id = ?', [$courseId, $courseId]);
        foreach ($ids as $row) {
            $this->recalculate((int) $row['student_id'], $courseId);
        }
    }

    /** All course results of one student. */
    public function forStudent(int $studentId): array
    {
        return $this->fetchAll('
            SELECT r.*, c.code, c.title, c.credit_hours, u.name AS teacher_name
            FROM results r
            JOIN courses c ON c.id = r.course_id
            LEFT JOIN teachers t ON t.id = c.teacher_id
            LEFT JOIN users u ON u.id = t.user_id
            WHERE r.student_id = ? ORDER BY c.code', [$studentId]);
    }

    /** Results of every student in a course (approved students, even those with no marks yet). */
    public function forCourse(int $courseId): array
    {
        return $this->fetchAll('
            SELECT s.id AS student_id, s.student_no, u.id AS user_id, u.name AS student_name, u.email,
                   r.assignment_marks, r.assignment_total, r.quiz_marks, r.quiz_total, r.percentage, r.grade, r.updated_at
            FROM enrollments e
            JOIN students s ON s.id = e.student_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN results r ON r.student_id = e.student_id AND r.course_id = e.course_id
            WHERE e.course_id = ? AND e.status = "approved"
            ORDER BY r.percentage IS NULL, r.percentage DESC, u.name', [$courseId]);
    }

    /** Every stored result row, optionally for one course (admin view). */
    public function all(?int $courseId = null): array
    {
        $sql = '
            SELECT r.*, c.code, c.title AS course_title, u.name AS student_name, s.student_no, u.id AS user_id
            FROM results r
            JOIN courses c ON c.id = r.course_id
            JOIN students s ON s.id = r.student_id
            JOIN users u ON u.id = s.user_id';
        if ($courseId) {
            return $this->fetchAll($sql . ' WHERE r.course_id = ? ORDER BY r.percentage DESC', [$courseId]);
        }
        return $this->fetchAll($sql . ' ORDER BY c.code, r.percentage DESC');
    }

    /** Summary statistics per course for a teacher (or all courses for admin when null). */
    public function coursePerformance(?int $teacherId): array
    {
        $sql = '
            SELECT c.id, c.code, c.title,
                   (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = "approved") AS students,
                   COUNT(r.id) AS assessed, ROUND(AVG(r.percentage), 2) AS average,
                   MAX(r.percentage) AS highest, MIN(r.percentage) AS lowest,
                   SUM(r.percentage >= 40) AS passed
            FROM courses c LEFT JOIN results r ON r.course_id = c.id';
        $sql .= $teacherId ? ' WHERE c.teacher_id = ?' : '';
        $sql .= ' GROUP BY c.id, c.code, c.title ORDER BY c.code';
        return $this->fetchAll($sql, $teacherId ? [$teacherId] : []);
    }

    /** Graded assignment marks of a student (optionally in one course). */
    public function assignmentMarks(int $studentId, ?int $courseId = null): array
    {
        $params = [$studentId];
        $extra = '';
        if ($courseId) {
            $extra = ' AND a.course_id = ?';
            $params[] = $courseId;
        }
        return $this->fetchAll('
            SELECT a.id, a.title, a.max_marks, sub.marks, sub.feedback, sub.graded_at, sub.is_late, c.code
            FROM assignment_submissions sub
            JOIN assignments a ON a.id = sub.assignment_id
            JOIN courses c ON c.id = a.course_id
            WHERE sub.student_id = ? AND sub.marks IS NOT NULL' . $extra . '
            ORDER BY sub.graded_at DESC', $params);
    }

    /** Submitted quiz attempts of a student (optionally in one course). */
    public function quizMarks(int $studentId, ?int $courseId = null): array
    {
        $params = [$studentId];
        $extra = '';
        if ($courseId) {
            $extra = ' AND q.course_id = ?';
            $params[] = $courseId;
        }
        return $this->fetchAll('
            SELECT qa.id AS attempt_id, qa.attempt_no, qa.score, qa.total_marks, qa.submitted_at, q.id AS quiz_id, q.title, c.code
            FROM quiz_attempts qa
            JOIN quizzes q ON q.id = qa.quiz_id
            JOIN courses c ON c.id = q.course_id
            WHERE qa.student_id = ? AND qa.status = "submitted"' . $extra . '
            ORDER BY qa.submitted_at DESC', $params);
    }

    public function averageForStudent(int $studentId): ?float
    {
        $avg = $this->value('SELECT AVG(percentage) FROM results WHERE student_id = ?', [$studentId]);
        return $avg === null ? null : round((float) $avg, 1);
    }

    public function averageOverall(): ?float
    {
        $avg = $this->value('SELECT AVG(percentage) FROM results');
        return $avg === null ? null : round((float) $avg, 1);
    }
}

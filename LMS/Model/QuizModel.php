<?php
/**
 * Quizzes, MCQ questions/options, attempts and answers (with automatic scoring).
 */
defined('LMS_APP') or exit('No direct script access.');

class QuizModel extends BaseModel
{
    private const SELECT = '
        SELECT q.*, c.code AS course_code, c.title AS course_title, c.teacher_id,
               (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
               (SELECT COALESCE(SUM(qq.marks), 0) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS total_marks,
               (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.status = "submitted") AS attempt_count
        FROM quizzes q JOIN courses c ON c.id = q.course_id';

    public function find(int $id): ?array
    {
        return $this->fetch(self::SELECT . ' WHERE q.id = ?', [$id]);
    }

    public function forCourse(int $courseId, bool $publishedOnly = false): array
    {
        return $this->fetchAll(self::SELECT . ' WHERE q.course_id = ?' . ($publishedOnly ? ' AND q.is_published = 1' : '')
            . ' ORDER BY q.created_at DESC', [$courseId]);
    }

    public function forOwner(?int $teacherId): array
    {
        if ($teacherId === null) {
            return $this->fetchAll(self::SELECT . ' ORDER BY q.created_at DESC');
        }
        return $this->fetchAll(self::SELECT . ' WHERE c.teacher_id = ? ORDER BY q.created_at DESC', [$teacherId]);
    }

    /** Published quizzes in a student's approved courses with that student's attempt data. */
    public function forStudent(int $studentId, ?int $courseId = null): array
    {
        $params = [$studentId, $studentId, $studentId, $studentId];
        $extra = '';
        if ($courseId) {
            $extra = ' AND q.course_id = ?';
            $params[] = $courseId;
        }
        return $this->fetchAll('
            SELECT q.*, c.code AS course_code, c.title AS course_title,
                   (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
                   (SELECT COALESCE(SUM(qq.marks), 0) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS total_marks,
                   (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ? AND qa.status = "submitted") AS attempts_used,
                   (SELECT MAX(qa.score) FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ? AND qa.status = "submitted") AS best_score,
                   (SELECT qa.id FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ? AND qa.status = "in_progress" LIMIT 1) AS active_attempt
            FROM quizzes q
            JOIN courses c ON c.id = q.course_id
            JOIN enrollments e ON e.course_id = q.course_id AND e.student_id = ? AND e.status = "approved"
            WHERE q.is_published = 1' . $extra . '
            ORDER BY q.created_at DESC', $params);
    }

    /**
     * Create a quiz with its questions in one transaction.
     * $questions = [['text' => '', 'marks' => 1, 'options' => ['a', 'b'], 'correct' => 0], ...]
     */
    public function create(array $d, array $questions): int
    {
        $this->beginTransaction();
        try {
            $id = $this->insert('
                INSERT INTO quizzes (course_id, created_by, title, description, duration_minutes, max_attempts, is_published, available_from, available_until)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$d['course_id'], $d['created_by'], $d['title'], $d['description'] ?: null, $d['duration_minutes'],
                 $d['max_attempts'], $d['is_published'], $d['available_from'] ?: null, $d['available_until'] ?: null]);
            $this->insertQuestions($id, $questions);
            $this->commit();
            return $id;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $d, ?array $questions): void
    {
        $this->beginTransaction();
        try {
            $this->run('
                UPDATE quizzes SET course_id = ?, title = ?, description = ?, duration_minutes = ?, max_attempts = ?,
                       is_published = ?, available_from = ?, available_until = ? WHERE id = ?',
                [$d['course_id'], $d['title'], $d['description'] ?: null, $d['duration_minutes'], $d['max_attempts'],
                 $d['is_published'], $d['available_from'] ?: null, $d['available_until'] ?: null, $id]);
            if ($questions !== null) {
                $this->run('DELETE FROM quiz_questions WHERE quiz_id = ?', [$id]);
                $this->insertQuestions($id, $questions);
            }
            $this->commit();
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    private function insertQuestions(int $quizId, array $questions): void
    {
        foreach (array_values($questions) as $qi => $q) {
            $qid = $this->insert('INSERT INTO quiz_questions (quiz_id, question_text, marks, position) VALUES (?, ?, ?, ?)',
                [$quizId, $q['text'], $q['marks'], $qi + 1]);
            foreach (array_values($q['options']) as $oi => $text) {
                $this->run('INSERT INTO quiz_options (question_id, option_text, is_correct, position) VALUES (?, ?, ?, ?)',
                    [$qid, $text, (int) ($oi === (int) $q['correct']), $oi + 1]);
            }
        }
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM quizzes WHERE id = ?', [$id]);
    }

    public function setPublished(int $id, bool $published): void
    {
        $this->run('UPDATE quizzes SET is_published = ? WHERE id = ?', [(int) $published, $id]);
    }

    /** Questions with options. Correct answers are included only when $withAnswers is true. */
    public function questions(int $quizId, bool $withAnswers = false): array
    {
        $questions = $this->fetchAll('SELECT id, question_text, marks, position FROM quiz_questions WHERE quiz_id = ? ORDER BY position, id', [$quizId]);
        if (!$questions) {
            return [];
        }
        $ids = array_column($questions, 'id');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $options = $this->fetchAll("SELECT id, question_id, option_text, is_correct FROM quiz_options
                                    WHERE question_id IN ($marks) ORDER BY position, id", $ids);
        $byQuestion = [];
        foreach ($options as $o) {
            if (!$withAnswers) {
                unset($o['is_correct']);
            }
            $byQuestion[$o['question_id']][] = $o;
        }
        foreach ($questions as &$q) {
            $q['options'] = $byQuestion[$q['id']] ?? [];
        }
        return $questions;
    }

    public function hasAttempts(int $quizId): bool
    {
        return (bool) $this->value('SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ?', [$quizId]);
    }

    // ---------------------------------------------------------------- attempts

    public function submittedAttemptCount(int $quizId, int $studentId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? AND status = "submitted"',
            [$quizId, $studentId]);
    }

    public function studentAttempts(int $quizId, int $studentId): array
    {
        return $this->fetchAll('SELECT * FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? ORDER BY attempt_no DESC',
            [$quizId, $studentId]);
    }

    public function activeAttempt(int $quizId, int $studentId): ?array
    {
        return $this->fetch('SELECT * FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? AND status = "in_progress" LIMIT 1',
            [$quizId, $studentId]);
    }

    public function startAttempt(int $quizId, int $studentId, float $totalMarks): array
    {
        $next = (int) $this->value('SELECT COALESCE(MAX(attempt_no), 0) + 1 FROM quiz_attempts WHERE quiz_id = ? AND student_id = ?',
            [$quizId, $studentId]);
        $id = $this->insert('INSERT INTO quiz_attempts (quiz_id, student_id, attempt_no, status, started_at, total_marks)
                             VALUES (?, ?, ?, "in_progress", NOW(), ?)', [$quizId, $studentId, $next, $totalMarks]);
        return $this->fetch('SELECT * FROM quiz_attempts WHERE id = ?', [$id]);
    }

    public function findAttempt(int $id): ?array
    {
        return $this->fetch('
            SELECT qa.*, q.title AS quiz_title, q.course_id, q.duration_minutes, q.max_attempts, c.code AS course_code,
                   c.teacher_id, s.user_id AS student_user_id, u.name AS student_name, s.student_no
            FROM quiz_attempts qa
            JOIN quizzes q ON q.id = qa.quiz_id
            JOIN courses c ON c.id = q.course_id
            JOIN students s ON s.id = qa.student_id
            JOIN users u ON u.id = s.user_id
            WHERE qa.id = ?', [$id]);
    }

    /** Save (or change) the chosen option for one question. Returns false if the option is not valid for the question. */
    public function saveAnswer(int $attemptId, int $quizId, int $questionId, ?int $optionId): bool
    {
        $valid = (bool) $this->value('SELECT COUNT(*) FROM quiz_questions WHERE id = ? AND quiz_id = ?', [$questionId, $quizId]);
        if (!$valid) {
            return false;
        }
        $correct = 0;
        if ($optionId !== null) {
            $opt = $this->fetch('SELECT is_correct FROM quiz_options WHERE id = ? AND question_id = ?', [$optionId, $questionId]);
            if (!$opt) {
                return false;
            }
            $correct = (int) $opt['is_correct'];
        }
        $this->run('
            INSERT INTO quiz_answers (attempt_id, question_id, option_id, is_correct) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE option_id = VALUES(option_id), is_correct = VALUES(is_correct)',
            [$attemptId, $questionId, $optionId, $correct]);
        return true;
    }

    /** question_id => option_id for an attempt. */
    public function answers(int $attemptId): array
    {
        $rows = $this->fetchAll('SELECT question_id, option_id FROM quiz_answers WHERE attempt_id = ?', [$attemptId]);
        return array_column($rows, 'option_id', 'question_id');
    }

    /** Score the attempt from saved answers and mark it submitted. Returns the updated attempt. */
    public function finalizeAttempt(int $attemptId): array
    {
        $score = (float) $this->value('
            SELECT COALESCE(SUM(qq.marks), 0) FROM quiz_answers a
            JOIN quiz_questions qq ON qq.id = a.question_id
            WHERE a.attempt_id = ? AND a.is_correct = 1', [$attemptId]);
        $this->run('UPDATE quiz_attempts SET status = "submitted", submitted_at = NOW(), score = ? WHERE id = ? AND status = "in_progress"',
            [$score, $attemptId]);
        return $this->findAttempt($attemptId);
    }

    /** Full review of an attempt: each question with options, the chosen option and the correct one. */
    public function review(int $attemptId, int $quizId): array
    {
        $questions = $this->questions($quizId, true);
        $answers = $this->answers($attemptId);
        foreach ($questions as &$q) {
            $q['chosen'] = isset($answers[$q['id']]) ? (int) $answers[$q['id']] : null;
            $q['is_correct'] = false;
            foreach ($q['options'] as $o) {
                if ($o['is_correct'] && $q['chosen'] === (int) $o['id']) {
                    $q['is_correct'] = true;
                }
            }
        }
        return $questions;
    }

    /** Submitted attempts for a quiz (teacher view). */
    public function results(int $quizId): array
    {
        return $this->fetchAll('
            SELECT qa.*, u.name AS student_name, s.student_no
            FROM quiz_attempts qa
            JOIN students s ON s.id = qa.student_id
            JOIN users u ON u.id = s.user_id
            WHERE qa.quiz_id = ? AND qa.status = "submitted"
            ORDER BY qa.score DESC, qa.submitted_at ASC', [$quizId]);
    }

    public function countAll(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM quizzes');
    }

    public function countForTeacher(int $teacherId): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM quizzes q JOIN courses c ON c.id = q.course_id WHERE c.teacher_id = ?', [$teacherId]);
    }
}

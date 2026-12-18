<?php
/**
 * Users, student profiles and teacher profiles.
 */
defined('LMS_APP') or exit('No direct script access.');

class UserModel extends BaseModel
{
    private const SELECT_FULL = '
        SELECT u.id, u.name, u.email, u.password_hash, u.role, u.status, u.phone, u.last_login, u.created_at,
               s.id AS student_id, s.student_no, s.program, s.semester,
               t.id AS teacher_id, t.employee_no, t.designation, t.qualification,
               COALESCE(s.department, t.department) AS department
        FROM users u
        LEFT JOIN students s ON s.user_id = u.id
        LEFT JOIN teachers t ON t.user_id = u.id';

    public function findById(int $id): ?array
    {
        return $this->fetch(self::SELECT_FULL . ' WHERE u.id = ?', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetch(self::SELECT_FULL . ' WHERE u.email = ?', [mb_strtolower(trim($email))]);
    }

    public function emailExists(string $email, int $exceptId = 0): bool
    {
        return (bool) $this->value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [mb_strtolower(trim($email)), $exceptId]);
    }

    public function studentNoExists(string $no, int $exceptUserId = 0): bool
    {
        return (bool) $this->value('SELECT COUNT(*) FROM students WHERE student_no = ? AND user_id <> ?', [$no, $exceptUserId]);
    }

    public function createStudent(array $d, string $status = 'active'): int
    {
        $this->beginTransaction();
        try {
            $userId = $this->insert(
                'INSERT INTO users (name, email, password_hash, role, status, phone) VALUES (?, ?, ?, "student", ?, ?)',
                [$d['name'], mb_strtolower($d['email']), password_hash($d['password'], PASSWORD_DEFAULT), $status, $d['phone'] ?: null]
            );
            $studentNo = $d['student_no'] !== '' ? $d['student_no'] : sprintf('STU-%s-%04d', date('Y'), $userId);
            $this->run(
                'INSERT INTO students (user_id, student_no, department, program, semester) VALUES (?, ?, ?, ?, ?)',
                [$userId, $studentNo, $d['department'], $d['program'] ?: null, $d['semester'] !== '' ? (int) $d['semester'] : null]
            );
            $this->commit();
            return $userId;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function createTeacher(array $d, string $status = 'pending'): int
    {
        $this->beginTransaction();
        try {
            $userId = $this->insert(
                'INSERT INTO users (name, email, password_hash, role, status, phone) VALUES (?, ?, ?, "teacher", ?, ?)',
                [$d['name'], mb_strtolower($d['email']), password_hash($d['password'], PASSWORD_DEFAULT), $status, $d['phone'] ?: null]
            );
            $this->run(
                'INSERT INTO teachers (user_id, employee_no, department, designation, qualification) VALUES (?, ?, ?, ?, ?)',
                [$userId, sprintf('EMP-%04d', 1000 + $userId), $d['department'], $d['designation'] ?: null, $d['qualification'] ?: null]
            );
            $this->commit();
            return $userId;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /** Update the account plus the matching profile row. */
    public function update(int $id, array $d): void
    {
        $user = $this->findById($id);
        if (!$user) {
            return;
        }
        $this->beginTransaction();
        try {
            $this->run('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?',
                [$d['name'], mb_strtolower($d['email']), ($d['phone'] ?? '') ?: null, $id]);
            if (isset($d['status'])) {
                $this->setStatus($id, $d['status']);
            }
            if ($user['role'] === 'student') {
                $this->run('UPDATE students SET student_no = ?, department = ?, program = ?, semester = ? WHERE user_id = ?', [
                    ($d['student_no'] ?? '') ?: $user['student_no'], $d['department'],
                    ($d['program'] ?? '') ?: null, ($d['semester'] ?? '') !== '' ? (int) $d['semester'] : null, $id,
                ]);
            } elseif ($user['role'] === 'teacher') {
                $this->run('UPDATE teachers SET department = ?, designation = ?, qualification = ? WHERE user_id = ?', [
                    $d['department'], ($d['designation'] ?? '') ?: null, ($d['qualification'] ?? '') ?: null, $id,
                ]);
            }
            $this->commit();
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function updatePassword(int $id, string $plain): void
    {
        $this->run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($plain, PASSWORD_DEFAULT), $id]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->run('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->run('UPDATE users SET last_login = NOW() WHERE id = ?', [$id]);
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM users WHERE id = ? AND role <> "admin"', [$id]);
    }

    public function listStudents(): array
    {
        return $this->fetchAll('
            SELECT u.id, u.name, u.email, u.status, u.phone, u.created_at, u.last_login,
                   s.id AS student_id, s.student_no, s.department, s.program, s.semester,
                   (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id AND e.status = "approved") AS course_count
            FROM users u JOIN students s ON s.user_id = u.id
            ORDER BY u.created_at DESC, u.id DESC');
    }

    public function listTeachers(): array
    {
        return $this->fetchAll('
            SELECT u.id, u.name, u.email, u.status, u.phone, u.created_at, u.last_login,
                   t.id AS teacher_id, t.employee_no, t.department, t.designation, t.qualification,
                   (SELECT COUNT(*) FROM courses c WHERE c.teacher_id = t.id) AS course_count
            FROM users u JOIN teachers t ON t.user_id = u.id
            ORDER BY FIELD(u.status, "pending", "active", "suspended"), u.created_at DESC');
    }

    /** Active teachers for course assignment dropdowns. */
    public function activeTeachers(): array
    {
        return $this->fetchAll('
            SELECT t.id AS teacher_id, u.name, t.department
            FROM teachers t JOIN users u ON u.id = t.user_id
            WHERE u.status = "active" ORDER BY u.name');
    }

    public function countByRole(string $role, ?string $status = null): int
    {
        if ($status) {
            return (int) $this->value('SELECT COUNT(*) FROM users WHERE role = ? AND status = ?', [$role, $status]);
        }
        return (int) $this->value('SELECT COUNT(*) FROM users WHERE role = ?', [$role]);
    }

    public function recentUsers(int $limit = 5): array
    {
        return $this->fetchAll('SELECT id, name, email, role, status, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit);
    }

    public function adminIds(): array
    {
        return array_map('intval', array_column(
            $this->fetchAll('SELECT id FROM users WHERE role = "admin" AND status = "active"'), 'id'));
    }
}

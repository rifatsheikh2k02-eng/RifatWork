<?php
/**
 * Shared helpers for every controller: models and access-control checks.
 */
defined('LMS_APP') or exit('No direct script access.');

abstract class BaseController
{
    protected UserModel $users;
    protected CourseModel $courses;
    protected AssignmentModel $assignments;
    protected QuizModel $quizzes;
    protected ResultModel $results;
    protected AnnouncementModel $announcements;

    public function __construct()
    {
        $this->users = new UserModel();
        $this->courses = new CourseModel();
        $this->assignments = new AssignmentModel();
        $this->quizzes = new QuizModel();
        $this->results = new ResultModel();
        $this->announcements = new AnnouncementModel();
    }

    protected function teacherId(): ?int
    {
        return isset($_SESSION['user']['teacher_id']) ? (int) $_SESSION['user']['teacher_id'] : null;
    }

    protected function studentId(): ?int
    {
        return isset($_SESSION['user']['student_id']) ? (int) $_SESSION['user']['student_id'] : null;
    }

    /** Admin, or the teacher who owns the course. */
    protected function canManageCourse(?array $course): bool
    {
        if (!$course) {
            return false;
        }
        return has_role('admin') || (has_role('teacher') && (int) $course['teacher_id'] === (int) $this->teacherId());
    }

    /** Managers plus students with an approved enrollment. */
    protected function canAccessCourseContent(?array $course): bool
    {
        if ($this->canManageCourse($course)) {
            return true;
        }
        return $course && has_role('student') && $this->courses->isEnrolled((int) $this->studentId(), (int) $course['id']);
    }

    /** Load a course the current user may manage, or stop with 403/404. */
    protected function manageableCourse(int $id): array
    {
        $course = $this->courses->find($id);
        if (!$course) {
            abort(404, 'Course not found.');
        }
        if (!$this->canManageCourse($course)) {
            abort(403, 'Only the course teacher or an administrator can do this.');
        }
        return $course;
    }

    /** Courses the current teacher/admin can attach assignments, quizzes or announcements to. */
    protected function ownedCourses(): array
    {
        return $this->courses->listForOwner(has_role('admin') ? null : $this->teacherId());
    }
}

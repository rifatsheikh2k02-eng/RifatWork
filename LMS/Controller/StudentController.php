<?php
/**
 * Student area: dashboard and "My courses".
 */
defined('LMS_APP') or exit('No direct script access.');

class StudentController extends BaseController
{
    public function __construct()
    {
        require_role('student');
        parent::__construct();
    }

    public function index(): void
    {
        redirect('student/dashboard');
    }

    /** Statistic cards for the student dashboard (also used by ajax/dashboard.php). */
    public static function dashboardStats(int $studentId): array
    {
        $courses = new CourseModel();
        $quizzes = (new QuizModel())->forStudent($studentId);
        $available = array_filter($quizzes, fn($q) => (int) $q['attempts_used'] < (int) $q['max_attempts']);
        return [
            'courses'             => count($courses->studentCourses($studentId)),
            'pending_enrollments' => count(array_filter($courses->search(['student_id' => $studentId, 'scope' => 'enrolled']),
                                        fn($c) => $c['enrollment_status'] === 'pending')),
            'pending_assignments' => (new AssignmentModel())->countPendingForStudent($studentId),
            'available_quizzes'   => count($available),
            'average'             => (new ResultModel())->averageForStudent($studentId),
        ];
    }

    public function dashboard(): void
    {
        $sid = (int) $this->studentId();
        view('student/dashboard', [
            'pageTitle'     => 'My dashboard',
            'stats'         => self::dashboardStats($sid),
            'myCourses'     => array_slice($this->courses->studentCourses($sid), 0, 4),
            'deadlines'     => $this->assignments->pendingForStudent($sid, 5),
            'quizzes'       => array_slice(array_filter($this->quizzes->forStudent($sid),
                                   fn($q) => (int) $q['attempts_used'] < (int) $q['max_attempts']), 0, 4),
            'results'       => $this->results->forStudent($sid),
            'announcements' => $this->announcements->visibleTo(current_user(), 4),
        ]);
    }

    /** Courses the student is enrolled in or has requested. */
    public function courses(): void
    {
        $sid = (int) $this->studentId();
        view('student/courses', [
            'pageTitle' => 'My courses',
            'courses'   => $this->courses->search(['student_id' => $sid, 'scope' => 'enrolled', 'sort' => 'code', 'include_drafts' => true]),
        ]);
    }
}

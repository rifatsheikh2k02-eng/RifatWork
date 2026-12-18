<?php
/**
 * Teacher area: dashboard, teaching courses, students and enrollment requests.
 */
defined('LMS_APP') or exit('No direct script access.');

class TeacherController extends BaseController
{
    public function __construct()
    {
        require_role('teacher');
        parent::__construct();
    }

    public function index(): void
    {
        redirect('teacher/dashboard');
    }

    /** Statistic cards for the teacher dashboard (also used by ajax/dashboard.php). */
    public static function dashboardStats(int $teacherId): array
    {
        $courses = new CourseModel();
        return [
            'courses'             => count($courses->listForOwner($teacherId)),
            'students'            => $courses->countTeacherStudents($teacherId),
            'pending_enrollments' => $courses->countEnrollments('pending', $teacherId),
            'to_grade'            => (new AssignmentModel())->countUngradedForTeacher($teacherId),
            'quizzes'             => (new QuizModel())->countForTeacher($teacherId),
        ];
    }

    public function dashboard(): void
    {
        $tid = (int) $this->teacherId();
        view('teacher/dashboard', [
            'pageTitle'     => 'Teacher dashboard',
            'stats'         => self::dashboardStats($tid),
            'myCourses'     => array_slice($this->courses->listForOwner($tid), 0, 4),
            'submissions'   => $this->assignments->recentSubmissionsForTeacher($tid, 6),
            'chart'         => $this->courses->enrollmentChart($tid, 6),
            'performance'   => $this->results->coursePerformance($tid),
            'announcements' => $this->announcements->visibleTo(current_user(), 4),
        ]);
    }

    public function courses(): void
    {
        view('teacher/courses', [
            'pageTitle' => 'My teaching courses',
            'courses'   => $this->courses->listForOwner((int) $this->teacherId()),
        ]);
    }

    /** Every student enrolled in this teacher's courses. */
    public function students(): void
    {
        $courseId = input_int('course_id');
        $courses = $this->courses->listForOwner((int) $this->teacherId());
        $rows = [];
        foreach ($courses as $c) {
            if ($courseId && (int) $c['id'] !== $courseId) {
                continue;
            }
            foreach ($this->courses->enrolledStudents((int) $c['id']) as $s) {
                $rows[] = $s + ['course_code' => $c['code'], 'course_title' => $c['title'], 'course_id' => $c['id']];
            }
        }
        view('teacher/students', ['pageTitle' => 'My students', 'rows' => $rows, 'courses' => $courses, 'courseId' => $courseId]);
    }

    public function enrollments(): void
    {
        $status = in_array(input('status'), ['pending', 'approved', 'rejected', 'all'], true) ? input('status') : 'pending';
        view('teacher/enrollments', [
            'pageTitle' => 'Enrollment requests',
            'status'    => $status,
            'requests'  => $this->courses->enrollmentRequests((int) $this->teacherId(), $status),
        ]);
    }
}

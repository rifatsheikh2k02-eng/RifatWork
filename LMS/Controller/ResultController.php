<?php
/**
 * Results: student marks, teacher course performance and admin overview.
 */
defined('LMS_APP') or exit('No direct script access.');

class ResultController extends BaseController
{
    public function __construct()
    {
        require_login();
        parent::__construct();
    }

    /** Role-specific results page. */
    public function index(): void
    {
        if (has_role('student')) {
            $sid = (int) $this->studentId();
            view('results/student', [
                'pageTitle'   => 'My results',
                'results'     => $this->results->forStudent($sid),
                'assignments' => $this->results->assignmentMarks($sid),
                'quizzes'     => $this->results->quizMarks($sid),
                'average'     => $this->results->averageForStudent($sid),
                'student'     => null,
            ]);
            return;
        }
        $courses = $this->ownedCourses();
        $courseId = input_int('course_id');
        if (!$courseId && has_role('teacher') && $courses) {
            $courseId = (int) $courses[0]['id'];
        }
        $course = $courseId ? $this->courses->find($courseId) : null;
        if ($course && !$this->canManageCourse($course)) {
            abort(403, 'You can only view results of your own courses.');
        }
        view('results/overview', [
            'pageTitle'   => has_role('admin') ? 'Student results' : 'Course performance',
            'courses'     => $courses,
            'course'      => $course,
            'performance' => $this->results->coursePerformance(has_role('admin') ? null : $this->teacherId()),
            'rows'        => $course ? $this->results->forCourse((int) $course['id'])
                                     : (has_role('admin') ? $this->results->all() : []),
        ]);
    }

    /** Student-wise detail (teachers see only their own courses' marks). */
    public function student(): void
    {
        require_role('admin', 'teacher');
        $user = $this->users->findById(input_int('id'));
        if (!$user || $user['role'] !== 'student') {
            abort(404, 'Student not found.');
        }
        $sid = (int) $user['student_id'];
        $results = $this->results->forStudent($sid);
        $assignments = $this->results->assignmentMarks($sid);
        $quizzes = $this->results->quizMarks($sid);
        if (has_role('teacher')) {
            $own = array_column($this->courses->listForOwner((int) $this->teacherId()), 'code');
            $results = array_values(array_filter($results, fn($r) => in_array($r['code'], $own, true)));
            $assignments = array_values(array_filter($assignments, fn($r) => in_array($r['code'], $own, true)));
            $quizzes = array_values(array_filter($quizzes, fn($r) => in_array($r['code'], $own, true)));
            if (!$results && !$assignments && !$quizzes) {
                $enrolledInOwn = array_filter($this->courses->listForOwner((int) $this->teacherId()),
                    fn($c) => $this->courses->isEnrolled($sid, (int) $c['id']));
                if (!$enrolledInOwn) {
                    abort(403, 'This student is not in any of your courses.');
                }
            }
        }
        $avg = $results ? round(array_sum(array_column($results, 'percentage')) / count($results), 1) : null;
        view('results/student', [
            'pageTitle'   => $user['name'] . ' - results',
            'results'     => $results,
            'assignments' => $assignments,
            'quizzes'     => $quizzes,
            'average'     => $avg,
            'student'     => $user,
        ]);
    }
}

<?php
/**
 * Administrator area: dashboard, students, teachers, enrollments, activity log and XML academic events.
 */
defined('LMS_APP') or exit('No direct script access.');

class AdminController extends BaseController
{
    public function __construct()
    {
        require_role('admin');
        parent::__construct();
    }

    public function index(): void
    {
        redirect('admin/dashboard');
    }

    /** Statistic cards (also served as JSON by ajax/dashboard.php). */
    public static function dashboardStats(): array
    {
        $users = new UserModel();
        $courses = new CourseModel();
        $assignments = new AssignmentModel();
        $quizzes = new QuizModel();
        $results = new ResultModel();
        return [
            'students'            => $users->countByRole('student'),
            'teachers'            => $users->countByRole('teacher', 'active'),
            'pending_teachers'    => $users->countByRole('teacher', 'pending'),
            'courses'             => $courses->countAll(),
            'published_courses'   => $courses->countAll('published'),
            'enrollments'         => $courses->countEnrollments('approved'),
            'pending_enrollments' => $courses->countEnrollments('pending'),
            'assignments'         => $assignments->countAll(),
            'submissions'         => $assignments->countSubmissions(),
            'quizzes'             => $quizzes->countAll(),
            'average'             => $results->averageOverall(),
            'activity_today'      => (new ActivityModel())->countToday(),
        ];
    }

    public function dashboard(): void
    {
        view('admin/dashboard', [
            'pageTitle'    => 'Admin dashboard',
            'stats'        => self::dashboardStats(),
            'chart'        => $this->courses->enrollmentChart(null, 6),
            'activity'     => (new ActivityModel())->recent(8),
            'recentUsers'  => $this->users->recentUsers(6),
            'pendingEnrollments' => array_slice($this->courses->enrollmentRequests(null, 'pending'), 0, 5),
            'announcements' => $this->announcements->visibleTo(current_user(), 3),
        ]);
    }

    // ------------------------------------------------------------------ users

    public function students(): void
    {
        view('admin/students', ['pageTitle' => 'Manage students', 'students' => $this->users->listStudents()]);
    }

    public function teachers(): void
    {
        view('admin/teachers', ['pageTitle' => 'Manage teachers', 'teachers' => $this->users->listTeachers()]);
    }

    /** Create a student or teacher account (role from ?role=). */
    public function userCreate(): void
    {
        $role = input('role') === 'teacher' ? 'teacher' : 'student';
        $errors = [];
        $data = ['role' => $role, 'status' => 'active'];
        if (is_post()) {
            verify_csrf();
            $data = $this->collectUser($role);
            $errors = $this->validateUser($data, $role, 0, true);
            if (!$errors) {
                $id = $role === 'student'
                    ? $this->users->createStudent($data, $data['status'])
                    : $this->users->createTeacher($data, $data['status']);
                log_activity('user.create', "Created $role account {$data['email']}");
                flash('success', ucfirst($role) . ' account created for ' . $data['name'] . '.');
                redirect($role === 'student' ? 'admin/students' : 'admin/teachers');
            }
        }
        view('admin/user_form', ['pageTitle' => 'Add ' . $role, 'role' => $role, 'user' => $data, 'errors' => $errors, 'isEdit' => false]);
    }

    public function userEdit(): void
    {
        $id = input_int('id');
        $user = $this->users->findById($id);
        if (!$user || $user['role'] === 'admin') {
            abort(404, 'User not found.');
        }
        $role = $user['role'];
        $errors = [];
        if (is_post()) {
            verify_csrf();
            $data = $this->collectUser($role);
            $errors = $this->validateUser($data, $role, $id, $data['password'] !== '');
            if (!$errors) {
                $this->users->update($id, $data);
                if ($data['password'] !== '') {
                    $this->users->updatePassword($id, $data['password']);
                }
                if ($user['status'] === 'pending' && $data['status'] === 'active') {
                    notify($id, 'Your teacher account has been approved. Welcome!', 'index.php?r=teacher/dashboard');
                }
                log_activity('user.update', "Updated $role account {$data['email']}");
                flash('success', 'Account updated.');
                redirect($role === 'student' ? 'admin/students' : 'admin/teachers');
            }
            $user = array_merge($user, $data);
        }
        view('admin/user_form', ['pageTitle' => 'Edit ' . $role, 'role' => $role, 'user' => $user, 'errors' => $errors, 'isEdit' => true]);
    }

    /** Approve, activate or suspend an account. */
    public function userStatus(): void
    {
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $id = input_int('id');
        $status = input('status');
        $user = $this->users->findById($id);
        if (!$user || $user['role'] === 'admin' || !in_array($status, ['active', 'suspended'], true)) {
            abort(404, 'User not found.');
        }
        $this->users->setStatus($id, $status);
        if ($user['status'] === 'pending' && $status === 'active') {
            notify($id, 'Your teacher account has been approved. Welcome!', 'index.php?r=teacher/dashboard');
            log_activity('teacher.approve', 'Approved teacher ' . $user['email']);
            flash('success', $user['name'] . ' was approved and can now sign in.');
        } else {
            log_activity('user.status', "Set {$user['email']} to $status");
            flash('success', $user['name'] . ' is now ' . $status . '.');
        }
        redirect_back($user['role'] === 'student' ? 'admin/students' : 'admin/teachers');
    }

    public function userDelete(): void
    {
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $user = $this->users->findById(input_int('id'));
        if (!$user || $user['role'] === 'admin') {
            abort(404, 'User not found.');
        }
        // Remove uploaded submission files of a student before the cascade delete.
        if ($user['role'] === 'student') {
            foreach ($this->assignments->forStudent((int) $user['student_id']) as $a) {
                if ($a['submission_id']) {
                    $sub = $this->assignments->findSubmission((int) $a['submission_id']);
                    delete_upload('assignments', $sub['stored_name'] ?? null);
                }
            }
        }
        $this->users->delete((int) $user['id']);
        log_activity('user.delete', ($user['status'] === 'pending' ? 'Rejected' : 'Deleted') . " {$user['role']} {$user['email']}");
        flash('success', $user['name'] . "'s account was " . ($user['status'] === 'pending' ? 'rejected and removed.' : 'deleted.'));
        redirect($user['role'] === 'student' ? 'admin/students' : 'admin/teachers');
    }

    // ------------------------------------------------------------ enrollments

    public function enrollments(): void
    {
        $status = in_array(input('status'), ['pending', 'approved', 'rejected', 'all'], true) ? input('status') : 'pending';
        view('admin/enrollments', [
            'pageTitle' => 'Enrollment requests',
            'status'    => $status,
            'requests'  => $this->courses->enrollmentRequests(null, $status),
        ]);
    }

    // --------------------------------------------------------------- activity

    public function activity(): void
    {
        $q = input('q');
        $role = in_array(input('role'), ['admin', 'teacher', 'student'], true) ? input('role') : '';
        view('admin/activity', [
            'pageTitle' => 'System activity',
            'logs'      => (new ActivityModel())->search($q, $role),
            'q'         => $q,
            'role'      => $role,
        ]);
    }

    // ------------------------------------------------------ XML academic events

    public function events(): void
    {
        $model = new EventModel();
        $errors = [];
        $data = ['type' => 'exam', 'audience' => 'all', 'time' => '09:00'];
        if (is_post()) {
            verify_csrf();
            foreach (['title', 'type', 'date', 'time', 'location', 'course', 'audience', 'description'] as $f) {
                $data[$f] = trim((string) ($_POST[$f] ?? ''));
            }
            $errors = validate($data, [
                'title' => 'required|max:150', 'type' => 'required|in:' . implode(',', array_keys(EventModel::TYPES)),
                'date' => 'required|date', 'time' => 'max:5', 'location' => 'max:150', 'course' => 'max:20',
                'audience' => 'required|in:all,students,teachers', 'description' => 'max:500',
            ]);
            if (!isset($errors['time']) && $data['time'] !== '' && !preg_match('/^\d{2}:\d{2}$/', $data['time'])) {
                $errors['time'] = 'Time must look like 14:30.';
            }
            if (!$errors) {
                $data['date'] = date('Y-m-d', strtotime($data['date']));
                $model->add($data);
                log_activity('event.create', 'Added academic event "' . $data['title'] . '" to events.xml');
                flash('success', 'Event added to the academic calendar.');
                redirect('admin/events');
            }
        }
        view('admin/events', [
            'pageTitle' => 'Academic events (XML)',
            'events'    => $model->all(),
            'semester'  => $model->semester(),
            'types'     => EventModel::TYPES,
            'data'      => $data,
            'errors'    => $errors,
            'courses'   => $this->courses->listForOwner(null),
        ]);
    }

    public function eventDelete(): void
    {
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        if ((new EventModel())->delete(input_int('id'))) {
            log_activity('event.delete', 'Removed academic event #' . input_int('id') . ' from events.xml');
            flash('success', 'Event removed.');
        } else {
            flash('error', 'Event not found.');
        }
        redirect('admin/events');
    }

    // ---------------------------------------------------------------- helpers

    private function collectUser(string $role): array
    {
        $data = ['role' => $role];
        foreach (['name', 'email', 'phone', 'department', 'student_no', 'program', 'semester',
                  'designation', 'qualification', 'status'] as $f) {
            $data[$f] = trim((string) ($_POST[$f] ?? ''));
        }
        $data['email'] = mb_strtolower($data['email']);
        $data['password'] = (string) ($_POST['password'] ?? '');
        $data['password_confirm'] = (string) ($_POST['password_confirm'] ?? '');
        return $data;
    }

    private function validateUser(array $data, string $role, int $exceptId, bool $passwordRequired): array
    {
        $rules = [
            'name' => 'required|min:3|max:100', 'email' => 'required|email|max:150', 'phone' => 'max:30',
            'department' => 'required|max:100', 'status' => 'required|in:active,suspended,pending',
        ];
        if ($passwordRequired) {
            $rules['password'] = 'required|password';
            $rules['password_confirm'] = 'required|match:password';
        }
        if ($role === 'student') {
            $rules += ['student_no' => 'max:30', 'program' => 'max:100', 'semester' => 'integer|between:1,12'];
        } else {
            $rules += ['designation' => 'max:100', 'qualification' => 'max:150'];
        }
        $errors = validate($data, $rules, ['password_confirm' => 'Password confirmation', 'student_no' => 'Student ID']);
        if (!isset($errors['email']) && $this->users->emailExists($data['email'], $exceptId)) {
            $errors['email'] = 'Another account already uses this email.';
        }
        if ($role === 'student' && $data['student_no'] !== '' && $this->users->studentNoExists($data['student_no'], $exceptId)) {
            $errors['student_no'] = 'This student ID is already in use.';
        }
        return $errors;
    }
}

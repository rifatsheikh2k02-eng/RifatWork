<?php
/**
 * Authentication: login, registration, logout and the user's own profile.
 */
defined('LMS_APP') or exit('No direct script access.');

class AuthController extends BaseController
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 300;

    public function index(): void
    {
        redirect(current_user() ? home_route() : 'auth/login');
    }

    public function login(): void
    {
        if (current_user()) {
            redirect(home_route());
        }
        $errors = [];
        if (is_post()) {
            verify_csrf();
            $email = mb_strtolower(input('email'));
            $password = (string) ($_POST['password'] ?? '');
            $errors = validate(['email' => $email, 'password' => $password],
                ['email' => 'required|email', 'password' => 'required']);

            $lockedFor = ($_SESSION['login_lock_until'] ?? 0) - time();
            if ($lockedFor > 0) {
                $errors['email'] = 'Too many failed attempts. Try again in ' . human_duration($lockedFor) . '.';
            }

            if (!$errors) {
                $user = $this->users->findByEmail($email);
                if (!$user || !password_verify($password, $user['password_hash'])) {
                    $_SESSION['login_failures'] = ($_SESSION['login_failures'] ?? 0) + 1;
                    if ($_SESSION['login_failures'] >= self::MAX_ATTEMPTS) {
                        $_SESSION['login_lock_until'] = time() + self::LOCK_SECONDS;
                        $_SESSION['login_failures'] = 0;
                    }
                    log_activity('login.failed', 'Failed sign-in for ' . $email, $user['id'] ?? null);
                    $errors['email'] = 'Invalid email or password.';
                } elseif ($user['status'] === 'pending') {
                    $errors['email'] = 'Your teacher account is waiting for administrator approval.';
                } elseif ($user['status'] === 'suspended') {
                    $errors['email'] = 'Your account has been suspended. Please contact the administrator.';
                } else {
                    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                        $this->users->updatePassword((int) $user['id'], $password);
                    }
                    $this->startSession($user);
                    $this->users->touchLogin((int) $user['id']);
                    log_activity('login', ucfirst($user['role']) . ' signed in');
                    flash('success', 'Welcome back, ' . $user['name'] . '!');
                    redirect(home_route());
                }
            }
            set_old(['email' => $email]);
        }
        view('auth/login', ['errors' => $errors, 'pageTitle' => 'Sign in'], 'auth');
        clear_old();
    }

    public function register(): void
    {
        if (current_user()) {
            redirect(home_route());
        }
        $errors = [];
        $data = [];
        if (is_post()) {
            verify_csrf();
            $data = $this->collect();
            $rules = [
                'name'             => 'required|min:3|max:100',
                'email'            => 'required|email|max:150',
                'password'         => 'required|password',
                'password_confirm' => 'required|match:password',
                'role'             => 'required|in:student,teacher',
                'department'       => 'required|max:100',
                'phone'            => 'max:30',
            ];
            if ($data['role'] === 'student') {
                $rules += ['student_no' => 'max:30', 'program' => 'max:100', 'semester' => 'integer|between:1,12'];
            } else {
                $rules += ['designation' => 'max:100', 'qualification' => 'max:150'];
            }
            $errors = validate($data, $rules, ['password_confirm' => 'Password confirmation', 'student_no' => 'Student ID']);
            if (!isset($errors['email']) && $this->users->emailExists($data['email'])) {
                $errors['email'] = 'An account with this email already exists.';
            }
            if ($data['role'] === 'student' && $data['student_no'] !== '' && $this->users->studentNoExists($data['student_no'])) {
                $errors['student_no'] = 'This student ID is already registered.';
            }
            if (empty($_POST['terms'])) {
                $errors['terms'] = 'You must accept the terms to continue.';
            }

            if (!$errors) {
                if ($data['role'] === 'student') {
                    $id = $this->users->createStudent($data, 'active');
                    log_activity('register', 'New student registration: ' . $data['email'], $id);
                    flash('success', 'Your student account was created. You can sign in now.');
                } else {
                    $id = $this->users->createTeacher($data, 'pending');
                    log_activity('register', 'New teacher registration: ' . $data['email'], $id);
                    foreach ($this->users->adminIds() as $adminId) {
                        notify($adminId, 'New teacher registration awaiting approval: ' . $data['name'], 'index.php?r=admin/teachers');
                    }
                    flash('info', 'Your teacher account was created and is waiting for administrator approval.');
                }
                redirect('auth/login');
            }
        }
        set_old($data);
        view('auth/register', ['errors' => $errors, 'pageTitle' => 'Create account'], 'auth');
        clear_old();
    }

    public function logout(): void
    {
        if (current_user()) {
            if (is_post()) {
                verify_csrf();
            } else {
                // Logout by link is accepted only with a valid token in the URL.
                $token = (string) ($_GET['token'] ?? '');
                if (!hash_equals(csrf_token(), $token)) {
                    redirect(home_route());
                }
            }
            log_activity('logout', ucfirst(user_role()) . ' signed out');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        flash('success', 'You have been signed out.');
        redirect('auth/login');
    }

    /** View and edit the signed-in user's own profile and password. */
    public function profile(): void
    {
        require_login();
        $user = $this->users->findById(user_id());
        $errors = [];
        if (is_post()) {
            verify_csrf();
            if (input('form') === 'password') {
                $data = [
                    'current_password' => (string) ($_POST['current_password'] ?? ''),
                    'password'         => (string) ($_POST['password'] ?? ''),
                    'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
                ];
                $errors = validate($data, ['current_password' => 'required', 'password' => 'required|password',
                                           'password_confirm' => 'required|match:password'],
                                   ['password' => 'New password', 'password_confirm' => 'Password confirmation']);
                if (!$errors && !password_verify($data['current_password'], $user['password_hash'])) {
                    $errors['current_password'] = 'Your current password is incorrect.';
                }
                if (!$errors) {
                    $this->users->updatePassword(user_id(), $data['password']);
                    session_regenerate_id(true);
                    log_activity('password.change', 'Changed own password');
                    flash('success', 'Your password was changed.');
                    redirect('auth/profile');
                }
            } else {
                $data = $this->collect();
                $rules = ['name' => 'required|min:3|max:100', 'email' => 'required|email|max:150', 'phone' => 'max:30'];
                if ($user['role'] !== 'admin') {
                    $rules['department'] = 'required|max:100';
                }
                if ($user['role'] === 'student') {
                    $rules += ['program' => 'max:100', 'semester' => 'integer|between:1,12'];
                    $data['student_no'] = $user['student_no'];
                }
                $errors = validate($data, $rules);
                if (!isset($errors['email']) && $this->users->emailExists($data['email'], user_id())) {
                    $errors['email'] = 'Another account already uses this email.';
                }
                if (!$errors) {
                    $this->users->update(user_id(), $data);
                    $this->startSession($this->users->findById(user_id()), false);
                    log_activity('profile.update', 'Updated own profile');
                    flash('success', 'Your profile was updated.');
                    redirect('auth/profile');
                }
            }
        }
        view('auth/profile', ['user' => $user, 'errors' => $errors, 'pageTitle' => 'My profile']);
    }

    // ------------------------------------------------------------------ helpers

    private function startSession(array $user, bool $regenerate = true): void
    {
        if ($regenerate) {
            session_regenerate_id(true);
            unset($_SESSION['login_failures'], $_SESSION['login_lock_until']);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $_SESSION['user'] = [
            'id'         => (int) $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'role'       => $user['role'],
            'student_id' => $user['student_id'] ? (int) $user['student_id'] : null,
            'teacher_id' => $user['teacher_id'] ? (int) $user['teacher_id'] : null,
        ];
        $_SESSION['agent'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $_SESSION['last_activity'] = time();
    }

    private function collect(): array
    {
        $fields = ['name', 'email', 'phone', 'role', 'department', 'student_no', 'program', 'semester', 'designation', 'qualification'];
        $data = [];
        foreach ($fields as $f) {
            $data[$f] = trim((string) ($_POST[$f] ?? ''));
        }
        $data['email'] = mb_strtolower($data['email']);
        $data['role'] = $data['role'] ?: 'student';
        $data['password'] = (string) ($_POST['password'] ?? '');
        $data['password_confirm'] = (string) ($_POST['password_confirm'] ?? '');
        return $data;
    }
}

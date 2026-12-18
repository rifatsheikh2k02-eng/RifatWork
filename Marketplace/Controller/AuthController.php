<?php
class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function login(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_page());
        }
        if (!is_post()) {
            view('auth/login', ['title' => 'Log in']);
            return;
        }
        verify_csrf();

        // Basic brute-force protection: 5 failed attempts => wait 5 minutes
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'time' => time()];
        if ($attempts['count'] >= 5 && time() - $attempts['time'] < 300) {
            flash('error', 'Too many failed attempts. Please wait a few minutes and try again.');
            redirect('login');
        }

        $email = strtolower(input('email'));
        $password = $_POST['password'] ?? '';
        keep_old(['email' => $email]);

        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->users->findByEmail($email) : null;
        if (!$user || !is_string($password) || !password_verify($password, $user['password_hash'])) {
            $_SESSION['login_attempts'] = ['count' => $attempts['count'] + 1, 'time' => time()];
            flash('error', 'Incorrect email or password.');
            log_activity('login_failed', "Failed login for $email", null);
            redirect('login');
        }
        if ($user['status'] !== 'active') {
            flash('error', 'Your account has been suspended. Please contact the administrator.');
            redirect('login');
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int)$user['id'], $password);
        }

        $this->startSession($user);
        log_activity('login', $user['full_name'] . ' logged in as ' . $user['role']);
        flash('success', 'Welcome back, ' . $user['full_name'] . '!');

        $intended = $_SESSION['intended'] ?? null;
        unset($_SESSION['intended']);
        if ($intended && str_starts_with($intended, BASE_URL . '/') && !str_contains($intended, 'page=login')) {
            header('Location: ' . $intended);
            exit;
        }
        redirect(dashboard_page());
    }

    private function startSession(array $user): void
    {
        session_regenerate_id(true);           // prevent session fixation
        unset($_SESSION['login_attempts']);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $this->users->touchLogin((int)$user['id']);
    }

    public function register(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_page());
        }
        if (!is_post()) {
            view('auth/register', ['title' => 'Create account']);
            return;
        }
        verify_csrf();
        $data = [
            'full_name'  => input('full_name'),
            'email'      => strtolower(input('email')),
            'password'   => $_POST['password'] ?? '',
            'password_confirm' => $_POST['password_confirm'] ?? '',
            'role'       => input('role'),
            'phone'      => input('phone'),
            'university' => input('university'),
            'student_id' => input('student_id'),
            'address'    => input('address'),
        ];
        $v = new Validator($data);
        $v->required('full_name', 'Full name')->length('full_name', 'Full name', 3, 100)
          ->required('email', 'Email')->email('email')
          ->password('password')
          ->matches('password_confirm', 'password', 'Passwords do not match.')
          ->in('role', ['buyer', 'seller'], 'Choose whether you want to buy or sell.')   // admin can never self-register
          ->required('phone', 'Phone')->phone('phone')
          ->length('university', 'University', 2, 150)
          ->length('student_id', 'Student ID', 2, 30)
          ->length('address', 'Address', 3, 255);
        if (!$v->fails() && $this->users->emailExists($data['email'])) {
            $v->add('email', 'An account with this email already exists.');
        }
        if (empty($_POST['terms'])) {
            $v->add('terms', 'Please accept the marketplace rules.');
        }
        if ($v->fails()) {
            keep_old($data);
            $v->flashErrors();
            redirect('register');
        }

        $id = $this->users->create($data);
        $user = $this->users->findById($id);
        $this->startSession($user);
        log_activity('register', "New {$data['role']} account: {$data['full_name']}");
        notify($id, 'welcome', 'Welcome to ' . APP_NAME . '! Your ' . $data['role'] . ' account is ready.', $data['role'] === 'seller' ? 'index.php?page=seller-product-new' : 'index.php?page=products');
        flash('success', 'Your account was created. Welcome, ' . $data['full_name'] . '!');
        redirect(dashboard_page());
    }

    public function logout(): void
    {
        if (is_post()) {
            verify_csrf();
        }
        if (is_logged_in()) {
            log_activity('logout', ($_SESSION['user_name'] ?? 'User') . ' logged out');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        flash('success', 'You have been logged out.');
        redirect('login');
    }

    /** Profile page for every role (view + update details). */
    public function profile(): void
    {
        require_role();
        $user = current_user();
        if (!is_post()) {
            $stats = [];
            if ($user['role'] === 'buyer') {
                $stats = (new OrderModel())->stats(null, (int)$user['id']);
            } elseif ($user['role'] === 'seller') {
                $stats = (new OrderModel())->stats((int)$user['id']);
            }
            view('auth/profile', ['title' => 'My profile', 'user' => $user, 'stats' => $stats], 'dashboard');
            return;
        }
        verify_csrf();
        $data = [
            'full_name'  => input('full_name'),
            'email'      => strtolower(input('email')),
            'phone'      => input('phone'),
            'university' => input('university'),
            'student_id' => input('student_id'),
            'address'    => input('address'),
        ];
        $v = new Validator($data);
        $v->required('full_name', 'Full name')->length('full_name', 'Full name', 3, 100)
          ->required('email', 'Email')->email('email')
          ->required('phone', 'Phone')->phone('phone')
          ->length('university', 'University', 2, 150)
          ->length('student_id', 'Student ID', 2, 30)
          ->length('address', 'Address', 3, 255);
        if (!$v->fails() && $this->users->emailExists($data['email'], (int)$user['id'])) {
            $v->add('email', 'Another account already uses this email.');
        }
        if ($v->fails()) {
            keep_old($data);
            $v->flashErrors();
            redirect('profile');
        }
        $this->users->updateProfile((int)$user['id'], $data);
        $_SESSION['user_name'] = $data['full_name'];
        log_activity('profile_update', $data['full_name'] . ' updated their profile');
        flash('success', 'Your profile was updated.');
        redirect('profile');
    }

    public function changePassword(): void
    {
        require_role();
        if (!is_post()) {
            redirect('profile');
        }
        verify_csrf();
        $user = current_user();
        $data = ['current_password' => $_POST['current_password'] ?? '', 'password' => $_POST['password'] ?? '', 'password_confirm' => $_POST['password_confirm'] ?? ''];
        $v = new Validator($data);
        if (!is_string($data['current_password']) || !password_verify($data['current_password'], $user['password_hash'])) {
            $v->add('current_password', 'Your current password is incorrect.');
        }
        $v->password('password')->matches('password_confirm', 'password', 'Passwords do not match.');
        if ($v->fails()) {
            $v->flashErrors();
            redirect('profile', ['tab' => 'password']);
        }
        $this->users->updatePassword((int)$user['id'], $data['password']);
        session_regenerate_id(true);
        log_activity('password_change', $user['full_name'] . ' changed their password');
        flash('success', 'Your password was changed.');
        redirect('profile');
    }
}

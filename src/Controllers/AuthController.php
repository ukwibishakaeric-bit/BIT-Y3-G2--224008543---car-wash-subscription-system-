<?php
declare(strict_types=1);

class AuthController
{
    private User $userModel;

    public function __construct(PDO $pdo)
    {
        $this->userModel = new User($pdo);
    }

    public function login(): void
    {
        $errors = [];
        $oldLogin = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }

            $oldLogin = trim($_POST['login'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($oldLogin === '' || $password === '') {
                $errors[] = 'Email/Username and password are required.';
            } else {
                $user = $this->userModel->findByEmailOrUsername($oldLogin);
                if ($user && password_verify($password, $user['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'user_id'  => (int) $user['user_id'],
                        'username' => $user['username'],
                        'email'    => $user['email'],
                        'role'     => $user['role'],
                    ];
                    Flash::set('success', 'Welcome, ' . $user['username'] . '!');
                    $target = ($user['role'] === 'admin') ? 'admin-dashboard' : 'customer-dashboard';
                    header('Location: index.php?route=' . $target);
                    exit;
                }
                $errors[] = 'Invalid login credentials.';
            }
        }

        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/auth/login.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }

    public function register(): void
    {
        $errors = [];
        $old = ['username' => '', 'email' => '', 'role' => 'customer'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }

            $old['username'] = trim($_POST['username'] ?? '');
            $old['email']    = trim($_POST['email'] ?? '');
            $roleInput       = $_POST['role'] ?? 'customer';
            $old['role']     = in_array($roleInput, ['customer', 'admin'], true) ? $roleInput : 'customer';
            $password        = $_POST['password'] ?? '';

            if (strlen($old['username']) < 3) {
                $errors[] = 'Username must be at least 3 characters.';
            }
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email address.';
            }
            if (strlen($password) < 6) {
                $errors[] = 'Password must be at least 6 characters.';
            }
            if (empty($errors) && $this->userModel->existsByEmailOrUsername($old['email'], $old['username'])) {
                $errors[] = 'Username or email is already in use.';
            }

            if (empty($errors)) {
                $this->userModel->create($old['username'], $old['email'], $password, $old['role']);
                Flash::set('success', 'Account registered as ' . strtoupper($old['role']) . '. Please log in.');
                header('Location: index.php?route=login');
                exit;
            }
        }

        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/auth/register.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Csrf::verify($_POST['csrf_token'] ?? null)) {
            $_SESSION = [];
            session_destroy();
        }
        header('Location: index.php?route=login');
        exit;
    }
}
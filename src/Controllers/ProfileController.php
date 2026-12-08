<?php
declare(strict_types=1);

class ProfileController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function show(): void
    {
        Auth::requireLogin();
        $sessionUser = Auth::user();
        $userId = (int) $sessionUser['user_id'];

        $userModel = new User($this->pdo);
        $user = $userModel->findById($userId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::verify($_POST['csrf_token'] ?? '')) {
                Flash::set('error', 'Invalid security token. Please try again.');
                header('Location: index.php?route=profile');
                exit;
            }

            $action = $_POST['action'] ?? '';

            if ($action === 'update_info') {
                $username = trim($_POST['username'] ?? '');
                $email    = trim($_POST['email'] ?? '');

                if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    Flash::set('error', 'Please enter a valid username and email address.');
                    header('Location: index.php?route=profile');
                    exit;
                }

                $avatarPath = null;
                if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    $mime = mime_content_type($_FILES['avatar']['tmp_name']);

                    if (!isset($allowed[$mime]) || $_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                        Flash::set('error', 'Profile photo must be JPG, PNG, or WEBP under 2MB.');
                        header('Location: index.php?route=profile');
                        exit;
                    }

                    $uploadDir = __DIR__ . '/../../public/uploads/avatars/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $fileName = 'avatar_' . $userId . '_' . time() . '.' . $allowed[$mime];
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $fileName)) {
                        $avatarPath = 'uploads/avatars/' . $fileName;
                    }
                }

                $userModel->updateProfile($userId, $username, $email, $avatarPath);

                // Refresh session data
                $_SESSION['user']['username'] = $username;
                $_SESSION['user']['email']    = $email;
                if ($avatarPath !== null) {
                    $_SESSION['user']['avatar'] = $avatarPath;
                }

                Flash::set('success', 'Profile updated successfully!');
                header('Location: index.php?route=profile');
                exit;
            }

            if ($action === 'change_password') {
                $current = $_POST['current_password'] ?? '';
                $newPass = $_POST['new_password'] ?? '';
                $confirm = $_POST['confirm_password'] ?? '';

                if (!password_verify($current, $user['password_hash'])) {
                    Flash::set('error', 'Current password is incorrect.');
                } elseif (strlen($newPass) < 6) {
                    Flash::set('error', 'New password must be at least 6 characters.');
                } elseif ($newPass !== $confirm) {
                    Flash::set('error', 'New password and confirmation do not match.');
                } else {
                    $userModel->updatePassword($userId, $newPass);
                    Flash::set('success', 'Password changed successfully!');
                }
                header('Location: index.php?route=profile');
                exit;
            }
        }

        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/profile/index.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }
}
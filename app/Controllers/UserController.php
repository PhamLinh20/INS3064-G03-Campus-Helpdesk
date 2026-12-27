<?php
require_once APPROOT . '/app/Core/AuthMiddleware.php';

class UserController extends Controller {
    private UserModel $userModel;

    public function __construct() {
        // Chỉ cho phép Student và Lecturer truy cập
        AuthMiddleware::requireRole(['Student', 'Lecturer']);
        $this->userModel = $this->model('UserModel');
    }

    public function dashboard(): void {
        $data = [
            'page_title' => 'User Dashboard - Campus Helpdesk',
            'user_name'  => $_SESSION['full_name'] ?? 'User',
            'role'       => $_SESSION['role'] ?? 'Student'
        ];
        $this->view('user/dashboard', $data);
    }

    /**
     * Trang hồ sơ cá nhân & đổi mật khẩu (/user/profile)
     */
    public function profile(): void {
        $userId = (int) $_SESSION['user_id'];
        $success = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'update_profile') {
                $fullName = trim($_POST['full_name'] ?? '');
                $phone = trim($_POST['phone'] ?? '');

                if ($fullName === '') {
                    $error = 'Full name cannot be empty.';
                } elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
                    $error = 'Phone number format is invalid.';
                } else {
                    if ($this->userModel->updateProfile($userId, $fullName, $phone)) {
                        $_SESSION['full_name'] = $fullName;
                        $success = 'Profile information updated successfully.';
                    } else {
                        $error = 'Failed to update profile. Please try again.';
                    }
                }
            } elseif ($action === 'change_password') {
                $currentPw = $_POST['current_password'] ?? '';
                $newPw = $_POST['new_password'] ?? '';
                $confirmPw = $_POST['confirm_password'] ?? '';

                $userRecord = $this->userModel->findUserById($userId);

                if (!$userRecord || !password_verify($currentPw, $userRecord['password_hash'])) {
                    $error = 'Current password is incorrect.';
                } elseif (strlen($newPw) < 6) {
                    $error = 'New password must be at least 6 characters long.';
                } elseif ($newPw !== $confirmPw) {
                    $error = 'New password and confirmation do not match.';
                } else {
                    $newHash = password_hash($newPw, PASSWORD_DEFAULT);
                    if ($this->userModel->updatePassword($userId, $newHash)) {
                        $success = 'Password changed successfully.';
                    } else {
                        $error = 'Failed to update password. Please try again.';
                    }
                }
            }
        }

        $user = $this->userModel->findUserById($userId);

        $this->view('profile', [
            'user'        => $user,
            'success'     => $success,
            'error'       => $error,
            'form_action' => BASE_URL . '/user/profile',
        ]);
    }
}

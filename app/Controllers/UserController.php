<?php
if (!defined('APPROOT')) {
    http_response_code(403);
    exit('Truy cap truc tiep khong hop le. Hay mo trang web qua URL route (vi du: /user/create).');
}
require_once APPROOT . '/app/Core/AuthMiddleware.php';

class UserController extends Controller {
    private UserModel $userModel;
    private TicketModel $ticketModel;
    private NotificationModel $notificationModel;

    public function __construct() {
        // Chỉ cho phép Student và Lecturer truy cập
        AuthMiddleware::requireRole(['Student', 'Lecturer']);
        $this->userModel = $this->model('UserModel');
        $this->ticketModel = $this->model('TicketModel');
        $this->notificationModel = $this->model('NotificationModel');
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
     * Điều hướng các đường dẫn dạng /user/tickets/* (tương thích link Sidebar & Dashboard)
     */
    public function tickets(?string $subAction = null, ?string $param = null): void {
        if ($subAction === 'create') {
            $this->create();
            return;
        }
        // Phần 3 sẽ triển khai danh sách My Tickets tại đây
        $this->create();
    }

    /**
     * Trang báo hỏng thiết bị (/user/create & /user/tickets/create)
     */
    public function create(): void {
        $userId = (int) $_SESSION['user_id'];
        $success = '';
        $error = '';
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $classroomId = (int) ($_POST['classroom_id'] ?? 0);
            $assetId = (int) ($_POST['asset_id'] ?? 0);
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $priority = trim($_POST['priority'] ?? 'Medium');
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');

            $old = [
                'building'     => trim($_POST['building'] ?? ''),
                'classroom_id' => $classroomId,
                'asset_id'     => $assetId,
                'category_id'  => $categoryId,
                'priority'     => $priority,
                'title'        => $title,
                'description'  => $description,
            ];

            $allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
            if (!in_array($priority, $allowedPriorities, true)) {
                $priority = 'Medium';
            }

            if ($classroomId <= 0 || $categoryId <= 0 || $title === '' || $description === '') {
                $error = 'Please fill in all required fields (Classroom, Category, Title, and Description).';
            } else {
                // Xử lý upload ảnh (nếu có)
                $imagePath = null;
                if (isset($_FILES['issue_image']) && $_FILES['issue_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $file = $_FILES['issue_image'];
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $error = 'File upload failed. Please try again.';
                    } elseif ($file['size'] > 5 * 1024 * 1024) {
                        $error = 'Uploaded image exceeds the 5MB limit.';
                    } else {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mimeType = finfo_file($finfo, $file['tmp_name']);
                        finfo_close($finfo);

                        $extMap = [
                            'image/jpeg' => 'jpg',
                            'image/png'  => 'png',
                            'image/webp' => 'webp',
                        ];

                        if (!isset($extMap[$mimeType])) {
                            $error = 'Only JPG, PNG, and WEBP image files are allowed.';
                        } else {
                            $uploadDir = APPROOT . '/public/uploads';
                            if (!is_dir($uploadDir)) {
                                mkdir($uploadDir, 0777, true);
                            }
                            $fileName = 'tck_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mimeType];
                            $destPath = $uploadDir . '/' . $fileName;

                            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                                $imagePath = 'public/uploads/' . $fileName;
                            } else {
                                $error = 'Could not save uploaded image to server.';
                            }
                        }
                    }
                }

                if ($error === '') {
                    $created = $this->ticketModel->createTicket([
                        'creator_id'   => $userId,
                        'classroom_id' => $classroomId,
                        'asset_id'     => $assetId > 0 ? $assetId : null,
                        'category_id'  => $categoryId,
                        'title'        => $title,
                        'description'  => $description,
                        'image_path'   => $imagePath,
                        'priority'     => $priority,
                    ]);

                    if ($created) {
                        // Gửi thông báo cho tất cả Manager đang hoạt động
                        $reporterName = $_SESSION['full_name'] ?? 'A campus user';
                        foreach ($this->ticketModel->getActiveManagerIds() as $managerId) {
                            $this->notificationModel->create(
                                (int) $managerId,
                                'New Issue Reported: ' . $created['ticket_code'],
                                $reporterName . ' reported: "' . $title . '" (Priority: ' . $priority . ').',
                                'System',
                                '/manager/tickets'
                            );
                        }

                        $success = 'Issue reported successfully! Your ticket code is ' . $created['ticket_code'] . '.';
                        $old = [];
                    } else {
                        $error = 'Failed to submit your ticket. Please try again.';
                    }
                }
            }
        }

        $this->view('user/create', [
            'buildings'  => $this->ticketModel->getActiveBuildings(),
            'classrooms' => $this->ticketModel->getActiveClassrooms(),
            'assets'     => $this->ticketModel->getActiveAssets(),
            'categories' => $this->ticketModel->getActiveCategories(),
            'success'    => $success,
            'error'      => $error,
            'old'        => $old,
        ]);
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

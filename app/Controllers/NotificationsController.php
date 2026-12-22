<?php
/**
 * ==============================================================================
 * CONTROLLER: NotificationsController
 * Trang & API Thông báo dùng chung cho cả 3 phân hệ (User / Technician / Manager)
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/AuthMiddleware.php';

class NotificationsController extends Controller {
    private NotificationModel $notificationModel;

    public function __construct() {
        AuthMiddleware::requireLogin();
        $this->notificationModel = $this->model('NotificationModel');
    }

    /**
     * Hiển thị danh sách thông báo của người dùng hiện tại
     * URL: /notifications/index
     */
    public function index(): void {
        $userId = (int) $_SESSION['user_id'];
        $filter = $_GET['filter'] ?? 'all';
        $type   = $_GET['type'] ?? '';

        $notifications = $this->notificationModel->getByUser($userId, $filter, $type);
        $unreadCount   = $this->notificationModel->countUnread($userId);

        $this->view('notifications', [
            'page_title'         => 'Notifications - Campus Helpdesk',
            'breadcrumb_current' => 'Notifications',
            'current_nav'        => 'notifications',
            'notifications'      => $notifications,
            'unread_count'       => $unreadCount,
            'current_filter'     => $filter,
            'current_type'       => $type,
        ]);
    }

    /**
     * Đánh dấu 1 thông báo đã đọc và điều hướng đến target_url (hoặc trả JSON nếu gọi AJAX)
     * URL: /notifications/read/{id}
     */
    public function read($id = 0): void {
        $userId = (int) $_SESSION['user_id'];
        $notifId = (int) $id;
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                  || (isset($_GET['ajax']) && $_GET['ajax'] === '1');

        $row = $notifId > 0 ? $this->notificationModel->markAsRead($notifId, $userId) : null;

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $row !== null,
                'unread'  => $this->notificationModel->countUnread($userId),
            ]);
            exit;
        }

        if ($row && !empty($row['target_url'])) {
            $target = $row['target_url'];
            // Nếu là đường dẫn tương đối bắt đầu bằng '/', ghép với BASE_URL
            if (strpos($target, 'http://') !== 0 && strpos($target, 'https://') !== 0) {
                $target = BASE_URL . '/' . ltrim($target, '/');
            }
            header('Location: ' . $target);
            exit;
        }

        header('Location: ' . BASE_URL . '/notifications/index');
        exit;
    }

    /**
     * Đánh dấu tất cả thông báo là đã đọc
     * URL: /notifications/markAllRead
     */
    public function markAllRead(): void {
        $userId = (int) $_SESSION['user_id'];
        $this->notificationModel->markAllAsRead($userId);

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                  || (isset($_GET['ajax']) && $_GET['ajax'] === '1');

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'unread' => 0]);
            exit;
        }

        header('Location: ' . BASE_URL . '/notifications/index');
        exit;
    }

    /**
     * Xóa 1 thông báo
     * URL: /notifications/delete/{id}
     */
    public function delete($id = 0): void {
        $userId = (int) $_SESSION['user_id'];
        $notifId = (int) $id;

        if ($notifId > 0) {
            $this->notificationModel->delete($notifId, $userId);
        }

        header('Location: ' . BASE_URL . '/notifications/index');
        exit;
    }

    /**
     * API AJAX lấy số thông báo chưa đọc cho icon chuông trên Header
     * URL: /notifications/unreadCount
     */
    public function unreadCount(): void {
        $userId = (int) $_SESSION['user_id'];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'unread' => $this->notificationModel->countUnread($userId),
        ]);
        exit;
    }
}

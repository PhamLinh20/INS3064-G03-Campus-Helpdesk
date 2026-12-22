<?php
/**
 * ==============================================================================
 * MODEL: NotificationModel
 * Quản lý bảng `notifications` (Create / Read / Update / Delete)
 * Dùng chung cho cả 3 phân hệ: User (Student/Lecturer), Technician, Manager.
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/Database.php';

class NotificationModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Tạo thông báo mới cho 1 người dùng
     * @param int         $userId    ID người nhận
     * @param string      $title     Tiêu đề ngắn gọn
     * @param string      $message   Nội dung chi tiết
     * @param string      $type      Assignment | Status_Update | SLA_Warning | System
     * @param string|null $targetUrl Đường dẫn tương đối (VD: /manager/tickets)
     */
    public function create(
        int $userId,
        string $title,
        string $message,
        string $type = 'System',
        ?string $targetUrl = null
    ): bool {
        $allowedTypes = ['Assignment', 'Status_Update', 'SLA_Warning', 'System'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'System';
        }

        $sql = "INSERT INTO notifications (user_id, title, message, notification_type, target_url, is_read)
                VALUES (:user_id, :title, :message, :type, :target_url, 0)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id'    => $userId,
            ':title'      => $title,
            ':message'    => $message,
            ':type'       => $type,
            ':target_url' => $targetUrl,
        ]);
    }

    /**
     * Lấy danh sách thông báo của người dùng hiện tại (có lọc theo trạng thái & loại)
     */
    public function getByUser(int $userId, string $filter = 'all', string $type = ''): array {
        $sql = "SELECT notification_id, user_id, title, message, notification_type, target_url, is_read, created_at
                FROM notifications
                WHERE user_id = :user_id";
        $params = [':user_id' => $userId];

        if ($filter === 'unread') {
            $sql .= " AND is_read = 0";
        } elseif ($filter === 'read') {
            $sql .= " AND is_read = 1";
        }

        $allowedTypes = ['Assignment', 'Status_Update', 'SLA_Warning', 'System'];
        if ($type !== '' && in_array($type, $allowedTypes, true)) {
            $sql .= " AND notification_type = :type";
            $params[':type'] = $type;
        }

        $sql .= " ORDER BY is_read ASC, created_at DESC LIMIT 100";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Đếm số thông báo chưa đọc của người dùng
     */
    public function countUnread(int $userId): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0");
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Đánh dấu 1 thông báo đã đọc và trả về thông tin thông báo đó (để điều hướng target_url)
     */
    public function markAsRead(int $notificationId, int $userId): ?array {
        $stmt = $this->db->prepare(
            "SELECT notification_id, target_url, is_read
             FROM notifications
             WHERE notification_id = :id AND user_id = :user_id
             LIMIT 1"
        );
        $stmt->execute([':id' => $notificationId, ':user_id' => $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        if ((int) $row['is_read'] === 0) {
            $upd = $this->db->prepare(
                "UPDATE notifications SET is_read = 1 WHERE notification_id = :id AND user_id = :user_id"
            );
            $upd->execute([':id' => $notificationId, ':user_id' => $userId]);
        }

        return $row;
    }

    /**
     * Đánh dấu tất cả thông báo của người dùng là đã đọc
     */
    public function markAllAsRead(int $userId): bool {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0");
        return $stmt->execute([':user_id' => $userId]);
    }

    /**
     * Xóa 1 thông báo của người dùng
     */
    public function delete(int $notificationId, int $userId): bool {
        $stmt = $this->db->prepare("DELETE FROM notifications WHERE notification_id = :id AND user_id = :user_id");
        return $stmt->execute([':id' => $notificationId, ':user_id' => $userId]);
    }
}

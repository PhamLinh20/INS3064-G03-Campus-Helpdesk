<?php
if (!defined('APPROOT')) {
    http_response_code(403);
    exit('Truy cap truc tiep khong hop le. Hay mo trang web qua URL route (vi du: /user/create).');
}
/**
 * ==============================================================================
 * MODEL: TicketModel
 * Quản lý bảng `tickets`, `ticket_status_logs` và các dữ liệu dropdown liên quan
 * (`classrooms`, `assets`, `ticket_categories`).
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/Database.php';

class TicketModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Lấy danh sách tòa nhà đang hoạt động
     */
    public function getActiveBuildings(): array {
        $sql = "SELECT DISTINCT building
                FROM classrooms
                WHERE is_active = 1
                ORDER BY building ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Lấy danh sách phòng học đang hoạt động
     */
    public function getActiveClassrooms(): array {
        $sql = "SELECT classroom_id, room_number, building, floor
                FROM classrooms
                WHERE is_active = 1
                ORDER BY building ASC, floor ASC, room_number ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Lấy danh sách thiết bị khả dụng (trừ Decommissioned)
     */
    public function getActiveAssets(): array {
        $sql = "SELECT asset_id, asset_code, asset_name, classroom_id, category_id, status
                FROM assets
                WHERE status <> 'Decommissioned'
                ORDER BY asset_name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Lấy danh sách loại sự cố đang hoạt động
     */
    public function getActiveCategories(): array {
        $sql = "SELECT c.category_id, c.category_code, c.category_name, c.default_priority,
                       d.department_name
                FROM ticket_categories c
                INNER JOIN departments d ON c.department_id = d.department_id
                WHERE c.is_active = 1
                ORDER BY c.category_name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Lấy danh sách ID của các Manager đang hoạt động để gửi thông báo
     */
    public function getActiveManagerIds(): array {
        $sql = "SELECT user_id FROM users WHERE role = 'Manager' AND is_active = 1";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Sinh mã phiếu duy nhất theo định dạng TCK-YYYYMMDD-XXXX
     */
    public function generateTicketCode(): string {
        $datePart = date('Ymd');
        $prefix = 'TCK-' . $datePart . '-';

        $stmt = $this->db->prepare(
            "SELECT ticket_code FROM tickets WHERE ticket_code LIKE :prefix ORDER BY ticket_id DESC LIMIT 1"
        );
        $stmt->execute([':prefix' => $prefix . '%']);
        $lastCode = $stmt->fetchColumn();

        $nextNum = 1;
        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $lastNum = (int) end($parts);
            $nextNum = $lastNum + 1;
        }

        // Đảm bảo không trùng nếu có request đồng thời
        do {
            $code = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
            $chk = $this->db->prepare("SELECT 1 FROM tickets WHERE ticket_code = :code LIMIT 1");
            $chk->execute([':code' => $code]);
            if (!$chk->fetchColumn()) {
                return $code;
            }
            $nextNum++;
        } while (true);
    }

    /**
     * Tạo phiếu báo hỏng mới + ghi log trạng thái ban đầu (Pending)
     * @return array|null ['ticket_id' => int, 'ticket_code' => string] hoặc null nếu lỗi
     */
    public function createTicket(array $data): ?array {
        $ticketCode = $this->generateTicketCode();

        try {
            $this->db->beginTransaction();

            $sql = "INSERT INTO tickets
                        (ticket_code, creator_id, classroom_id, asset_id, category_id,
                         title, description, image_path, priority, status)
                    VALUES
                        (:ticket_code, :creator_id, :classroom_id, :asset_id, :category_id,
                         :title, :description, :image_path, :priority, 'Pending')";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':ticket_code'  => $ticketCode,
                ':creator_id'   => (int) $data['creator_id'],
                ':classroom_id' => (int) $data['classroom_id'],
                ':asset_id'     => !empty($data['asset_id']) ? (int) $data['asset_id'] : null,
                ':category_id'  => (int) $data['category_id'],
                ':title'        => $data['title'],
                ':description'  => $data['description'],
                ':image_path'   => $data['image_path'] ?? null,
                ':priority'     => $data['priority'],
            ]);

            $ticketId = (int) $this->db->lastInsertId();

            // Ghi audit log trạng thái khởi tạo
            $logSql = "INSERT INTO ticket_status_logs
                           (ticket_id, old_status, new_status, changed_by, notes)
                       VALUES
                           (:ticket_id, NULL, 'Pending', :changed_by, :notes)";
            $logStmt = $this->db->prepare($logSql);
            $logStmt->execute([
                ':ticket_id'  => $ticketId,
                ':changed_by' => (int) $data['creator_id'],
                ':notes'      => 'User submitted maintenance/support ticket.',
            ]);

            $this->db->commit();

            return [
                'ticket_id'   => $ticketId,
                'ticket_code' => $ticketCode,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return null;
        }
    }

    /**
     * Lấy danh sách phiếu của chính người dùng hiện tại (có lọc theo trạng thái & từ khóa)
     */
    public function getTicketsByUser(int $userId, string $status = '', string $search = ''): array {
        $sql = "SELECT t.*,
                       c.room_number, c.building, c.floor,
                       a.asset_code, a.asset_name,
                       cat.category_name, d.department_name,
                       s.survey_id, s.rating_stars
                FROM tickets t
                INNER JOIN classrooms c ON t.classroom_id = c.classroom_id
                LEFT JOIN assets a ON t.asset_id = a.asset_id
                INNER JOIN ticket_categories cat ON t.category_id = cat.category_id
                INNER JOIN departments d ON cat.department_id = d.department_id
                LEFT JOIN satisfaction_surveys s ON t.ticket_id = s.ticket_id
                WHERE t.creator_id = :user_id";

        $params = [':user_id' => $userId];

        $allowedStatuses = ['Pending', 'Assigned', 'Received', 'In_Progress', 'Completed', 'Closed'];
        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $sql .= " AND t.status = :status";
            $params[':status'] = $status;
        }

        if ($search !== '') {
            $sql .= " AND (t.ticket_code LIKE :search OR t.title LIKE :search OR c.room_number LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        $sql .= " ORDER BY t.created_at DESC, t.ticket_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Đếm tổng số phiếu của người dùng (hiển thị badge trên Sidebar)
     */
    public function countTicketsByUser(int $userId): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tickets WHERE creator_id = :user_id");
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Lấy chi tiết 1 phiếu thuộc về đúng người dùng hiện tại
     */
    public function getTicketDetailForUser(int $ticketId, int $userId): ?array {
        $sql = "SELECT t.*,
                       c.room_number, c.building, c.floor,
                       a.asset_code, a.asset_name,
                       cat.category_name, d.department_name,
                       s.survey_id, s.rating_stars, s.feedback_comment
                FROM tickets t
                INNER JOIN classrooms c ON t.classroom_id = c.classroom_id
                LEFT JOIN assets a ON t.asset_id = a.asset_id
                INNER JOIN ticket_categories cat ON t.category_id = cat.category_id
                INNER JOIN departments d ON cat.department_id = d.department_id
                LEFT JOIN satisfaction_surveys s ON t.ticket_id = s.ticket_id
                WHERE t.ticket_id = :ticket_id AND t.creator_id = :user_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':ticket_id' => $ticketId, ':user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Lấy lịch sử thay đổi trạng thái của 1 phiếu
     */
    public function getTicketStatusLogs(int $ticketId): array {
        $sql = "SELECT l.*, u.full_name AS changed_by_name, u.role AS changed_by_role
                FROM ticket_status_logs l
                INNER JOIN users u ON l.changed_by = u.user_id
                WHERE l.ticket_id = :ticket_id
                ORDER BY l.created_at ASC, l.log_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':ticket_id' => $ticketId]);
        return $stmt->fetchAll();
    }

    /**
     * Hủy/Xóa phiếu khi đang ở trạng thái Pending (FR-U04)
     * @return array ['ok' => bool, 'image_path' => ?string]
     */
    public function cancelPendingTicket(int $ticketId, int $userId): array {
        $stmt = $this->db->prepare(
            "SELECT ticket_id, status, image_path FROM tickets WHERE ticket_id = :id AND creator_id = :user_id LIMIT 1"
        );
        $stmt->execute([':id' => $ticketId, ':user_id' => $userId]);
        $ticket = $stmt->fetch();

        if (!$ticket || $ticket['status'] !== 'Pending') {
            return ['ok' => false, 'image_path' => null];
        }

        $del = $this->db->prepare("DELETE FROM tickets WHERE ticket_id = :id AND creator_id = :user_id AND status = 'Pending'");
        $ok = $del->execute([':id' => $ticketId, ':user_id' => $userId]) && $del->rowCount() > 0;

        return [
            'ok'         => $ok,
            'image_path' => $ok ? ($ticket['image_path'] ?? null) : null,
        ];
    }
}

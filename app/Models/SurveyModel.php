<?php
if (!defined('APPROOT')) {
    http_response_code(403);
    exit('Truy cap truc tiep khong hop le. Hay mo trang web qua URL route (vi du: /user/tickets).');
}
/**
 * ==============================================================================
 * MODEL: SurveyModel
 * Quản lý bảng `satisfaction_surveys` và đóng phiếu (`Closed`) sau khi đánh giá.
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/Database.php';

class SurveyModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Kiểm tra phiếu đã được đánh giá chưa
     */
    public function findByTicketId(int $ticketId): ?array {
        $stmt = $this->db->prepare("SELECT * FROM satisfaction_surveys WHERE ticket_id = :ticket_id LIMIT 1");
        $stmt->execute([':ticket_id' => $ticketId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Lưu đánh giá 1-5 sao và tự động chuyển trạng thái ticket sang Closed (FR-U05)
     */
    public function submitSurveyAndCloseTicket(int $ticketId, int $userId, int $ratingStars, string $feedback): bool {
        if ($ratingStars < 1 || $ratingStars > 5) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            // Kiểm tra ticket đúng chủ sở hữu, đang Completed và chưa có survey
            $chk = $this->db->prepare(
                "SELECT t.ticket_id, t.status, s.survey_id
                 FROM tickets t
                 LEFT JOIN satisfaction_surveys s ON t.ticket_id = s.ticket_id
                 WHERE t.ticket_id = :ticket_id AND t.creator_id = :user_id
                 LIMIT 1"
            );
            $chk->execute([':ticket_id' => $ticketId, ':user_id' => $userId]);
            $ticket = $chk->fetch();

            if (!$ticket || $ticket['status'] !== 'Completed' || !empty($ticket['survey_id'])) {
                $this->db->rollBack();
                return false;
            }

            // 1. Tạo bản ghi satisfaction_surveys
            $ins = $this->db->prepare(
                "INSERT INTO satisfaction_surveys (ticket_id, user_id, rating_stars, feedback_comment)
                 VALUES (:ticket_id, :user_id, :rating_stars, :feedback)"
            );
            $ins->execute([
                ':ticket_id'    => $ticketId,
                ':user_id'      => $userId,
                ':rating_stars' => $ratingStars,
                ':feedback'     => $feedback !== '' ? $feedback : null,
            ]);

            // 2. Cập nhật trạng thái ticket sang Closed
            $upd = $this->db->prepare(
                "UPDATE tickets
                 SET status = 'Closed', closed_at = NOW()
                 WHERE ticket_id = :ticket_id AND creator_id = :user_id AND status = 'Completed'"
            );
            $upd->execute([':ticket_id' => $ticketId, ':user_id' => $userId]);

            // 3. Ghi audit log trạng thái
            $log = $this->db->prepare(
                "INSERT INTO ticket_status_logs (ticket_id, old_status, new_status, changed_by, notes)
                 VALUES (:ticket_id, 'Completed', 'Closed', :changed_by, :notes)"
            );
            $log->execute([
                ':ticket_id'  => $ticketId,
                ':changed_by' => $userId,
                ':notes'      => 'User rated service (' . $ratingStars . '/5 stars) and confirmed ticket closure.',
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }
}

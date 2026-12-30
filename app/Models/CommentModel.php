<?php
/**
 * ==============================================================================
 * MODEL: CommentModel
 * Full CRUD for `ticket_comments` (Strictly Internal Technical Notes)
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/Database.php';

class CommentModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * List internal comments for a ticket in chronological order
     */
    public function getByTicket(int $ticketId): array {
        $sql = "SELECT c.comment_id, c.ticket_id, c.user_id, c.content, c.created_at,
                       u.full_name, u.user_code, u.role
                FROM ticket_comments c
                JOIN users u ON c.user_id = u.user_id
                WHERE c.ticket_id = :ticket_id
                ORDER BY c.created_at ASC, c.comment_id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':ticket_id' => $ticketId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find a single comment by ID
     */
    public function findById(int $commentId): ?array {
        $stmt = $this->db->prepare(
            "SELECT comment_id, ticket_id, user_id, content, created_at
             FROM ticket_comments
             WHERE comment_id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $commentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Create a new internal technical comment
     */
    public function create(int $ticketId, int $userId, string $content): int|false {
        $content = trim($content);
        if ($content === '') {
            return false;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO ticket_comments (ticket_id, user_id, content)
             VALUES (:ticket_id, :user_id, :content)"
        );
        $ok = $stmt->execute([
            ':ticket_id' => $ticketId,
            ':user_id'   => $userId,
            ':content'   => $content,
        ]);

        return $ok ? (int) $this->db->lastInsertId() : false;
    }

    /**
     * Update an internal comment (author-only)
     */
    public function update(int $commentId, int $userId, string $content): bool {
        $content = trim($content);
        if ($content === '') {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE ticket_comments
             SET content = :content
             WHERE comment_id = :comment_id AND user_id = :user_id"
        );
        $stmt->execute([
            ':content'    => $content,
            ':comment_id' => $commentId,
            ':user_id'    => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Delete an internal comment (author-only)
     */
    public function delete(int $commentId, int $userId): bool {
        $stmt = $this->db->prepare(
            "DELETE FROM ticket_comments
             WHERE comment_id = :comment_id AND user_id = :user_id"
        );
        $stmt->execute([
            ':comment_id' => $commentId,
            ':user_id'    => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }
}

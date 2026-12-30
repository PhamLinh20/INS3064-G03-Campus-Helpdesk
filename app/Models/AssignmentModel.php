<?php
/**
 * ==============================================================================
 * MODEL: AssignmentModel
 * Handles Technician Work Orders (`ticket_assignments`, `tickets`,
 * `ticket_status_logs`, `escalation_logs`) and read-only asset repair history.
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/Database.php';

class AssignmentModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Dashboard KPI counts for the logged-in technician
     */
    public function getDashboardStats(int $techId): array {
        $sql = "SELECT
                    SUM(CASE WHEN ta.is_current = 1 AND ta.assignment_status <> 'Rejected'
                              AND t.status IN ('Assigned', 'Received', 'In_Progress') THEN 1 ELSE 0 END) AS active_count,
                    SUM(CASE WHEN ta.is_current = 1 AND ta.assignment_status = 'Assigned'
                              AND t.status = 'Assigned' THEN 1 ELSE 0 END) AS pending_accept_count,
                    SUM(CASE WHEN ta.is_current = 1 AND ta.assignment_status <> 'Rejected'
                              AND t.status = 'In_Progress' THEN 1 ELSE 0 END) AS in_progress_count,
                    SUM(CASE WHEN ta.is_current = 1 AND ta.assignment_status <> 'Rejected'
                              AND t.status IN ('Completed', 'Closed') THEN 1 ELSE 0 END) AS completed_count,
                    SUM(CASE WHEN ta.is_current = 1 AND ta.assignment_status <> 'Rejected'
                              AND t.status IN ('Assigned', 'Received', 'In_Progress')
                              AND ta.sla_deadline < NOW() THEN 1 ELSE 0 END) AS overdue_count
                FROM ticket_assignments ta
                JOIN tickets t ON ta.ticket_id = t.ticket_id
                WHERE ta.technician_id = :tech_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':tech_id' => $techId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'active'         => (int) ($row['active_count'] ?? 0),
            'pending_accept' => (int) ($row['pending_accept_count'] ?? 0),
            'in_progress'    => (int) ($row['in_progress_count'] ?? 0),
            'completed'      => (int) ($row['completed_count'] ?? 0),
            'overdue'        => (int) ($row['overdue_count'] ?? 0),
        ];
    }

    /**
     * Tab counts for Assigned Tasks page
     */
    public function getTabCounts(int $techId): array {
        $sql = "SELECT
                    SUM(CASE WHEN ta.is_current = 1 AND ta.assignment_status <> 'Rejected'
                              AND t.status IN ('Assigned', 'Received', 'In_Progress') THEN 1 ELSE 0 END) AS active_cnt,
                    SUM(CASE WHEN ta.is_current = 1 AND ta.assignment_status <> 'Rejected'
                              AND t.status IN ('Completed', 'Closed') THEN 1 ELSE 0 END) AS completed_cnt,
                    SUM(CASE WHEN ta.assignment_status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_cnt,
                    COUNT(*) AS all_cnt
                FROM ticket_assignments ta
                JOIN tickets t ON ta.ticket_id = t.ticket_id
                WHERE ta.technician_id = :tech_id
                  AND (ta.is_current = 1 OR ta.assignment_status = 'Rejected')";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':tech_id' => $techId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'active'    => (int) ($row['active_cnt'] ?? 0),
            'completed' => (int) ($row['completed_cnt'] ?? 0),
            'rejected'  => (int) ($row['rejected_cnt'] ?? 0),
            'all'       => (int) ($row['all_cnt'] ?? 0),
        ];
    }

    /**
     * List tasks assigned to the logged-in technician (FR-T01)
     * Default sort: closest SLA deadline first (active tasks prioritized above completed/closed).
     */
    public function getTasksByTechnician(
        int $techId,
        string $tab = 'active',
        string $search = '',
        string $priority = '',
        string $status = '',
        string $deadlineFilter = '',
        string $building = ''
    ): array {
        $sql = "SELECT t.ticket_id, t.ticket_code, t.title, t.description, t.image_path,
                       t.priority, t.status, t.created_at, t.updated_at, t.resolved_at, t.closed_at,
                       c.room_number, c.building, c.floor,
                       tc.category_name, tc.sla_response_minutes, tc.sla_resolution_minutes,
                       d.department_name,
                       a.asset_id, a.asset_code, a.asset_name, a.status AS asset_status,
                       u_creator.full_name AS creator_name, u_creator.role AS creator_role,
                       ta.assignment_id, ta.assigned_by, ta.sla_deadline, ta.assignment_status,
                       ta.rejection_reason, ta.assignment_note, ta.is_current, ta.assigned_at,
                       u_mgr.full_name AS assigned_by_name,
                       (ta.sla_deadline < NOW() AND t.status IN ('Assigned', 'Received', 'In_Progress')
                        AND ta.assignment_status <> 'Rejected') AS is_overdue
                FROM ticket_assignments ta
                JOIN tickets t ON ta.ticket_id = t.ticket_id
                JOIN classrooms c ON t.classroom_id = c.classroom_id
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                JOIN departments d ON tc.department_id = d.department_id
                JOIN users u_creator ON t.creator_id = u_creator.user_id
                LEFT JOIN assets a ON t.asset_id = a.asset_id
                LEFT JOIN users u_mgr ON ta.assigned_by = u_mgr.user_id
                WHERE ta.technician_id = :tech_id";

        $params = [':tech_id' => $techId];

        if ($tab === 'active') {
            $sql .= " AND ta.is_current = 1 AND ta.assignment_status <> 'Rejected'
                      AND t.status IN ('Assigned', 'Received', 'In_Progress')";
        } elseif ($tab === 'completed') {
            $sql .= " AND ta.is_current = 1 AND ta.assignment_status <> 'Rejected'
                      AND t.status IN ('Completed', 'Closed')";
        } elseif ($tab === 'rejected') {
            $sql .= " AND ta.assignment_status = 'Rejected'";
        } else {
            $sql .= " AND (ta.is_current = 1 OR ta.assignment_status = 'Rejected')";
        }

        if ($search !== '') {
            $sql .= " AND (t.ticket_code LIKE :kw1 OR t.title LIKE :kw2 OR c.room_number LIKE :kw3
                           OR c.building LIKE :kw4 OR COALESCE(a.asset_name, '') LIKE :kw5
                           OR COALESCE(a.asset_code, '') LIKE :kw6)";
            $kw = '%' . $search . '%';
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
            $params[':kw5'] = $kw;
            $params[':kw6'] = $kw;
        }

        if ($priority !== '' && in_array($priority, ['Critical', 'High', 'Medium', 'Low'], true)) {
            $sql .= " AND t.priority = :priority";
            $params[':priority'] = $priority;
        }

        if ($status !== '' && in_array($status, ['Assigned', 'Received', 'In_Progress', 'Completed', 'Closed'], true)) {
            $sql .= " AND t.status = :status";
            $params[':status'] = $status;
        }

        if ($building !== '') {
            $sql .= " AND c.building = :building";
            $params[':building'] = $building;
        }

        if ($deadlineFilter === 'overdue') {
            $sql .= " AND ta.sla_deadline < NOW() AND t.status IN ('Assigned', 'Received', 'In_Progress')
                      AND ta.assignment_status <> 'Rejected'";
        } elseif ($deadlineFilter === 'ontime') {
            $sql .= " AND (ta.sla_deadline >= NOW() OR t.status IN ('Completed', 'Closed'))";
        } elseif ($deadlineFilter === 'soon') {
            $sql .= " AND ta.sla_deadline >= NOW() AND ta.sla_deadline <= DATE_ADD(NOW(), INTERVAL 4 HOUR)
                      AND t.status IN ('Assigned', 'Received', 'In_Progress') AND ta.assignment_status <> 'Rejected'";
        }

        $sql .= " ORDER BY
                    CASE
                        WHEN ta.assignment_status = 'Rejected' THEN 2
                        WHEN t.status IN ('Completed', 'Closed') THEN 1
                        ELSE 0
                    END ASC,
                    ta.sla_deadline ASC,
                    t.ticket_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch detailed work order for a specific ticket belonging to the technician
     */
    public function getTaskDetail(int $ticketId, int $techId): ?array {
        $sql = "SELECT t.*,
                       c.room_number, c.building, c.floor,
                       tc.category_name, tc.category_code, tc.sla_response_minutes, tc.sla_resolution_minutes,
                       d.department_name,
                       a.asset_code, a.asset_name, a.status AS asset_status, a.fault_count,
                       u_creator.full_name AS creator_name, u_creator.email AS creator_email,
                       u_creator.phone AS creator_phone, u_creator.role AS creator_role,
                       ta.assignment_id, ta.assigned_by, ta.sla_deadline, ta.assignment_status,
                       ta.rejection_reason, ta.assignment_note, ta.is_current, ta.assigned_at,
                       u_mgr.full_name AS assigned_by_name, u_mgr.email AS assigned_by_email,
                       (ta.sla_deadline < NOW() AND t.status IN ('Assigned', 'Received', 'In_Progress')
                        AND ta.assignment_status <> 'Rejected') AS is_overdue
                FROM tickets t
                JOIN ticket_assignments ta ON t.ticket_id = ta.ticket_id
                JOIN classrooms c ON t.classroom_id = c.classroom_id
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                JOIN departments d ON tc.department_id = d.department_id
                JOIN users u_creator ON t.creator_id = u_creator.user_id
                LEFT JOIN assets a ON t.asset_id = a.asset_id
                LEFT JOIN users u_mgr ON ta.assigned_by = u_mgr.user_id
                WHERE t.ticket_id = :ticket_id
                  AND ta.technician_id = :tech_id
                  AND (ta.is_current = 1 OR ta.assignment_status = 'Rejected')
                ORDER BY ta.is_current DESC, ta.assignment_id DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':ticket_id' => $ticketId,
            ':tech_id'   => $techId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Chronological status audit trail for a ticket
     */
    public function getStatusLogs(int $ticketId): array {
        $sql = "SELECT l.*, u.full_name AS actor_name, u.role AS actor_role
                FROM ticket_status_logs l
                JOIN users u ON l.changed_by = u.user_id
                WHERE l.ticket_id = :ticket_id
                ORDER BY l.created_at DESC, l.log_id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':ticket_id' => $ticketId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Accept an assigned task (Assigned -> Received)
     */
    public function acceptTask(int $ticketId, int $techId): array {
        $task = $this->getActiveCurrentAssignment($ticketId, $techId);
        if (!$task) {
            return ['ok' => false, 'error' => 'Task not found or not currently assigned to you.'];
        }
        if ($task['assignment_status'] !== 'Assigned' || $task['status'] !== 'Assigned') {
            return ['ok' => false, 'error' => 'Only newly assigned tasks can be accepted.'];
        }

        try {
            $this->db->beginTransaction();

            $updTa = $this->db->prepare(
                "UPDATE ticket_assignments SET assignment_status = 'Received' WHERE assignment_id = :aid"
            );
            $updTa->execute([':aid' => (int) $task['assignment_id']]);

            $updTicket = $this->db->prepare(
                "UPDATE tickets SET status = 'Received' WHERE ticket_id = :tid"
            );
            $updTicket->execute([':tid' => $ticketId]);

            $this->insertStatusLog($ticketId, 'Assigned', 'Received', $techId, 'Technician accepted and acknowledged the assignment.');

            $this->db->commit();
            return ['ok' => true, 'ticket' => $task];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'error' => 'Database error while accepting task.'];
        }
    }

    /**
     * Start repair work (Assigned/Received -> In_Progress)
     */
    public function startWork(int $ticketId, int $techId): array {
        $task = $this->getActiveCurrentAssignment($ticketId, $techId);
        if (!$task) {
            return ['ok' => false, 'error' => 'Task not found or not currently assigned to you.'];
        }
        if (!in_array($task['status'], ['Assigned', 'Received'], true) || $task['assignment_status'] === 'Rejected') {
            return ['ok' => false, 'error' => 'Cannot start work from the current ticket state.'];
        }

        try {
            $this->db->beginTransaction();

            if ($task['assignment_status'] === 'Assigned') {
                $updTa = $this->db->prepare(
                    "UPDATE ticket_assignments SET assignment_status = 'Received' WHERE assignment_id = :aid"
                );
                $updTa->execute([':aid' => (int) $task['assignment_id']]);
            }

            $updTicket = $this->db->prepare(
                "UPDATE tickets SET status = 'In_Progress' WHERE ticket_id = :tid"
            );
            $updTicket->execute([':tid' => $ticketId]);

            $this->insertStatusLog($ticketId, $task['status'], 'In_Progress', $techId, 'Technician started repair work.');

            $this->db->commit();
            return ['ok' => true, 'ticket' => $task];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'error' => 'Database error while starting work.'];
        }
    }

    /**
     * Reject an assigned task with mandatory reason -> auto-create escalation_logs (FR-T02)
     */
    public function rejectTask(int $ticketId, int $techId, string $reason): array {
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'error' => 'Rejection reason is required.'];
        }

        $task = $this->getActiveCurrentAssignment($ticketId, $techId);
        if (!$task) {
            return ['ok' => false, 'error' => 'Task not found or not currently assigned to you.'];
        }
        if (!in_array($task['status'], ['Assigned', 'Received'], true) || $task['assignment_status'] === 'Rejected') {
            return ['ok' => false, 'error' => 'Only Assigned or Received tasks can be rejected.'];
        }

        try {
            $this->db->beginTransaction();

            $updTa = $this->db->prepare(
                "UPDATE ticket_assignments
                 SET assignment_status = 'Rejected', rejection_reason = :reason
                 WHERE assignment_id = :aid"
            );
            $updTa->execute([
                ':reason' => $reason,
                ':aid'    => (int) $task['assignment_id'],
            ]);

            $updTicket = $this->db->prepare(
                "UPDATE tickets SET status = 'Pending' WHERE ticket_id = :tid"
            );
            $updTicket->execute([':tid' => $ticketId]);

            $escalatedTo = !empty($task['assigned_by']) ? (int) $task['assigned_by'] : $this->getFirstActiveManagerId();
            $escStmt = $this->db->prepare(
                "INSERT INTO escalation_logs (ticket_id, technician_id, escalation_type, reason, escalated_to, is_resolved)
                 VALUES (:tid, :tech_id, 'Rejected', :reason, :mgr_id, 0)"
            );
            $escStmt->execute([
                ':tid'     => $ticketId,
                ':tech_id' => $techId,
                ':reason'  => $reason,
                ':mgr_id'  => $escalatedTo,
            ]);

            $this->insertStatusLog($ticketId, $task['status'], 'Pending', $techId, 'Technician rejected assignment: ' . $reason);

            $this->db->commit();
            return ['ok' => true, 'ticket' => $task];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'error' => 'Database error while rejecting task.'];
        }
    }

    /**
     * Complete a task with mandatory proof image and log status transition (FR-T03)
     */
    public function completeTask(int $ticketId, int $techId, string $notes, string $proofImagePath): array {
        if ($proofImagePath === '') {
            return ['ok' => false, 'error' => 'Proof of resolution image is required to complete a task.'];
        }

        $task = $this->getActiveCurrentAssignment($ticketId, $techId);
        if (!$task) {
            return ['ok' => false, 'error' => 'Task not found or not currently assigned to you.'];
        }
        if (!in_array($task['status'], ['Received', 'In_Progress'], true) || $task['assignment_status'] === 'Rejected') {
            return ['ok' => false, 'error' => 'Task must be Received or In Progress before completing.'];
        }

        try {
            $this->db->beginTransaction();

            $updTicket = $this->db->prepare(
                "UPDATE tickets SET status = 'Completed', resolved_at = NOW() WHERE ticket_id = :tid"
            );
            $updTicket->execute([':tid' => $ticketId]);

            $logNotes = trim($notes) !== '' ? trim($notes) : 'Technician completed repair and uploaded resolution proof.';
            $this->insertStatusLog($ticketId, $task['status'], 'Completed', $techId, $logNotes, $proofImagePath);

            $this->db->commit();
            return ['ok' => true, 'ticket' => $task];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'error' => 'Database error while completing task.'];
        }
    }

    /**
     * Reopen a Completed ticket back to In_Progress with mandatory reason (FR-T04)
     */
    public function reopenTask(int $ticketId, int $techId, string $reason): array {
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'error' => 'Reopen reason is required.'];
        }

        $task = $this->getActiveCurrentAssignment($ticketId, $techId);
        if (!$task) {
            return ['ok' => false, 'error' => 'Task not found or not currently assigned to you.'];
        }
        if ($task['status'] !== 'Completed') {
            return ['ok' => false, 'error' => 'Only Completed tickets (not yet Closed) can be reopened.'];
        }

        try {
            $this->db->beginTransaction();

            $updTicket = $this->db->prepare(
                "UPDATE tickets SET status = 'In_Progress', resolved_at = NULL WHERE ticket_id = :tid"
            );
            $updTicket->execute([':tid' => $ticketId]);

            $this->insertStatusLog($ticketId, 'Completed', 'In_Progress', $techId, 'Reopened: ' . $reason);

            $this->db->commit();
            return ['ok' => true, 'ticket' => $task];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'error' => 'Database error while reopening task.'];
        }
    }

    /**
     * Read-only detailed maintenance history for an asset (FR-T05)
     */
    public function getAssetMaintenanceHistory(int $assetId): array {
        $assetStmt = $this->db->prepare(
            "SELECT a.*, c.room_number, c.building, c.floor, tc.category_name
             FROM assets a
             JOIN classrooms c ON a.classroom_id = c.classroom_id
             JOIN ticket_categories tc ON a.category_id = tc.category_id
             WHERE a.asset_id = :asset_id
             LIMIT 1"
        );
        $assetStmt->execute([':asset_id' => $assetId]);
        $asset = $assetStmt->fetch(PDO::FETCH_ASSOC);

        if (!$asset) {
            return ['asset' => null, 'history' => []];
        }

        $histSql = "SELECT t.ticket_id, t.ticket_code, t.title, t.description, t.priority, t.status,
                           t.created_at, t.resolved_at, t.closed_at,
                           u_creator.full_name AS creator_name,
                           u_tech.full_name AS technician_name,
                           (SELECT l.proof_image FROM ticket_status_logs l
                            WHERE l.ticket_id = t.ticket_id AND l.proof_image IS NOT NULL
                            ORDER BY l.created_at DESC LIMIT 1) AS proof_image
                    FROM tickets t
                    JOIN users u_creator ON t.creator_id = u_creator.user_id
                    LEFT JOIN ticket_assignments ta ON t.ticket_id = ta.ticket_id AND ta.is_current = 1
                    LEFT JOIN users u_tech ON ta.technician_id = u_tech.user_id
                    WHERE t.asset_id = :asset_id
                    ORDER BY t.created_at DESC, t.ticket_id DESC";
        $histStmt = $this->db->prepare($histSql);
        $histStmt->execute([':asset_id' => $assetId]);

        return [
            'asset'   => $asset,
            'history' => $histStmt->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    /**
     * Read-only asset lookup with quick filters (all, my_repaired, high_risk, under_repair, active)
     */
    public function getAssetsForLookup(
        int $techId,
        string $search = '',
        int $categoryId = 0,
        string $building = '',
        string $status = '',
        string $quick = 'all'
    ): array {
        $sql = "SELECT a.*,
                       c.room_number, c.building, c.floor,
                       tc.category_name,
                       (SELECT COUNT(*) FROM tickets t WHERE t.asset_id = a.asset_id) AS total_failures,
                       (SELECT COUNT(*) FROM tickets t
                        WHERE t.asset_id = a.asset_id
                          AND t.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)) AS failures_3m
                FROM assets a
                JOIN classrooms c ON a.classroom_id = c.classroom_id
                JOIN ticket_categories tc ON a.category_id = tc.category_id
                WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (a.asset_code LIKE :kw1 OR a.asset_name LIKE :kw2 OR c.room_number LIKE :kw3)";
            $kw = '%' . $search . '%';
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
        }

        if ($categoryId > 0) {
            $sql .= " AND a.category_id = :cat_id";
            $params[':cat_id'] = $categoryId;
        }

        if ($building !== '') {
            $sql .= " AND c.building = :building";
            $params[':building'] = $building;
        }

        $allowedStatuses = ['Active', 'Faulty', 'Under_Repair', 'Decommissioned'];
        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $sql .= " AND a.status = :status";
            $params[':status'] = $status;
        }

        if ($quick === 'my_repaired') {
            $sql .= " AND EXISTS (
                        SELECT 1 FROM tickets t2
                        JOIN ticket_assignments ta2 ON t2.ticket_id = ta2.ticket_id
                        WHERE t2.asset_id = a.asset_id AND ta2.technician_id = :tech_id
                      )";
            $params[':tech_id'] = $techId;
        } elseif ($quick === 'high_risk') {
            $sql .= " AND (a.fault_count >= 3 OR a.status = 'Faulty')";
        } elseif ($quick === 'under_repair') {
            $sql .= " AND a.status = 'Under_Repair'";
        } elseif ($quick === 'active') {
            $sql .= " AND a.status = 'Active'";
        }

        $sql .= " ORDER BY a.fault_count DESC, a.asset_id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all active Manager IDs for sending workflow notifications
     */
    public function getActiveManagerIds(): array {
        return $this->db->query(
            "SELECT user_id FROM users WHERE role = 'Manager' AND is_active = 1"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Verify current active assignment owned by technician
     */
    private function getActiveCurrentAssignment(int $ticketId, int $techId): ?array {
        $sql = "SELECT t.ticket_id, t.ticket_code, t.title, t.status, t.creator_id,
                       ta.assignment_id, ta.assigned_by, ta.assignment_status, ta.sla_deadline
                FROM tickets t
                JOIN ticket_assignments ta ON t.ticket_id = ta.ticket_id
                WHERE t.ticket_id = :tid
                  AND ta.technician_id = :tech_id
                  AND ta.is_current = 1
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':tid' => $ticketId, ':tech_id' => $techId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function getFirstActiveManagerId(): ?int {
        $val = $this->db->query(
            "SELECT user_id FROM users WHERE role = 'Manager' AND is_active = 1 ORDER BY user_id ASC LIMIT 1"
        )->fetchColumn();
        return $val ? (int) $val : null;
    }

    private function insertStatusLog(
        int $ticketId,
        ?string $oldStatus,
        string $newStatus,
        int $changedBy,
        string $notes,
        ?string $proofImage = null
    ): void {
        $stmt = $this->db->prepare(
            "INSERT INTO ticket_status_logs (ticket_id, old_status, new_status, changed_by, notes, proof_image)
             VALUES (:tid, :old_st, :new_st, :changed_by, :notes, :proof)"
        );
        $stmt->execute([
            ':tid'        => $ticketId,
            ':old_st'     => $oldStatus,
            ':new_st'     => $newStatus,
            ':changed_by' => $changedBy,
            ':notes'      => $notes,
            ':proof'      => $proofImage,
        ]);
    }
}

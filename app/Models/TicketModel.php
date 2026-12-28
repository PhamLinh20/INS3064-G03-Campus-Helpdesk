<?php
/**
 * ==============================================================================
 * MODEL: TicketModel
 * Manages ticket dispatching (Pending, Active, Rejected), technician assignment & SLA
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/Database.php';

class TicketModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Count tickets for the 3 tabs: Pending, Active, Rejected
     */
    public function getTabCounts(): array {
        $counts = ['pending' => 0, 'active' => 0, 'rejected' => 0];

        $counts['pending'] = (int) $this->db->query(
            "SELECT COUNT(*) FROM tickets WHERE status = 'Pending'"
        )->fetchColumn();

        $counts['active'] = (int) $this->db->query(
            "SELECT COUNT(*) FROM tickets WHERE status IN ('Assigned', 'Received', 'In_Progress', 'Completed')"
        )->fetchColumn();

        $counts['rejected'] = (int) $this->db->query(
            "SELECT COUNT(DISTINCT t.ticket_id)
             FROM tickets t
             LEFT JOIN ticket_assignments ta ON t.ticket_id = ta.ticket_id AND ta.is_current = 1
             WHERE ta.assignment_status = 'Rejected'
                OR (t.status = 'Closed' AND EXISTS (
                    SELECT 1 FROM ticket_status_logs l
                    WHERE l.ticket_id = t.ticket_id AND l.notes LIKE 'Rejected:%'
                ))"
        )->fetchColumn();

        return $counts;
    }

    /**
     * Get tickets by tab (pending | active | rejected) with optional filters
     */
    public function getTicketsByTab(
        string $tab = 'pending',
        string $search = '',
        string $priority = '',
        string $building = '',
        string $status = '',
        string $deadlineFilter = ''
    ): array {
        $sql = "SELECT t.*,
                       c.room_number, c.building, c.floor,
                       tc.category_name, tc.department_id, tc.sla_response_minutes, tc.sla_resolution_minutes,
                       d.department_name,
                       a.asset_name, a.asset_code,
                       u_creator.full_name AS creator_name,
                       u_creator.role AS creator_role,
                       ta.assignment_id, ta.technician_id, ta.sla_deadline, ta.assignment_status, ta.rejection_reason, ta.assigned_at,
                       u_tech.full_name AS technician_name,
                       d_tech.department_name AS technician_dept
                FROM tickets t
                JOIN classrooms c ON t.classroom_id = c.classroom_id
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                JOIN departments d ON tc.department_id = d.department_id
                JOIN users u_creator ON t.creator_id = u_creator.user_id
                LEFT JOIN assets a ON t.asset_id = a.asset_id
                LEFT JOIN ticket_assignments ta ON t.ticket_id = ta.ticket_id AND ta.is_current = 1
                LEFT JOIN users u_tech ON ta.technician_id = u_tech.user_id
                LEFT JOIN departments d_tech ON u_tech.department_id = d_tech.department_id
                WHERE 1=1";

        $params = [];

        if ($tab === 'active') {
            $sql .= " AND t.status IN ('Assigned', 'Received', 'In_Progress', 'Completed')";
        } elseif ($tab === 'rejected') {
            $sql .= " AND (ta.assignment_status = 'Rejected' OR (t.status = 'Closed' AND EXISTS (
                        SELECT 1 FROM ticket_status_logs l
                        WHERE l.ticket_id = t.ticket_id AND l.notes LIKE 'Rejected:%'
                      )))";
        } else {
            $sql .= " AND t.status = 'Pending'";
        }

        if ($search !== '') {
            $sql .= " AND (t.ticket_code LIKE :kw1 OR t.title LIKE :kw2 OR c.room_number LIKE :kw3 OR u_creator.full_name LIKE :kw4)";
            $kw = '%' . $search . '%';
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
        }

        if ($priority !== '' && in_array($priority, ['Critical', 'High', 'Medium', 'Low'], true)) {
            $sql .= " AND t.priority = :priority";
            $params[':priority'] = $priority;
        }

        if ($building !== '') {
            $sql .= " AND c.building = :building";
            $params[':building'] = $building;
        }

        if ($tab === 'active' && $status !== '' && in_array($status, ['Assigned', 'Received', 'In_Progress', 'Completed'], true)) {
            $sql .= " AND t.status = :status";
            $params[':status'] = $status;
        }

        if ($tab === 'active' && $deadlineFilter === 'overdue') {
            $sql .= " AND ta.sla_deadline IS NOT NULL AND ta.sla_deadline < NOW() AND t.status NOT IN ('Completed', 'Closed')";
        } elseif ($tab === 'active' && $deadlineFilter === 'ontime') {
            $sql .= " AND (ta.sla_deadline IS NULL OR ta.sla_deadline >= NOW() OR t.status IN ('Completed', 'Closed'))";
        }

        $sql .= " ORDER BY t.created_at DESC, t.ticket_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get active technicians with their current active task count and department
     */
    public function getActiveTechnicians(): array {
        $sql = "SELECT u.user_id, u.full_name, u.department_id, d.department_name,
                       (SELECT COUNT(*)
                        FROM ticket_assignments ta
                        JOIN tickets t ON ta.ticket_id = t.ticket_id
                        WHERE ta.technician_id = u.user_id
                          AND ta.is_current = 1
                          AND t.status IN ('Assigned', 'Received', 'In_Progress')) AS active_tasks
                FROM users u
                LEFT JOIN departments d ON u.department_id = d.department_id
                WHERE u.role = 'Technician' AND u.is_active = 1
                ORDER BY active_tasks ASC, u.full_name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Get distinct active buildings for the Building / Area filter
     */
    public function getBuildings(): array {
        return $this->db->query("SELECT DISTINCT building FROM classrooms WHERE is_active = 1 ORDER BY building")->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Find a single ticket by ID
     */
    public function findById(int $ticketId): ?array {
        $stmt = $this->db->prepare(
            "SELECT t.*, tc.sla_resolution_minutes
             FROM tickets t
             JOIN ticket_categories tc ON t.category_id = tc.category_id
             WHERE t.ticket_id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $ticketId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Approve & assign a technician (or reassign / extend SLA deadline)
     */
    public function approveAndAssign(int $ticketId, int $technicianId, int $managerId, string $slaDeadline, string $note = ''): bool {
        try {
            $this->db->beginTransaction();

            // Fetch previous status
            $oldStatus = $this->db->prepare("SELECT status FROM tickets WHERE ticket_id = :id");
            $oldStatus->execute([':id' => $ticketId]);
            $prev = $oldStatus->fetchColumn() ?: 'Pending';

            // Mark any existing current assignment as inactive
            $clear = $this->db->prepare("UPDATE ticket_assignments SET is_current = 0 WHERE ticket_id = :id AND is_current = 1");
            $clear->execute([':id' => $ticketId]);

            // Insert new assignment record
            $ins = $this->db->prepare(
                "INSERT INTO ticket_assignments (ticket_id, technician_id, assigned_by, sla_deadline, assignment_status, assignment_note, is_current)
                 VALUES (:ticket_id, :tech_id, :mgr_id, :deadline, 'Assigned', :note, 1)"
            );
            $ins->execute([
                ':ticket_id' => $ticketId,
                ':tech_id'   => $technicianId,
                ':mgr_id'    => $managerId,
                ':deadline'  => $slaDeadline,
                ':note'      => $note !== '' ? $note : null,
            ]);

            // Update ticket status to Assigned (preserve In_Progress if reassigning mid-work)
            $newStatus = ($prev === 'In_Progress') ? 'In_Progress' : 'Assigned';
            $upd = $this->db->prepare("UPDATE tickets SET status = :st WHERE ticket_id = :id");
            $upd->execute([':st' => $newStatus, ':id' => $ticketId]);

            // Record status transition log
            $log = $this->db->prepare(
                "INSERT INTO ticket_status_logs (ticket_id, changed_by, old_status, new_status, notes)
                 VALUES (:ticket_id, :changed_by, :old_st, :new_st, :note)"
            );
            $log->execute([
                ':ticket_id'  => $ticketId,
                ':changed_by' => $managerId,
                ':old_st'     => $prev,
                ':new_st'     => $newStatus,
                ':note'       => $note !== '' ? $note : 'Approved and assigned technician by Manager',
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

    /**
     * Reject a ticket with a mandatory reason
     */
    public function rejectTicket(int $ticketId, int $managerId, string $reason): bool {
        try {
            $this->db->beginTransaction();

            $oldStatus = $this->db->prepare("SELECT status FROM tickets WHERE ticket_id = :id");
            $oldStatus->execute([':id' => $ticketId]);
            $prev = $oldStatus->fetchColumn() ?: 'Pending';

            // Close ticket and log rejection reason in ticket_status_logs
            $upd = $this->db->prepare("UPDATE tickets SET status = 'Closed', closed_at = NOW() WHERE ticket_id = :id");
            $upd->execute([':id' => $ticketId]);

            $log = $this->db->prepare(
                "INSERT INTO ticket_status_logs (ticket_id, changed_by, old_status, new_status, notes)
                 VALUES (:ticket_id, :changed_by, :old_st, 'Closed', :note)"
            );
            $log->execute([
                ':ticket_id'  => $ticketId,
                ':changed_by' => $managerId,
                ':old_st'     => $prev,
                ':note'       => 'Rejected: ' . $reason,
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

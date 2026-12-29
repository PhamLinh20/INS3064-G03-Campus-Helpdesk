<?php
/**
 * ==============================================================================
 * MODEL: DashboardModel
 * Executes all real-time SQL queries for the Manager Dashboard (strict MVC)
 * ==============================================================================
 */
class DashboardModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Total tickets in the system
     */
    public function getTotalTickets(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
    }

    /**
     * Open (non-completed, non-closed) tickets count
     */
    public function getOpenTicketsCount(): int {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM tickets WHERE status NOT IN ('Completed', 'Closed')"
        )->fetchColumn();
    }

    /**
     * Active technicians count
     */
    public function getActiveTechnicianCount(): int {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM users WHERE role = 'Technician' AND is_active = 1"
        )->fetchColumn();
    }

    /**
     * Real SLA compliance rate (%) based on current ticket assignments
     */
    public function getSlaComplianceRate(): float {
        $sql = "SELECT
                    COUNT(*) AS total_assigned,
                    SUM(CASE
                        WHEN t.status IN ('Completed', 'Closed') AND (t.resolved_at IS NULL OR t.resolved_at <= ta.sla_deadline) THEN 1
                        WHEN t.status NOT IN ('Completed', 'Closed') AND ta.sla_deadline >= NOW() THEN 1
                        ELSE 0
                    END) AS on_time_count
                FROM ticket_assignments ta
                JOIN tickets t ON ta.ticket_id = t.ticket_id
                WHERE ta.is_current = 1";
        $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
        $total = (int) ($row['total_assigned'] ?? 0);
        if ($total === 0) {
            return 100.0;
        }
        return round(((int) ($row['on_time_count'] ?? 0) / $total) * 100, 1);
    }

    /**
     * Average satisfaction score (CSAT) & total survey count
     */
    public function getCsatStats(): array {
        $row = $this->db->query(
            "SELECT AVG(rating_stars) AS avg_score, COUNT(*) AS survey_count FROM satisfaction_surveys"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'avg'   => ($row && $row['avg_score'] !== null) ? round((float) $row['avg_score'], 2) : 0.0,
            'count' => (int) ($row['survey_count'] ?? 0),
        ];
    }

    /**
     * Latest satisfaction survey feedback
     */
    public function getLatestFeedback(): ?array {
        $sql = "SELECT s.feedback_comment, s.rating_stars, t.ticket_code,
                       c.room_number, c.building, u.full_name, u.role
                FROM satisfaction_surveys s
                JOIN tickets t ON s.ticket_id = t.ticket_id
                JOIN classrooms c ON t.classroom_id = c.classroom_id
                JOIN users u ON s.user_id = u.user_id
                ORDER BY s.created_at DESC
                LIMIT 1";
        $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return [
            'comment'     => $row['feedback_comment'],
            'ticket_code' => $row['ticket_code'],
            'location'    => 'Room ' . $row['room_number'] . ' (' . $row['building'] . ')',
            'author'      => $row['role'] . ' ' . $row['full_name'],
            'rating'      => number_format((float) $row['rating_stars'], 1),
        ];
    }

    /**
     * Real incidents grouped into 6 class time slots from tickets.created_at
     */
    public function getIncidentsByTimeSlot(): array {
        $slots = [
            '07:00'  => ['label' => '07:00',  'range' => '07:00–09:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '09:00'  => ['label' => '09:00',  'range' => '09:00–11:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '11:00'  => ['label' => '11:00',  'range' => '11:00–13:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '13:00'  => ['label' => '13:00',  'range' => '13:00–15:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '15:00'  => ['label' => '15:00',  'range' => '15:00–17:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '17:00+' => ['label' => '17:00+', 'range' => '17:00+',      'resolved' => 0, 'open' => 0, 'total' => 0],
        ];

        $rows = $this->db->query("SELECT HOUR(created_at) AS hr, status FROM tickets")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $hr = (int) $r['hr'];
            if ($hr < 9) {
                $key = '07:00';
            } elseif ($hr < 11) {
                $key = '09:00';
            } elseif ($hr < 13) {
                $key = '11:00';
            } elseif ($hr < 15) {
                $key = '13:00';
            } elseif ($hr < 17) {
                $key = '15:00';
            } else {
                $key = '17:00+';
            }

            if (in_array($r['status'], ['Completed', 'Closed'], true)) {
                $slots[$key]['resolved']++;
            } else {
                $slots[$key]['open']++;
            }
            $slots[$key]['total']++;
        }

        return array_values($slots);
    }

    /**
     * Real breakdown by issue category (top 4 categories from tickets)
     */
    public function getBreakdownByCause(): array {
        $total = $this->getTotalTickets();
        if ($total === 0) {
            return [];
        }

        $sql = "SELECT tc.category_name, COUNT(t.ticket_id) AS cnt
                FROM tickets t
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                GROUP BY tc.category_id, tc.category_name
                ORDER BY cnt DESC
                LIMIT 4";
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $cnt = (int) $r['cnt'];
            $result[] = [
                'category_name' => $r['category_name'],
                'count'         => $cnt,
                'percent'       => (int) round(($cnt / $total) * 100),
            ];
        }
        return $result;
    }

    /**
     * Active departments with real ticket count, SLA rate, and CSAT score
     */
    public function getDepartmentsWithMetrics(): array {
        $sql = "SELECT d.department_id, d.department_code, d.department_name,
                       COUNT(DISTINCT t.ticket_id) AS total_tickets,
                       SUM(CASE
                           WHEN ta.assignment_id IS NOT NULL AND (
                               (t.status IN ('Completed', 'Closed') AND (t.resolved_at IS NULL OR t.resolved_at <= ta.sla_deadline))
                               OR (t.status NOT IN ('Completed', 'Closed') AND ta.sla_deadline >= NOW())
                           ) THEN 1 ELSE 0
                       END) AS on_time_count,
                       COUNT(DISTINCT ta.assignment_id) AS assigned_count,
                       AVG(ss.rating_stars) AS avg_csat
                FROM departments d
                LEFT JOIN ticket_categories tc ON tc.department_id = d.department_id
                LEFT JOIN tickets t ON t.category_id = tc.category_id
                LEFT JOIN ticket_assignments ta ON ta.ticket_id = t.ticket_id AND ta.is_current = 1
                LEFT JOIN satisfaction_surveys ss ON ss.ticket_id = t.ticket_id
                WHERE d.is_active = 1
                GROUP BY d.department_id, d.department_code, d.department_name
                ORDER BY d.department_id ASC";
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $d) {
            $assigned = (int) $d['assigned_count'];
            $slaText  = $assigned > 0 ? round(((int) $d['on_time_count'] / $assigned) * 100, 1) . '%' : 'N/A';
            $csatText = $d['avg_csat'] !== null ? number_format((float) $d['avg_csat'], 1) : 'N/A';

            $result[] = [
                'department_id'   => (int) $d['department_id'],
                'department_code' => $d['department_code'],
                'department_name' => $d['department_name'],
                'total_tickets'   => (int) $d['total_tickets'],
                'sla'             => $slaText,
                'csat'            => $csatText,
            ];
        }

        return $result;
    }
}

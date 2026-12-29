<?php
/**
 * ==============================================================================
 * MODEL: DashboardModel
 * Executes all real-time SQL queries for the Manager Dashboard (strict MVC)
 * Supports dynamic filtering by date range (all | week | month | quarter) & department
 * ==============================================================================
 */
class DashboardModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Build reusable WHERE clause and parameter bindings for date range & department
     */
    private function buildTicketFilter(string $range, int $deptId, string $ticketAlias = 't', string $catAlias = 'tc'): array {
        $clauses = [];
        $params  = [];

        if ($range === 'week') {
            $clauses[] = "{$ticketAlias}.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        } elseif ($range === 'month') {
            $clauses[] = "{$ticketAlias}.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($range === 'quarter') {
            $clauses[] = "{$ticketAlias}.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
        }

        if ($deptId > 0) {
            $clauses[] = "{$catAlias}.department_id = :dept_id";
            $params[':dept_id'] = $deptId;
        }

        $where = empty($clauses) ? '1=1' : implode(' AND ', $clauses);
        return [$where, $params];
    }

    /**
     * Get all active departments for the filter dropdown
     */
    public function getAllActiveDepartments(): array {
        return $this->db->query(
            "SELECT department_id, department_code, department_name
             FROM departments WHERE is_active = 1 ORDER BY department_id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Total tickets matching filter
     */
    public function getTotalTickets(string $range = 'all', int $deptId = 0): int {
        [$where, $params] = $this->buildTicketFilter($range, $deptId);
        $sql = "SELECT COUNT(*)
                FROM tickets t
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                WHERE {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Open (non-completed, non-closed) tickets count matching filter
     */
    public function getOpenTicketsCount(string $range = 'all', int $deptId = 0): int {
        [$where, $params] = $this->buildTicketFilter($range, $deptId);
        $sql = "SELECT COUNT(*)
                FROM tickets t
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                WHERE {$where} AND t.status NOT IN ('Completed', 'Closed')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Active technicians count (optionally filtered by department)
     */
    public function getActiveTechnicianCount(int $deptId = 0): int {
        if ($deptId > 0) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM users WHERE role = 'Technician' AND is_active = 1 AND department_id = :dept_id"
            );
            $stmt->execute([':dept_id' => $deptId]);
            return (int) $stmt->fetchColumn();
        }
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM users WHERE role = 'Technician' AND is_active = 1"
        )->fetchColumn();
    }

    /**
     * Real SLA compliance rate (%) based on current ticket assignments
     */
    public function getSlaComplianceRate(string $range = 'all', int $deptId = 0): float {
        [$where, $params] = $this->buildTicketFilter($range, $deptId);
        $sql = "SELECT
                    COUNT(*) AS total_assigned,
                    SUM(CASE
                        WHEN t.status IN ('Completed', 'Closed') AND (t.resolved_at IS NULL OR t.resolved_at <= ta.sla_deadline) THEN 1
                        WHEN t.status NOT IN ('Completed', 'Closed') AND ta.sla_deadline >= NOW() THEN 1
                        ELSE 0
                    END) AS on_time_count
                FROM ticket_assignments ta
                JOIN tickets t ON ta.ticket_id = t.ticket_id
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                WHERE ta.is_current = 1 AND {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = (int) ($row['total_assigned'] ?? 0);
        if ($total === 0) {
            return 100.0;
        }
        return round(((int) ($row['on_time_count'] ?? 0) / $total) * 100, 1);
    }

    /**
     * Average satisfaction score (CSAT) & total survey count
     */
    public function getCsatStats(string $range = 'all', int $deptId = 0): array {
        [$where, $params] = $this->buildTicketFilter($range, $deptId);
        $sql = "SELECT AVG(s.rating_stars) AS avg_score, COUNT(*) AS survey_count
                FROM satisfaction_surveys s
                JOIN tickets t ON s.ticket_id = t.ticket_id
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                WHERE {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'avg'   => ($row && $row['avg_score'] !== null) ? round((float) $row['avg_score'], 2) : 0.0,
            'count' => (int) ($row['survey_count'] ?? 0),
        ];
    }

    /**
     * Latest satisfaction survey feedback matching filter
     */
    public function getLatestFeedback(string $range = 'all', int $deptId = 0): ?array {
        [$where, $params] = $this->buildTicketFilter($range, $deptId);
        $sql = "SELECT s.feedback_comment, s.rating_stars, t.ticket_code,
                       c.room_number, c.building, u.full_name, u.role
                FROM satisfaction_surveys s
                JOIN tickets t ON s.ticket_id = t.ticket_id
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                JOIN classrooms c ON t.classroom_id = c.classroom_id
                JOIN users u ON s.user_id = u.user_id
                WHERE {$where}
                ORDER BY s.created_at DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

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
    public function getIncidentsByTimeSlot(string $range = 'all', int $deptId = 0): array {
        $slots = [
            '07:00'  => ['label' => '07:00',  'range' => '07:00–09:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '09:00'  => ['label' => '09:00',  'range' => '09:00–11:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '11:00'  => ['label' => '11:00',  'range' => '11:00–13:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '13:00'  => ['label' => '13:00',  'range' => '13:00–15:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '15:00'  => ['label' => '15:00',  'range' => '15:00–17:00', 'resolved' => 0, 'open' => 0, 'total' => 0],
            '17:00+' => ['label' => '17:00+', 'range' => '17:00+',      'resolved' => 0, 'open' => 0, 'total' => 0],
        ];

        [$where, $params] = $this->buildTicketFilter($range, $deptId);
        $sql = "SELECT HOUR(t.created_at) AS hr, t.status
                FROM tickets t
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                WHERE {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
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
    public function getBreakdownByCause(string $range = 'all', int $deptId = 0): array {
        $total = $this->getTotalTickets($range, $deptId);
        if ($total === 0) {
            return [];
        }

        [$where, $params] = $this->buildTicketFilter($range, $deptId);
        $sql = "SELECT tc.category_name, COUNT(t.ticket_id) AS cnt
                FROM tickets t
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                WHERE {$where}
                GROUP BY tc.category_id, tc.category_name
                ORDER BY cnt DESC
                LIMIT 4";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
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
    public function getDepartmentsWithMetrics(string $range = 'all', int $deptId = 0): array {
        $dateJoin = '';
        if ($range === 'week') {
            $dateJoin = " AND t.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        } elseif ($range === 'month') {
            $dateJoin = " AND t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($range === 'quarter') {
            $dateJoin = " AND t.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
        }

        $deptWhere = $deptId > 0 ? " AND d.department_id = :dept_id" : "";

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
                LEFT JOIN tickets t ON t.category_id = tc.category_id {$dateJoin}
                LEFT JOIN ticket_assignments ta ON ta.ticket_id = t.ticket_id AND ta.is_current = 1
                LEFT JOIN satisfaction_surveys ss ON ss.ticket_id = t.ticket_id
                WHERE d.is_active = 1 {$deptWhere}
                GROUP BY d.department_id, d.department_code, d.department_name
                ORDER BY d.department_id ASC";
        $stmt = $this->db->prepare($sql);
        if ($deptId > 0) {
            $stmt->execute([':dept_id' => $deptId]);
        } else {
            $stmt->execute();
        }

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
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

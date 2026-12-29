<?php
/**
 * ==============================================================================
 * MODEL: ReportModel
 * Provides real-time analytical queries and detailed ticket export data
 * for the Manager Reports & Analytics portal (FR-M03, FR-M04, FR-M06)
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/Database.php';

class ReportModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    private function buildDateClause(string $range, ?string $from = null, ?string $to = null, string $alias = 't'): string {
        if ($range === 'custom' && $from && $to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $safeFrom = $this->db->quote($from . ' 00:00:00');
            $safeTo   = $this->db->quote($to . ' 23:59:59');
            return "{$alias}.created_at BETWEEN {$safeFrom} AND {$safeTo}";
        }
        if ($range === 'week') {
            return "{$alias}.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        }
        if ($range === 'month') {
            return "{$alias}.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        }
        if ($range === 'quarter') {
            return "{$alias}.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
        }
        return '1=1';
    }

    /**
     * Get 4 KPI summary cards (Total, SLA Compliance, CSAT, Overdue & Escalations)
     */
    public function getSummaryMetrics(string $range = 'all', ?string $from = null, ?string $to = null): array {
        $w = $this->buildDateClause($range, $from, $to, 't');

        // 1. Ticket counts by group
        $tRow = $this->db->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN t.status = 'Pending' THEN 1 ELSE 0 END) AS pending_cnt,
                SUM(CASE WHEN t.status IN ('Assigned', 'Received', 'In_Progress') THEN 1 ELSE 0 END) AS in_progress_cnt,
                SUM(CASE WHEN t.status IN ('Completed', 'Closed') THEN 1 ELSE 0 END) AS done_cnt
             FROM tickets t
             WHERE {$w}"
        )->fetch(PDO::FETCH_ASSOC);

        // 2. SLA Compliance & Overdue
        $slaRow = $this->db->query(
            "SELECT
                COUNT(*) AS total_assigned,
                SUM(CASE
                    WHEN t.status IN ('Completed', 'Closed') AND (t.resolved_at IS NULL OR t.resolved_at <= ta.sla_deadline) THEN 1
                    WHEN t.status NOT IN ('Completed', 'Closed') AND ta.sla_deadline >= NOW() THEN 1
                    ELSE 0
                END) AS on_time_cnt,
                SUM(CASE
                    WHEN t.status NOT IN ('Completed', 'Closed') AND ta.sla_deadline < NOW() THEN 1
                    ELSE 0
                END) AS overdue_cnt,
                SUM(CASE WHEN ta.assignment_status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_cnt
             FROM ticket_assignments ta
             JOIN tickets t ON ta.ticket_id = t.ticket_id
             WHERE ta.is_current = 1 AND {$w}"
        )->fetch(PDO::FETCH_ASSOC);

        // 3. CSAT Satisfaction
        $csatRow = $this->db->query(
            "SELECT AVG(s.rating_stars) AS avg_rating, COUNT(*) AS survey_cnt
             FROM satisfaction_surveys s
             JOIN tickets t ON s.ticket_id = t.ticket_id
             WHERE {$w}"
        )->fetch(PDO::FETCH_ASSOC);

        $total         = (int) ($tRow['total'] ?? 0);
        $totalAssigned = (int) ($slaRow['total_assigned'] ?? 0);
        $onTime        = (int) ($slaRow['on_time_cnt'] ?? 0);
        $overdue       = (int) ($slaRow['overdue_cnt'] ?? 0);
        $rejected      = (int) ($slaRow['rejected_cnt'] ?? 0);
        $slaRate       = $totalAssigned > 0 ? round(($onTime / $totalAssigned) * 100, 1) : 100.0;

        return [
            'total'          => $total,
            'pending'        => (int) ($tRow['pending_cnt'] ?? 0),
            'in_progress'    => (int) ($tRow['in_progress_cnt'] ?? 0),
            'done'           => (int) ($tRow['done_cnt'] ?? 0),
            'sla_rate'       => $slaRate,
            'on_time'        => $onTime,
            'total_assigned' => $totalAssigned,
            'csat_avg'       => ($csatRow && $csatRow['avg_rating'] !== null) ? round((float) $csatRow['avg_rating'], 1) : 0.0,
            'survey_count'   => (int) ($csatRow['survey_cnt'] ?? 0),
            'overdue'        => $overdue,
            'rejected'       => $rejected,
            'escalations'    => $overdue + $rejected,
        ];
    }

    /**
     * Maintenance Overview: ticket count grouped by status
     */
    public function getTicketsByStatus(string $range = 'all', ?string $from = null, ?string $to = null): array {
        $w = $this->buildDateClause($range, $from, $to, 't');
        $statuses = [
            'Pending'     => 0,
            'Assigned'    => 0,
            'Received'    => 0,
            'In_Progress' => 0,
            'Completed'   => 0,
            'Closed'      => 0,
        ];

        $rows = $this->db->query(
            "SELECT t.status, COUNT(*) AS cnt FROM tickets t WHERE {$w} GROUP BY t.status"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $r) {
            if (isset($statuses[$r['status']])) {
                $statuses[$r['status']] = (int) $r['cnt'];
            }
        }
        return $statuses;
    }

    /**
     * Asset Failure Analysis: top categories / assets by incident count
     */
    public function getAssetFailureAnalysis(string $range = 'all', ?string $from = null, ?string $to = null): array {
        $w = $this->buildDateClause($range, $from, $to, 't');
        $sql = "SELECT
                    COALESCE(a.asset_name, tc.category_name) AS label,
                    COUNT(t.ticket_id) AS cnt
                FROM tickets t
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                LEFT JOIN assets a ON t.asset_id = a.asset_id
                WHERE {$w}
                GROUP BY label
                ORDER BY cnt DESC
                LIMIT 5";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Detailed Ticket Report table & CSV export
     */
    public function getDetailedTicketReport(string $range = 'all', ?string $from = null, ?string $to = null): array {
        $w = $this->buildDateClause($range, $from, $to, 't');
        $sql = "SELECT t.ticket_code, t.title, t.priority, t.status, t.created_at, t.resolved_at,
                       c.room_number, c.building,
                       tc.category_name,
                       d.department_name,
                       u_tech.full_name AS technician_name,
                       ta.sla_deadline,
                       s.rating_stars
                FROM tickets t
                JOIN classrooms c ON t.classroom_id = c.classroom_id
                JOIN ticket_categories tc ON t.category_id = tc.category_id
                JOIN departments d ON tc.department_id = d.department_id
                LEFT JOIN ticket_assignments ta ON t.ticket_id = ta.ticket_id AND ta.is_current = 1
                LEFT JOIN users u_tech ON ta.technician_id = u_tech.user_id
                LEFT JOIN satisfaction_surveys s ON t.ticket_id = s.ticket_id
                WHERE {$w}
                ORDER BY t.created_at DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}

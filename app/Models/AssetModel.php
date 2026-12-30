<?php
/**
 * ==============================================================================
 * MODEL: AssetModel
 * Full CRUD for `assets` table + summary stats for Classroom Management shell
 * Also reusable (read-only) by Technician portal (FR-T05)
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/Database.php';

class AssetModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Get 3 top KPI summary numbers (Total Classrooms, Assigned Equipment, Open Incidents)
     */
    public function getSummaryStats(): array {
        $rooms = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_cnt,
                    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS inactive_cnt
             FROM classrooms"
        )->fetch(PDO::FETCH_ASSOC);

        $assetStats = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_cnt,
                    SUM(CASE WHEN status IN ('Faulty', 'Under_Repair') THEN 1 ELSE 0 END) AS faulty_cnt
             FROM assets"
        )->fetch(PDO::FETCH_ASSOC);

        $openRow = $this->db->query(
            "SELECT COUNT(*) AS open_cnt, COUNT(DISTINCT classroom_id) AS affected_rooms
             FROM tickets WHERE status NOT IN ('Completed', 'Closed')"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'total_rooms'    => (int) ($rooms['total'] ?? 0),
            'active_rooms'   => (int) ($rooms['active_cnt'] ?? 0),
            'inactive_rooms' => (int) ($rooms['inactive_cnt'] ?? 0),
            'total_assets'   => (int) ($assetStats['total'] ?? 0),
            'active_assets'  => (int) ($assetStats['active_cnt'] ?? 0),
            'faulty_assets'  => (int) ($assetStats['faulty_cnt'] ?? 0),
            'open_incidents' => (int) ($openRow['open_cnt'] ?? 0),
            'affected_rooms' => (int) ($openRow['affected_rooms'] ?? 0),
        ];
    }

    /**
     * List assets with classroom, category, and 3-month failure count
     */
    public function getAll(string $search = '', int $categoryId = 0, int $classroomId = 0, string $status = '', string $building = ''): array {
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

        if ($classroomId > 0) {
            $sql .= " AND a.classroom_id = :room_id";
            $params[':room_id'] = $classroomId;
        }

        $allowedStatuses = ['Active', 'Faulty', 'Under_Repair', 'Decommissioned'];
        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $sql .= " AND a.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY a.asset_id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check if asset_code already exists
     */
    public function codeExists(string $assetCode, int $excludeId = 0): bool {
        $sql = "SELECT COUNT(*) FROM assets WHERE asset_code = :code";
        $params = [':code' => $assetCode];
        if ($excludeId > 0) {
            $sql .= " AND asset_id <> :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a new asset
     */
    public function create(array $data): bool {
        $sql = "INSERT INTO assets (asset_code, asset_name, classroom_id, category_id, status)
                VALUES (:asset_code, :asset_name, :classroom_id, :category_id, :status)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':asset_code'   => $data['asset_code'],
            ':asset_name'   => $data['asset_name'],
            ':classroom_id' => (int) $data['classroom_id'],
            ':category_id'  => (int) $data['category_id'],
            ':status'       => $data['status'],
        ]);
    }

    /**
     * Update an existing asset
     */
    public function update(int $assetId, array $data): bool {
        $sql = "UPDATE assets
                SET asset_code = :asset_code,
                    asset_name = :asset_name,
                    classroom_id = :classroom_id,
                    category_id = :category_id,
                    status = :status
                WHERE asset_id = :asset_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':asset_code'   => $data['asset_code'],
            ':asset_name'   => $data['asset_name'],
            ':classroom_id' => (int) $data['classroom_id'],
            ':category_id'  => (int) $data['category_id'],
            ':status'       => $data['status'],
            ':asset_id'     => $assetId,
        ]);
    }

    /**
     * Soft-delete an asset by setting status to Decommissioned (preserves ticket history)
     */
    public function decommission(int $assetId): bool {
        $stmt = $this->db->prepare("UPDATE assets SET status = 'Decommissioned' WHERE asset_id = :id");
        return $stmt->execute([':id' => $assetId]);
    }

    /**
     * Get maintenance ticket history for a specific asset (FR-M06)
     */
    public function getMaintenanceHistory(int $assetId): array {
        $sql = "SELECT t.ticket_code, t.title, t.status, t.priority, t.created_at,
                       u_tech.full_name AS technician_name
                FROM tickets t
                LEFT JOIN ticket_assignments ta ON t.ticket_id = ta.ticket_id AND ta.is_current = 1
                LEFT JOIN users u_tech ON ta.technician_id = u_tech.user_id
                WHERE t.asset_id = :asset_id
                ORDER BY t.created_at DESC
                LIMIT 10";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':asset_id' => $assetId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Distinct active buildings for filter dropdown
     */
    public function getBuildings(): array {
        return $this->db->query(
            "SELECT DISTINCT building FROM classrooms WHERE is_active = 1 ORDER BY building"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Active classrooms for dropdowns
     */
    public function getClassrooms(): array {
        return $this->db->query(
            "SELECT classroom_id, room_number, building FROM classrooms WHERE is_active = 1 ORDER BY building, room_number"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Active categories for dropdowns
     */
    public function getCategories(): array {
        return $this->db->query(
            "SELECT category_id, category_name FROM ticket_categories WHERE is_active = 1 ORDER BY category_name"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}

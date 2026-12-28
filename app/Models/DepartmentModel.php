<?php
/**
 * ==============================================================================
 * MODEL PHÒNG BAN (DEPARTMENT MODEL)
 * Vai trò: Thực hiện CRUD cho bảng departments và kiểm tra ràng buộc FR-M05.
 * ==============================================================================
 */
class DepartmentModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Danh sách phòng ban kèm số danh mục sự cố và số nhân sự đang thuộc phòng ban.
     */
    public function all(): array {
        $sql = "SELECT d.department_id, d.department_code, d.department_name, d.description,
                       d.contact_email, d.contact_phone, d.is_active, d.created_at, d.updated_at,
                       (SELECT COUNT(*) FROM ticket_categories c WHERE c.department_id = d.department_id) AS category_count,
                       (SELECT COUNT(*) FROM ticket_categories c WHERE c.department_id = d.department_id AND c.is_active = 1) AS active_category_count,
                       (SELECT COUNT(*) FROM users u WHERE u.department_id = d.department_id) AS user_count
                FROM departments d
                ORDER BY d.is_active DESC, d.department_id ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Danh sách rút gọn dùng cho dropdown.
     */
    public function listForDropdown(): array {
        $sql = "SELECT department_id, department_code, department_name, is_active
                FROM departments
                ORDER BY is_active DESC, department_name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $departmentId): ?array {
        $sql = "SELECT department_id, department_code, department_name, description,
                       contact_email, contact_phone, is_active, created_at, updated_at
                FROM departments
                WHERE department_id = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$departmentId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function codeTaken(string $code, ?int $excludeId = null): bool {
        $stmt = $this->db->prepare(
            "SELECT department_id FROM departments WHERE department_code = ? AND department_id <> ? LIMIT 1"
        );
        $stmt->execute([$code, $excludeId ?? 0]);
        return (bool) $stmt->fetch();
    }

    public function nameTaken(string $name, ?int $excludeId = null): bool {
        $stmt = $this->db->prepare(
            "SELECT department_id FROM departments WHERE department_name = ? AND department_id <> ? LIMIT 1"
        );
        $stmt->execute([$name, $excludeId ?? 0]);
        return (bool) $stmt->fetch();
    }

    public function insert(
        string $code,
        string $name,
        ?string $description,
        ?string $email,
        ?string $phone,
        int $isActive = 1
    ): int {
        $stmt = $this->db->prepare(
            "INSERT INTO departments (department_code, department_name, description, contact_email, contact_phone, is_active)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$code, $name, $description, $email, $phone, $isActive === 1 ? 1 : 0]);
        return (int) $this->db->lastInsertId();
    }

    public function updateInfo(
        int $departmentId,
        string $code,
        string $name,
        ?string $description,
        ?string $email,
        ?string $phone,
        int $isActive
    ): void {
        $stmt = $this->db->prepare(
            "UPDATE departments
             SET department_code = ?, department_name = ?, description = ?, contact_email = ?, contact_phone = ?, is_active = ?
             WHERE department_id = ?"
        );
        $stmt->execute([$code, $name, $description, $email, $phone, $isActive === 1 ? 1 : 0, $departmentId]);
    }

    public function setActive(int $departmentId, int $isActive): void {
        $stmt = $this->db->prepare("UPDATE departments SET is_active = ? WHERE department_id = ?");
        $stmt->execute([$isActive === 1 ? 1 : 0, $departmentId]);
    }

    public function categoryCount(int $departmentId): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM ticket_categories WHERE department_id = ?");
        $stmt->execute([$departmentId]);
        return (int) $stmt->fetchColumn();
    }

    public function userCount(int $departmentId): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE department_id = ?");
        $stmt->execute([$departmentId]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $departmentId): void {
        $stmt = $this->db->prepare("DELETE FROM departments WHERE department_id = ?");
        $stmt->execute([$departmentId]);
    }
}

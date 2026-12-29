<?php
require_once APPROOT . '/app/Core/AuthMiddleware.php';

class ManagerController extends Controller {
    private $dashboardModel;

    public function __construct() {
        // Allow Manager role only
        AuthMiddleware::requireRole(['Manager']);
        $this->dashboardModel = $this->model('DashboardModel');
    }

    public function dashboard(): void {
        $range  = $_GET['range'] ?? 'all';
        if (!in_array($range, ['all', 'week', 'month', 'quarter'], true)) {
            $range = 'all';
        }
        $deptId = (int) ($_GET['dept_id'] ?? 0);

        $allDepartments  = $this->dashboardModel->getAllActiveDepartments();
        $totalTickets    = $this->dashboardModel->getTotalTickets($range, $deptId);
        $openTickets     = $this->dashboardModel->getOpenTicketsCount($range, $deptId);
        $slaRate         = $this->dashboardModel->getSlaComplianceRate($range, $deptId);
        $csatStats       = $this->dashboardModel->getCsatStats($range, $deptId);
        $techCount       = $this->dashboardModel->getActiveTechnicianCount($deptId);
        $techRatio       = $techCount > 0 ? round($totalTickets / $techCount, 1) : 0;
        $timeSlots       = $this->dashboardModel->getIncidentsByTimeSlot($range, $deptId);
        $causeBreakdown  = $this->dashboardModel->getBreakdownByCause($range, $deptId);
        $departmentsList = $this->dashboardModel->getDepartmentsWithMetrics($range, $deptId);
        $latestFeedback  = $this->dashboardModel->getLatestFeedback($range, $deptId);

        $data = [
            'page_title'         => 'Manager Dashboard - Campus Helpdesk',
            'breadcrumb_current' => 'Dashboard',
            'current_nav'        => 'dashboard',
            'user_name'          => $_SESSION['full_name'] ?? 'Manager',
            'role'               => 'Manager',
            'current_range'      => $range,
            'current_dept_id'    => $deptId,
            'allDepartments'     => $allDepartments,
            'totalTickets'       => $totalTickets,
            'openTickets'        => $openTickets,
            'slaRate'            => $slaRate,
            'csatScore'          => $csatStats['avg'],
            'surveyCount'        => $csatStats['count'],
            'techCount'          => $techCount,
            'techRatio'          => $techRatio,
            'timeSlots'          => $timeSlots,
            'causeBreakdown'     => $causeBreakdown,
            'departmentsList'    => $departmentsList,
            'latestFeedback'     => $latestFeedback,
        ];

        $this->view('manager/dashboard', $data);
    }

    /**
     * Export Dashboard summary & department metrics to CSV (Excel-compatible)
     * URL: /manager/exportDashboardReport
     */
    public function exportDashboardReport(): void {
        $range  = $_GET['range'] ?? 'all';
        if (!in_array($range, ['all', 'week', 'month', 'quarter'], true)) {
            $range = 'all';
        }
        $deptId = (int) ($_GET['dept_id'] ?? 0);

        $totalTickets    = $this->dashboardModel->getTotalTickets($range, $deptId);
        $openTickets     = $this->dashboardModel->getOpenTicketsCount($range, $deptId);
        $slaRate         = $this->dashboardModel->getSlaComplianceRate($range, $deptId);
        $csatStats       = $this->dashboardModel->getCsatStats($range, $deptId);
        $techCount       = $this->dashboardModel->getActiveTechnicianCount($deptId);
        $departmentsList = $this->dashboardModel->getDepartmentsWithMetrics($range, $deptId);
        $causeBreakdown  = $this->dashboardModel->getBreakdownByCause($range, $deptId);

        $filename = 'campus_helpdesk_report_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM for proper Excel encoding
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['CAMPUS HELPDESK - DASHBOARD REPORT', 'Generated: ' . date('Y-m-d H:i')]);
        fputcsv($out, ['Date Range', strtoupper($range), 'Department ID', $deptId > 0 ? $deptId : 'ALL']);
        fputcsv($out, []);

        fputcsv($out, ['KPI SUMMARY']);
        fputcsv($out, ['Total Tickets', 'Open Tickets', 'On-Time Rate (SLA)', 'User Rating (CSAT)', 'Reviews', 'Active Technicians']);
        fputcsv($out, [$totalTickets, $openTickets, $slaRate . '%', $csatStats['avg'] . ' / 5.0', $csatStats['count'], $techCount]);
        fputcsv($out, []);

        fputcsv($out, ['PERFORMANCE BY DEPARTMENT']);
        fputcsv($out, ['Department Code', 'Department Name', 'Total Tickets', 'On-Time Rate (SLA)', 'Avg Rating (CSAT)']);
        foreach ($departmentsList as $d) {
            fputcsv($out, [$d['department_code'], $d['department_name'], $d['total_tickets'], $d['sla'], $d['csat']]);
        }
        fputcsv($out, []);

        fputcsv($out, ['BREAKDOWN BY CAUSE']);
        fputcsv($out, ['Category', 'Ticket Count', 'Share (%)']);
        foreach ($causeBreakdown as $c) {
            fputcsv($out, [$c['category_name'], $c['count'], $c['percent'] . '%']);
        }

        fclose($out);
        exit;
    }

    /**
     * Page 1: Tickets & Assignment (Pending / Active / Rejected)
     * URL: /manager/tickets
     */
    public function tickets(): void {
        $ticketModel = $this->model('TicketModel');

        $tab      = $_GET['tab'] ?? 'pending';
        if (!in_array($tab, ['pending', 'active', 'rejected'], true)) {
            $tab = 'pending';
        }

        $search   = trim($_GET['q'] ?? '');
        $priority = trim($_GET['priority'] ?? '');
        $building = trim($_GET['building'] ?? '');
        $status   = trim($_GET['status'] ?? '');
        $deadline = trim($_GET['deadline'] ?? '');

        $tabCounts   = $ticketModel->getTabCounts();
        $allTickets  = $ticketModel->getTicketsByTab($tab, $search, $priority, $building, $status, $deadline);
        $technicians = $ticketModel->getActiveTechnicians();
        $buildings   = $ticketModel->getBuildings();

        // Pagination: 10 tickets per page
        $perPage     = 10;
        $totalFiltered = count($allTickets);
        $totalPages  = max(1, (int) ceil($totalFiltered / $perPage));
        $currentPage = max(1, min($totalPages, (int) ($_GET['page'] ?? 1)));
        $tickets     = array_slice($allTickets, ($currentPage - 1) * $perPage, $perPage);

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError   = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->view('manager/tickets', [
            'page_title'         => 'Tickets & Assignment - Campus Helpdesk',
            'breadcrumb_current' => 'Tickets & Assignment',
            'current_nav'        => 'tickets',
            'active_tab'         => $tab,
            'tab_counts'         => $tabCounts,
            'tickets'            => $tickets,
            'total_filtered'     => $totalFiltered,
            'current_page'       => $currentPage,
            'total_pages'        => $totalPages,
            'technicians'        => $technicians,
            'buildings'          => $buildings,
            'search'             => $search,
            'filter_priority'    => $priority,
            'filter_building'    => $building,
            'filter_status'      => $status,
            'filter_deadline'    => $deadline,
            'flash_success'      => $flashSuccess,
            'flash_error'        => $flashError,
        ]);
    }

    /**
     * Approve & assign a technician (or reassign / extend SLA deadline)
     * URL: /manager/approveTicket
     */
    public function approveTicket(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/manager/tickets');
            exit;
        }

        $ticketId     = (int) ($_POST['ticket_id'] ?? 0);
        $technicianId = (int) ($_POST['technician_id'] ?? 0);
        $slaInput     = trim($_POST['sla_deadline'] ?? '');
        $note         = trim($_POST['assignment_note'] ?? '');
        $returnTab    = $_POST['return_tab'] ?? 'pending';

        if ($ticketId <= 0 || $technicianId <= 0 || $slaInput === '') {
            $_SESSION['flash_error'] = 'Please select a technician and SLA deadline.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=' . urlencode($returnTab));
            exit;
        }

        $deadlineTs = strtotime($slaInput);
        if ($deadlineTs === false || $deadlineTs <= time()) {
            $_SESSION['flash_error'] = 'SLA deadline must be in the future.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=' . urlencode($returnTab));
            exit;
        }

        $slaDeadline = date('Y-m-d H:i:s', $deadlineTs);
        $ticketModel = $this->model('TicketModel');
        $ticket      = $ticketModel->findById($ticketId);

        if (!$ticket) {
            $_SESSION['flash_error'] = 'Ticket not found.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=' . urlencode($returnTab));
            exit;
        }

        $ok = $ticketModel->approveAndAssign($ticketId, $technicianId, (int) $_SESSION['user_id'], $slaDeadline, $note);
        if ($ok) {
            // Send notifications to assigned technician and ticket creator (FR-M02)
            $notifModel = $this->model('NotificationModel');
            $code = $ticket['ticket_code'];
            $notifModel->create($technicianId, "New Task Assigned: {$code}", "You have been assigned to \"{$ticket['title']}\". SLA Deadline: {$slaDeadline}.", 'Assignment', '/technician/tasks');
            $notifModel->create((int) $ticket['creator_id'], "Ticket Approved: {$code}", "Your maintenance request \"{$ticket['title']}\" has been approved and assigned to a technician.", 'Status_Update', '/user/tickets');

            $_SESSION['flash_success'] = "Ticket {$code} approved and assigned successfully.";
        } else {
            $_SESSION['flash_error'] = 'Failed to assign ticket. Please try again.';
        }

        header('Location: ' . BASE_URL . '/manager/tickets?tab=' . urlencode($returnTab));
        exit;
    }

    /**
     * Reject a maintenance report
     * URL: /manager/rejectTicket
     */
    public function rejectTicket(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/manager/tickets');
            exit;
        }

        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $reason   = trim($_POST['rejection_reason'] ?? '');

        if ($ticketId <= 0 || $reason === '') {
            $_SESSION['flash_error'] = 'Please provide a reason for rejecting this ticket.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=pending');
            exit;
        }

        $ticketModel = $this->model('TicketModel');
        $ticket      = $ticketModel->findById($ticketId);

        if (!$ticket) {
            $_SESSION['flash_error'] = 'Ticket not found.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=pending');
            exit;
        }

        $ok = $ticketModel->rejectTicket($ticketId, (int) $_SESSION['user_id'], $reason);
        if ($ok) {
            $notifModel = $this->model('NotificationModel');
            $code = $ticket['ticket_code'];
            $notifModel->create((int) $ticket['creator_id'], "Ticket Rejected: {$code}", "Your request \"{$ticket['title']}\" was rejected. Reason: {$reason}", 'Status_Update', '/user/tickets');
            $_SESSION['flash_success'] = "Ticket {$code} has been rejected.";
        } else {
            $_SESSION['flash_error'] = 'Failed to reject ticket. Please try again.';
        }

        header('Location: ' . BASE_URL . '/manager/tickets?tab=rejected');
        exit;
    }

    /**
     * Page 2: Reports & Analytics (FR-M03, FR-M04, FR-M06)
     * URL: /manager/reports
     */
    public function reports(): void {
        $range = $_GET['range'] ?? 'all';
        if (!in_array($range, ['all', 'week', 'month', 'quarter', 'custom'], true)) {
            $range = 'all';
        }
        $fromDate = trim($_GET['from'] ?? '');
        $toDate   = trim($_GET['to'] ?? '');

        $reportModel    = $this->model('ReportModel');
        $summary        = $reportModel->getSummaryMetrics($range, $fromDate ?: null, $toDate ?: null);
        $statusOverview = $reportModel->getTicketsByStatus($range, $fromDate ?: null, $toDate ?: null);
        $assetFailures  = $reportModel->getAssetFailureAnalysis($range, $fromDate ?: null, $toDate ?: null);
        $detailedRows   = $reportModel->getDetailedTicketReport($range, $fromDate ?: null, $toDate ?: null);

        $this->view('manager/reports', [
            'page_title'         => 'Reports & Analytics - Campus Helpdesk',
            'breadcrumb_current' => 'Reports & Analytics',
            'current_nav'        => 'reports',
            'current_range'      => $range,
            'from_date'          => $fromDate,
            'to_date'            => $toDate,
            'summary'            => $summary,
            'status_overview'    => $statusOverview,
            'asset_failures'     => $assetFailures,
            'detailed_rows'      => $detailedRows,
        ]);
    }

    /**
     * Export Detailed Ticket Report to CSV (Excel-compatible)
     * URL: /manager/exportDetailedReport
     */
    public function exportDetailedReport(): void {
        $range = $_GET['range'] ?? 'all';
        if (!in_array($range, ['all', 'week', 'month', 'quarter', 'custom'], true)) {
            $range = 'all';
        }
        $fromDate = trim($_GET['from'] ?? '');
        $toDate   = trim($_GET['to'] ?? '');

        $reportModel = $this->model('ReportModel');
        $rows        = $reportModel->getDetailedTicketReport($range, $fromDate ?: null, $toDate ?: null);

        $filename = 'campus_helpdesk_detailed_tickets_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'Ticket Code', 'Title', 'Room', 'Building', 'Category', 'Department',
            'Priority', 'Status', 'Technician', 'SLA Deadline', 'Created At', 'Resolved At', 'CSAT Rating'
        ]);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['ticket_code'],
                $r['title'],
                $r['room_number'],
                $r['building'],
                $r['category_name'],
                $r['department_name'],
                $r['priority'],
                str_replace('_', ' ', $r['status']),
                $r['technician_name'] ?? 'Unassigned',
                $r['sla_deadline'] ?? 'N/A',
                $r['created_at'],
                $r['resolved_at'] ?? '',
                $r['rating_stars'] !== null ? $r['rating_stars'] . '/5' : 'N/A',
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * Page 3: Classroom Management -> All Assets Tab (Full CRUD)
     * URL: /manager/assets
     */
    public function assets(): void {
        $assetModel = $this->model('AssetModel');

        $search      = trim($_GET['q'] ?? '');
        $categoryId  = (int) ($_GET['category_id'] ?? 0);
        $building    = trim($_GET['building'] ?? '');
        $classroomId = (int) ($_GET['classroom_id'] ?? 0);
        $status      = trim($_GET['status'] ?? '');

        $stats      = $assetModel->getSummaryStats();
        $assets     = $assetModel->getAll($search, $categoryId, $classroomId, $status, $building);
        $buildings  = $assetModel->getBuildings();
        $classrooms = $assetModel->getClassrooms();
        $categories = $assetModel->getCategories();

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError   = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->view('manager/assets', [
            'page_title'         => 'All Assets - Classroom Management',
            'breadcrumb_current' => 'Classrooms Management',
            'current_nav'        => 'classrooms',
            'stats'              => $stats,
            'assets'             => $assets,
            'buildings'          => $buildings,
            'classrooms'         => $classrooms,
            'categories'         => $categories,
            'search'             => $search,
            'filter_category'    => $categoryId,
            'filter_building'    => $building,
            'filter_classroom'   => $classroomId,
            'filter_status'      => $status,
            'flash_success'      => $flashSuccess,
            'flash_error'        => $flashError,
        ]);
    }

    /**
     * Create or Update an asset
     * URL: /manager/saveAsset
     */
    public function saveAsset(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/manager/assets');
            exit;
        }

        $assetModel  = $this->model('AssetModel');
        $assetId     = (int) ($_POST['asset_id'] ?? 0);
        $assetCode   = strtoupper(trim($_POST['asset_code'] ?? ''));
        $assetName   = trim($_POST['asset_name'] ?? '');
        $classroomId = (int) ($_POST['classroom_id'] ?? 0);
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $status      = trim($_POST['status'] ?? 'Active');

        $allowedStatuses = ['Active', 'Faulty', 'Under_Repair', 'Decommissioned'];

        if ($assetCode === '' || $assetName === '' || $classroomId <= 0 || $categoryId <= 0) {
            $_SESSION['flash_error'] = 'Please fill in all required asset fields.';
            header('Location: ' . BASE_URL . '/manager/assets');
            exit;
        }
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'Active';
        }
        if ($assetModel->codeExists($assetCode, $assetId)) {
            $_SESSION['flash_error'] = "Asset code '{$assetCode}' already exists.";
            header('Location: ' . BASE_URL . '/manager/assets');
            exit;
        }

        $payload = [
            'asset_code'   => $assetCode,
            'asset_name'   => $assetName,
            'classroom_id' => $classroomId,
            'category_id'  => $categoryId,
            'status'       => $status,
        ];

        if ($assetId > 0) {
            $assetModel->update($assetId, $payload);
            $_SESSION['flash_success'] = "Asset {$assetCode} updated successfully.";
        } else {
            $assetModel->create($payload);
            $_SESSION['flash_success'] = "Asset {$assetCode} created successfully.";
        }

        header('Location: ' . BASE_URL . '/manager/assets');
        exit;
    }

    /**
     * Soft-delete (decommission) an asset to preserve maintenance history
     * URL: /manager/deleteAsset/{id}
     */
    public function deleteAsset($id = 0): void {
        $assetId = (int) $id;
        if ($assetId > 0) {
            $assetModel = $this->model('AssetModel');
            $assetModel->decommission($assetId);
            $_SESSION['flash_success'] = 'Asset has been decommissioned (marked inactive).';
        }
        header('Location: ' . BASE_URL . '/manager/assets');
        exit;
    }

    /**
     * AJAX JSON endpoint: return maintenance history for a specific asset
     * URL: /manager/assetHistory/{id}
     */
    public function assetHistory($id = 0): void {
        $assetId = (int) $id;
        header('Content-Type: application/json; charset=utf-8');
        if ($assetId <= 0) {
            echo json_encode([]);
            exit;
        }
        $assetModel = $this->model('AssetModel');
        echo json_encode($assetModel->getMaintenanceHistory($assetId));
        exit;
    }
}

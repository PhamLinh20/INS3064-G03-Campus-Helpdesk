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
            $_SESSION['flash_error'] = 'Vui lòng chọn Kỹ thuật viên và Hạn hoàn thành (SLA Deadline).';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=' . urlencode($returnTab));
            exit;
        }

        $deadlineTs = strtotime($slaInput);
        if ($deadlineTs === false || $deadlineTs <= time()) {
            $_SESSION['flash_error'] = 'Hạn hoàn thành (SLA Deadline) phải lớn hơn thời điểm hiện tại.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=' . urlencode($returnTab));
            exit;
        }

        $slaDeadline = date('Y-m-d H:i:s', $deadlineTs);
        $ticketModel = $this->model('TicketModel');
        $ticket      = $ticketModel->findById($ticketId);

        if (!$ticket) {
            $_SESSION['flash_error'] = 'Không tìm thấy phiếu yêu cầu.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=' . urlencode($returnTab));
            exit;
        }

        $ok = $ticketModel->approveAndAssign($ticketId, $technicianId, (int) $_SESSION['user_id'], $slaDeadline, $note);
        if ($ok) {
            // Send notifications to assigned technician and ticket creator (FR-M02)
            $notifModel = $this->model('NotificationModel');
            $code = $ticket['ticket_code'];
            $notifModel->create($technicianId, "New Task Assigned: {$code}", "Bạn vừa được phân công xử lý sự cố \"{$ticket['title']}\". Hạn SLA: {$slaDeadline}.", 'Assignment', '/technician/tasks');
            $notifModel->create((int) $ticket['creator_id'], "Ticket Approved: {$code}", "Phiếu báo hỏng \"{$ticket['title']}\" đã được duyệt và phân công kỹ thuật viên.", 'Status_Update', '/user/tickets');

            $_SESSION['flash_success'] = "Đã duyệt và phân công phiếu {$code} thành công.";
        } else {
            $_SESSION['flash_error'] = 'Có lỗi xảy ra khi phân công phiếu. Vui lòng thử lại.';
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
            $_SESSION['flash_error'] = 'Vui lòng nhập lý do từ chối phiếu báo hỏng.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=pending');
            exit;
        }

        $ticketModel = $this->model('TicketModel');
        $ticket      = $ticketModel->findById($ticketId);

        if (!$ticket) {
            $_SESSION['flash_error'] = 'Không tìm thấy phiếu yêu cầu.';
            header('Location: ' . BASE_URL . '/manager/tickets?tab=pending');
            exit;
        }

        $ok = $ticketModel->rejectTicket($ticketId, (int) $_SESSION['user_id'], $reason);
        if ($ok) {
            $notifModel = $this->model('NotificationModel');
            $code = $ticket['ticket_code'];
            $notifModel->create((int) $ticket['creator_id'], "Ticket Rejected: {$code}", "Phiếu \"{$ticket['title']}\" đã bị từ chối. Lý do: {$reason}", 'Status_Update', '/user/tickets');
            $_SESSION['flash_success'] = "Đã từ chối phiếu {$code}.";
        } else {
            $_SESSION['flash_error'] = 'Có lỗi xảy ra khi từ chối phiếu.';
        }

        header('Location: ' . BASE_URL . '/manager/tickets?tab=rejected');
        exit;
    }
}

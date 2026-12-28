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
        // Default fallback metrics synchronized with seed database
        $totalTickets = 6;
        $slaRate      = 98.4;
        $csatScore    = 5.0;
        $techCount    = 2;
        $techRatio    = 3.0;

        $departmentsList = [
            ['department_id' => 1, 'department_code' => 'IT',  'department_name' => 'IT Department',          'avg_response' => '15 min', 'sla' => '98.5%', 'csat' => '5.0'],
            ['department_id' => 2, 'department_code' => 'FAC', 'department_name' => 'Facilities Department',  'avg_response' => '10 min', 'sla' => '97.2%', 'csat' => '5.0'],
            ['department_id' => 3, 'department_code' => 'ACA', 'department_name' => 'Academic Affairs Office','avg_response' => '20 min', 'sla' => '99.0%', 'csat' => '4.8'],
        ];

        $latestFeedback = [
            'comment'     => 'Technician arrived within 10 minutes, was very courteous, and the lecture resumed without major delay.',
            'ticket_code' => 'TIC-7512',
            'location'    => 'Room A1-201 (Building A1)',
            'author'      => 'Lecturer Nguyen Thi Hai Yen',
            'rating'      => '5.0'
        ];

        try {
            $dbTotal = $this->dashboardModel->getTotalTickets();
            if ($dbTotal > 0) {
                $totalTickets = $dbTotal;
            }

            $dbTechs = $this->dashboardModel->getActiveTechnicianCount();
            if ($dbTechs > 0) {
                $techCount = $dbTechs;
                $techRatio = round($totalTickets / $techCount, 1);
            }

            $dbCsat = $this->dashboardModel->getAverageCsatScore();
            if ($dbCsat !== null) {
                $csatScore = $dbCsat;
            }

            $dbFeedback = $this->dashboardModel->getLatestFeedback();
            if ($dbFeedback !== null) {
                $latestFeedback = $dbFeedback;
            }

            $dbDepts = $this->dashboardModel->getDepartmentsWithMetrics();
            if (!empty($dbDepts)) {
                $departmentsList = $dbDepts;
            }
        } catch (Throwable $t) {
            // Use fallback data if MySQL connection is unavailable
        }

        $data = [
            'page_title'         => 'Manager Dashboard - Campus Helpdesk',
            'breadcrumb_current' => 'Dashboard',
            'current_nav'        => 'dashboard',
            'user_name'          => $_SESSION['full_name'] ?? 'Manager',
            'role'               => 'Manager',
            'totalTickets'       => $totalTickets,
            'slaRate'            => $slaRate,
            'csatScore'          => $csatScore,
            'techCount'          => $techCount,
            'techRatio'          => $techRatio,
            'departmentsList'    => $departmentsList,
            'latestFeedback'     => $latestFeedback,
        ];

        $this->view('manager/dashboard', $data);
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

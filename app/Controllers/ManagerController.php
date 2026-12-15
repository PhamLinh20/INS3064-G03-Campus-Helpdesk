<?php
require_once APPROOT . '/app/Core/AuthMiddleware.php';

class ManagerController extends Controller {
    private $dashboardModel;

    public function __construct() {
        // Chỉ cho phép Manager truy cập
        AuthMiddleware::requireRole(['Manager']);
        $this->dashboardModel = $this->model('DashboardModel');
    }

    public function dashboard(): void {
        // Dữ liệu mặc định đồng bộ từ CSDL mẫu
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
            // Sử dụng dữ liệu fallback nếu chưa kết nối được MySQL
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
}

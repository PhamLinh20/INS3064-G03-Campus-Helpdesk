<?php
/**
 * ==============================================================================
 * CONTROLLER: TechnicianController
 * Handles Technician Portal (FR-T01 -> FR-T08):
 * - Dashboard & Assigned Tasks (filtered by technician_id, sorted by SLA deadline)
 * - Work Order Detail, Accept / Reject (with escalation_logs), Start Work
 * - Complete Task (mandatory proof image <= 5MB) & Reopen Task
 * - Internal Technical Comments CRUD (disabled when ticket is Closed)
 * - Read-only Equipment / Asset Repair History Lookup
 * ==============================================================================
 */
require_once APPROOT . '/app/Core/AuthMiddleware.php';

class TechnicianController extends Controller {
    private AssignmentModel $assignmentModel;
    private CommentModel $commentModel;
    private NotificationModel $notificationModel;
    private AssetModel $assetModel;

    public function __construct() {
        AuthMiddleware::requireRole(['Technician']);
        $this->assignmentModel   = $this->model('AssignmentModel');
        $this->commentModel      = $this->model('CommentModel');
        $this->notificationModel = $this->model('NotificationModel');
        $this->assetModel        = $this->model('AssetModel');
    }

    /**
     * Technician Dashboard (/technician/dashboard)
     */
    public function dashboard(): void {
        $techId     = (int) $_SESSION['user_id'];
        $stats      = $this->assignmentModel->getDashboardStats($techId);
        $tasks      = $this->assignmentModel->getTasksByTechnician($techId, 'all');
        $assetStats = $this->assetModel->getSummaryStats();

        $this->view('technician/dashboard', [
            'page_title'         => 'Technician Dashboard - Campus Helpdesk',
            'breadcrumb_current' => 'Console',
            'current_nav'        => 'dashboard',
            'user_name'          => $_SESSION['full_name'] ?? 'Technician',
            'role'               => $_SESSION['role'] ?? 'Technician',
            'stats'              => $stats,
            'asset_stats'        => $assetStats,
            'recent_tasks'       => array_slice($tasks, 0, 6),
            'sidebar_task_count' => $stats['active'],
        ]);
    }

    /**
     * Assigned Tasks Queue (/technician/tasks) - FR-T01
     */
    public function tasks(): void {
        $techId = (int) $_SESSION['user_id'];

        $tab = $_GET['tab'] ?? 'active';
        if (!in_array($tab, ['active', 'completed', 'rejected', 'all'], true)) {
            $tab = 'active';
        }

        $search   = trim($_GET['q'] ?? '');
        $priority = trim($_GET['priority'] ?? '');
        $status   = trim($_GET['status'] ?? '');
        $deadline = trim($_GET['deadline'] ?? '');
        $building = trim($_GET['building'] ?? '');

        $tabCounts = $this->assignmentModel->getTabCounts($techId);
        $allTasks  = $this->assignmentModel->getTasksByTechnician($techId, $tab, $search, $priority, $status, $deadline, $building);
        $stats     = $this->assignmentModel->getDashboardStats($techId);
        $buildings = $this->assetModel->getBuildings();

        $perPage       = 10;
        $totalFiltered = count($allTasks);
        $totalPages    = max(1, (int) ceil($totalFiltered / $perPage));
        $currentPage   = max(1, min($totalPages, (int) ($_GET['page'] ?? 1)));
        $tasks         = array_slice($allTasks, ($currentPage - 1) * $perPage, $perPage);

        [$flashSuccess, $flashError] = $this->consumeFlashes();

        $this->view('technician/tasks', [
            'page_title'         => 'Assigned Tasks - Campus Helpdesk',
            'breadcrumb_current' => 'Assigned Tasks',
            'current_nav'        => 'tasks',
            'active_tab'         => $tab,
            'tab_counts'         => $tabCounts,
            'stats'              => $stats,
            'tasks'              => $tasks,
            'buildings'          => $buildings,
            'total_filtered'     => $totalFiltered,
            'current_page'       => $currentPage,
            'total_pages'        => $totalPages,
            'search'             => $search,
            'filter_priority'    => $priority,
            'filter_status'      => $status,
            'filter_deadline'    => $deadline,
            'filter_building'    => $building,
            'sidebar_task_count' => $tabCounts['active'],
            'csrf_token'         => $this->getCsrfToken(),
            'flash_success'      => $flashSuccess,
            'flash_error'        => $flashError,
        ]);
    }

    /**
     * Work Order Detail (/technician/detail?id={id} or /technician/detail/{id})
     */
    public function detail($id = null): void {
        $techId   = (int) $_SESSION['user_id'];
        $ticketId = (int) ($_GET['id'] ?? $id ?? 0);

        if ($ticketId <= 0) {
            $_SESSION['flash_error'] = 'Invalid ticket ID.';
            header('Location: ' . BASE_URL . '/technician/tasks');
            exit;
        }

        $task = $this->assignmentModel->getTaskDetail($ticketId, $techId);
        if (!$task) {
            $_SESSION['flash_error'] = 'Work order not found or not assigned to you.';
            header('Location: ' . BASE_URL . '/technician/tasks');
            exit;
        }

        $statusLogs   = $this->assignmentModel->getStatusLogs($ticketId);
        $comments     = $this->commentModel->getByTicket($ticketId);
        $assetHistory = [];
        if (!empty($task['asset_id'])) {
            $historyData  = $this->assignmentModel->getAssetMaintenanceHistory((int) $task['asset_id']);
            $assetHistory = $historyData['history'];
        }

        $tabCounts = $this->assignmentModel->getTabCounts($techId);
        [$flashSuccess, $flashError] = $this->consumeFlashes();

        $this->view('technician/detail', [
            'page_title'         => $task['ticket_code'] . ' - Work Order Detail',
            'breadcrumb_current' => 'Work Order ' . $task['ticket_code'],
            'current_nav'        => 'tasks',
            'task'               => $task,
            'status_logs'        => $statusLogs,
            'comments'           => $comments,
            'asset_history'      => $assetHistory,
            'current_user_id'    => $techId,
            'sidebar_task_count' => $tabCounts['active'],
            'csrf_token'         => $this->getCsrfToken(),
            'flash_success'      => $flashSuccess,
            'flash_error'        => $flashError,
        ]);
    }

    /**
     * Accept Assignment (Assigned -> Received) - FR-T02
     */
    public function accept(): void {
        $this->requirePostWithCsrf('/technician/tasks');

        $techId    = (int) $_SESSION['user_id'];
        $ticketId  = (int) ($_POST['ticket_id'] ?? 0);
        $returnUrl = $this->sanitizeReturnUrl($_POST['return_url'] ?? '/technician/tasks');

        $result = $this->assignmentModel->acceptTask($ticketId, $techId);
        if ($result['ok']) {
            $ticket = $result['ticket'];
            $techName = $_SESSION['full_name'] ?? 'Technician';
            $this->notifyManagersAndCreator(
                $ticket,
                "Task Accepted: {$ticket['ticket_code']}",
                "{$techName} accepted work order \"{$ticket['title']}\".",
                '/manager/tickets?tab=active',
                '/user/tickets'
            );
            $_SESSION['flash_success'] = "Work order {$ticket['ticket_code']} accepted.";
        } else {
            $_SESSION['flash_error'] = $result['error'];
        }

        header('Location: ' . BASE_URL . $returnUrl);
        exit;
    }

    /**
     * Start Work (Assigned/Received -> In_Progress) - FR-T03
     */
    public function start(): void {
        $this->requirePostWithCsrf('/technician/tasks');

        $techId    = (int) $_SESSION['user_id'];
        $ticketId  = (int) ($_POST['ticket_id'] ?? 0);
        $returnUrl = $this->sanitizeReturnUrl($_POST['return_url'] ?? '/technician/detail?id=' . $ticketId);

        $result = $this->assignmentModel->startWork($ticketId, $techId);
        if ($result['ok']) {
            $ticket = $result['ticket'];
            $techName = $_SESSION['full_name'] ?? 'Technician';
            $this->notifyManagersAndCreator(
                $ticket,
                "Repair Started: {$ticket['ticket_code']}",
                "{$techName} is now actively working on \"{$ticket['title']}\".",
                '/manager/tickets?tab=active',
                '/user/tickets'
            );
            $_SESSION['flash_success'] = "Work order {$ticket['ticket_code']} is now In Progress.";
        } else {
            $_SESSION['flash_error'] = $result['error'];
        }

        header('Location: ' . BASE_URL . $returnUrl);
        exit;
    }

    /**
     * Reject Assignment with mandatory reason -> auto-log escalation_logs - FR-T02
     */
    public function reject(): void {
        $this->requirePostWithCsrf('/technician/tasks');

        $techId   = (int) $_SESSION['user_id'];
        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $reason   = trim($_POST['rejection_reason'] ?? '');

        if (mb_strlen($reason) < 5) {
            $_SESSION['flash_error'] = 'Please provide a clear rejection reason (at least 5 characters).';
            header('Location: ' . BASE_URL . ($ticketId > 0 ? '/technician/detail?id=' . $ticketId : '/technician/tasks'));
            exit;
        }

        $result = $this->assignmentModel->rejectTask($ticketId, $techId, $reason);
        if ($result['ok']) {
            $ticket = $result['ticket'];
            $techName = $_SESSION['full_name'] ?? 'Technician';
            $managerIds = $this->assignmentModel->getActiveManagerIds();
            if (!empty($ticket['assigned_by']) && !in_array((int) $ticket['assigned_by'], $managerIds, true)) {
                $managerIds[] = (int) $ticket['assigned_by'];
            }
            foreach ($managerIds as $mgrId) {
                $this->notificationModel->create(
                    (int) $mgrId,
                    "Assignment Rejected: {$ticket['ticket_code']}",
                    "{$techName} rejected \"{$ticket['title']}\". Reason: {$reason}",
                    'SLA_Warning',
                    '/manager/tickets?tab=rejected'
                );
            }
            $_SESSION['flash_success'] = "Task {$ticket['ticket_code']} rejected and escalated to Manager.";
        } else {
            $_SESSION['flash_error'] = $result['error'];
        }

        header('Location: ' . BASE_URL . '/technician/tasks');
        exit;
    }

    /**
     * Complete Task (In_Progress/Received -> Completed) with mandatory proof image <= 5MB - FR-T03
     */
    public function complete(): void {
        $ticketId  = (int) ($_POST['ticket_id'] ?? 0);
        $returnUrl = '/technician/detail?id=' . $ticketId;
        $this->requirePostWithCsrf($returnUrl);

        $techId = (int) $_SESSION['user_id'];
        $notes  = trim($_POST['resolution_notes'] ?? '');

        if ($ticketId <= 0) {
            $_SESSION['flash_error'] = 'Invalid ticket ID.';
            header('Location: ' . BASE_URL . '/technician/tasks');
            exit;
        }

        $upload = $this->handleProofImageUpload('proof_image');
        if (!$upload['ok']) {
            $_SESSION['flash_error'] = $upload['error'];
            header('Location: ' . BASE_URL . $returnUrl);
            exit;
        }

        $result = $this->assignmentModel->completeTask($ticketId, $techId, $notes, $upload['path']);
        if ($result['ok']) {
            $ticket = $result['ticket'];
            $techName = $_SESSION['full_name'] ?? 'Technician';
            $this->notifyManagersAndCreator(
                $ticket,
                "Work Order Completed: {$ticket['ticket_code']}",
                "{$techName} completed repair for \"{$ticket['title']}\" and uploaded resolution proof.",
                '/manager/tickets?tab=active',
                '/user/tickets'
            );
            $_SESSION['flash_success'] = "Work order {$ticket['ticket_code']} marked as Completed.";
        } else {
            // Clean up uploaded file if DB transition failed
            $fullPath = APPROOT . '/' . ltrim($upload['path'], '/');
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
            $_SESSION['flash_error'] = $result['error'];
        }

        header('Location: ' . BASE_URL . $returnUrl);
        exit;
    }

    /**
     * Reopen Completed Ticket -> In_Progress with mandatory reason - FR-T04
     */
    public function reopen(): void {
        $ticketId  = (int) ($_POST['ticket_id'] ?? 0);
        $returnUrl = '/technician/detail?id=' . $ticketId;
        $this->requirePostWithCsrf($returnUrl);

        $techId = (int) $_SESSION['user_id'];
        $reason = trim($_POST['reopen_reason'] ?? '');

        if (mb_strlen($reason) < 5) {
            $_SESSION['flash_error'] = 'Please enter a valid reopen reason (at least 5 characters).';
            header('Location: ' . BASE_URL . $returnUrl);
            exit;
        }

        $result = $this->assignmentModel->reopenTask($ticketId, $techId, $reason);
        if ($result['ok']) {
            $ticket = $result['ticket'];
            $techName = $_SESSION['full_name'] ?? 'Technician';
            $this->notifyManagersAndCreator(
                $ticket,
                "Work Order Reopened: {$ticket['ticket_code']}",
                "{$techName} reopened \"{$ticket['title']}\". Reason: {$reason}",
                '/manager/tickets?tab=active',
                '/user/tickets'
            );
            $_SESSION['flash_success'] = "Work order {$ticket['ticket_code']} reopened and moved back to In Progress.";
        } else {
            $_SESSION['flash_error'] = $result['error'];
        }

        header('Location: ' . BASE_URL . $returnUrl);
        exit;
    }

    /**
     * Add Internal Technical Comment (blocked if ticket is Closed) - FR-T06
     */
    public function addComment(): void {
        $ticketId  = (int) ($_POST['ticket_id'] ?? 0);
        $returnUrl = '/technician/detail?id=' . $ticketId;
        $this->requirePostWithCsrf($returnUrl);

        $techId  = (int) $_SESSION['user_id'];
        $content = trim($_POST['content'] ?? '');

        $task = $this->assignmentModel->getTaskDetail($ticketId, $techId);
        if (!$task) {
            $_SESSION['flash_error'] = 'Work order not found.';
            header('Location: ' . BASE_URL . '/technician/tasks');
            exit;
        }
        if ($task['status'] === 'Closed') {
            $_SESSION['flash_error'] = 'Comments cannot be added to a Closed ticket.';
            header('Location: ' . BASE_URL . $returnUrl);
            exit;
        }
        if ($content === '') {
            $_SESSION['flash_error'] = 'Comment content cannot be empty.';
            header('Location: ' . BASE_URL . $returnUrl);
            exit;
        }

        $commentId = $this->commentModel->create($ticketId, $techId, $content);
        if ($commentId !== false) {
            $_SESSION['flash_success'] = 'Internal note added.';
        } else {
            $_SESSION['flash_error'] = 'Failed to add internal note.';
        }

        header('Location: ' . BASE_URL . $returnUrl);
        exit;
    }

    /**
     * Edit own Internal Comment (blocked if ticket is Closed) - FR-T06
     */
    public function updateComment(): void {
        $ticketId  = (int) ($_POST['ticket_id'] ?? 0);
        $returnUrl = '/technician/detail?id=' . $ticketId;
        $this->requirePostWithCsrf($returnUrl);

        $techId    = (int) $_SESSION['user_id'];
        $commentId = (int) ($_POST['comment_id'] ?? 0);
        $content   = trim($_POST['content'] ?? '');

        $task = $this->assignmentModel->getTaskDetail($ticketId, $techId);
        if (!$task || $task['status'] === 'Closed') {
            $_SESSION['flash_error'] = 'Cannot edit notes on a Closed or unauthorized ticket.';
            header('Location: ' . BASE_URL . $returnUrl);
            exit;
        }
        if ($content === '') {
            $_SESSION['flash_error'] = 'Comment content cannot be empty.';
            header('Location: ' . BASE_URL . $returnUrl);
            exit;
        }

        if ($this->commentModel->update($commentId, $techId, $content)) {
            $_SESSION['flash_success'] = 'Internal note updated.';
        } else {
            $_SESSION['flash_error'] = 'Unable to update this note.';
        }

        header('Location: ' . BASE_URL . $returnUrl);
        exit;
    }

    /**
     * Delete own Internal Comment (blocked if ticket is Closed) - FR-T06
     */
    public function deleteComment(): void {
        $ticketId  = (int) ($_POST['ticket_id'] ?? 0);
        $returnUrl = '/technician/detail?id=' . $ticketId;
        $this->requirePostWithCsrf($returnUrl);

        $techId    = (int) $_SESSION['user_id'];
        $commentId = (int) ($_POST['comment_id'] ?? 0);

        $task = $this->assignmentModel->getTaskDetail($ticketId, $techId);
        if (!$task || $task['status'] === 'Closed') {
            $_SESSION['flash_error'] = 'Cannot delete notes on a Closed or unauthorized ticket.';
            header('Location: ' . BASE_URL . $returnUrl);
            exit;
        }

        if ($this->commentModel->delete($commentId, $techId)) {
            $_SESSION['flash_success'] = 'Internal note deleted.';
        } else {
            $_SESSION['flash_error'] = 'Unable to delete this note.';
        }

        header('Location: ' . BASE_URL . $returnUrl);
        exit;
    }

    /**
     * Read-only Asset Lookup & Repair History (/technician/assets) - FR-T05
     */
    public function assets(): void {
        $techId     = (int) $_SESSION['user_id'];
        $search     = trim($_GET['q'] ?? '');
        $categoryId = (int) ($_GET['category_id'] ?? 0);
        $building   = trim($_GET['building'] ?? '');
        $status     = trim($_GET['status'] ?? '');
        $quick      = trim($_GET['quick'] ?? 'all');
        if (!in_array($quick, ['all', 'my_repaired', 'high_risk', 'under_repair', 'active'], true)) {
            $quick = 'all';
        }

        $assets     = $this->assignmentModel->getAssetsForLookup($techId, $search, $categoryId, $building, $status, $quick);
        $buildings  = $this->assetModel->getBuildings();
        $categories = $this->assetModel->getCategories();
        $tabCounts  = $this->assignmentModel->getTabCounts($techId);

        $this->view('technician/assets', [
            'page_title'         => 'Asset History Lookup - Campus Helpdesk',
            'breadcrumb_current' => 'Asset Lookup',
            'current_nav'        => 'assets',
            'assets'             => $assets,
            'buildings'          => $buildings,
            'categories'         => $categories,
            'search'             => $search,
            'filter_category'    => $categoryId,
            'filter_building'    => $building,
            'filter_status'      => $status,
            'filter_quick'       => $quick,
            'sidebar_task_count' => $tabCounts['active'],
        ]);
    }

    /**
     * AJAX JSON endpoint: Read-only Asset Maintenance History (/technician/assetHistory?id={id})
     */
    public function assetHistory($id = null): void {
        header('Content-Type: application/json; charset=utf-8');
        $assetId = (int) ($_GET['id'] ?? $id ?? 0);
        if ($assetId <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid asset ID.']);
            exit;
        }

        $data = $this->assignmentModel->getAssetMaintenanceHistory($assetId);
        if (!$data['asset']) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Asset not found.']);
            exit;
        }

        echo json_encode([
            'ok'      => true,
            'asset'   => $data['asset'],
            'history' => $data['history'],
        ]);
        exit;
    }

    /**
     * Safe fallback if header "My Profile" link (/technician/profile) is clicked
     */
    public function profile(): void {
        if (file_exists(APPROOT . '/app/Views/profile.php')) {
            $userModel = $this->model('UserModel');
            $user = method_exists($userModel, 'findUserById')
                ? $userModel->findUserById((int) $_SESSION['user_id'])
                : null;
            if ($user) {
                $this->view('profile', [
                    'user'        => $user,
                    'success'     => '',
                    'error'       => '',
                    'form_action' => BASE_URL . '/technician/profile',
                ]);
                return;
            }
        }
        header('Location: ' . BASE_URL . '/technician/dashboard');
        exit;
    }

    // --------------------------------------------------------------------------
    // Private Helpers
    // --------------------------------------------------------------------------

    private function handleProofImageUpload(string $fieldName): array {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Please upload at least 1 proof-of-resolution image (max 5MB).'];
        }

        $file = $_FILES[$fieldName];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed. Please try again.'];
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Proof image exceeds the 5MB file size limit.'];
        }

        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mimeType])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, and WEBP image files are allowed.'];
        }

        $uploadDir = APPROOT . '/public/uploads';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
            return ['ok' => false, 'error' => 'Could not prepare upload directory on server.'];
        }

        $fileName = 'proof_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mimeType];
        $destPath = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return ['ok' => false, 'error' => 'Failed to save uploaded proof image.'];
        }

        return ['ok' => true, 'path' => 'public/uploads/' . $fileName];
    }

    private function notifyManagersAndCreator(
        array $ticket,
        string $title,
        string $message,
        string $managerUrl,
        string $userUrl
    ): void {
        if (!empty($ticket['creator_id'])) {
            $this->notificationModel->create((int) $ticket['creator_id'], $title, $message, 'Status_Update', $userUrl);
        }
        $notified = [];
        foreach ($this->assignmentModel->getActiveManagerIds() as $mgrId) {
            $mgrId = (int) $mgrId;
            if (!isset($notified[$mgrId])) {
                $this->notificationModel->create($mgrId, $title, $message, 'Status_Update', $managerUrl);
                $notified[$mgrId] = true;
            }
        }
    }

    private function getCsrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['csrf_token'];
    }

    private function requirePostWithCsrf(string $redirectPath): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . $redirectPath);
            exit;
        }
        $submitted = $_POST['csrf_token'] ?? '';
        $expected  = $_SESSION['csrf_token'] ?? '';
        if ($expected === '' || !hash_equals($expected, $submitted)) {
            $_SESSION['flash_error'] = 'Invalid security token. Please refresh and try again.';
            header('Location: ' . BASE_URL . $redirectPath);
            exit;
        }
    }

    private function consumeFlashes(): array {
        $success = $_SESSION['flash_success'] ?? '';
        $error   = $_SESSION['flash_error'] ?? '';
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
        return [$success, $error];
    }

    private function sanitizeReturnUrl(string $url): string {
        if ($url !== '' && strpos($url, '/technician/') === 0) {
            return $url;
        }
        return '/technician/tasks';
    }
}

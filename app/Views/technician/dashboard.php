<?php
/**
 * View: Technician Dashboard
 * Displays real KPI stats and recent assigned work orders for the logged-in technician.
 */
if (!defined('APPROOT')) {
    define('APPROOT', dirname(__DIR__, 3));
}
if (!defined('BASE_URL')) {
    $configFile = APPROOT . '/config/config.php';
    if (file_exists($configFile)) {
        require_once $configFile;
    } else {
        define('BASE_URL', '');
    }
}

$page_title         = $page_title ?? 'Technician Dashboard - Campus Helpdesk';
$breadcrumb_current = $breadcrumb_current ?? 'Console';
$current_nav        = 'dashboard';

$stats        = $stats ?? ['active' => 0, 'in_progress' => 0, 'completed' => 0, 'overdue' => 0];
$asset_stats  = $asset_stats ?? ['total_assets' => 0, 'active_assets' => 0, 'faulty_assets' => 0];
$recent_tasks = $recent_tasks ?? [];

$priorityMap = [
    'Critical' => ['bg' => 'bg-error-container text-error', 'dot' => 'bg-error'],
    'High'     => ['bg' => 'bg-orange-50 text-orange-700', 'dot' => 'bg-orange-500'],
    'Medium'   => ['bg' => 'bg-surface-container-high text-primary', 'dot' => 'bg-secondary'],
    'Low'      => ['bg' => 'bg-surface-container-low text-on-surface-variant', 'dot' => 'bg-outline'],
];

$statusMap = [
    'Pending'     => 'bg-amber-50 text-amber-700',
    'Assigned'    => 'bg-secondary-fixed text-primary',
    'Received'    => 'bg-sky-50 text-sky-700',
    'In_Progress' => 'bg-surface-container-high text-primary',
    'Completed'   => 'bg-emerald-50 text-emerald-700',
    'Closed'      => 'bg-slate-100 text-slate-600',
];

require_once APPROOT . '/app/Views/layouts/technician/header.php';
require_once APPROOT . '/app/Views/layouts/technician/sidebar.php';
?>

<div class="pl-64">
  <main class="relative pt-24 pb-12 px-8 w-full min-h-screen bg-background">
    <div class="max-w-[1400px] mx-auto flex flex-col w-full gap-6">

      <!-- Top Section: Header & Welcome -->
      <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div class="flex flex-col gap-1">
          <h1 class="font-headline-h1 text-headline-h1 text-primary font-bold tracking-tight">Welcome back, <?= htmlspecialchars($userName) ?>!</h1>
          <p class="font-body-default text-body-default text-on-surface-variant max-w-2xl">
            Here is your task overview and repair schedule sorted by closest SLA deadline.
          </p>
        </div>
      </div>

      <!-- KPI Overview 4-Card Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Assigned Active Tasks -->
        <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden border border-surface-variant/30">
          <div class="flex items-center justify-between mb-3">
            <span class="font-caption text-caption text-on-surface-variant font-semibold uppercase tracking-wider">Active Tasks</span>
            <div class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center text-primary">
              <span class="material-symbols-outlined text-[20px]">assignment</span>
            </div>
          </div>
          <div class="font-headline-h1 text-headline-h1 text-primary font-bold tracking-tight"><?= (int) $stats['active'] ?></div>
        </div>

        <!-- Card 2: In Progress -->
        <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden border border-surface-variant/30">
          <div class="flex items-center justify-between mb-3">
            <span class="font-caption text-caption text-on-surface-variant font-semibold uppercase tracking-wider">In Progress</span>
            <div class="w-10 h-10 rounded-full bg-surface-container-high flex items-center justify-center text-secondary">
              <span class="material-symbols-outlined text-[20px]">build</span>
            </div>
          </div>
          <div class="font-headline-h1 text-headline-h1 text-primary font-bold tracking-tight"><?= (int) $stats['in_progress'] ?></div>
        </div>

        <!-- Card 3: Completed -->
        <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden border border-surface-variant/30">
          <div class="flex items-center justify-between mb-3">
            <span class="font-caption text-caption text-on-surface-variant font-semibold uppercase tracking-wider">Completed</span>
            <div class="w-10 h-10 rounded-full bg-primary-fixed flex items-center justify-center text-primary-container">
              <span class="material-symbols-outlined text-[20px]">check_circle</span>
            </div>
          </div>
          <div class="font-headline-h1 text-headline-h1 text-primary font-bold tracking-tight"><?= (int) $stats['completed'] ?></div>
        </div>

        <!-- Card 4: SLA Overdue -->
        <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden border border-surface-variant/30">
          <div class="flex items-center justify-between mb-3">
            <span class="font-caption text-caption text-error font-semibold uppercase tracking-wider">SLA Overdue</span>
            <div class="w-10 h-10 rounded-full bg-error-container flex items-center justify-center text-error">
              <span class="material-symbols-outlined text-[20px]">alarm</span>
            </div>
          </div>
          <div class="font-headline-h1 text-headline-h1 text-error font-bold tracking-tight"><?= (int) $stats['overdue'] ?></div>
        </div>
      </div>

      <!-- Main Content: Recent Assigned Work Orders Table Card -->
      <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col border border-surface-variant/30">
        <!-- Card Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 mb-4 border-b border-surface-variant/30">
          <div class="flex items-center gap-3 flex-wrap">
            <h2 class="font-headline-h2 text-headline-h2 text-primary font-bold">Recent Work Orders</h2>
            <span class="bg-secondary-fixed text-primary font-caption text-caption px-2.5 py-1 rounded-full font-semibold">
              <?= (int) $stats['active'] ?> Active
            </span>
          </div>
          <div class="flex items-center gap-3">
            <div class="relative w-64 md:w-72">
              <span class="material-symbols-outlined absolute left-3 top-2.5 text-on-surface-variant text-[18px]">search</span>
              <input class="w-full pl-9 pr-3 py-1.5 bg-surface-container-low text-on-surface placeholder-on-surface-variant rounded-xl font-body-default text-body-default focus:outline-none focus:bg-surface-container-lowest shadow-sm border border-transparent focus:border-surface-variant" id="table-search-input" placeholder="Filter by room, ID or keyword..." type="text">
            </div>
            <a class="font-body-medium text-body-medium text-secondary hover:underline flex items-center gap-0.5 whitespace-nowrap font-semibold" href="<?= BASE_URL ?>/technician/tasks">
              <span>View All Tasks</span>
              <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto w-full">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-surface-container-low text-on-surface-variant uppercase font-caption text-caption tracking-wider">
                <th class="py-3 px-4 rounded-l-xl">Ticket Code</th>
                <th class="py-3 px-4">Issue</th>
                <th class="py-3 px-4">Location</th>
                <th class="py-3 px-4">Priority</th>
                <th class="py-3 px-4">SLA Deadline</th>
                <th class="py-3 px-4 rounded-r-xl">Status</th>
              </tr>
            </thead>
            <tbody class="text-body-default font-body-default divide-y divide-surface-variant/20" id="work-orders-tbody">
              <?php if (empty($recent_tasks)): ?>
                <tr>
                  <td colspan="6" class="py-12 px-4 text-center text-sm text-on-surface-variant">
                    No work orders assigned to you yet.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($recent_tasks as $row): ?>
                  <?php
                    $isRejected = ($row['assignment_status'] === 'Rejected');
                    $isOverdue  = !empty($row['is_overdue']);
                    $pStyle     = $priorityMap[$row['priority']] ?? $priorityMap['Medium'];
                    $stClass    = $isRejected ? 'bg-error-container text-error' : ($statusMap[$row['status']] ?? 'bg-slate-100 text-slate-600');
                    $stLabel    = $isRejected ? 'Rejected' : str_replace('_', ' ', $row['status']);
                  ?>
                  <tr class="hover:bg-surface-container-low transition-colors group">
                    <td class="py-3.5 px-4 font-semibold whitespace-nowrap">
                      <a href="<?= BASE_URL ?>/technician/detail?id=<?= (int) $row['ticket_id'] ?>"
                         class="font-mono bg-surface-container px-2 py-1 rounded text-primary hover:bg-secondary-fixed transition">
                        <?= htmlspecialchars($row['ticket_code']) ?>
                      </a>
                    </td>
                    <td class="py-3.5 px-4 max-w-xs">
                      <a href="<?= BASE_URL ?>/technician/detail?id=<?= (int) $row['ticket_id'] ?>"
                         class="font-semibold text-primary group-hover:text-secondary transition-colors">
                        <?= htmlspecialchars($row['title']) ?>
                      </a>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container text-on-surface text-[12px]">
                        <span class="material-symbols-outlined text-[16px] text-secondary">location_on</span>
                        <?= htmlspecialchars($row['room_number']) ?>
                      </span>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[12px] font-semibold <?= $pStyle['bg'] ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= $pStyle['dot'] ?>"></span>
                        <?= htmlspecialchars($row['priority']) ?>
                      </span>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                      <?php
                        $deadlineTs = strtotime($row['sla_deadline']);
                        $diffSec = $deadlineTs - time();
                        $isDone = in_array($row['status'], ['Completed', 'Closed'], true) || $isRejected;
                        if ($isOverdue) {
                            $slaLabel = 'Overdue';
                            $slaClass = 'bg-error-container text-error';
                        } elseif ($isDone) {
                            $slaLabel = date('M d, H:i', $deadlineTs);
                            $slaClass = 'bg-surface-container-low text-on-surface-variant';
                        } elseif ($diffSec > 0 && $diffSec < 86400) {
                            $h = (int) floor($diffSec / 3600);
                            $m = (int) floor(($diffSec % 3600) / 60);
                            $slaLabel = ($h > 0 ? "{$h}h {$m}m left" : "{$m}m left");
                            $slaClass = ($diffSec <= 4 * 3600) ? 'bg-amber-50 text-amber-700' : 'bg-surface-container-high text-primary';
                        } else {
                            $slaLabel = date('M d, H:i', $deadlineTs);
                            $slaClass = 'bg-surface-container-high text-primary';
                        }
                      ?>
                      <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[12px] font-bold <?= $slaClass ?>">
                        <?= htmlspecialchars($slaLabel) ?>
                      </span>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                      <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[12px] font-medium <?= $stClass ?>">
                        <?= htmlspecialchars($stLabel) ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Equipment Operational Status (Real DB Fleet Health) -->
      <?php
        $totalAssets  = max(0, (int) ($asset_stats['total_assets'] ?? 0));
        $activeAssets = max(0, (int) ($asset_stats['active_assets'] ?? 0));
        $faultyAssets = max(0, (int) ($asset_stats['faulty_assets'] ?? 0));
        $otherAssets  = max(0, $totalAssets - $activeAssets - $faultyAssets);
        $activePct    = $totalAssets > 0 ? (int) round(($activeAssets / $totalAssets) * 100) : 0;
        $faultyPct    = $totalAssets > 0 ? (int) round(($faultyAssets / $totalAssets) * 100) : 0;
        $otherPct     = max(0, 100 - $activePct - $faultyPct);
      ?>
      <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm border border-surface-variant/30 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-lg bg-surface-container-high text-primary flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]">donut_large</span>
            </div>
            <div>
              <h2 class="font-headline-h3 text-headline-h3 text-primary font-bold">Equipment Operational Status</h2>
              <p class="text-xs text-on-surface-variant">Live campus asset health summary</p>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span class="px-3 py-1 rounded-full bg-surface-container text-primary text-xs font-semibold">
              Total: <?= $totalAssets ?> Assets
            </span>
            <a href="<?= BASE_URL ?>/technician/assets" class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
              <span>Detailed Asset Inventory</span>
              <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
            </a>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
          <div class="p-4 rounded-xl bg-surface-container-low/60 text-center">
            <div class="text-3xl font-bold text-primary"><?= $activePct ?>%</div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant mt-1">Fleet Health</div>
            <div class="text-xs text-emerald-700 font-medium mt-0.5"><?= $activeAssets ?> / <?= $totalAssets ?> Active</div>
          </div>

          <div class="md:col-span-3 flex flex-col gap-3">
            <div class="w-full h-3 rounded-full bg-surface-container overflow-hidden flex">
              <div class="bg-emerald-500 h-full" style="width: <?= $activePct ?>%"></div>
              <div class="bg-error h-full" style="width: <?= $faultyPct ?>%"></div>
              <div class="bg-slate-400 h-full" style="width: <?= $otherPct ?>%"></div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
              <div class="p-3 rounded-xl bg-surface-container-low/60 flex items-center justify-between">
                <span class="flex items-center gap-2 font-medium text-on-surface"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>Operational</span>
                <span class="font-bold text-primary"><?= $activeAssets ?> units (<?= $activePct ?>%)</span>
              </div>
              <div class="p-3 rounded-xl bg-surface-container-low/60 flex items-center justify-between">
                <span class="flex items-center gap-2 font-medium text-on-surface"><span class="w-2.5 h-2.5 rounded-full bg-error"></span>Faulty / Under Repair</span>
                <span class="font-bold text-error"><?= $faultyAssets ?> units (<?= $faultyPct ?>%)</span>
              </div>
              <div class="p-3 rounded-xl bg-surface-container-low/60 flex items-center justify-between">
                <span class="flex items-center gap-2 font-medium text-on-surface"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>Decommissioned</span>
                <span class="font-bold text-on-surface-variant"><?= $otherAssets ?> units (<?= $otherPct ?>%)</span>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- Interactive Search for Table -->
    <script>
      (function () {
        const searchInput = document.getElementById('table-search-input');
        const tableBody = document.getElementById('work-orders-tbody');

        if (searchInput && tableBody) {
          searchInput.addEventListener('input', function (e) {
            const query = e.target.value.toLowerCase().trim();
            const rows = tableBody.querySelectorAll('tr');

            rows.forEach(function (row) {
              const rowText = row.innerText.toLowerCase();
              row.style.display = rowText.includes(query) ? '' : 'none';
            });
          });
        }
      })();
    </script>
  </main>
</div>

<?php
require_once APPROOT . '/app/Views/layouts/technician/footer.php';
?>

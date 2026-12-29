<?php
/**
 * View: Manager Dashboard
 * Central Operations, SLA Monitoring & Dispatch Analytics
 * Dữ liệu được truyền từ ManagerController qua DashboardModel (chuẩn MVC)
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

$page_title         = $page_title ?? 'Manager Dashboard - Campus Helpdesk';
$breadcrumb_current = $breadcrumb_current ?? 'Dashboard';
$current_nav        = $current_nav ?? 'dashboard';

// Fallback khi xem trước file View độc lập (không qua Controller)
$totalTickets    = $totalTickets ?? 6;
$slaRate         = $slaRate ?? 98.4;
$csatScore       = $csatScore ?? 5.0;
$techCount       = $techCount ?? 2;
$techRatio       = $techRatio ?? 3.0;
$departmentsList = $departmentsList ?? [
    ['department_id' => 1, 'department_code' => 'IT',  'department_name' => 'IT Department',          'avg_response' => '15 min', 'sla' => '98.5%', 'csat' => '5.0'],
    ['department_id' => 2, 'department_code' => 'FAC', 'department_name' => 'Facilities Department',  'avg_response' => '10 min', 'sla' => '97.2%', 'csat' => '5.0'],
    ['department_id' => 3, 'department_code' => 'ACA', 'department_name' => 'Academic Affairs Office','avg_response' => '20 min', 'sla' => '99.0%', 'csat' => '4.8'],
];
$latestFeedback  = $latestFeedback ?? [
    'comment'     => 'Technician arrived within 10 minutes, was very courteous, and the lecture resumed without major delay.',
    'ticket_code' => 'TIC-7512',
    'location'    => 'Room A1-201 (Building A1)',
    'author'      => 'Lecturer Nguyen Thi Hai Yen',
    'rating'      => '5.0'
];

require_once APPROOT . '/app/Views/layouts/manager/header.php';
require_once APPROOT . '/app/Views/layouts/manager/sidebar.php';
?>

<div class="pl-64 print:pl-0">
  <main class="relative pt-20 pb-8 px-8 w-full min-h-screen bg-[#F1F5F9] print:bg-white print:pt-4">
    <div id="dashboard-export-area" class="max-w-[1400px] mx-auto flex flex-col w-full gap-5">

      <!-- Top Filter & Action Bar -->
      <?php
        $current_range   = $current_range ?? 'all';
        $current_dept_id = (int) ($current_dept_id ?? 0);
        $allDepartments  = $allDepartments ?? $departmentsList;
        $exportUrl       = BASE_URL . '/manager/exportDashboardReport?range=' . urlencode($current_range) . '&dept_id=' . $current_dept_id;
      ?>
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 print:hidden">
        <!-- Left: Styled Filter Controls -->
        <form method="GET" action="<?= BASE_URL ?>/manager/dashboard" class="flex flex-wrap items-center gap-2.5">
          <!-- Date Range -->
          <div class="relative inline-flex items-center">
            <span class="material-symbols-outlined absolute left-3 text-slate-400 text-[16px] pointer-events-none">calendar_today</span>
            <select name="range" onchange="this.form.submit()"
                    class="appearance-none pl-9 pr-8 py-2 bg-white rounded-xl border border-slate-200/90 shadow-xs text-xs font-semibold text-slate-700 cursor-pointer hover:border-slate-300 focus:outline-none focus:border-[#0B2A5B] transition">
              <option value="all" <?= $current_range === 'all' ? 'selected' : '' ?>>All Time</option>
              <option value="week" <?= $current_range === 'week' ? 'selected' : '' ?>>Last 7 Days</option>
              <option value="month" <?= $current_range === 'month' ? 'selected' : '' ?>>Last 30 Days</option>
              <option value="quarter" <?= $current_range === 'quarter' ? 'selected' : '' ?>>Last 90 Days</option>
            </select>
            <span class="material-symbols-outlined absolute right-2.5 text-slate-400 text-[16px] pointer-events-none">expand_more</span>
          </div>

          <!-- Department -->
          <div class="relative inline-flex items-center">
            <span class="material-symbols-outlined absolute left-3 text-slate-400 text-[16px] pointer-events-none">apartment</span>
            <select name="dept_id" onchange="this.form.submit()"
                    class="appearance-none pl-9 pr-8 py-2 bg-white rounded-xl border border-slate-200/90 shadow-xs text-xs font-semibold text-slate-700 cursor-pointer hover:border-slate-300 focus:outline-none focus:border-[#0B2A5B] transition">
              <option value="0">All Departments (<?= count($allDepartments) ?>)</option>
              <?php foreach ($allDepartments as $d): ?>
                <option value="<?= (int) $d['department_id'] ?>" <?= $current_dept_id === (int) $d['department_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($d['department_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <span class="material-symbols-outlined absolute right-2.5 text-slate-400 text-[16px] pointer-events-none">expand_more</span>
          </div>

          <?php if ($current_range !== 'all' || $current_dept_id > 0): ?>
            <a href="<?= BASE_URL ?>/manager/dashboard" class="inline-flex items-center gap-1 px-2.5 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-[#0B2A5B] hover:bg-white transition">
              <span class="material-symbols-outlined text-[15px]">restart_alt</span>Reset
            </a>
          <?php endif; ?>
        </form>

        <!-- Right: Multi-Format Export Dropdown (CSV / PDF / PNG) -->
        <div class="relative" id="export-menu-wrapper">
          <button id="export-menu-btn" type="button"
                  class="inline-flex items-center gap-2 px-4 py-2 bg-[#0B2A5B] text-white rounded-xl shadow-xs hover:bg-[#071B3D] transition font-semibold text-xs cursor-pointer">
            <span class="material-symbols-outlined text-[17px]">download</span>
            <span>Export report</span>
            <span class="material-symbols-outlined text-[15px]">expand_more</span>
          </button>

          <div id="export-menu-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-200/80 py-1.5 z-40">
            <a href="<?= htmlspecialchars($exportUrl) ?>"
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
              <span class="material-symbols-outlined text-[17px] text-emerald-600">table_view</span>
              <span>Export CSV (Excel)</span>
            </a>
            <button type="button" onclick="exportDashboardPDF()"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition cursor-pointer text-left">
              <span class="material-symbols-outlined text-[17px] text-rose-600">picture_as_pdf</span>
              <span>Export PDF</span>
            </button>
            <button type="button" onclick="exportDashboardPNG()"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition cursor-pointer text-left">
              <span class="material-symbols-outlined text-[17px] text-blue-600">image</span>
              <span>Export PNG</span>
            </button>
          </div>
        </div>
      </div>

      <!-- 4 Compact KPI Metric Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Card 1: TOTAL TICKETS -->
        <div class="bg-white rounded-xl p-4 shadow-xs flex flex-col justify-between border border-slate-200/80">
          <div class="flex items-center justify-between">
            <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">TOTAL TICKETS</span>
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[18px]">assignment</span>
            </div>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2.5">
            <span class="text-2xl font-bold text-slate-900 leading-none"><?= (int) ($totalTickets ?? 0) ?></span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold text-[11px]">
              <?= (int) ($openTickets ?? 0) ?> open
            </span>
          </div>
        </div>

        <!-- Card 2: ON-TIME RATE (SLA) -->
        <div class="bg-white rounded-xl p-4 shadow-xs flex flex-col justify-between border border-slate-200/80" title="SLA (Service Level Agreement): Percentage of assigned tickets handled within deadline">
          <div class="flex items-center justify-between">
            <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">ON-TIME RATE (SLA)</span>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[18px]">verified_user</span>
            </div>
          </div>
          <div class="mt-2.5">
            <div class="flex items-baseline gap-2.5">
              <span class="text-2xl font-bold <?= $slaRate === null ? 'text-slate-400' : 'text-slate-900' ?> leading-none">
                <?= $slaRate === null ? 'N/A' : htmlspecialchars((string)$slaRate) . '%' ?>
              </span>
              <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[11px]">Target &ge;95%</span>
            </div>
            <div class="w-full bg-slate-100 h-1.5 rounded-full mt-2 overflow-hidden">
              <div class="bg-emerald-500 h-full rounded-full" style="width: <?= $slaRate === null ? 0 : min(100, $slaRate) ?>%;"></div>
            </div>
          </div>
        </div>

        <!-- Card 3: USER RATING (CSAT) -->
        <div class="bg-white rounded-xl p-4 shadow-xs flex flex-col justify-between border border-slate-200/80" title="CSAT (Customer Satisfaction): Average 1-5 star rating from user surveys">
          <div class="flex items-center justify-between">
            <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">USER RATING (CSAT)</span>
            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[18px]">star</span>
            </div>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2.5">
            <div class="flex items-baseline">
              <span class="text-2xl font-bold text-slate-900 leading-none"><?= number_format((float)($csatScore ?? 0), 2) ?></span>
              <span class="text-slate-400 font-medium text-xs ml-1">/ 5.0</span>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold text-[11px]"><?= (int) ($surveyCount ?? 0) ?> review(s)</span>
          </div>
        </div>

        <!-- Card 4: ACTIVE TECHNICIANS -->
        <div class="bg-white rounded-xl p-4 shadow-xs flex flex-col justify-between border border-slate-200/80">
          <div class="flex items-center justify-between">
            <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">ACTIVE TECHNICIANS</span>
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[18px]">groups</span>
            </div>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2">
            <span class="text-2xl font-bold text-slate-900 leading-none"><?= (int) $techCount ?></span>
            <span class="text-slate-500 font-medium text-xs">Avg. <?= htmlspecialchars((string)$techRatio) ?> tickets / tech</span>
          </div>
        </div>

      </div>

      <!-- Two-Column Analytics Section -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        
        <!-- Left Column: Incidents by Class Time Slot & Breakdown by Cause (8 cols) -->
        <div class="lg:col-span-7 xl:col-span-8 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between gap-5">
          
          <!-- Section 1: Incidents by Class Time Slot (100% real DB data) -->
          <?php
            $timeSlots = $timeSlots ?? [];
            $maxSlotTotal = 1;
            $peakSlotRange = 'N/A';
            $peakVal = 0;
            foreach ($timeSlots as $sl) {
                if ($sl['total'] > $peakVal) {
                    $peakVal = $sl['total'];
                    $peakSlotRange = $sl['range'];
                }
            }
            if ($peakVal > 0) $maxSlotTotal = $peakVal;
          ?>
          <div>
            <!-- Header with Title, Peak Badge & Legend -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <div class="flex items-center gap-2.5">
                  <h3 class="font-bold text-[17px] text-on-surface">Incidents by Class Time Slot</h3>
                  <?php if ($peakVal > 0): ?>
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-semibold text-[11px]">
                      Peak: <?= htmlspecialchars($peakSlotRange) ?>
                    </span>
                  <?php endif; ?>
                </div>
                <p class="text-xs text-on-surface-variant mt-0.5">Distribution of reported tickets by time of day</p>
              </div>

              <!-- Legend -->
              <div class="flex items-center gap-4 text-xs font-medium text-on-surface-variant shrink-0">
                <div class="flex items-center gap-1.5">
                  <span class="w-2.5 h-2.5 rounded-sm bg-primary"></span>
                  <span>Resolved</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="w-2.5 h-2.5 rounded-sm bg-[#7ca4fe]"></span>
                  <span>Open</span>
                </div>
              </div>
            </div>

            <!-- Dynamic Stacked Bar Chart -->
            <div class="relative mt-6 pt-4 pb-2">
              <div class="absolute inset-0 flex flex-col justify-between pointer-events-none pb-8">
                <div class="w-full border-b border-dashed border-slate-200"></div>
                <div class="w-full border-b border-dashed border-slate-200"></div>
                <div class="w-full border-b border-dashed border-slate-200"></div>
                <div class="w-full border-b border-slate-200"></div>
              </div>

              <div class="relative z-10 grid grid-cols-6 gap-2 sm:gap-4 items-end h-48 pb-8">
                <?php foreach ($timeSlots as $sl):
                  $isPeak = ($peakVal > 0 && $sl['total'] === $peakVal);
                  $totalPx = $sl['total'] > 0 ? max(16, (int) round(($sl['total'] / $maxSlotTotal) * 120)) : 0;
                  $openPx  = $sl['total'] > 0 ? (int) round(($sl['open'] / $sl['total']) * $totalPx) : 0;
                  $resPx   = max(0, $totalPx - $openPx);
                ?>
                  <div class="flex flex-col items-center justify-end h-full <?= $isPeak ? 'relative -mx-1 sm:-mx-2 px-1 sm:px-2 rounded-xl bg-rose-50/80 border border-rose-200/60 pb-1' : '' ?>">
                    <span class="text-xs <?= $isPeak ? 'font-bold text-rose-700' : 'font-semibold text-on-surface' ?> mb-1.5">
                      <?= (int) $sl['total'] ?>
                    </span>
                    <?php if ($totalPx > 0): ?>
                      <div class="w-7 sm:w-8 flex flex-col rounded-t-md overflow-hidden shadow-xs">
                        <?php if ($openPx > 0): ?>
                          <div class="w-full bg-[#7ca4fe]" style="height: <?= $openPx ?>px;" title="Open: <?= (int) $sl['open'] ?>"></div>
                        <?php endif; ?>
                        <?php if ($resPx > 0): ?>
                          <div class="w-full bg-primary" style="height: <?= $resPx ?>px;" title="Resolved: <?= (int) $sl['resolved'] ?>"></div>
                        <?php endif; ?>
                      </div>
                    <?php else: ?>
                      <div class="w-7 sm:w-8 h-1 rounded bg-slate-200"></div>
                    <?php endif; ?>
                    <span class="text-[11px] <?= $isPeak ? 'font-bold text-rose-700' : 'font-medium text-on-surface-variant' ?> mt-2 whitespace-nowrap">
                      <?= htmlspecialchars($sl['label']) ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Section 2: Breakdown by Cause (100% real DB data) -->
          <?php
            $causeBreakdown = $causeBreakdown ?? [];
            $topCause = !empty($causeBreakdown) ? $causeBreakdown[0]['category_name'] : 'N/A';
            $barColors = ['bg-primary', 'bg-secondary', 'bg-[#7ca4fe]', 'bg-slate-500'];
          ?>
          <div class="pt-4 border-t border-surface-variant/30">
            <div class="flex items-center justify-between mb-3">
              <span class="text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">BREAKDOWN BY CAUSE</span>
              <span class="text-xs text-on-surface-variant">Most common: <strong class="text-on-surface"><?= htmlspecialchars($topCause) ?></strong></span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <?php foreach ($causeBreakdown as $idx => $cause): ?>
                <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-200/60 flex flex-col justify-between">
                  <div class="flex items-center justify-between text-xs mb-2 gap-1">
                    <span class="font-medium text-on-surface truncate" title="<?= htmlspecialchars($cause['category_name']) ?>"><?= htmlspecialchars($cause['category_name']) ?></span>
                    <span class="font-bold text-on-surface shrink-0"><?= (int) $cause['percent'] ?>%</span>
                  </div>
                  <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                    <div class="<?= $barColors[$idx % 4] ?> h-full rounded-full" style="width: <?= (int) $cause['percent'] ?>%;"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

        </div>

        <!-- Right Column: SLA by Department & Feedback Highlight (Khớp Database) -->
        <div class="lg:col-span-5 xl:col-span-4 bg-surface-container-lowest rounded-2xl p-6 border border-surface-variant/30 shadow-sm flex flex-col justify-between">
          
          <!-- SLA by Department (Chỉ hiển thị các phòng ban có thực trong bảng departments) -->
          <div>
            <div class="flex items-start justify-between mb-4">
              <div>
                <h3 class="font-bold text-[17px] text-on-surface">Performance by Department</h3>
                <p class="text-xs text-on-surface-variant mt-0.5">On-time rate (SLA) &amp; average user rating (CSAT)</p>
              </div>
              <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[18px]">account_tree</span>
              </div>
            </div>

            <!-- List of Real Departments in Database -->
            <div class="flex flex-col divide-y divide-surface-variant/20">
              <?php foreach ($departmentsList as $dept):
                $slaVal = $dept['sla'];
                $slaNum = is_numeric(str_replace('%', '', $slaVal)) ? (float) str_replace('%', '', $slaVal) : null;
                $slaColor = $slaNum === null ? 'text-slate-400' : ($slaNum >= 80 ? 'text-emerald-600' : ($slaNum >= 50 ? 'text-amber-600' : 'text-rose-600'));
                $csatVal = $dept['csat'];
              ?>
                <div class="py-3.5 flex items-center justify-between">
                  <div>
                    <h4 class="font-semibold text-body-default text-on-surface"><?= htmlspecialchars($dept['department_name']) ?></h4>
                    <p class="text-[11px] text-on-surface-variant mt-0.5"><?= (int) ($dept['total_tickets'] ?? 0) ?> ticket(s)</p>
                  </div>
                  <div class="flex items-center gap-6 text-right">
                    <div title="Percentage of tickets handled within SLA deadline">
                      <span class="block font-bold text-sm <?= $slaColor ?> leading-tight"><?= htmlspecialchars($slaVal) ?></span>
                      <span class="text-[11px] text-on-surface-variant leading-tight">On-time</span>
                    </div>
                    <div title="Average user satisfaction rating (1-5 stars)">
                      <span class="block font-bold text-sm <?= $csatVal === 'N/A' ? 'text-slate-400' : 'text-amber-500' ?> leading-tight">
                        <?= htmlspecialchars($csatVal) ?><?= $csatVal !== 'N/A' ? ' &#11088;' : '' ?>
                      </span>
                      <span class="text-[11px] text-on-surface-variant leading-tight">Rating</span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Bottom: Latest Feedback Highlight -->
          <div class="mt-6 p-4 rounded-2xl bg-blue-50/70 border border-blue-100/80">
            <div class="flex items-center gap-1.5 mb-1.5">
              <span class="material-symbols-outlined text-amber-600 text-[18px]">reviews</span>
              <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">LATEST FEEDBACK HIGHLIGHT</span>
            </div>
            <?php if (!empty($latestFeedback)): ?>
              <p class="text-xs italic text-slate-700 font-medium leading-relaxed mb-2">
                &ldquo;<?= htmlspecialchars($latestFeedback['comment']) ?>&rdquo;
              </p>
              <div class="text-[11px] text-slate-500 flex items-center flex-wrap gap-1">
                <span class="font-medium text-slate-700"><?= htmlspecialchars($latestFeedback['author']) ?></span>
                <span>&bull;</span>
                <span>Ticket: #<?= htmlspecialchars($latestFeedback['ticket_code']) ?></span>
                <span>&bull;</span>
                <span><?= htmlspecialchars($latestFeedback['location']) ?></span>
                <span>&bull;</span>
                <span class="text-amber-600 font-semibold">Rated <?= htmlspecialchars($latestFeedback['rating']) ?> &#11088;</span>
              </div>
            <?php else: ?>
              <p class="text-xs text-slate-500">No user feedback recorded for this filter yet.</p>
            <?php endif; ?>
          </div>

        </div>

      </div>

    </div>
  </main>
</div>

<style>
  @media print {
    header, aside { display: none !important; }
  }
</style>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
  (function () {
    const btn = document.getElementById('export-menu-btn');
    const menu = document.getElementById('export-menu-dropdown');
    if (btn && menu) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        menu.classList.toggle('hidden');
      });
      document.addEventListener('click', function (e) {
        if (!menu.contains(e.target) && !btn.contains(e.target)) {
          menu.classList.add('hidden');
        }
      });
    }
  })();

  function exportDashboardPDF() {
    document.getElementById('export-menu-dropdown').classList.add('hidden');
    window.print();
  }

  function exportDashboardPNG() {
    const menu = document.getElementById('export-menu-dropdown');
    menu.classList.add('hidden');
    const target = document.getElementById('dashboard-export-area');
    if (typeof html2canvas === 'undefined') {
      alert('PNG export library is still loading. Please try again in a moment.');
      return;
    }
    html2canvas(target, { backgroundColor: '#F1F5F9', scale: 2 }).then(canvas => {
      const link = document.createElement('a');
      link.download = 'campus_helpdesk_dashboard_<?= date('Y-m-d') ?>.png';
      link.href = canvas.toDataURL('image/png');
      link.click();
    });
  }
</script>

<?php
require_once APPROOT . '/app/Views/layouts/manager/footer.php';
?>

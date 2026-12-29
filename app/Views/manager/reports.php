<?php
/**
 * ==============================================================================
 * VIEW: Manager - Reports & Analytics
 * Matches Báo cáo.png with 100% real MySQL data & CSV/PDF/PNG export
 * ==============================================================================
 */
require_once APPROOT . '/app/Views/layouts/manager/header.php';
require_once APPROOT . '/app/Views/layouts/manager/sidebar.php';

$current_range   = $current_range ?? 'all';
$from_date       = $from_date ?? '';
$to_date         = $to_date ?? '';
$summary         = $summary ?? [];
$status_overview = $status_overview ?? [];
$asset_failures  = $asset_failures ?? [];
$detailed_rows   = $detailed_rows ?? [];
$exportQuery     = http_build_query(array_filter([
    'range' => $current_range,
    'from'  => $current_range === 'custom' ? $from_date : null,
    'to'    => $current_range === 'custom' ? $to_date : null,
]));
$exportCsvUrl    = BASE_URL . '/manager/exportDetailedReport?' . $exportQuery;
?>

<div class="pl-64 print:pl-0">
  <main class="relative pt-20 pb-10 px-8 w-full min-h-screen bg-[#F1F5F9] print:bg-white print:pt-4">
    <div id="reports-export-area" class="max-w-[1400px] mx-auto flex flex-col w-full gap-5">

      <!-- Page Header -->
      <div>
        <h1 class="text-2xl font-bold text-[#0B2A5B] tracking-tight">Reports &amp; Analytics</h1>
        <p class="text-sm text-slate-500 mt-0.5">Analyze classroom assets, maintenance activities, SLA compliance, and system performance.</p>
      </div>

      <!-- Filter & Export Bar -->
      <div class="bg-white rounded-2xl border border-slate-200/80 px-5 py-3.5 shadow-xs flex flex-wrap items-center justify-between gap-3 print:hidden">
        <form id="reports-filter-form" method="GET" action="<?= BASE_URL ?>/manager/reports" class="flex flex-wrap items-center gap-3">
          <span class="text-xs font-semibold text-slate-500">Date range:</span>
          <div class="relative inline-flex items-center">
            <span class="material-symbols-outlined absolute left-3 text-slate-400 text-[16px] pointer-events-none">calendar_today</span>
            <select id="rep-range-select" name="range"
                    class="appearance-none pl-9 pr-8 py-2 bg-slate-50 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer focus:outline-none focus:border-[#0B2A5B]">
              <option value="all" <?= $current_range === 'all' ? 'selected' : '' ?>>All Time</option>
              <option value="week" <?= $current_range === 'week' ? 'selected' : '' ?>>Last 7 Days (Week)</option>
              <option value="month" <?= $current_range === 'month' ? 'selected' : '' ?>>Last 30 Days (Month)</option>
              <option value="quarter" <?= $current_range === 'quarter' ? 'selected' : '' ?>>Last 90 Days (Semester)</option>
              <option value="custom" <?= $current_range === 'custom' ? 'selected' : '' ?>>Custom Range...</option>
            </select>
            <span class="material-symbols-outlined absolute right-2.5 text-slate-400 text-[16px] pointer-events-none">expand_more</span>
          </div>

          <!-- Custom Date Inputs (visible only when Custom Range is selected) -->
          <div id="custom-date-inputs" class="<?= $current_range === 'custom' ? 'flex' : 'hidden' ?> flex-wrap items-center gap-2">
            <input type="date" name="from" value="<?= htmlspecialchars($from_date) ?>"
                   class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
            <span class="text-xs text-slate-400">to</span>
            <input type="date" name="to" value="<?= htmlspecialchars($to_date) ?>"
                   class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#0B2A5B] hover:bg-[#071B3D] text-white text-xs font-semibold cursor-pointer transition">
              Apply
            </button>
          </div>
        </form>

        <!-- Multi-format Export Dropdown -->
        <div class="relative" id="rep-export-wrapper">
          <button id="rep-export-btn" type="button"
                  class="inline-flex items-center gap-2 px-4 py-2 bg-[#0B2A5B] hover:bg-[#071B3D] text-white rounded-xl text-xs font-semibold shadow-xs cursor-pointer transition">
            <span class="material-symbols-outlined text-[17px]">download</span>
            <span>Export Report</span>
            <span class="material-symbols-outlined text-[15px]">expand_more</span>
          </button>
          <div id="rep-export-menu" class="hidden absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-lg border border-slate-200/80 py-1.5 z-40">
            <a href="<?= htmlspecialchars($exportCsvUrl) ?>"
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
              <span class="material-symbols-outlined text-[17px] text-emerald-600">table_view</span>
              <span>Detailed CSV (Excel)</span>
            </a>
            <button type="button" onclick="exportReportsPDF()"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition cursor-pointer text-left">
              <span class="material-symbols-outlined text-[17px] text-rose-600">picture_as_pdf</span>
              <span>Export PDF</span>
            </button>
            <button type="button" onclick="exportReportsPNG()"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition cursor-pointer text-left">
              <span class="material-symbols-outlined text-[17px] text-blue-600">image</span>
              <span>Export PNG</span>
            </button>
          </div>
        </div>
      </div>

      <!-- 4 KPI Cards (Matches Báo cáo.png) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Incident Tickets -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Incident Tickets</span>
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#1E4FA3] flex items-center justify-center">
              <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
            </div>
          </div>
          <div class="mt-3 text-3xl font-bold text-[#0B2A5B]"><?= (int) ($summary['total'] ?? 0) ?></div>
          <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span><?= (int) ($summary['pending'] ?? 0) ?> Pending</span>
            <span><?= (int) ($summary['in_progress'] ?? 0) ?> Active</span>
            <span class="font-semibold text-slate-800"><?= (int) ($summary['done'] ?? 0) ?> Done</span>
          </div>
        </div>

        <!-- Card 2: SLA Compliance Rate -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">On-Time Rate (SLA)</span>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
              <span class="material-symbols-outlined text-[18px]">verified_user</span>
            </div>
          </div>
          <?php $slaVal = $summary['sla_rate'] ?? null; ?>
          <div class="mt-3 text-3xl font-bold <?= $slaVal === null ? 'text-slate-400' : 'text-[#0B2A5B]' ?>">
            <?= $slaVal === null ? 'N/A' : htmlspecialchars((string) $slaVal) . '%' ?>
          </div>
          <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span><?= (int) ($summary['on_time'] ?? 0) ?>/<?= (int) ($summary['total_assigned'] ?? 0) ?> within SLA</span>
            <span class="material-symbols-outlined text-[16px] text-emerald-600">check_circle</span>
          </div>
        </div>

        <!-- Card 3: CSAT Satisfaction -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">User Rating (CSAT)</span>
            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center">
              <span class="material-symbols-outlined text-[18px]">star</span>
            </div>
          </div>
          <div class="mt-3 flex items-baseline gap-1.5">
            <span class="text-3xl font-bold text-[#0B2A5B]"><?= number_format((float) ($summary['csat_avg'] ?? 0), 1) ?></span>
            <span class="text-sm text-slate-400">/ 5.0</span>
          </div>
          <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span><?= (int) ($summary['survey_count'] ?? 0) ?> survey response(s)</span>
            <span class="font-semibold text-[#1E4FA3]"><?= ($summary['csat_avg'] ?? 0) >= 4 ? 'Positive' : 'Needs Review' ?></span>
          </div>
        </div>

        <!-- Card 4: Overdue & Escalations -->
        <?php $escCount = (int) ($summary['escalations'] ?? 0); ?>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Overdue &amp; Escalations</span>
            <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
              <span class="material-symbols-outlined text-[18px]">warning</span>
            </div>
          </div>
          <div class="mt-3 flex items-center gap-2.5">
            <span class="text-3xl font-bold <?= $escCount > 0 ? 'text-rose-600' : 'text-emerald-600' ?>"><?= $escCount ?> Cases</span>
            <?php if ($escCount > 0): ?>
              <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 text-[11px] font-semibold">Needs attention</span>
            <?php endif; ?>
          </div>
          <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span><?= (int) ($summary['overdue'] ?? 0) ?> overdue &middot; <?= (int) ($summary['rejected'] ?? 0) ?> rejected</span>
          </div>
        </div>
      </div>

      <!-- 2 Analytics Charts Side by Side -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Chart 1: Maintenance Overview (Tickets by Status) -->
        <?php $maxSt = max(1, max(array_values($status_overview) ?: [1])); ?>
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
          <h3 class="text-base font-bold text-[#0B2A5B]">Maintenance Overview</h3>
          <p class="text-xs text-slate-500 mt-0.5">Ticket distribution across workflow stages</p>
          <div class="mt-6 grid grid-cols-6 gap-3 items-end h-44 pt-4">
            <?php foreach ($status_overview as $stLabel => $stCnt):
              $pct = (int) round(($stCnt / $maxSt) * 100);
            ?>
              <div class="flex flex-col items-center justify-end h-full">
                <span class="text-xs font-bold text-slate-700 mb-1.5"><?= (int) $stCnt ?></span>
                <div class="w-8 bg-slate-100 rounded-t-lg h-28 flex items-end overflow-hidden">
                  <div class="w-full bg-[#2563EB] rounded-t-lg transition-all" style="height: <?= $stCnt > 0 ? max(12, $pct) : 0 ?>%;"></div>
                </div>
                <span class="text-[11px] font-medium text-slate-500 mt-2 text-center truncate w-full" title="<?= htmlspecialchars(str_replace('_', ' ', $stLabel)) ?>">
                  <?= htmlspecialchars(str_replace('_', ' ', $stLabel)) ?>
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Chart 2: Asset Failure Analysis -->
        <?php
          $maxFail = 1;
          foreach ($asset_failures as $af) {
              if ((int) $af['cnt'] > $maxFail) $maxFail = (int) $af['cnt'];
          }
        ?>
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
          <h3 class="text-base font-bold text-[#0B2A5B]">Asset Failure Analysis</h3>
          <p class="text-xs text-slate-500 mt-0.5">Most frequently reported equipment and categories</p>
          <?php if (empty($asset_failures)): ?>
            <div class="h-44 flex items-center justify-center text-xs text-slate-400">No incident data for this period.</div>
          <?php else: ?>
            <div class="mt-6 space-y-3.5">
              <?php foreach ($asset_failures as $af):
                $pct = (int) round(((int) $af['cnt'] / $maxFail) * 100);
              ?>
                <div>
                  <div class="flex items-center justify-between text-xs mb-1">
                    <span class="font-medium text-slate-700 truncate pr-2"><?= htmlspecialchars($af['label']) ?></span>
                    <span class="font-bold text-[#0B2A5B] shrink-0"><?= (int) $af['cnt'] ?> incident(s)</span>
                  </div>
                  <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-[#2563EB] rounded-full" style="width: <?= $pct ?>%;"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Detailed Ticket Audit Table -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between">
          <div>
            <h3 class="text-base font-bold text-[#0B2A5B]">Detailed Maintenance Log</h3>
            <p class="text-xs text-slate-500 mt-0.5">Complete audit trail of tickets included in this report</p>
          </div>
          <span class="text-xs font-semibold text-slate-500"><?= count($detailed_rows) ?> record(s)</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-[#0B2A5B] text-white/95 text-[11px] uppercase tracking-wider font-bold divide-x divide-white/15">
                <th class="py-3 px-5">Ticket</th>
                <th class="py-3 px-4">Location</th>
                <th class="py-3 px-4">Technician</th>
                <th class="py-3 px-4 text-center">Priority</th>
                <th class="py-3 px-4 text-center">Status</th>
                <th class="py-3 px-4 text-center">SLA Deadline</th>
                <th class="py-3 px-4 text-center">Rating</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
              <?php if (empty($detailed_rows)): ?>
                <tr><td colspan="7" class="py-10 text-center text-slate-400">No tickets found for this date range.</td></tr>
              <?php else: ?>
                <?php foreach ($detailed_rows as $row): ?>
                  <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3.5 px-5">
                      <div class="font-semibold text-slate-900"><?= htmlspecialchars($row['title']) ?></div>
                      <div class="text-[11px] text-slate-500 mt-0.5">
                        <span class="font-mono font-semibold text-[#1E4FA3]">#<?= htmlspecialchars($row['ticket_code']) ?></span>
                        &middot; <?= htmlspecialchars($row['category_name']) ?>
                      </div>
                    </td>
                    <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap">Room <?= htmlspecialchars($row['room_number']) ?> (<?= htmlspecialchars($row['building']) ?>)</td>
                    <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap"><?= htmlspecialchars($row['technician_name'] ?? 'Unassigned') ?></td>
                    <td class="py-3.5 px-4 text-center font-semibold text-slate-700"><?= htmlspecialchars($row['priority']) ?></td>
                    <td class="py-3.5 px-4 text-center">
                      <span class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">
                        <?= htmlspecialchars(str_replace('_', ' ', $row['status'])) ?>
                      </span>
                    </td>
                    <td class="py-3.5 px-4 text-center text-slate-600 whitespace-nowrap">
                      <?= !empty($row['sla_deadline']) ? date('d M Y, H:i', strtotime($row['sla_deadline'])) : '—' ?>
                    </td>
                    <td class="py-3.5 px-4 text-center font-semibold text-amber-600 whitespace-nowrap">
                      <?= $row['rating_stars'] !== null ? htmlspecialchars($row['rating_stars']) . ' ★' : '<span class="text-slate-400 font-normal">—</span>' ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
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
    const rangeSelect = document.getElementById('rep-range-select');
    const customBox   = document.getElementById('custom-date-inputs');
    const filterForm  = document.getElementById('reports-filter-form');

    if (rangeSelect && customBox && filterForm) {
      rangeSelect.addEventListener('change', function () {
        if (this.value === 'custom') {
          customBox.classList.remove('hidden');
          customBox.classList.add('flex');
        } else {
          customBox.classList.add('hidden');
          customBox.classList.remove('flex');
          filterForm.submit();
        }
      });
    }

    const btn = document.getElementById('rep-export-btn');
    const menu = document.getElementById('rep-export-menu');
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

  function exportReportsPDF() {
    document.getElementById('rep-export-menu').classList.add('hidden');
    window.print();
  }

  function exportReportsPNG() {
    document.getElementById('rep-export-menu').classList.add('hidden');
    const target = document.getElementById('reports-export-area');
    if (typeof html2canvas === 'undefined') {
      alert('PNG export library is still loading. Please try again.');
      return;
    }
    html2canvas(target, { backgroundColor: '#F1F5F9', scale: 2 }).then(canvas => {
      const link = document.createElement('a');
      link.download = 'campus_helpdesk_reports_<?= date('Y-m-d') ?>.png';
      link.href = canvas.toDataURL('image/png');
      link.click();
    });
  }
</script>

<?php
require_once APPROOT . '/app/Views/layouts/manager/footer.php';
?>

<?php
/**
 * ==============================================================================
 * VIEW: Manager - Tickets & Assignment
 * Matches 3-tab UI (Pending / Active / Rejected) + Approve & Reject modals
 * ==============================================================================
 */
require_once APPROOT . '/app/Views/layouts/manager/header.php';
require_once APPROOT . '/app/Views/layouts/manager/sidebar.php';

$active_tab      = $active_tab ?? 'pending';
$tab_counts      = $tab_counts ?? ['pending' => 0, 'active' => 0, 'rejected' => 0];
$tickets         = $tickets ?? [];
$technicians     = $technicians ?? [];
$buildings       = $buildings ?? [];
$search          = $search ?? '';
$filter_priority = $filter_priority ?? '';
$filter_building = $filter_building ?? '';
$filter_status   = $filter_status ?? '';
$filter_deadline = $filter_deadline ?? '';

$priorityMap = [
    'Critical' => ['label' => 'Critical', 'text' => 'text-rose-600',  'icon' => 'keyboard_double_arrow_up'],
    'High'     => ['label' => 'High',     'text' => 'text-orange-600','icon' => 'keyboard_arrow_up'],
    'Medium'   => ['label' => 'Medium',   'text' => 'text-amber-600', 'icon' => 'drag_handle'],
    'Low'      => ['label' => 'Low',      'text' => 'text-slate-500', 'icon' => 'keyboard_arrow_down'],
];

$statusMap = [
    'Pending'     => 'bg-slate-100 text-slate-700',
    'Assigned'    => 'bg-indigo-50 text-indigo-700',
    'Received'    => 'bg-sky-50 text-sky-700',
    'In_Progress' => 'bg-blue-50 text-blue-700',
    'Completed'   => 'bg-emerald-50 text-emerald-700',
    'Closed'      => 'bg-rose-50 text-rose-700',
];
?>

<div class="pl-64">
  <main class="relative pt-24 pb-12 px-8 w-full min-h-screen bg-[#F1F5F9]">
    <div class="max-w-[1400px] mx-auto flex flex-col w-full gap-5">

      <!-- Flash Messages -->
      <?php if (!empty($flash_success)): ?>
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px]">check_circle</span>
          <span><?= htmlspecialchars($flash_success) ?></span>
        </div>
      <?php endif; ?>
      <?php if (!empty($flash_error)): ?>
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px]">error</span>
          <span><?= htmlspecialchars($flash_error) ?></span>
        </div>
      <?php endif; ?>

      <!-- Main Card Container -->
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/50 shadow-sm overflow-hidden">

        <!-- Top Underline Tabs -->
        <div class="px-6 pt-3 border-b border-slate-200 flex items-center gap-6 overflow-x-auto">
          <?php
            $tabs = [
              'pending'  => ['label' => 'Pending Tickets',  'count' => $tab_counts['pending']],
              'active'   => ['label' => 'Active Tasks',     'count' => $tab_counts['active']],
              'rejected' => ['label' => 'Rejected Tickets', 'count' => $tab_counts['rejected']],
            ];
            foreach ($tabs as $tKey => $tInfo):
              $isActive = ($active_tab === $tKey);
          ?>
            <a href="<?= BASE_URL ?>/manager/tickets?tab=<?= $tKey ?>"
               class="inline-flex items-center gap-2 pb-3.5 pt-2 text-sm font-semibold border-b-2 transition whitespace-nowrap <?= $isActive ? 'border-[#0B2A5B] text-[#0B2A5B]' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
              <span><?= $tInfo['label'] ?></span>
              <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $isActive ? 'bg-blue-100 text-[#0B2A5B]' : 'bg-slate-100 text-slate-600' ?>">
                <?= (int) $tInfo['count'] ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>

        <!-- Filter Bar -->
        <div class="px-6 py-4 border-b border-slate-200/80">

          <!-- Filter Row -->
          <form method="GET" action="<?= BASE_URL ?>/manager/tickets" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab) ?>">

            <div class="relative flex-1 min-w-[220px]">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]">search</span>
              <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search ..."
                     class="w-full pl-9 pr-3 py-2 rounded-xl bg-white border border-slate-200 text-sm text-slate-800 focus:outline-none focus:border-[#0B2A5B]">
            </div>

            <select name="priority" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
              <option value="">Priority</option>
              <?php foreach (['Critical', 'High', 'Medium', 'Low'] as $p): ?>
                <option value="<?= $p ?>" <?= ($filter_priority === $p) ? 'selected' : '' ?>><?= $priorityMap[$p]['label'] ?></option>
              <?php endforeach; ?>
            </select>

            <?php if ($active_tab === 'active'): ?>
              <select name="status" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
                <option value="">Status</option>
                <?php foreach (['Assigned', 'Received', 'In_Progress', 'Completed'] as $st): ?>
                  <option value="<?= $st ?>" <?= ($filter_status === $st) ? 'selected' : '' ?>><?= str_replace('_', ' ', $st) ?></option>
                <?php endforeach; ?>
              </select>

              <select name="deadline" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
                <option value="">Deadline</option>
                <option value="ontime" <?= ($filter_deadline === 'ontime') ? 'selected' : '' ?>>On time</option>
                <option value="overdue" <?= ($filter_deadline === 'overdue') ? 'selected' : '' ?>>Overdue</option>
              </select>
            <?php else: ?>
              <select name="building" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
                <option value="">Building / Area</option>
                <?php foreach ($buildings as $b): ?>
                  <option value="<?= htmlspecialchars($b) ?>" <?= ($filter_building === $b) ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>

            <button type="submit" title="Apply Filter"
                    class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
              <span class="material-symbols-outlined text-[20px]">filter_alt</span>
            </button>

            <?php if ($search !== '' || $filter_priority !== '' || $filter_building !== '' || $filter_status !== '' || $filter_deadline !== ''): ?>
              <a href="<?= BASE_URL ?>/manager/tickets?tab=<?= urlencode($active_tab) ?>" class="text-xs font-semibold text-slate-500 hover:text-[#0B2A5B]">Reset</a>
            <?php endif; ?>
          </form>
        </div>

        <!-- Data Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-[#0B2A5B] text-[11px] uppercase tracking-wider text-white/95 font-bold bg-[#0B2A5B] divide-x divide-white/15">
                <th class="py-3.5 px-6">Ticket</th>
                <?php if ($active_tab === 'pending'): ?>
                  <th class="py-3.5 px-5">Location</th>
                  <th class="py-3.5 px-5 text-center">Priority</th>
                  <th class="py-3.5 px-5 text-center">Reported</th>
                  <th class="py-3.5 px-6 text-center">Actions</th>
                <?php elseif ($active_tab === 'active'): ?>
                  <th class="py-3.5 px-5 text-center">Priority</th>
                  <th class="py-3.5 px-5">Technician</th>
                  <th class="py-3.5 px-5 text-center">Deadline</th>
                  <th class="py-3.5 px-5 text-center">Status</th>
                  <th class="py-3.5 px-5 text-center">Assigned Day</th>
                  <th class="py-3.5 px-6 text-center">Actions</th>
                <?php else: ?>
                  <th class="py-3.5 px-5">Location</th>
                  <th class="py-3.5 px-5">Reported By</th>
                  <th class="py-3.5 px-5 text-center">Rejected</th>
                  <th class="py-3.5 px-6 text-center">Actions</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
              <?php if (empty($tickets)): ?>
                <tr>
                  <td colspan="8" class="py-12 text-center text-slate-400">No tickets found in this tab.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($tickets as $t): ?>
                  <?php
                    $pInfo = $priorityMap[$t['priority']] ?? $priorityMap['Medium'];
                    $stCls = $statusMap[$t['status']] ?? $statusMap['Pending'];
                    $isOverdue = (!empty($t['sla_deadline']) && strtotime($t['sla_deadline']) < time() && !in_array($t['status'], ['Completed', 'Closed'], true));
                    $jsonTicket = htmlspecialchars(json_encode($t, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                  ?>
                  <tr class="hover:bg-slate-50/80 transition align-middle">
                    <!-- Merged Ticket Column (Title + #Code · Category) -->
                    <td class="py-4 px-6 max-w-[360px]">
                      <div class="font-semibold text-slate-900 truncate" title="<?= htmlspecialchars($t['title']) ?>">
                        <?= htmlspecialchars($t['title']) ?>
                      </div>
                      <div class="flex items-center gap-1.5 text-xs text-slate-500 mt-0.5 truncate">
                        <span class="font-mono font-semibold text-[#1E4FA3]">#<?= htmlspecialchars($t['ticket_code']) ?></span>
                        <span class="text-slate-300">&bull;</span>
                        <?php if ($active_tab === 'active'): ?>
                          <span class="truncate">Room <?= htmlspecialchars($t['room_number']) ?></span>
                        <?php else: ?>
                          <span class="truncate"><?= htmlspecialchars($t['category_name']) ?></span>
                        <?php endif; ?>
                      </div>
                    </td>

                    <?php if ($active_tab === 'pending'): ?>
                      <!-- Classroom -->
                      <td class="py-4 px-5 whitespace-nowrap">
                        <div class="font-medium text-slate-800">Room <?= htmlspecialchars($t['room_number']) ?></div>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($t['building']) ?> &middot; Floor <?= (int) $t['floor'] ?></div>
                      </td>

                      <!-- Priority (Jira-style arrow icon + text) -->
                      <td class="py-4 px-5 whitespace-nowrap text-center">
                        <span class="inline-flex items-center justify-center gap-1 text-xs font-semibold <?= $pInfo['text'] ?>">
                          <span class="material-symbols-outlined text-[16px]"><?= $pInfo['icon'] ?></span>
                          <?= $pInfo['label'] ?>
                        </span>
                      </td>

                      <!-- Reported Day -->
                      <td class="py-4 px-5 whitespace-nowrap text-center">
                        <div class="text-sm text-slate-700"><?= date('d M Y', strtotime($t['created_at'])) ?></div>
                        <div class="text-xs text-slate-400"><?= date('H:i', strtotime($t['created_at'])) ?></div>
                      </td>

                      <!-- Actions: Approve & Reject -->
                      <td class="py-4 px-5 text-center whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                          <button type="button" onclick="openApproveModal(<?= $jsonTicket ?>, 'pending')"
                                  class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">check</span>
                            <span>Approve</span>
                          </button>
                          <button type="button" onclick="openRejectModal(<?= $jsonTicket ?>)"
                                  class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">close</span>
                            <span>Reject</span>
                          </button>
                        </div>
                      </td>

                    <?php elseif ($active_tab === 'active'): ?>
                      <!-- Priority (Jira-style arrow icon + text) -->
                      <td class="py-4 px-5 whitespace-nowrap text-center">
                        <span class="inline-flex items-center justify-center gap-1 text-xs font-semibold <?= $pInfo['text'] ?>">
                          <span class="material-symbols-outlined text-[16px]"><?= $pInfo['icon'] ?></span>
                          <?= $pInfo['label'] ?>
                        </span>
                      </td>

                      <!-- Assigned Technician -->
                      <td class="py-4 px-5 whitespace-nowrap">
                        <div class="font-medium text-slate-800"><?= htmlspecialchars($t['technician_name'] ?? 'Unassigned') ?></div>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($t['technician_dept'] ?? $t['department_name']) ?></div>
                      </td>

                      <!-- Deadline (compact Overdue / On time only, full timestamp on hover) -->
                      <td class="py-4 px-5 whitespace-nowrap text-center">
                        <?php if ($isOverdue): ?>
                          <span class="inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-rose-600" title="SLA: <?= htmlspecialchars($t['sla_deadline']) ?>">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Overdue
                          </span>
                        <?php else: ?>
                          <span class="inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-emerald-600" title="SLA: <?= htmlspecialchars($t['sla_deadline'] ?? 'N/A') ?>">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>On time
                          </span>
                        <?php endif; ?>
                      </td>

                      <!-- Status -->
                      <td class="py-4 px-5 whitespace-nowrap text-center">
                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold <?= $stCls ?>">
                          <?= htmlspecialchars(str_replace('_', ' ', $t['status'])) ?>
                        </span>
                      </td>

                      <!-- Assigned Day -->
                      <td class="py-4 px-5 whitespace-nowrap text-center">
                        <?php $aDate = $t['assigned_at'] ?? $t['updated_at']; ?>
                        <div class="text-sm text-slate-700"><?= date('d M Y', strtotime($aDate)) ?></div>
                        <div class="text-xs text-slate-400"><?= date('H:i', strtotime($aDate)) ?></div>
                      </td>

                      <!-- Actions: View & Reassign -->
                      <td class="py-4 px-6 text-center whitespace-nowrap">
                        <div class="inline-flex items-center gap-1">
                          <button type="button" onclick="openDetailModal(<?= $jsonTicket ?>)" title="View Details"
                                  class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center cursor-pointer transition">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                          </button>
                          <?php if (!in_array($t['status'], ['Completed', 'Closed'], true)): ?>
                            <button type="button" onclick="openApproveModal(<?= $jsonTicket ?>, 'active')" title="Reassign / Extend SLA"
                                    class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center cursor-pointer transition">
                              <span class="material-symbols-outlined text-[18px]">swap_horiz</span>
                            </button>
                          <?php endif; ?>
                        </div>
                      </td>

                    <?php else: ?>
                      <!-- Rejected Tab -->
                      <td class="py-4 px-5 whitespace-nowrap">
                        <div class="font-medium text-slate-800">Room <?= htmlspecialchars($t['room_number']) ?></div>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($t['building']) ?> &middot; Floor <?= (int) $t['floor'] ?></div>
                      </td>

                      <td class="py-4 px-5 whitespace-nowrap">
                        <div class="font-medium text-slate-800"><?= htmlspecialchars($t['creator_name']) ?></div>
                        <div class="text-xs text-slate-400"><?= htmlspecialchars($t['creator_role']) ?></div>
                      </td>

                      <td class="py-4 px-5 whitespace-nowrap text-center">
                        <?php $rDate = $t['closed_at'] ?? $t['updated_at']; ?>
                        <div class="text-sm text-slate-700"><?= date('d M Y', strtotime($rDate)) ?></div>
                        <div class="text-xs text-slate-400"><?= date('H:i', strtotime($rDate)) ?></div>
                      </td>

                      <td class="py-4 px-5 text-center whitespace-nowrap">
                        <button type="button" onclick="openDetailModal(<?= $jsonTicket ?>)" title="View Details"
                                class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center cursor-pointer transition">
                          <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Table Footer & Pagination (10 per page) -->
        <?php
          $shownCount    = count($tickets);
          $totalFiltered = (int) ($total_filtered ?? $shownCount);
          $currentPage   = (int) ($current_page ?? 1);
          $totalPages    = (int) ($total_pages ?? 1);
          $startIdx      = $shownCount > 0 ? (($currentPage - 1) * 10 + 1) : 0;
          $endIdx        = $shownCount > 0 ? ($startIdx + $shownCount - 1) : 0;
          $queryBase     = $_GET;
        ?>
        <div class="px-6 py-3.5 border-t border-slate-200/80 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
          <span>
            <?php if ($shownCount > 0): ?>
              Showing <?= $startIdx ?>-<?= $endIdx ?> of <?= $totalFiltered ?> requests
            <?php else: ?>
              Showing 0 of 0 requests
            <?php endif; ?>
          </span>

          <?php if ($totalPages > 1): ?>
            <div class="flex items-center gap-1">
              <?php
                $prevQuery = http_build_query(array_merge($queryBase, ['page' => max(1, $currentPage - 1)]));
                $nextQuery = http_build_query(array_merge($queryBase, ['page' => min($totalPages, $currentPage + 1)]));
              ?>
              <a href="<?= BASE_URL ?>/manager/tickets?<?= htmlspecialchars($prevQuery) ?>"
                 class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 transition <?= $currentPage <= 1 ? 'pointer-events-none opacity-40' : '' ?>">
                &lsaquo;
              </a>
              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php $pQuery = http_build_query(array_merge($queryBase, ['page' => $p])); ?>
                <a href="<?= BASE_URL ?>/manager/tickets?<?= htmlspecialchars($pQuery) ?>"
                   class="px-2.5 py-1 rounded-lg border text-xs font-semibold transition <?= $p === $currentPage ? 'bg-[#0B2A5B] text-white border-[#0B2A5B]' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100' ?>">
                  <?= $p ?>
                </a>
              <?php endfor; ?>
              <a href="<?= BASE_URL ?>/manager/tickets?<?= htmlspecialchars($nextQuery) ?>"
                 class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 transition <?= $currentPage >= $totalPages ? 'pointer-events-none opacity-40' : '' ?>">
                &rsaquo;
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </main>
</div>

<!-- MODAL 1: Approve & Assign -->
<div id="approve-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/80 w-full max-w-xl overflow-hidden">
    <!-- Modal Header -->
    <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between bg-white">
      <div>
        <div class="flex items-center gap-2">
          <h2 id="approve-modal-title" class="text-lg font-bold text-[#0B2A5B]">Approve &amp; Assign</h2>
          <span id="ap-code-badge" class="px-2 py-0.5 rounded-md bg-blue-50 text-[#1E4FA3] font-mono text-xs font-bold"></span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Review request details, select a technician, and confirm SLA deadline.</p>
      </div>
      <button type="button" onclick="closeModal('approve-modal')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer transition">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <form id="approve-form" method="POST" action="<?= BASE_URL ?>/manager/approveTicket">
      <input type="hidden" name="ticket_id" id="ap-ticket-id">
      <input type="hidden" name="return_tab" id="ap-return-tab" value="pending">

      <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
        <!-- Request Summary Card -->
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3 text-sm">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Equipment / Issue</div>
              <div id="ap-title" class="font-semibold text-slate-900 mt-0.5"></div>
            </div>
            <div>
              <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Location</div>
              <div id="ap-room" class="font-semibold text-slate-900 mt-0.5"></div>
            </div>
            <div>
              <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Priority</div>
              <div id="ap-priority" class="mt-0.5"></div>
            </div>
            <div>
              <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Current Status</div>
              <div id="ap-status" class="font-semibold text-slate-700 mt-0.5 text-xs"></div>
            </div>
          </div>
          <div class="pt-2.5 border-t border-slate-200/70">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Description</div>
            <div id="ap-desc" class="text-xs text-slate-600 mt-1 leading-relaxed"></div>
          </div>
        </div>

        <!-- Suggested Technicians -->
        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-2">Suggested Technicians</div>
          <div id="suggested-techs" class="grid grid-cols-1 sm:grid-cols-2 gap-2"></div>
        </div>

        <!-- Manual Select Technician + SLA Deadline (2-column grid) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5" for="ap-tech-select">Assign Technician *</label>
            <select id="ap-tech-select" name="technician_id" required
                    class="w-full px-3 py-2.5 rounded-xl bg-white border border-slate-300 text-sm text-slate-800 focus:outline-none focus:border-[#0B2A5B] focus:ring-2 focus:ring-[#0B2A5B]/10">
              <option value="">Select technician...</option>
              <?php foreach ($technicians as $tech): ?>
                <option value="<?= (int) $tech['user_id'] ?>">
                  <?= htmlspecialchars($tech['full_name']) ?> (<?= (int) $tech['active_tasks'] ?> active)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5" for="ap-deadline">SLA Deadline *</label>
            <input type="datetime-local" id="ap-deadline" name="sla_deadline" required
                   class="w-full px-3 py-2.5 rounded-xl bg-white border border-slate-300 text-sm text-slate-800 focus:outline-none focus:border-[#0B2A5B] focus:ring-2 focus:ring-[#0B2A5B]/10">
          </div>
        </div>
        <p id="ap-sla-hint" class="text-xs text-slate-500 -mt-3 flex items-center gap-1"></p>
      </div>

      <!-- Modal Footer -->
      <div class="px-6 py-4 bg-slate-50 border-t border-slate-200/80 flex items-center justify-end gap-2.5">
        <button type="button" onclick="closeModal('approve-modal')" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-sm font-semibold text-slate-700 cursor-pointer transition">Cancel</button>
        <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer shadow-xs transition">
          <span class="material-symbols-outlined text-[18px]">check_circle</span>
          <span>Confirm Approve</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL 2: Reject Report -->
<div id="reject-modal" class="hidden fixed inset-0 z-50 bg-black/45 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-7 relative">
    <h2 class="text-2xl font-extrabold text-[#0B2A5B]">Reject Report</h2>
    <p class="text-sm text-slate-500 mt-1">Provide a reason for rejecting this maintenance report.</p>

    <div class="mt-5 p-4 rounded-2xl bg-[#EBF6FF] grid grid-cols-2 gap-3 text-sm">
      <div>
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Equipment</div>
        <div id="rj-title" class="font-semibold text-slate-900 mt-0.5"></div>
      </div>
      <div>
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Room</div>
        <div id="rj-room" class="font-semibold text-slate-900 mt-0.5"></div>
      </div>
      <div>
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Reporter</div>
        <div id="rj-reporter" class="font-semibold text-slate-900 mt-0.5"></div>
      </div>
      <div>
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Request ID</div>
        <div id="rj-code" class="font-mono font-bold text-[#0B2A5B] mt-0.5"></div>
      </div>
    </div>

    <form id="reject-form" method="POST" action="<?= BASE_URL ?>/manager/rejectTicket" class="mt-5 space-y-4">
      <input type="hidden" name="ticket_id" id="rj-ticket-id">
      <div>
        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5" for="rj-reason">Reason for Rejection *</label>
        <textarea id="rj-reason" name="rejection_reason" rows="4" required placeholder="Please provide a reason for rejection..."
                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:border-[#B80000]"></textarea>
      </div>

      <div class="pt-2 flex items-center justify-end gap-3">
        <button type="button" onclick="closeModal('reject-modal')" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#B80000] hover:bg-[#960000] text-white text-sm font-bold cursor-pointer shadow-sm">Confirm Reject</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL 3: View Ticket Detail -->
<div id="detail-modal" class="hidden fixed inset-0 z-50 bg-black/45 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-7 relative">
    <div class="flex items-center justify-between">
      <h2 id="dt-code" class="text-xl font-extrabold text-[#0B2A5B] font-mono"></h2>
      <button type="button" onclick="closeModal('detail-modal')" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100 cursor-pointer">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>
    <div id="dt-title" class="text-base font-bold text-slate-900 mt-2"></div>
    <div class="mt-4 p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2 text-sm text-slate-700">
      <div><span class="font-semibold">Room:</span> <span id="dt-room"></span></div>
      <div><span class="font-semibold">Reporter:</span> <span id="dt-reporter"></span></div>
      <div><span class="font-semibold">Technician:</span> <span id="dt-tech"></span></div>
      <div><span class="font-semibold">SLA Deadline:</span> <span id="dt-sla"></span></div>
      <div><span class="font-semibold">Status:</span> <span id="dt-status"></span></div>
      <div><span class="font-semibold">Description:</span> <p id="dt-desc" class="mt-1 text-slate-600"></p></div>
    </div>
    <div class="mt-5 flex justify-end">
      <button type="button" onclick="closeModal('detail-modal')" class="px-5 py-2 rounded-xl bg-[#0B2A5B] text-white text-sm font-semibold cursor-pointer">Close</button>
    </div>
  </div>
</div>

<script>
  const ALL_TECHS = <?= json_encode($technicians, JSON_UNESCAPED_UNICODE) ?>;

  function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
  }

  function toDatetimeLocal(date) {
    const pad = n => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
  }

  function openApproveModal(t, returnTab) {
    document.getElementById('approve-modal-title').textContent = returnTab === 'active' ? 'Reassign / Extend SLA' : 'Approve & Assign';
    document.getElementById('ap-code-badge').textContent = '#' + t.ticket_code;
    document.getElementById('ap-ticket-id').value = t.ticket_id;
    document.getElementById('ap-return-tab').value = returnTab;
    document.getElementById('ap-title').textContent = t.title;
    document.getElementById('ap-room').textContent = `Room ${t.room_number} (${t.building})`;

    const pColors = {
      Critical: 'text-rose-600 bg-rose-50 border-rose-200',
      High:     'text-orange-600 bg-orange-50 border-orange-200',
      Medium:   'text-amber-600 bg-amber-50 border-amber-200',
      Low:      'text-slate-600 bg-slate-100 border-slate-200'
    };
    const pCls = pColors[t.priority] || pColors.Medium;
    document.getElementById('ap-priority').innerHTML = `<span class="inline-flex px-2 py-0.5 rounded-md text-xs font-semibold border ${pCls}">${t.priority}</span>`;
    document.getElementById('ap-status').textContent = (t.status || 'Pending').replace('_', ' ');
    document.getElementById('ap-desc').textContent = t.description || 'No description provided.';

    // Auto-calculate suggested SLA deadline
    const mins = parseInt(t.sla_resolution_minutes || 1440, 10);
    const suggested = new Date(Date.now() + mins * 60000);
    document.getElementById('ap-deadline').value = toDatetimeLocal(suggested);
    const hours = (mins / 60).toFixed(mins % 60 === 0 ? 0 : 1);
    document.getElementById('ap-sla-hint').innerHTML = `<span class="material-symbols-outlined text-[14px] text-slate-400">info</span> Suggested SLA: <strong>${hours}h</strong> (${mins} mins) for ${t.category_name}.`;

    // Render Suggested Technicians (same department) as clickable mini cards
    const box = document.getElementById('suggested-techs');
    const matched = ALL_TECHS.filter(tech => String(tech.department_id) === String(t.department_id));
    if (matched.length === 0) {
      box.innerHTML = '<span class="text-xs text-slate-500 col-span-2">No department-specific technicians found. Select manually below.</span>';
    } else {
      box.innerHTML = matched.map(tech => {
        const parts = tech.full_name.trim().split(/\s+/);
        const init = (parts.length >= 2 ? parts[0][0] + parts[parts.length - 1][0] : tech.full_name.slice(0, 2)).toUpperCase();
        return `<button type="button" data-tech-id="${tech.user_id}" onclick="selectTech(${tech.user_id})"
                 class="suggested-tech-card flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 bg-white hover:border-[#0B2A5B] hover:bg-blue-50/40 text-left cursor-pointer transition">
           <div class="w-8 h-8 rounded-full bg-blue-100 text-[#0B2A5B] text-xs font-bold flex items-center justify-center shrink-0">${init}</div>
           <div class="min-w-0 flex-1">
             <div class="text-xs font-semibold text-slate-900 truncate">${tech.full_name}</div>
             <div class="text-[11px] text-slate-500">${tech.active_tasks} active task(s)</div>
           </div>
         </button>`;
      }).join('');
    }

    document.getElementById('ap-tech-select').value = t.technician_id || '';
    highlightSelectedTech(t.technician_id || '');
    document.getElementById('approve-modal').classList.remove('hidden');
  }

  function highlightSelectedTech(id) {
    document.querySelectorAll('.suggested-tech-card').forEach(btn => {
      const isMatch = String(btn.getAttribute('data-tech-id')) === String(id);
      btn.classList.toggle('border-[#0B2A5B]', isMatch);
      btn.classList.toggle('bg-blue-50/70', isMatch);
      btn.classList.toggle('ring-2', isMatch);
      btn.classList.toggle('ring-[#0B2A5B]/20', isMatch);
    });
  }

  function selectTech(id) {
    document.getElementById('ap-tech-select').value = id;
    highlightSelectedTech(id);
  }

  document.getElementById('ap-tech-select').addEventListener('change', function () {
    highlightSelectedTech(this.value);
  });

  function openRejectModal(t) {
    document.getElementById('rj-ticket-id').value = t.ticket_id;
    document.getElementById('rj-title').textContent = t.title;
    document.getElementById('rj-room').textContent = 'Room ' + t.room_number;
    document.getElementById('rj-reporter').textContent = t.creator_name || 'User';
    document.getElementById('rj-code').textContent = '#' + t.ticket_code;
    document.getElementById('rj-reason').value = '';
    document.getElementById('reject-modal').classList.remove('hidden');
  }

  function openDetailModal(t) {
    document.getElementById('dt-code').textContent = '#' + t.ticket_code;
    document.getElementById('dt-title').textContent = t.title;
    document.getElementById('dt-room').textContent = `Room ${t.room_number} (${t.building}, Floor ${t.floor})`;
    document.getElementById('dt-reporter').textContent = `${t.creator_name} (${t.creator_role})`;
    document.getElementById('dt-tech').textContent = t.technician_name || 'Unassigned';
    document.getElementById('dt-sla').textContent = t.sla_deadline || 'N/A';
    document.getElementById('dt-status').textContent = (t.status || '').replace('_', ' ');
    document.getElementById('dt-desc').textContent = t.description || '';
    document.getElementById('detail-modal').classList.remove('hidden');
  }

  // Frontend validation
  document.getElementById('approve-form').addEventListener('submit', function (e) {
    const dl = new Date(document.getElementById('ap-deadline').value);
    if (isNaN(dl.getTime()) || dl.getTime() <= Date.now()) {
      e.preventDefault();
      alert('SLA Deadline phải lớn hơn thời điểm hiện tại.');
    }
  });
</script>

<?php
require_once APPROOT . '/app/Views/layouts/manager/footer.php';
?>

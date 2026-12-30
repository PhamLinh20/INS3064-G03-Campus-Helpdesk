<?php
/**
 * ==============================================================================
 * VIEW: Technician - Assigned Tasks Queue (FR-T01, FR-T02)
 * URL: /technician/tasks
 * ==============================================================================
 */
$page_title         = $page_title ?? 'Assigned Tasks - Campus Helpdesk';
$breadcrumb_current = $breadcrumb_current ?? 'Assigned Tasks';
$current_nav        = 'tasks';

require_once APPROOT . '/app/Views/layouts/technician/header.php';
require_once APPROOT . '/app/Views/layouts/technician/sidebar.php';

$active_tab      = $active_tab ?? 'active';
$tab_counts      = $tab_counts ?? ['active' => 0, 'completed' => 0, 'rejected' => 0, 'all' => 0];
$stats           = $stats ?? ['active' => 0, 'pending_accept' => 0, 'in_progress' => 0, 'completed' => 0, 'overdue' => 0];
$tasks           = $tasks ?? [];
$buildings       = $buildings ?? [];
$total_filtered  = (int) ($total_filtered ?? count($tasks));
$current_page    = (int) ($current_page ?? 1);
$total_pages     = (int) ($total_pages ?? 1);
$search          = $search ?? '';
$filter_priority = $filter_priority ?? '';
$filter_status   = $filter_status ?? '';
$filter_deadline = $filter_deadline ?? '';
$filter_building = $filter_building ?? '';
$csrf_token      = $csrf_token ?? '';

$priorityMap = [
    'Critical' => ['bg' => 'bg-error-container text-error', 'dot' => 'bg-error'],
    'High'     => ['bg' => 'bg-orange-50 text-orange-700',   'dot' => 'bg-orange-500'],
    'Medium'   => ['bg' => 'bg-surface-container-high text-primary', 'dot' => 'bg-secondary'],
    'Low'      => ['bg' => 'bg-surface-container-low text-on-surface-variant', 'dot' => 'bg-outline'],
];

$statusMap = [
    'Pending'     => 'bg-amber-50 text-amber-700',
    'Assigned'    => 'bg-secondary-fixed text-primary',
    'Received'    => 'bg-sky-50 text-sky-700',
    'In_Progress' => 'bg-blue-50 text-blue-700',
    'Completed'   => 'bg-emerald-50 text-emerald-700',
    'Closed'      => 'bg-slate-100 text-slate-600',
];
?>

<div class="pl-64">
  <main class="relative pt-24 pb-12 px-8 w-full min-h-screen bg-background">
    <div class="max-w-[1400px] mx-auto flex flex-col w-full gap-6">

      <!-- Page Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h1 class="font-headline-h1 text-headline-h1 text-primary font-bold tracking-tight">Assigned Tasks</h1>
          <p class="font-body-default text-body-default text-on-surface-variant mt-1">
            Work orders assigned to you, prioritized by closest SLA deadline.
          </p>
        </div>

        <!-- Mini Stats Pills -->
        <div class="flex flex-wrap items-center gap-2.5">
          <div class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/40 shadow-sm flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-secondary"></span>
            <span class="text-xs font-medium text-on-surface-variant">Awaiting Accept:</span>
            <span class="text-xs font-bold text-primary"><?= (int) $stats['pending_accept'] ?></span>
          </div>
          <div class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/40 shadow-sm flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
            <span class="text-xs font-medium text-on-surface-variant">In Progress:</span>
            <span class="text-xs font-bold text-primary"><?= (int) $stats['in_progress'] ?></span>
          </div>
          <div class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-error/25 shadow-sm flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-error"></span>
            <span class="text-xs font-medium text-error">Overdue:</span>
            <span class="text-xs font-bold text-error"><?= (int) $stats['overdue'] ?></span>
          </div>
        </div>
      </div>

      <!-- Flash Messages -->
      <?php if (!empty($flash_success)): ?>
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px]">check_circle</span>
          <span><?= htmlspecialchars($flash_success) ?></span>
        </div>
      <?php endif; ?>
      <?php if (!empty($flash_error)): ?>
        <div class="p-3.5 rounded-xl bg-error-container/70 border border-error/30 text-error text-sm font-medium flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px]">error</span>
          <span><?= htmlspecialchars($flash_error) ?></span>
        </div>
      <?php endif; ?>

      <!-- Main Card -->
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 shadow-sm overflow-hidden">

        <!-- Tabs -->
        <div class="px-6 pt-3 border-b border-surface-variant/40 flex items-center gap-6 overflow-x-auto">
          <?php
            $tabs = [
              'active'    => ['label' => 'Active Tasks', 'count' => $tab_counts['active']],
              'completed' => ['label' => 'Completed & Closed', 'count' => $tab_counts['completed']],
              'rejected'  => ['label' => 'Rejected', 'count' => $tab_counts['rejected']],
              'all'       => ['label' => 'All My Tasks', 'count' => $tab_counts['all']],
            ];
            foreach ($tabs as $tKey => $tInfo):
              $isActive = ($active_tab === $tKey);
          ?>
            <a href="<?= BASE_URL ?>/technician/tasks?tab=<?= $tKey ?>"
               class="inline-flex items-center gap-2 pb-3.5 pt-2 text-sm font-semibold border-b-2 transition whitespace-nowrap <?= $isActive ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant hover:text-primary' ?>">
              <span><?= htmlspecialchars($tInfo['label']) ?></span>
              <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $isActive ? 'bg-secondary-fixed text-primary' : 'bg-surface-container-low text-on-surface-variant' ?>">
                <?= (int) $tInfo['count'] ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>

        <!-- Filters -->
        <div class="px-6 py-4 border-b border-surface-variant/30 bg-surface-container-low/40">
          <form method="GET" action="<?= BASE_URL ?>/technician/tasks" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab) ?>">

            <div class="relative flex-1 min-w-[220px]">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
              <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                     placeholder="Search ticket #, title, room, or asset..."
                     class="w-full pl-9 pr-3 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
            </div>

            <select name="building" class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
              <option value="">All Buildings</option>
              <?php foreach ($buildings as $b): ?>
                <option value="<?= htmlspecialchars($b) ?>" <?= ($filter_building === $b) ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
              <?php endforeach; ?>
            </select>

            <select name="priority" class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
              <option value="">All Priorities</option>
              <?php foreach (['Critical', 'High', 'Medium', 'Low'] as $p): ?>
                <option value="<?= $p ?>" <?= ($filter_priority === $p) ? 'selected' : '' ?>><?= $p ?></option>
              <?php endforeach; ?>
            </select>

            <?php if ($active_tab === 'active' || $active_tab === 'all'): ?>
              <select name="status" class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
                <option value="">All Statuses</option>
                <?php foreach (['Assigned', 'Received', 'In_Progress'] as $st): ?>
                  <option value="<?= $st ?>" <?= ($filter_status === $st) ? 'selected' : '' ?>><?= str_replace('_', ' ', $st) ?></option>
                <?php endforeach; ?>
              </select>

              <select name="deadline" class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
                <option value="">All Deadlines</option>
                <option value="overdue" <?= ($filter_deadline === 'overdue') ? 'selected' : '' ?>>Overdue</option>
                <option value="soon" <?= ($filter_deadline === 'soon') ? 'selected' : '' ?>>Due within 4h</option>
                <option value="ontime" <?= ($filter_deadline === 'ontime') ? 'selected' : '' ?>>On Time</option>
              </select>
            <?php endif; ?>

            <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:opacity-90 transition cursor-pointer">
              Filter
            </button>

            <?php if ($search !== '' || $filter_building !== '' || $filter_priority !== '' || $filter_status !== '' || $filter_deadline !== ''): ?>
              <a href="<?= BASE_URL ?>/technician/tasks?tab=<?= htmlspecialchars($active_tab) ?>"
                 class="px-3 py-2 rounded-xl text-sm font-medium text-on-surface-variant hover:bg-surface-container transition">
                Reset
              </a>
            <?php endif; ?>
          </form>
        </div>

        <!-- Tasks Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-surface-container-low text-on-surface-variant uppercase font-caption text-caption tracking-wider">
                <th class="py-3.5 px-5">Ticket</th>
                <th class="py-3.5 px-4">Issue &amp; Asset</th>
                <th class="py-3.5 px-4">Location</th>
                <th class="py-3.5 px-4">SLA Deadline</th>
                <th class="py-3.5 px-4">Status</th>
                <th class="py-3.5 px-5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-surface-variant/30 text-sm">
              <?php if (empty($tasks)): ?>
                <tr>
                  <td colspan="6" class="py-16 px-6 text-center">
                    <div class="flex flex-col items-center justify-center gap-2 text-on-surface-variant">
                      <span class="material-symbols-outlined text-[42px] opacity-40">assignment_turned_in</span>
                      <p class="font-semibold text-on-surface">No tasks found</p>
                      <p class="text-xs">There are no work orders matching your current tab or filter.</p>
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($tasks as $row): ?>
                  <?php
                    $isOverdue = !empty($row['is_overdue']);
                    $isRejected = ($row['assignment_status'] === 'Rejected');
                    $pStyle = $priorityMap[$row['priority']] ?? $priorityMap['Medium'];
                    $stClass = $isRejected ? 'bg-error-container text-error' : ($statusMap[$row['status']] ?? 'bg-slate-100 text-slate-700');
                    $stLabel = $isRejected ? 'Rejected' : str_replace('_', ' ', $row['status']);
                    $deadlineTs = strtotime($row['sla_deadline']);
                    $diffSec = $deadlineTs - time();
                  ?>
                  <tr class="hover:bg-surface-container-low/60 transition-colors">
                    <td class="py-4 px-5 align-top whitespace-nowrap">
                      <a href="<?= BASE_URL ?>/technician/detail?id=<?= (int) $row['ticket_id'] ?>"
                         class="font-mono font-bold text-primary bg-surface-container px-2.5 py-1 rounded-lg hover:bg-secondary-fixed transition">
                        <?= htmlspecialchars($row['ticket_code']) ?>
                      </a>
                      <div class="mt-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $pStyle['bg'] ?>">
                          <span class="w-1.5 h-1.5 rounded-full <?= $pStyle['dot'] ?>"></span>
                          <?= htmlspecialchars($row['priority']) ?>
                        </span>
                      </div>
                    </td>

                    <td class="py-4 px-4 align-top max-w-md">
                      <a href="<?= BASE_URL ?>/technician/detail?id=<?= (int) $row['ticket_id'] ?>"
                         class="font-semibold text-primary hover:text-secondary transition line-clamp-1">
                        <?= htmlspecialchars($row['title']) ?>
                      </a>
                      <p class="text-xs text-on-surface-variant mt-0.5 line-clamp-1">
                        <?= htmlspecialchars($row['category_name']) ?> &middot; Reported by <?= htmlspecialchars($row['creator_name']) ?>
                      </p>
                      <?php if (!empty($row['asset_code'])): ?>
                        <div class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-surface-container-low text-[11px] text-on-surface-variant font-medium">
                          <span class="material-symbols-outlined text-[13px] text-secondary">precision_manufacturing</span>
                          <span><?= htmlspecialchars($row['asset_code']) ?> &middot; <?= htmlspecialchars($row['asset_name']) ?></span>
                        </div>
                      <?php endif; ?>
                      <?php if ($isRejected && !empty($row['rejection_reason'])): ?>
                        <p class="mt-1.5 text-xs text-error bg-error-container/40 px-2.5 py-1 rounded-lg">
                          <strong>Reject Reason:</strong> <?= htmlspecialchars($row['rejection_reason']) ?>
                        </p>
                      <?php endif; ?>
                    </td>

                    <td class="py-4 px-4 align-top whitespace-nowrap">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container text-on-surface text-xs font-medium">
                        <span class="material-symbols-outlined text-[15px] text-secondary">location_on</span>
                        <?= htmlspecialchars($row['room_number']) ?>
                      </span>
                      <div class="text-[11px] text-on-surface-variant mt-1 pl-1">
                        <?= htmlspecialchars($row['building']) ?> &middot; Floor <?= (int) $row['floor'] ?>
                      </div>
                    </td>

                    <td class="py-4 px-4 align-top whitespace-nowrap">
                      <div class="text-xs font-semibold <?= $isOverdue ? 'text-error' : 'text-on-surface' ?>">
                        <?= date('M d, Y H:i', $deadlineTs) ?>
                      </div>
                      <?php if ($isOverdue): ?>
                        <span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-error-container text-error text-[11px] font-bold">
                          <span class="material-symbols-outlined text-[13px]">warning</span>
                          Overdue
                        </span>
                      <?php elseif (!in_array($row['status'], ['Completed', 'Closed'], true) && !$isRejected): ?>
                        <?php
                          $hoursLeft = (int) floor($diffSec / 3600);
                          $minsLeft  = (int) floor(($diffSec % 3600) / 60);
                          $soonClass = ($diffSec <= 4 * 3600) ? 'bg-amber-50 text-amber-700' : 'bg-surface-container-low text-on-surface-variant';
                        ?>
                        <span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium <?= $soonClass ?>">
                          <?= $hoursLeft > 0 ? "{$hoursLeft}h {$minsLeft}m left" : "{$minsLeft}m left" ?>
                        </span>
                      <?php endif; ?>
                    </td>

                    <td class="py-4 px-4 align-top whitespace-nowrap">
                      <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?= $stClass ?>">
                        <?= htmlspecialchars($stLabel) ?>
                      </span>
                    </td>

                    <td class="py-4 px-5 align-top whitespace-nowrap text-right">
                      <div class="inline-flex items-center justify-end gap-2">
                        <?php if (!$isRejected && $row['assignment_status'] === 'Assigned' && $row['status'] === 'Assigned'): ?>
                          <form method="POST" action="<?= BASE_URL ?>/technician/accept" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="ticket_id" value="<?= (int) $row['ticket_id'] ?>">
                            <input type="hidden" name="return_url" value="/technician/tasks?tab=<?= htmlspecialchars($active_tab) ?>">
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition cursor-pointer">
                              Accept
                            </button>
                          </form>
                          <button type="button"
                                  onclick="openRejectModal(<?= (int) $row['ticket_id'] ?>, '<?= htmlspecialchars($row['ticket_code'], ENT_QUOTES) ?>')"
                                  class="px-3 py-1.5 rounded-lg bg-error-container text-error text-xs font-semibold hover:bg-error hover:text-white transition cursor-pointer">
                            Reject
                          </button>
                        <?php elseif (!$isRejected && $row['status'] === 'Received'): ?>
                          <form method="POST" action="<?= BASE_URL ?>/technician/start" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="ticket_id" value="<?= (int) $row['ticket_id'] ?>">
                            <input type="hidden" name="return_url" value="/technician/detail?id=<?= (int) $row['ticket_id'] ?>">
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-secondary text-white text-xs font-semibold hover:opacity-90 transition cursor-pointer">
                              Start Work
                            </button>
                          </form>
                          <button type="button"
                                  onclick="openRejectModal(<?= (int) $row['ticket_id'] ?>, '<?= htmlspecialchars($row['ticket_code'], ENT_QUOTES) ?>')"
                                  class="px-3 py-1.5 rounded-lg bg-error-container text-error text-xs font-semibold hover:bg-error hover:text-white transition cursor-pointer">
                            Reject
                          </button>
                        <?php endif; ?>

                        <a href="<?= BASE_URL ?>/technician/detail?id=<?= (int) $row['ticket_id'] ?>"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-container text-primary text-xs font-semibold hover:bg-secondary-fixed transition">
                          <span>Work Order</span>
                          <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination Footer -->
        <?php if ($total_filtered > 0): ?>
          <div class="px-6 py-3.5 border-t border-surface-variant/30 flex flex-wrap items-center justify-between gap-3 text-xs text-on-surface-variant bg-surface-container-low/30">
            <span>
              Showing <strong class="text-primary"><?= count($tasks) ?></strong> of <strong class="text-primary"><?= $total_filtered ?></strong> tasks
              (Page <?= $current_page ?> / <?= $total_pages ?>)
            </span>
            <?php if ($total_pages > 1): ?>
              <div class="flex items-center gap-1.5">
                <?php
                  $queryBase = [
                      'tab'      => $active_tab,
                      'q'        => $search,
                      'building' => $filter_building,
                      'priority' => $filter_priority,
                      'status'   => $filter_status,
                      'deadline' => $filter_deadline,
                  ];
                  for ($p = 1; $p <= $total_pages; $p++):
                    $pageUrl = BASE_URL . '/technician/tasks?' . http_build_query(array_merge($queryBase, ['page' => $p]));
                ?>
                  <a href="<?= htmlspecialchars($pageUrl) ?>"
                     class="px-3 py-1 rounded-lg font-semibold transition <?= ($p === $current_page) ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant/50 text-on-surface hover:bg-surface-container' ?>">
                    <?= $p ?>
                  </a>
                <?php endfor; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>

<!-- Reject Assignment Modal -->
<div id="reject-modal" class="hidden fixed inset-0 z-50 bg-primary/40 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full p-6 shadow-xl border border-surface-variant/40">
    <div class="flex items-center justify-between mb-4">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-error-container text-error flex items-center justify-center">
          <span class="material-symbols-outlined text-[20px]">assignment_return</span>
        </div>
        <div>
          <h3 class="text-base font-bold text-primary">Reject Assignment</h3>
          <p class="text-xs text-on-surface-variant">Ticket <span id="reject-ticket-code" class="font-mono font-semibold text-primary"></span></p>
        </div>
      </div>
      <button type="button" onclick="closeRejectModal()" class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-low cursor-pointer">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <form method="POST" action="<?= BASE_URL ?>/technician/reject" class="flex flex-col gap-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
      <input type="hidden" name="ticket_id" id="reject-ticket-id" value="">

      <div>
        <label for="reject-reason-input" class="block text-xs font-semibold text-on-surface mb-1.5">
          Reason for Rejection <span class="text-error">*</span>
        </label>
        <textarea id="reject-reason-input" name="rejection_reason" rows="3" required minlength="5"
                  placeholder="Explain why you cannot take this task (e.g., wrong specialty, missing equipment, schedule conflict)..."
                  class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary"></textarea>
        <p class="text-[11px] text-on-surface-variant mt-1">
          Rejecting will return this ticket to the Manager and create an escalation log.
        </p>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="closeRejectModal()"
                class="px-4 py-2 rounded-xl bg-surface-container-low text-on-surface-variant text-sm font-semibold hover:bg-surface-container cursor-pointer">
          Cancel
        </button>
        <button type="submit"
                class="px-4 py-2 rounded-xl bg-error text-on-error text-sm font-semibold hover:opacity-90 cursor-pointer">
          Confirm Reject
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  function openRejectModal(ticketId, ticketCode) {
    document.getElementById('reject-ticket-id').value = ticketId;
    document.getElementById('reject-ticket-code').textContent = ticketCode;
    document.getElementById('reject-reason-input').value = '';
    document.getElementById('reject-modal').classList.remove('hidden');
  }

  function closeRejectModal() {
    document.getElementById('reject-modal').classList.add('hidden');
  }
</script>

<?php
require_once APPROOT . '/app/Views/layouts/technician/footer.php';
?>

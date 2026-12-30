<?php
/**
 * ==============================================================================
 * VIEW: Technician - Work Order Detail (FR-T02, FR-T03, FR-T04, FR-T06)
 * URL: /technician/detail?id={id}
 * ==============================================================================
 */
$page_title         = $page_title ?? 'Work Order Detail - Campus Helpdesk';
$breadcrumb_current = $breadcrumb_current ?? 'Work Order Detail';
$current_nav        = 'tasks';

require_once APPROOT . '/app/Views/layouts/technician/header.php';
require_once APPROOT . '/app/Views/layouts/technician/sidebar.php';

$task            = $task ?? [];
$status_logs     = $status_logs ?? [];
$comments        = $comments ?? [];
$asset_history   = $asset_history ?? [];
$current_user_id = (int) ($current_user_id ?? 0);
$csrf_token      = $csrf_token ?? '';

$isClosed   = ($task['status'] === 'Closed');
$isRejected = ($task['assignment_status'] === 'Rejected');
$isOverdue  = !empty($task['is_overdue']);

$statusStyles = [
    'Pending'     => 'bg-amber-50 text-amber-700 border-amber-200',
    'Assigned'    => 'bg-secondary-fixed text-primary border-secondary/30',
    'Received'    => 'bg-sky-50 text-sky-700 border-sky-200',
    'In_Progress' => 'bg-blue-50 text-blue-700 border-blue-200',
    'Completed'   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'Closed'      => 'bg-slate-100 text-slate-700 border-slate-300',
];
$priorityStyles = [
    'Critical' => 'bg-error-container text-error',
    'High'     => 'bg-orange-50 text-orange-700',
    'Medium'   => 'bg-surface-container-high text-primary',
    'Low'      => 'bg-surface-container-low text-on-surface-variant',
];
$badgeClass = $isRejected ? 'bg-error-container text-error border-error/30' : ($statusStyles[$task['status']] ?? 'bg-slate-100 text-slate-700');
$badgeLabel = $isRejected ? 'Rejected' : str_replace('_', ' ', $task['status']);
?>

<div class="pl-64">
  <main class="relative pt-24 pb-12 px-8 w-full min-h-screen bg-background">
    <div class="max-w-[1400px] mx-auto flex flex-col w-full gap-6">

      <!-- Top Back Navigation -->
      <div class="flex items-center justify-between gap-4">
        <a href="<?= BASE_URL ?>/technician/tasks"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-secondary hover:underline">
          <span class="material-symbols-outlined text-[18px]">arrow_back</span>
          <span>Back to Assigned Tasks</span>
        </a>
        <span class="text-xs text-on-surface-variant">
          Assigned on <?= date('M d, Y H:i', strtotime($task['assigned_at'])) ?> by
          <strong class="text-primary"><?= htmlspecialchars($task['assigned_by_name'] ?? 'Manager') ?></strong>
        </span>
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

      <!-- Work Order Header Card -->
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 p-6 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
          <div class="flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2.5">
              <span class="font-mono text-sm font-bold px-3 py-1 rounded-lg bg-surface-container text-primary">
                <?= htmlspecialchars($task['ticket_code']) ?>
              </span>
              <span class="px-3 py-1 rounded-full text-xs font-semibold border <?= $badgeClass ?>">
                <?= htmlspecialchars($badgeLabel) ?>
              </span>
              <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $priorityStyles[$task['priority']] ?? '' ?>">
                <?= htmlspecialchars($task['priority']) ?> Priority
              </span>
              <?php if ($isOverdue): ?>
                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-error-container text-error text-xs font-bold">
                  <span class="material-symbols-outlined text-[14px]">alarm</span>
                  SLA Overdue
                </span>
              <?php endif; ?>
            </div>
            <h1 class="font-headline-h2 text-headline-h2 text-primary font-bold">
              <?= htmlspecialchars($task['title']) ?>
            </h1>
            <p class="text-sm text-on-surface-variant">
              <?= htmlspecialchars($task['department_name']) ?> &middot; <?= htmlspecialchars($task['category_name']) ?>
            </p>
          </div>

          <div class="flex flex-col sm:items-end gap-1 shrink-0 bg-surface-container-low px-4 py-3 rounded-xl border border-surface-variant/30">
            <span class="text-[11px] uppercase tracking-wider font-semibold text-on-surface-variant">SLA Deadline</span>
            <span class="text-base font-bold <?= $isOverdue ? 'text-error' : 'text-primary' ?>">
              <?= date('M d, Y H:i', strtotime($task['sla_deadline'])) ?>
            </span>
            <span class="text-xs text-on-surface-variant">
              Target SLA: <?= (int) $task['sla_resolution_minutes'] ?> mins
            </span>
          </div>
        </div>
      </div>

      <!-- 5-Step Progress Stepper -->
      <?php
        $steps = ['Pending', 'Assigned', 'Received', 'In_Progress', 'Completed'];
        $stepLabels = [
            'Pending'     => '1. Pending',
            'Assigned'    => '2. Assigned',
            'Received'    => '3. Received',
            'In_Progress' => '4. In Progress',
            'Completed'   => ($task['status'] === 'Closed') ? '5. Closed' : '5. Completed',
        ];
        $currentStatusForStep = ($task['status'] === 'Closed') ? 'Completed' : $task['status'];
        $currentStepIdx = array_search($currentStatusForStep, $steps, true);
        if ($currentStepIdx === false) {
            $currentStepIdx = 0;
        }
        $stepTimes = [];
        foreach (array_reverse($status_logs) as $sl) {
            $stKey = ($sl['new_status'] === 'Closed') ? 'Completed' : $sl['new_status'];
            $stepTimes[$stKey] = date('M d, H:i', strtotime($sl['created_at']));
        }
      ?>
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 px-6 py-4 shadow-sm overflow-x-auto">
        <div class="flex items-center justify-between min-w-[600px] gap-2">
          <?php foreach ($steps as $idx => $st): ?>
            <?php
              $done    = ($idx < $currentStepIdx) || ($st === 'Completed' && in_array($task['status'], ['Completed', 'Closed'], true));
              $active  = ($idx === $currentStepIdx && !$done);
              $dotCls  = $done ? 'bg-emerald-600 text-white' : ($active ? 'bg-primary text-white ring-4 ring-secondary-fixed' : 'bg-surface-container text-on-surface-variant');
              $txtCls  = ($done || $active) ? 'text-primary font-bold' : 'text-on-surface-variant font-medium';
            ?>
            <div class="flex items-center gap-2.5">
              <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 <?= $dotCls ?>">
                <?php if ($done): ?>
                  <span class="material-symbols-outlined text-[16px]">check</span>
                <?php else: ?>
                  <?= $idx + 1 ?>
                <?php endif; ?>
              </div>
              <div class="leading-tight">
                <div class="text-xs <?= $txtCls ?>"><?= htmlspecialchars($stepLabels[$st]) ?></div>
                <div class="text-[10px] text-on-surface-variant"><?= htmlspecialchars($stepTimes[$st] ?? ($active ? 'Current' : 'Pending')) ?></div>
              </div>
            </div>
            <?php if ($idx < count($steps) - 1): ?>
              <div class="flex-1 h-0.5 rounded <?= $idx < $currentStepIdx ? 'bg-emerald-500' : 'bg-surface-variant/60' ?>"></div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Main Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Columns -->
        <div class="lg:col-span-2 flex flex-col gap-6">

          <!-- Issue Info Card -->
          <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 p-6 shadow-sm flex flex-col gap-5">
            <h2 class="text-base font-bold text-primary flex items-center gap-2">
              <span class="material-symbols-outlined text-[20px] text-secondary">description</span>
              <span>Incident Description &amp; Details</span>
            </h2>

            <div class="p-4 rounded-xl bg-surface-container-low/70 text-sm text-on-surface leading-relaxed whitespace-pre-line">
              <?= htmlspecialchars($task['description']) ?>
            </div>

            <?php if (!empty($task['assignment_note'])): ?>
              <div class="p-3.5 rounded-xl bg-secondary-fixed/40 border border-secondary/20 text-sm text-primary">
                <span class="font-semibold">Manager Dispatch Note:</span>
                <?= htmlspecialchars($task['assignment_note']) ?>
              </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
              <div class="p-3.5 rounded-xl border border-surface-variant/40 bg-surface-container-lowest">
                <div class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Location</div>
                <div class="font-semibold text-primary"><?= htmlspecialchars($task['room_number']) ?></div>
                <div class="text-xs text-on-surface-variant"><?= htmlspecialchars($task['building']) ?> &middot; Floor <?= (int) $task['floor'] ?></div>
              </div>

              <div class="p-3.5 rounded-xl border border-surface-variant/40 bg-surface-container-lowest">
                <div class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Reported By</div>
                <div class="font-semibold text-primary">
                  <?= htmlspecialchars($task['creator_name']) ?>
                  <span class="text-xs font-normal text-on-surface-variant">(<?= htmlspecialchars($task['creator_role']) ?>)</span>
                </div>
                <div class="text-xs text-on-surface-variant">
                  <?= htmlspecialchars($task['creator_email']) ?>
                  <?= !empty($task['creator_phone']) ? ' · ' . htmlspecialchars($task['creator_phone']) : '' ?>
                </div>
              </div>
            </div>

            <?php if (!empty($task['asset_id'])): ?>
              <div class="p-4 rounded-xl border border-surface-variant/50 bg-surface-container-low/50 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-xl bg-secondary-fixed text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">precision_manufacturing</span>
                  </div>
                  <div>
                    <div class="text-sm font-bold text-primary">
                      <?= htmlspecialchars($task['asset_name']) ?>
                      <span class="font-mono text-xs font-semibold bg-surface-container px-2 py-0.5 rounded ml-1"><?= htmlspecialchars($task['asset_code']) ?></span>
                    </div>
                    <div class="text-xs text-on-surface-variant flex flex-wrap items-center gap-2 mt-0.5">
                      <span>Status: <strong><?= str_replace('_', ' ', htmlspecialchars($task['asset_status'])) ?></strong></span>
                      <span>&middot;</span>
                      <span>Historical Faults: <strong><?= (int) $task['fault_count'] ?></strong></span>
                      <?php if ((int) $task['fault_count'] >= 3): ?>
                        <span class="px-2 py-0.5 rounded-full bg-error-container text-error text-[10px] font-bold">High-Risk Asset</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <a href="<?= BASE_URL ?>/technician/assets?q=<?= urlencode($task['asset_code']) ?>"
                   class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
                  <span>Full Asset Lookup</span>
                  <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                </a>
              </div>
            <?php endif; ?>

            <?php if (!empty($task['image_path'])): ?>
              <div>
                <div class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-2">Reporter Attachment</div>
                <a href="<?= BASE_URL . '/' . ltrim(htmlspecialchars($task['image_path']), '/') ?>" target="_blank"
                   class="inline-block rounded-xl overflow-hidden border border-surface-variant/50 hover:opacity-90 transition">
                  <img src="<?= BASE_URL . '/' . ltrim(htmlspecialchars($task['image_path']), '/') ?>"
                       alt="Reported issue photo" class="max-h-60 object-cover">
                </a>
              </div>
            <?php endif; ?>
          </div>

          <!-- Workflow Action Panel -->
          <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 p-6 shadow-sm">
            <h2 class="text-base font-bold text-primary flex items-center gap-2 mb-4">
              <span class="material-symbols-outlined text-[20px] text-secondary">engineering</span>
              <span>Work Order Execution</span>
            </h2>

            <?php if ($isRejected): ?>
              <div class="p-4 rounded-xl bg-error-container/50 border border-error/30 text-sm text-error">
                <strong>You rejected this assignment:</strong> <?= htmlspecialchars($task['rejection_reason'] ?? '') ?>
              </div>

            <?php elseif ($isClosed): ?>
              <div class="p-4 rounded-xl bg-slate-100 border border-slate-200 text-sm text-slate-700 flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">lock</span>
                <span>This ticket is <strong>Closed</strong> (closed at <?= !empty($task['closed_at']) ? date('M d, Y H:i', strtotime($task['closed_at'])) : '-' ?>). Actions and comments are locked.</span>
              </div>

            <?php elseif ($task['status'] === 'Assigned'): ?>
              <p class="text-sm text-on-surface-variant mb-4">
                Please acknowledge this assignment or reject it with a valid reason if you cannot perform the repair.
              </p>
              <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="<?= BASE_URL ?>/technician/accept">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                  <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">
                  <input type="hidden" name="return_url" value="/technician/detail?id=<?= (int) $task['ticket_id'] ?>">
                  <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">thumb_up</span>
                    <span>Accept Assignment</span>
                  </button>
                </form>

                <form method="POST" action="<?= BASE_URL ?>/technician/start">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                  <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">
                  <input type="hidden" name="return_url" value="/technician/detail?id=<?= (int) $task['ticket_id'] ?>">
                  <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-secondary text-white text-sm font-semibold hover:opacity-90 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">play_arrow</span>
                    <span>Accept &amp; Start Work</span>
                  </button>
                </form>

                <button type="button" onclick="openRejectModal()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-error-container text-error text-sm font-semibold hover:bg-error hover:text-white transition cursor-pointer">
                  <span class="material-symbols-outlined text-[18px]">cancel</span>
                  <span>Reject Task</span>
                </button>
              </div>

            <?php elseif ($task['status'] === 'Received'): ?>
              <p class="text-sm text-on-surface-variant mb-4">
                Assignment accepted. Click <strong>Start Repair Work</strong> when you begin working on site, or submit completion proof once fixed.
              </p>
              <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="<?= BASE_URL ?>/technician/start">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                  <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">
                  <input type="hidden" name="return_url" value="/technician/detail?id=<?= (int) $task['ticket_id'] ?>">
                  <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-secondary text-white text-sm font-semibold hover:opacity-90 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">build</span>
                    <span>Start Repair Work</span>
                  </button>
                </form>

                <button type="button" onclick="openRejectModal()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-error-container text-error text-sm font-semibold hover:bg-error hover:text-white transition cursor-pointer">
                  <span class="material-symbols-outlined text-[18px]">cancel</span>
                  <span>Reject Task</span>
                </button>
              </div>

            <?php elseif ($task['status'] === 'In_Progress'): ?>
              <form id="complete-form" method="POST" action="<?= BASE_URL ?>/technician/complete" enctype="multipart/form-data" class="flex flex-col gap-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">

                <div>
                  <label for="proof_image" class="block text-xs font-semibold text-on-surface mb-1.5">
                    Proof of Resolution Photo <span class="text-error">*</span> (JPG, PNG, WEBP &middot; Max 5MB)
                  </label>
                  <input id="proof_image" type="file" name="proof_image" accept="image/jpeg,image/png,image/webp" required
                         class="block w-full text-sm text-on-surface file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-secondary-fixed file:text-primary hover:file:bg-secondary-container cursor-pointer border border-surface-variant/60 rounded-xl p-1.5 bg-surface-container-low">
                  <p id="proof-error" class="hidden text-xs text-error mt-1.5 font-medium"></p>
                  <div id="proof-preview-wrap" class="hidden mt-3">
                    <img id="proof-preview-img" src="" alt="Proof preview" class="max-h-48 rounded-xl border border-surface-variant/50">
                  </div>
                </div>

                <div>
                  <label for="resolution_notes" class="block text-xs font-semibold text-on-surface mb-1.5">
                    Resolution Summary
                  </label>
                  <textarea id="resolution_notes" name="resolution_notes" rows="3"
                            placeholder="Describe the root cause and what was repaired or replaced..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary"></textarea>
                </div>

                <div class="flex justify-end">
                  <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">task_alt</span>
                    <span>Complete &amp; Submit Proof</span>
                  </button>
                </div>
              </form>

            <?php elseif ($task['status'] === 'Completed'): ?>
              <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm mb-4">
                Marked as <strong>Completed</strong> on <?= !empty($task['resolved_at']) ? date('M d, Y H:i', strtotime($task['resolved_at'])) : '-' ?>. Waiting for user rating and closure.
              </div>
              <button type="button" onclick="openReopenModal()"
                      class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-100 text-amber-800 text-sm font-semibold hover:bg-amber-200 transition cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">refresh</span>
                <span>Reopen Work Order</span>
              </button>
            <?php endif; ?>
          </div>

          <!-- Internal Technical Notes (ticket_comments CRUD) -->
          <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 p-6 shadow-sm flex flex-col gap-4">
            <div class="flex items-center justify-between">
              <h2 class="text-base font-bold text-primary flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-secondary">forum</span>
                <span>Internal Technical Notes</span>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant">
                  <?= count($comments) ?>
                </span>
              </h2>
              <span class="text-[11px] text-on-surface-variant">Visible only to Technicians &amp; Managers</span>
            </div>

            <?php if (empty($comments)): ?>
              <p class="text-sm text-on-surface-variant italic py-2">No internal notes recorded yet.</p>
            <?php else: ?>
              <div class="flex flex-col gap-3">
                <?php foreach ($comments as $c): ?>
                  <?php $isAuthor = ((int) $c['user_id'] === $current_user_id); ?>
                  <div class="p-4 rounded-xl bg-surface-container-low/60 border border-surface-variant/40">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                      <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-primary"><?= htmlspecialchars($c['full_name']) ?></span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold <?= $c['role'] === 'Manager' ? 'bg-secondary-fixed text-primary' : 'bg-surface-container text-on-surface-variant' ?>">
                          <?= htmlspecialchars($c['role']) ?>
                        </span>
                      </div>
                      <div class="flex items-center gap-2">
                        <span class="text-[11px] text-on-surface-variant"><?= date('M d, Y H:i', strtotime($c['created_at'])) ?></span>
                        <?php if ($isAuthor && !$isClosed): ?>
                          <button type="button" onclick="toggleEditComment(<?= (int) $c['comment_id'] ?>)"
                                  class="text-xs font-semibold text-secondary hover:underline cursor-pointer">Edit</button>
                          <form method="POST" action="<?= BASE_URL ?>/technician/deleteComment" class="inline"
                                onsubmit="return confirm('Delete this internal note?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">
                            <input type="hidden" name="comment_id" value="<?= (int) $c['comment_id'] ?>">
                            <button type="submit" class="text-xs font-semibold text-error hover:underline cursor-pointer">Delete</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </div>

                    <p id="comment-text-<?= (int) $c['comment_id'] ?>" class="text-sm text-on-surface whitespace-pre-line"><?= htmlspecialchars($c['content']) ?></p>

                    <?php if ($isAuthor && !$isClosed): ?>
                      <form id="comment-edit-<?= (int) $c['comment_id'] ?>" method="POST" action="<?= BASE_URL ?>/technician/updateComment" class="hidden mt-2 flex flex-col gap-2">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">
                        <input type="hidden" name="comment_id" value="<?= (int) $c['comment_id'] ?>">
                        <textarea name="content" rows="2" required
                                  class="w-full px-3 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary"><?= htmlspecialchars($c['content']) ?></textarea>
                        <div class="flex justify-end gap-2">
                          <button type="button" onclick="toggleEditComment(<?= (int) $c['comment_id'] ?>)"
                                  class="px-3 py-1 rounded-lg text-xs font-semibold bg-surface-container text-on-surface-variant cursor-pointer">Cancel</button>
                          <button type="submit"
                                  class="px-3 py-1 rounded-lg text-xs font-semibold bg-primary text-on-primary cursor-pointer">Save</button>
                        </div>
                      </form>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (!$isClosed): ?>
              <form method="POST" action="<?= BASE_URL ?>/technician/addComment" class="pt-2 border-t border-surface-variant/30 flex flex-col gap-2.5">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">
                <label for="new-comment-content" class="text-xs font-semibold text-on-surface">Add Internal Note</label>
                <textarea id="new-comment-content" name="content" rows="2" required
                          placeholder="Write diagnostic findings, parts required, or handover notes..."
                          class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary"></textarea>
                <div class="flex justify-end">
                  <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-semibold hover:opacity-90 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">send</span>
                    <span>Post Note</span>
                  </button>
                </div>
              </form>
            <?php endif; ?>
          </div>

        </div>

        <!-- Right Column: Audit Timeline & Asset History -->
        <div class="flex flex-col gap-6">

          <!-- Status Timeline -->
          <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 p-6 shadow-sm">
            <h2 class="text-base font-bold text-primary flex items-center gap-2 mb-4">
              <span class="material-symbols-outlined text-[20px] text-secondary">history</span>
              <span>Status Audit Trail</span>
            </h2>

            <?php if (empty($status_logs)): ?>
              <p class="text-xs text-on-surface-variant">No status history recorded.</p>
            <?php else: ?>
              <div class="flex flex-col gap-4 border-l-2 border-surface-variant/60 ml-2 pl-4">
                <?php foreach ($status_logs as $log): ?>
                  <div class="relative">
                    <span class="w-2.5 h-2.5 rounded-full bg-secondary absolute -left-[22px] top-1.5 ring-4 ring-surface-container-lowest"></span>
                    <div class="text-xs font-bold text-primary">
                      <?= $log['old_status'] ? htmlspecialchars(str_replace('_', ' ', $log['old_status'])) . ' → ' : '' ?>
                      <?= htmlspecialchars(str_replace('_', ' ', $log['new_status'])) ?>
                    </div>
                    <div class="text-[11px] text-on-surface-variant mt-0.5">
                      <?= htmlspecialchars($log['actor_name']) ?> (<?= htmlspecialchars($log['actor_role']) ?>)
                      &middot; <?= date('M d, H:i', strtotime($log['created_at'])) ?>
                    </div>
                    <?php if (!empty($log['notes'])): ?>
                      <p class="text-xs text-on-surface mt-1.5 bg-surface-container-low/70 p-2 rounded-lg">
                        <?= htmlspecialchars($log['notes']) ?>
                      </p>
                    <?php endif; ?>
                    <?php if (!empty($log['proof_image'])): ?>
                      <a href="<?= BASE_URL . '/' . ltrim(htmlspecialchars($log['proof_image']), '/') ?>" target="_blank"
                         class="inline-block mt-2 rounded-lg overflow-hidden border border-surface-variant/50 hover:opacity-90">
                        <img src="<?= BASE_URL . '/' . ltrim(htmlspecialchars($log['proof_image']), '/') ?>"
                             alt="Completion proof" class="h-24 w-auto object-cover">
                      </a>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Linked Asset Recent Repair History -->
          <?php if (!empty($task['asset_id'])): ?>
            <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 p-6 shadow-sm">
              <h2 class="text-base font-bold text-primary flex items-center gap-2 mb-3">
                <span class="material-symbols-outlined text-[20px] text-secondary">build_circle</span>
                <span>Asset Repair History</span>
              </h2>
              <?php if (empty($asset_history)): ?>
                <p class="text-xs text-on-surface-variant">No prior incidents recorded for this asset.</p>
              <?php else: ?>
                <div class="flex flex-col gap-2.5">
                  <?php foreach (array_slice($asset_history, 0, 5) as $ah): ?>
                    <div class="p-3 rounded-xl bg-surface-container-low/60 border border-surface-variant/30 text-xs">
                      <div class="flex items-center justify-between gap-2">
                        <span class="font-mono font-bold text-primary"><?= htmlspecialchars($ah['ticket_code']) ?></span>
                        <span class="px-2 py-0.5 rounded-full bg-surface-container text-[10px] font-semibold">
                          <?= htmlspecialchars(str_replace('_', ' ', $ah['status'])) ?>
                        </span>
                      </div>
                      <div class="font-medium text-on-surface mt-1 line-clamp-1"><?= htmlspecialchars($ah['title']) ?></div>
                      <div class="text-[11px] text-on-surface-variant mt-0.5">
                        <?= date('M d, Y', strtotime($ah['created_at'])) ?>
                        <?= !empty($ah['technician_name']) ? ' · ' . htmlspecialchars($ah['technician_name']) : '' ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

        </div>
      </div>

    </div>
  </main>
</div>

<!-- Reject Modal -->
<div id="detail-reject-modal" class="hidden fixed inset-0 z-50 bg-primary/40 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full p-6 shadow-xl border border-surface-variant/40">
    <h3 class="text-base font-bold text-primary mb-1">Reject Assignment</h3>
    <p class="text-xs text-on-surface-variant mb-4">Provide a reason to return <?= htmlspecialchars($task['ticket_code']) ?> to the Manager.</p>
    <form method="POST" action="<?= BASE_URL ?>/technician/reject" class="flex flex-col gap-3">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
      <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">
      <textarea name="rejection_reason" rows="3" required minlength="5"
                placeholder="Reason for rejecting this task..."
                class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary"></textarea>
      <div class="flex justify-end gap-2">
        <button type="button" onclick="closeRejectModal()" class="px-4 py-2 rounded-xl bg-surface-container-low text-sm font-semibold cursor-pointer">Cancel</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-error text-on-error text-sm font-semibold cursor-pointer">Confirm Reject</button>
      </div>
    </form>
  </div>
</div>

<!-- Reopen Modal -->
<div id="detail-reopen-modal" class="hidden fixed inset-0 z-50 bg-primary/40 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full p-6 shadow-xl border border-surface-variant/40">
    <h3 class="text-base font-bold text-primary mb-1">Reopen Work Order</h3>
    <p class="text-xs text-on-surface-variant mb-4">Explain why <?= htmlspecialchars($task['ticket_code']) ?> needs to be reopened to In Progress.</p>
    <form method="POST" action="<?= BASE_URL ?>/technician/reopen" class="flex flex-col gap-3">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
      <input type="hidden" name="ticket_id" value="<?= (int) $task['ticket_id'] ?>">
      <textarea name="reopen_reason" rows="3" required minlength="5"
                placeholder="e.g., Issue recurred after testing, additional replacement part needed..."
                class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary"></textarea>
      <div class="flex justify-end gap-2">
        <button type="button" onclick="closeReopenModal()" class="px-4 py-2 rounded-xl bg-surface-container-low text-sm font-semibold cursor-pointer">Cancel</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary text-sm font-semibold cursor-pointer">Reopen Task</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openRejectModal()  { document.getElementById('detail-reject-modal').classList.remove('hidden'); }
  function closeRejectModal() { document.getElementById('detail-reject-modal').classList.add('hidden'); }
  function openReopenModal()  { document.getElementById('detail-reopen-modal').classList.remove('hidden'); }
  function closeReopenModal() { document.getElementById('detail-reopen-modal').classList.add('hidden'); }

  function toggleEditComment(id) {
    const textEl = document.getElementById('comment-text-' + id);
    const formEl = document.getElementById('comment-edit-' + id);
    if (textEl && formEl) {
      textEl.classList.toggle('hidden');
      formEl.classList.toggle('hidden');
    }
  }

  // Client-side proof image validation (type + 5MB limit + preview)
  const proofInput = document.getElementById('proof_image');
  const proofError = document.getElementById('proof-error');
  const previewWrap = document.getElementById('proof-preview-wrap');
  const previewImg  = document.getElementById('proof-preview-img');
  const completeForm = document.getElementById('complete-form');

  if (proofInput) {
    proofInput.addEventListener('change', function () {
      proofError.classList.add('hidden');
      previewWrap.classList.add('hidden');
      const file = this.files && this.files[0];
      if (!file) return;

      const allowed = ['image/jpeg', 'image/png', 'image/webp'];
      if (!allowed.includes(file.type)) {
        proofError.textContent = 'Only JPG, PNG, or WEBP images are allowed.';
        proofError.classList.remove('hidden');
        this.value = '';
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        proofError.textContent = 'Image exceeds the 5MB limit.';
        proofError.classList.remove('hidden');
        this.value = '';
        return;
      }
      const reader = new FileReader();
      reader.onload = function (e) {
        previewImg.src = e.target.result;
        previewWrap.classList.remove('hidden');
      };
      reader.readAsDataURL(file);
    });
  }

  if (completeForm) {
    completeForm.addEventListener('submit', function (e) {
      if (!proofInput || !proofInput.files || proofInput.files.length === 0) {
        e.preventDefault();
        proofError.textContent = 'Please upload at least 1 proof-of-resolution image.';
        proofError.classList.remove('hidden');
      }
    });
  }
</script>

<?php
require_once APPROOT . '/app/Views/layouts/technician/footer.php';
?>

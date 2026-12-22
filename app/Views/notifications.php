<?php
/**
 * ==============================================================================
 * VIEW: Notifications Center (Shared across Manager, Technician, User)
 * Tự động nạp đúng Master Layout theo $_SESSION['role']
 * ==============================================================================
 */
$role = $_SESSION['role'] ?? 'Student';
if ($role === 'Manager') {
    $layoutDir = 'manager';
} elseif ($role === 'Technician') {
    $layoutDir = 'technician';
} else {
    $layoutDir = 'user';
}

$notifications = $notifications ?? [];
$unread_count  = $unread_count ?? 0;
$current_filter = $current_filter ?? 'all';
$current_type   = $current_type ?? '';

require_once APPROOT . "/app/Views/layouts/{$layoutDir}/header.php";
require_once APPROOT . "/app/Views/layouts/{$layoutDir}/sidebar.php";

$typeStyles = [
    'Assignment'    => ['icon' => 'assignment_ind', 'bg' => 'bg-blue-50 text-blue-700 border-blue-200', 'label' => 'Assignment'],
    'Status_Update' => ['icon' => 'sync',           'bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'label' => 'Status Update'],
    'SLA_Warning'   => ['icon' => 'warning',        'bg' => 'bg-rose-50 text-rose-700 border-rose-200', 'label' => 'SLA Warning'],
    'System'        => ['icon' => 'notifications',  'bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'label' => 'System'],
];
?>

<div class="pl-64">
  <main class="relative pt-24 pb-12 px-8 w-full min-h-screen bg-background">
    <div class="max-w-[1100px] mx-auto flex flex-col w-full gap-6">

      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-primary tracking-tight">Notifications</h1>
          <p class="text-sm text-on-surface-variant mt-1">
            You have <span id="page-unread-count" class="font-semibold text-primary"><?= (int) $unread_count ?></span> unread notification(s).
          </p>
        </div>

        <?php if ($unread_count > 0): ?>
          <button id="mark-all-read-btn" type="button"
                  class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:opacity-90 transition cursor-pointer shadow-sm">
            <span class="material-symbols-outlined text-[18px]">done_all</span>
            <span>Mark all as read</span>
          </button>
        <?php endif; ?>
      </div>

      <!-- Filter Bar -->
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/50 p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <!-- Read Status Tabs -->
        <div class="flex items-center gap-2">
          <?php
            $statusTabs = ['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'];
            foreach ($statusTabs as $key => $label):
              $active = ($current_filter === $key);
              $url = BASE_URL . '/notifications/index?filter=' . $key . ($current_type !== '' ? '&type=' . urlencode($current_type) : '');
          ?>
            <a href="<?= htmlspecialchars($url) ?>"
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition <?= $active ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' ?>">
              <?= htmlspecialchars($label) ?>
            </a>
          <?php endforeach; ?>
        </div>

        <!-- Type Filter -->
        <div class="flex items-center gap-2 flex-wrap">
          <span class="text-xs font-medium text-on-surface-variant">Type:</span>
          <?php
            $typeOptions = ['' => 'All Types', 'Assignment' => 'Assignment', 'Status_Update' => 'Status Update', 'SLA_Warning' => 'SLA Warning', 'System' => 'System'];
            foreach ($typeOptions as $tKey => $tLabel):
              $active = ($current_type === $tKey);
              $url = BASE_URL . '/notifications/index?filter=' . urlencode($current_filter) . ($tKey !== '' ? '&type=' . urlencode($tKey) : '');
          ?>
            <a href="<?= htmlspecialchars($url) ?>"
               class="px-3 py-1 rounded-lg text-xs font-medium transition border <?= $active ? 'bg-secondary-fixed text-primary border-secondary/30 font-semibold' : 'bg-surface-container-lowest text-on-surface-variant border-surface-variant/60 hover:bg-surface-container-low' ?>">
              <?= htmlspecialchars($tLabel) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Notification List -->
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/50 shadow-sm overflow-hidden divide-y divide-surface-variant/40">
        <?php if (empty($notifications)): ?>
          <div class="py-16 px-6 text-center flex flex-col items-center justify-center gap-2">
            <span class="material-symbols-outlined text-[42px] text-on-surface-variant/40">notifications_off</span>
            <p class="text-sm font-semibold text-on-surface">No notifications found</p>
            <p class="text-xs text-on-surface-variant">You're all caught up for this filter.</p>
          </div>
        <?php else: ?>
          <?php foreach ($notifications as $item): ?>
            <?php
              $isUnread = ((int) $item['is_read'] === 0);
              $style = $typeStyles[$item['notification_type']] ?? $typeStyles['System'];
            ?>
            <div class="p-4 sm:p-5 flex items-start justify-between gap-4 transition hover:bg-surface-container-low/60 <?= $isUnread ? 'bg-primary-fixed/15' : '' ?>">
              <a href="<?= BASE_URL ?>/notifications/read/<?= (int) $item['notification_id'] ?>" class="flex items-start gap-3.5 flex-1 min-w-0 group">
                <div class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 <?= $style['bg'] ?>">
                  <span class="material-symbols-outlined text-[20px]"><?= $style['icon'] ?></span>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm <?= $isUnread ? 'font-bold text-primary' : 'font-semibold text-on-surface' ?> group-hover:text-secondary transition">
                      <?= htmlspecialchars($item['title']) ?>
                    </span>
                    <?php if ($isUnread): ?>
                      <span class="w-2 h-2 rounded-full bg-error shrink-0" title="Unread"></span>
                    <?php endif; ?>
                    <span class="text-[11px] px-2 py-0.5 rounded-full border <?= $style['bg'] ?> font-medium">
                      <?= htmlspecialchars($style['label']) ?>
                    </span>
                  </div>
                  <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">
                    <?= htmlspecialchars($item['message']) ?>
                  </p>
                  <div class="text-[11px] text-on-surface-variant/70 mt-1.5 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px]">schedule</span>
                    <span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($item['created_at']))) ?></span>
                  </div>
                </div>
              </a>

              <div class="flex items-center gap-1 shrink-0">
                <a href="<?= BASE_URL ?>/notifications/delete/<?= (int) $item['notification_id'] ?>"
                   onclick="return confirm('Delete this notification?');"
                   class="p-2 rounded-lg text-on-surface-variant/70 hover:text-error hover:bg-error-container/30 transition"
                   title="Delete">
                  <span class="material-symbols-outlined text-[18px]">delete</span>
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>

<script>
  (function () {
    const markAllBtn = document.getElementById('mark-all-read-btn');
    if (markAllBtn) {
      markAllBtn.addEventListener('click', function () {
        fetch('<?= BASE_URL ?>/notifications/markAllRead?ajax=1', {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            window.location.reload();
          }
        });
      });
    }
  })();
</script>

<?php
require_once APPROOT . "/app/Views/layouts/{$layoutDir}/footer.php";
?>

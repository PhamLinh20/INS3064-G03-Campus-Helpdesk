<?php
/**
 * View: My Tickets (/user/tickets)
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

$page_title = 'My Tickets - Campus Helpdesk';
$breadcrumb_current = 'My Tickets';
$current_nav = 'tickets';

require_once APPROOT . '/app/Views/layouts/user/header.php';
require_once APPROOT . '/app/Views/layouts/user/sidebar.php';

$tickets = $tickets ?? [];
$currentStatus = $status_filter ?? '';
$searchQuery = $search_query ?? '';
$detailTicket = $detail_ticket ?? null;
$detailLogs = $detail_logs ?? [];

$statusStyles = [
    'Pending'     => ['bg' => 'bg-[#FEF3C7]', 'text' => 'text-[#B45309]', 'dot' => 'bg-[#B45309]', 'label' => 'Pending'],
    'Assigned'    => ['bg' => 'bg-[#DBEAFE]', 'text' => 'text-[#1D4ED8]', 'dot' => 'bg-[#1D4ED8]', 'label' => 'Assigned'],
    'Received'    => ['bg' => 'bg-[#E0E7FF]', 'text' => 'text-[#4338CA]', 'dot' => 'bg-[#4338CA]', 'label' => 'Received'],
    'In_Progress' => ['bg' => 'bg-[#EDE9FE]', 'text' => 'text-[#6D28D9]', 'dot' => 'bg-[#6D28D9]', 'label' => 'In Progress'],
    'Completed'   => ['bg' => 'bg-[#D1FAE5]', 'text' => 'text-[#059669]', 'dot' => 'bg-[#059669]', 'label' => 'Completed'],
    'Closed'      => ['bg' => 'bg-[#F1F5F9]', 'text' => 'text-[#475569]', 'dot' => 'bg-[#475569]', 'label' => 'Closed'],
];

$priorityStyles = [
    'Low'      => 'bg-[#F1F5F9] text-[#475569]',
    'Medium'   => 'bg-[#FEF3C7]/70 text-[#B45309]',
    'High'     => 'bg-[#FFEDD5] text-[#C2410C]',
    'Critical' => 'bg-error-container text-on-error-container',
];
?>

<div class="pl-64">
  <main class="relative pt-16 min-h-screen bg-surface">
    <div class="max-w-[1200px] mx-auto px-margin py-space-xl">
      <div class="flex flex-col w-full gap-space-lg">

        <!-- Page Header -->
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
          <div class="flex flex-col gap-space-xs">
            <h1 class="font-headline-h1 text-headline-h1 text-on-surface tracking-tight">My Tickets</h1>
            <p class="font-body-default text-body-default text-on-surface-variant">
              Track progress, view technician updates, cancel pending requests, or rate completed service.
            </p>
          </div>
          <a href="<?= BASE_URL ?>/user/create"
            class="h-10 px-space-md rounded-xl bg-primary-container hover:bg-primary text-on-primary font-body-medium text-body-medium font-semibold flex items-center gap-2 shadow-sm transition-colors self-start sm:self-auto shrink-0">
            <span class="material-symbols-outlined text-[18px]">add</span>
            <span>Report an Issue</span>
          </a>
        </section>

        <!-- Flash Messages -->
        <?php if (!empty($success)): ?>
          <div class="p-space-md rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#065F46] flex items-center gap-space-sm font-body-medium text-body-medium">
            <span class="material-symbols-outlined text-[20px] text-[#059669]">check_circle</span>
            <span><?= htmlspecialchars($success) ?></span>
          </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
          <div class="p-space-md rounded-xl bg-error-container border border-error/20 text-on-error-container flex items-center gap-space-sm font-body-medium text-body-medium">
            <span class="material-symbols-outlined text-[20px] text-error">error</span>
            <span><?= htmlspecialchars($error) ?></span>
          </div>
        <?php endif; ?>

        <!-- Filter Tabs & Search Bar -->
        <section class="p-space-md rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
          <div class="flex items-center gap-1.5 flex-wrap">
            <?php
              $tabs = [
                ''            => 'All',
                'Pending'     => 'Pending',
                'Assigned'    => 'Assigned',
                'In_Progress' => 'In Progress',
                'Completed'   => 'Completed',
                'Closed'      => 'Closed',
              ];
            ?>
            <?php foreach ($tabs as $val => $label): ?>
              <?php
                $isActive = ($currentStatus === $val);
                $tabUrl = BASE_URL . '/user/tickets' . ($val !== '' || $searchQuery !== '' ? '?' . http_build_query(array_filter(['status' => $val, 'q' => $searchQuery], fn($v) => $v !== '')) : '');
              ?>
              <a href="<?= htmlspecialchars($tabUrl) ?>"
                class="h-8 px-3 rounded-lg font-label-default text-label-default flex items-center transition-colors <?= $isActive ? 'bg-primary-container text-on-primary font-semibold' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface' ?>">
                <?= htmlspecialchars($label) ?>
              </a>
            <?php endforeach; ?>
          </div>

          <form method="GET" action="<?= BASE_URL ?>/user/tickets" class="flex items-center gap-2 w-full lg:w-auto">
            <?php if ($currentStatus !== ''): ?>
              <input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>">
            <?php endif; ?>
            <div class="relative flex-1 lg:w-64">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[18px]">search</span>
              <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>"
                placeholder="Search code, title, room..."
                class="w-full h-9 pl-9 pr-3 rounded-lg border border-surface-variant bg-surface-container-low text-[13px] text-on-surface focus:bg-surface-container-lowest focus:border-secondary outline-none transition-colors">
            </div>
            <button type="submit"
              class="h-9 px-3 rounded-lg bg-secondary hover:bg-on-secondary-container text-on-secondary font-label-default text-label-default cursor-pointer transition-colors">
              Filter
            </button>
          </form>
        </section>

        <!-- Tickets List -->
        <section class="flex flex-col gap-space-sm">
          <?php if (empty($tickets)): ?>
            <div class="p-12 rounded-xl bg-surface-container-lowest border border-[#E2E8F0] text-center flex flex-col items-center gap-3">
              <div class="w-12 h-12 rounded-full bg-surface-container-low text-secondary flex items-center justify-center">
                <span class="material-symbols-outlined text-[26px]">inbox</span>
              </div>
              <h3 class="font-headline-h3 text-headline-h3 text-on-surface">No tickets found</h3>
              <p class="font-body-default text-body-default text-on-surface-variant max-w-md">
                <?= ($currentStatus !== '' || $searchQuery !== '') ? 'Try clearing your filter or search keyword.' : 'You have not reported any classroom issues yet.' ?>
              </p>
              <?php if ($currentStatus !== '' || $searchQuery !== ''): ?>
                <a href="<?= BASE_URL ?>/user/tickets" class="h-9 px-4 rounded-lg bg-surface-container-low hover:bg-surface-container text-secondary font-body-medium text-small-regular flex items-center">
                  Clear Filters
                </a>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <?php foreach ($tickets as $t): ?>
              <?php
                $st = $statusStyles[$t['status']] ?? $statusStyles['Pending'];
                $prClass = $priorityStyles[$t['priority']] ?? $priorityStyles['Medium'];
              ?>
              <article class="p-space-md rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm hover:border-secondary/40 transition-all flex flex-col gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                  <div class="flex items-center gap-space-sm flex-wrap">
                    <a href="<?= BASE_URL ?>/user/tickets/detail/<?= (int) $t['ticket_id'] ?>"
                      class="font-semibold text-secondary hover:underline text-[14px]">
                      <?= htmlspecialchars($t['ticket_code']) ?>
                    </a>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-label-default text-[12px] font-medium <?= $st['bg'] ?> <?= $st['text'] ?>">
                      <span class="w-1.5 h-1.5 rounded-full <?= $st['dot'] ?>"></span>
                      <?= htmlspecialchars($st['label']) ?>
                    </span>
                    <span class="px-2 py-0.5 rounded font-caption text-caption font-semibold <?= $prClass ?>">
                      <?= htmlspecialchars($t['priority']) ?>
                    </span>
                    <span class="font-medium text-on-surface text-[14px]">
                      <?= htmlspecialchars($t['title']) ?>
                    </span>
                  </div>

                  <div class="flex items-center gap-1 font-caption text-caption text-on-surface-variant font-medium shrink-0">
                    <span class="material-symbols-outlined text-[15px] text-outline">schedule</span>
                    <span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($t['created_at']))) ?></span>
                  </div>
                </div>

                <p class="text-[13px] text-on-surface-variant line-clamp-2">
                  <?= htmlspecialchars($t['description']) ?>
                </p>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-surface-variant/30 text-[12px]">
                  <div class="flex items-center gap-3 flex-wrap text-on-surface-variant">
                    <span class="inline-flex items-center gap-1">
                      <span class="material-symbols-outlined text-[15px] text-outline">location_on</span>
                      <?= htmlspecialchars($t['building'] . ' - ' . $t['room_number']) ?>
                    </span>
                    <span class="inline-flex items-center gap-1">
                      <span class="material-symbols-outlined text-[15px] text-outline">category</span>
                      <?= htmlspecialchars($t['category_name']) ?>
                    </span>
                    <?php if (!empty($t['asset_name'])): ?>
                      <span class="inline-flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px] text-outline">devices</span>
                        <?= htmlspecialchars($t['asset_code'] . ' - ' . $t['asset_name']) ?>
                      </span>
                    <?php endif; ?>
                  </div>

                  <div class="flex items-center gap-2 shrink-0 self-end sm:self-auto">
                    <?php if ($t['status'] === 'Pending'): ?>
                      <form method="POST" action="<?= BASE_URL ?>/user/tickets/cancel"
                        onsubmit="return confirm('Are you sure you want to cancel and delete ticket <?= htmlspecialchars($t['ticket_code']) ?>?');">
                        <input type="hidden" name="ticket_id" value="<?= (int) $t['ticket_id'] ?>">
                        <button type="submit"
                          class="h-8 px-3 rounded-lg border border-error/30 text-error hover:bg-error-container/50 font-label-default text-label-default flex items-center gap-1 transition-colors cursor-pointer">
                          <span class="material-symbols-outlined text-[15px]">cancel</span>
                          <span>Cancel Ticket</span>
                        </button>
                      </form>
                    <?php endif; ?>

                    <?php if ($t['status'] === 'Completed' && empty($t['survey_id'])): ?>
                      <a href="<?= BASE_URL ?>/user/rate?id=<?= (int) $t['ticket_id'] ?>"
                        class="h-8 px-3 rounded-lg bg-[#059669] hover:bg-[#047857] text-white font-label-default text-label-default flex items-center gap-1 transition-colors">
                        <span class="material-symbols-outlined text-[15px]">star</span>
                        <span>Rate Service</span>
                      </a>
                    <?php endif; ?>

                    <a href="<?= BASE_URL ?>/user/tickets/detail/<?= (int) $t['ticket_id'] ?>"
                      class="h-8 px-3 rounded-lg bg-surface-container-low hover:bg-surface-container text-secondary font-semibold flex items-center gap-1 transition-colors">
                      <span>View Details</span>
                      <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                    </a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </section>

      </div>
    </div>
  </main>
</div>

<!-- Ticket Detail Modal (tự mở khi truy cập /user/tickets/detail/{id}) -->
<?php if (!empty($detailTicket)): ?>
  <?php $dst = $statusStyles[$detailTicket['status']] ?? $statusStyles['Pending']; ?>
  <div id="ticket-detail-modal"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-on-surface/50 backdrop-blur-xs">
    <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-surface-container-lowest border border-[#E2E8F0] shadow-2xl p-space-lg flex flex-col gap-space-md">

      <div class="flex items-start justify-between gap-3 pb-3 border-b border-surface-variant/40">
        <div class="flex flex-col gap-1">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="font-semibold text-secondary text-[14px]"><?= htmlspecialchars($detailTicket['ticket_code']) ?></span>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[12px] font-medium <?= $dst['bg'] ?> <?= $dst['text'] ?>">
              <?= htmlspecialchars($dst['label']) ?>
            </span>
          </div>
          <h2 class="font-headline-h2 text-headline-h2 text-on-surface font-semibold">
            <?= htmlspecialchars($detailTicket['title']) ?>
          </h2>
        </div>
        <a href="<?= BASE_URL ?>/user/tickets"
          class="p-1.5 rounded-lg text-outline hover:text-on-surface hover:bg-surface-container-low transition-colors" title="Close">
          <span class="material-symbols-outlined text-[20px]">close</span>
        </a>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-surface-container-low/60 text-[13px]">
        <div><span class="text-on-surface-variant">Location:</span> <span class="font-medium text-on-surface"><?= htmlspecialchars($detailTicket['building'] . ' - ' . $detailTicket['room_number']) ?></span></div>
        <div><span class="text-on-surface-variant">Category:</span> <span class="font-medium text-on-surface"><?= htmlspecialchars($detailTicket['category_name']) ?></span></div>
        <div><span class="text-on-surface-variant">Equipment:</span> <span class="font-medium text-on-surface"><?= htmlspecialchars(!empty($detailTicket['asset_name']) ? $detailTicket['asset_code'] . ' - ' . $detailTicket['asset_name'] : 'General Facility') ?></span></div>
        <div><span class="text-on-surface-variant">Priority:</span> <span class="font-medium text-on-surface"><?= htmlspecialchars($detailTicket['priority']) ?></span></div>
      </div>

      <div class="flex flex-col gap-1">
        <span class="font-label-default text-label-default text-on-surface font-semibold">Description</span>
        <p class="text-[14px] text-on-surface whitespace-pre-line"><?= htmlspecialchars($detailTicket['description']) ?></p>
      </div>

      <?php if (!empty($detailTicket['image_path'])): ?>
        <div class="flex flex-col gap-1.5">
          <span class="font-label-default text-label-default text-on-surface font-semibold">Attached Photo</span>
          <img src="<?= BASE_URL . '/' . htmlspecialchars($detailTicket['image_path']) ?>" alt="Issue Photo"
            class="max-h-64 rounded-xl border border-[#E2E8F0] object-contain bg-surface-container-low">
        </div>
      <?php endif; ?>

      <!-- Status Timeline -->
      <div class="flex flex-col gap-2 pt-2 border-t border-surface-variant/40">
        <span class="font-label-default text-label-default text-on-surface font-semibold">Progress History</span>
        <?php if (empty($detailLogs)): ?>
          <p class="text-[13px] text-on-surface-variant">No status updates recorded yet.</p>
        <?php else: ?>
          <div class="flex flex-col gap-2">
            <?php foreach ($detailLogs as $log): ?>
              <div class="flex items-start gap-2.5 text-[13px] p-2.5 rounded-lg bg-surface-container-low/50">
                <span class="material-symbols-outlined text-[18px] text-secondary mt-0.5">history</span>
                <div class="flex flex-col gap-0.5">
                  <div class="font-medium text-on-surface">
                    Status changed to <span class="text-secondary font-semibold"><?= htmlspecialchars($log['new_status']) ?></span>
                    <span class="text-on-surface-variant font-normal">by <?= htmlspecialchars($log['changed_by_name']) ?></span>
                  </div>
                  <?php if (!empty($log['notes'])): ?>
                    <p class="text-on-surface-variant"><?= htmlspecialchars($log['notes']) ?></p>
                  <?php endif; ?>
                  <span class="font-caption text-caption text-outline"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at']))) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2 border-t border-surface-variant/40">
        <?php if ($detailTicket['status'] === 'Completed' && empty($detailTicket['survey_id'])): ?>
          <a href="<?= BASE_URL ?>/user/rate?id=<?= (int) $detailTicket['ticket_id'] ?>"
            class="h-9 px-4 rounded-lg bg-[#059669] hover:bg-[#047857] text-white font-body-medium text-small-regular flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px]">star</span>
            <span>Rate Service</span>
          </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/user/tickets"
          class="h-9 px-4 rounded-lg bg-primary-container hover:bg-primary text-on-primary font-body-medium text-small-regular flex items-center">
          Close
        </a>
      </div>

    </div>
  </div>
<?php endif; ?>

<?php
require_once APPROOT . '/app/Views/layouts/user/footer.php';
?>

<?php
/**
 * View: User Dashboard
 * Tương thích cả khi chạy qua MVC router (Apache/XAMPP) hoặc mở trực tiếp qua VS Code PHP Server (port 3000)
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

$page_title = 'Dashboard - Users Portal';
$breadcrumb_current = 'Dashboard';
$current_nav = 'dashboard';

require_once APPROOT . '/app/Views/layouts/user/header.php';
require_once APPROOT . '/app/Views/layouts/user/sidebar.php';
?>

<div class="pl-64">
  <main class="relative pt-16 min-h-screen bg-surface">
    <div class="max-w-[1200px] mx-auto px-margin py-space-xl">
      <div class="flex flex-col w-full gap-space-lg">

        <!-- Welcome Header -->
        <section class="flex flex-col gap-space-xs">
          <div class="flex items-center justify-between">
            <h1 class="font-headline-h1 text-headline-h1 text-on-surface tracking-tight">
              Welcome back, <?= htmlspecialchars($userName) ?>
            </h1>
          </div>
          <p class="font-body-default text-body-default text-on-surface-variant max-w-2xl">
            Track your reported issues or dispatch an on-duty technician for classroom equipment.
          </p>
        </section>

        <!-- Top Section: Completed Ticket Rating Banner -->
        <?php if (!empty($completedUnrated)): ?>
          <section class="relative overflow-hidden rounded-xl bg-surface-container-low shadow-sm transition-all duration-200" id="rating-banner">
            <div class="p-space-md flex flex-col md:flex-row md:items-center justify-between gap-space-md border border-surface-variant/50 rounded-xl bg-[#ECFDF5]/60">
              <div class="flex items-center gap-space-md min-w-0">
                <div class="w-9 h-9 rounded-full bg-[#D1FAE5] flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-[#059669] text-[22px]">check_circle</span>
                </div>
                <div class="flex items-center flex-wrap gap-2 min-w-0">
                  <p class="font-body-medium text-body-medium text-on-surface truncate">
                    <span class="font-semibold">Ticket <?= htmlspecialchars($completedUnrated['ticket_code']) ?></span> has been marked <span class="px-2 py-0.5 rounded-full text-[12px] font-semibold bg-[#D1FAE5] text-[#059669]">Completed</span> &middot; Rate Service &amp; Confirm Sign-off
                  </p>
                  <span class="material-symbols-outlined text-[16px] text-[#059669]">arrow_forward</span>
                </div>
              </div>
              <div class="flex items-center gap-space-sm shrink-0 self-end md:self-auto">
                <a href="<?= BASE_URL ?>/user/rate?id=<?= (int) $completedUnrated['ticket_id'] ?>" class="h-9 px-space-md rounded-full bg-[#059669] text-white font-body-medium text-caption flex items-center gap-1 shadow-sm hover:bg-[#047857] transition-colors cursor-pointer">
                  <span>Rate Service &#11088;</span>
                </a>
                <button class="w-8 h-8 rounded-full flex items-center justify-center text-outline hover:text-on-surface hover:bg-surface-container-high transition-colors cursor-pointer" onclick="document.getElementById('rating-banner').classList.add('hidden')" title="Dismiss notice" type="button">
                  <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
              </div>
            </div>
          </section>
        <?php endif; ?>

        <!-- Hero CTA Card (Full 12-Column Width) -->
        <section class="relative overflow-hidden rounded-xl bg-primary-container text-on-primary shadow-md">
          <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-secondary/20 blur-3xl pointer-events-none"></div>
          <div class="relative z-10 px-space-lg py-space-lg flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
            <div class="flex flex-col gap-1 max-w-2xl">
              <div class="flex items-center gap-space-xs font-caption text-caption uppercase tracking-wider text-on-primary-container">
                <span class="material-symbols-outlined text-[16px]">bolt</span>
                <span>Immediate On-Campus Response</span>
              </div>
              <h2 class="font-headline-h2 text-headline-h2 text-surface-container-lowest font-semibold leading-tight">Classroom equipment issue?</h2>
              <p class="font-body-default text-body-default text-primary-fixed-dim leading-relaxed">Report technical faults or facility issues for campus technical support.</p>
            </div>
            <div class="shrink-0 flex items-center">
              <a href="<?= BASE_URL ?>/user/tickets/create" class="group h-11 px-space-lg rounded-xl bg-secondary hover:bg-on-secondary-container text-on-secondary font-body-medium text-body-medium font-semibold flex items-center gap-space-sm shadow-md hover:shadow-lg transition-all cursor-pointer">
                <span>Start a Report</span>
                <span class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
              </a>
            </div>
          </div>
        </section>

        <!-- Active Tickets Section (Full Width) -->
        <section class="flex flex-col gap-space-md">
          <!-- Section Header -->
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-space-xs">
              <h2 class="font-headline-h2 text-headline-h2 text-on-surface font-semibold">Recent Tickets</h2>
            </div>
            <a class="font-body-medium text-body-medium text-secondary hover:text-on-secondary-container flex items-center gap-space-xs transition-colors group" href="<?= BASE_URL ?>/user/tickets">
              <span>View all tickets (<?= (int) ($myTicketsCount ?? 0) ?>)</span>
              <span class="material-symbols-outlined text-[18px] group-hover:translate-x-0.5 transition-transform">arrow_forward</span>
            </a>
          </div>

          <!-- Tickets Card List (Synced with Database) -->
          <?php
            $dashStatusStyles = [
              'Pending'     => ['bg' => 'bg-[#FEF3C7]', 'text' => 'text-[#B45309]', 'dot' => 'bg-[#B45309]', 'label' => 'Pending'],
              'Assigned'    => ['bg' => 'bg-[#DBEAFE]', 'text' => 'text-[#1D4ED8]', 'dot' => 'bg-[#1D4ED8]', 'label' => 'Assigned'],
              'Received'    => ['bg' => 'bg-[#E0E7FF]', 'text' => 'text-[#4338CA]', 'dot' => 'bg-[#4338CA]', 'label' => 'Received'],
              'In_Progress' => ['bg' => 'bg-[#EDE9FE]', 'text' => 'text-[#6D28D9]', 'dot' => 'bg-[#6D28D9]', 'label' => 'In Progress'],
              'Completed'   => ['bg' => 'bg-[#D1FAE5]', 'text' => 'text-[#059669]', 'dot' => 'bg-[#059669]', 'label' => 'Completed'],
              'Closed'      => ['bg' => 'bg-[#F1F5F9]', 'text' => 'text-[#475569]', 'dot' => 'bg-[#475569]', 'label' => 'Closed'],
            ];
            $dashPriorityStyles = [
              'Low'      => 'bg-[#F1F5F9] text-[#475569]',
              'Medium'   => 'bg-[#FEF3C7]/60 text-[#B45309]',
              'High'     => 'bg-[#FFEDD5] text-[#C2410C]',
              'Critical' => 'bg-error-container text-on-error-container',
            ];
            $recentList = $recentTickets ?? [];
          ?>
          <div class="flex flex-col gap-space-sm">
            <?php if (empty($recentList)): ?>
              <div class="p-8 rounded-xl bg-surface-container-lowest border border-[#E2E8F0] text-center text-on-surface-variant text-[14px]">
                You have no tickets yet. Click <strong>Start a Report</strong> above to submit your first issue.
              </div>
            <?php else: ?>
              <?php foreach ($recentList as $rt): ?>
                <?php
                  $st = $dashStatusStyles[$rt['status']] ?? $dashStatusStyles['Pending'];
                  $pr = $dashPriorityStyles[$rt['priority']] ?? $dashPriorityStyles['Medium'];
                ?>
                <article class="p-space-md rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm hover:border-secondary/40 transition-all flex flex-col gap-2.5">
                  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex items-center gap-space-sm flex-wrap">
                      <a href="<?= BASE_URL ?>/user/tickets/detail/<?= (int) $rt['ticket_id'] ?>" class="font-semibold text-secondary hover:underline text-[14px]">
                        <?= htmlspecialchars($rt['ticket_code']) ?>
                      </a>
                      <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-label-default text-[12px] font-medium <?= $st['bg'] ?> <?= $st['text'] ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= $st['dot'] ?>"></span><?= htmlspecialchars($st['label']) ?>
                      </span>
                      <span class="px-2 py-0.5 rounded font-caption text-caption font-semibold <?= $pr ?>">
                        <?= htmlspecialchars($rt['priority']) ?>
                      </span>
                      <span class="font-medium text-on-surface text-[14px]"><?= htmlspecialchars($rt['title']) ?></span>
                    </div>
                    <div class="flex items-center gap-1 font-caption text-caption text-on-surface-variant font-medium shrink-0">
                      <span class="material-symbols-outlined text-[15px] text-outline">schedule</span>
                      <span><?= htmlspecialchars(date('Y-m-d H:i', strtotime($rt['created_at']))) ?></span>
                    </div>
                  </div>
                  <div class="flex items-center justify-between gap-2 pt-2 border-t border-surface-variant/30 text-[12px]">
                    <div class="flex items-center gap-1 text-on-surface-variant truncate">
                      <span class="material-symbols-outlined text-[15px] text-outline shrink-0">location_on</span>
                      <span class="truncate">Room <?= htmlspecialchars($rt['room_number']) ?> &middot; <?= htmlspecialchars($rt['category_name']) ?></span>
                    </div>
                    <a href="<?= BASE_URL ?>/user/tickets/detail/<?= (int) $rt['ticket_id'] ?>" class="inline-flex items-center gap-0.5 font-semibold text-secondary hover:underline shrink-0 text-[12px]">
                      <span>View Details</span>
                      <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                    </a>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>

<?php
require_once APPROOT . '/app/Views/layouts/user/footer.php';
?>

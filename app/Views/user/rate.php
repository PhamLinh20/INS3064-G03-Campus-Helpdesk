<?php
/**
 * View: Rate Service (/user/rate?id={id})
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

$page_title = 'Rate Service - Campus Helpdesk';
$breadcrumb_current = 'Rate Service';
$current_nav = 'tickets';

require_once APPROOT . '/app/Views/layouts/user/header.php';
require_once APPROOT . '/app/Views/layouts/user/sidebar.php';

$t = $ticket ?? [];
$ticketId = (int) ($t['ticket_id'] ?? 0);
?>

<div class="pl-64">
  <main class="relative pt-16 min-h-screen bg-surface">
    <div class="max-w-[760px] mx-auto px-margin py-space-xl">
      <div class="flex flex-col w-full gap-space-lg">

        <!-- Header -->
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm">
          <div class="flex flex-col gap-space-xs">
            <h1 class="font-headline-h1 text-headline-h1 text-on-surface tracking-tight">Rate Service</h1>
            <p class="font-body-default text-body-default text-on-surface-variant">
              Confirm resolution quality and close your support ticket.
            </p>
          </div>
          <a href="<?= BASE_URL ?>/user/tickets"
            class="self-start sm:self-auto h-9 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest hover:bg-surface-container-low text-on-surface-variant font-body-medium text-small-regular flex items-center gap-1.5 transition-colors">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            <span>Back to My Tickets</span>
          </a>
        </section>

        <?php if (!empty($error)): ?>
          <div class="p-space-md rounded-xl bg-error-container border border-error/20 text-on-error-container flex items-center gap-space-sm font-body-medium text-body-medium">
            <span class="material-symbols-outlined text-[20px] text-error">error</span>
            <span><?= htmlspecialchars($error) ?></span>
          </div>
        <?php endif; ?>

        <!-- Ticket Summary Card -->
        <section class="rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm p-space-lg flex flex-col gap-3">
          <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-2">
              <span class="font-semibold text-secondary text-[14px]"><?= htmlspecialchars($t['ticket_code'] ?? '') ?></span>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[12px] font-medium bg-[#D1FAE5] text-[#059669]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>Completed
              </span>
            </div>
            <?php if (!empty($t['resolved_at'])): ?>
              <span class="font-caption text-caption text-on-surface-variant">
                Resolved: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($t['resolved_at']))) ?>
              </span>
            <?php endif; ?>
          </div>

          <h2 class="font-headline-h2 text-headline-h2 text-on-surface font-semibold">
            <?= htmlspecialchars($t['title'] ?? '') ?>
          </h2>

          <div class="flex items-center gap-4 flex-wrap text-[13px] text-on-surface-variant pt-1">
            <span class="inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-[16px] text-outline">location_on</span>
              <?= htmlspecialchars(($t['building'] ?? '') . ' - ' . ($t['room_number'] ?? '')) ?>
            </span>
            <span class="inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-[16px] text-outline">category</span>
              <?= htmlspecialchars($t['category_name'] ?? '') ?>
            </span>
            <?php if (!empty($t['asset_name'])): ?>
              <span class="inline-flex items-center gap-1">
                <span class="material-symbols-outlined text-[16px] text-outline">devices</span>
                <?= htmlspecialchars(($t['asset_code'] ?? '') . ' - ' . $t['asset_name']) ?>
              </span>
            <?php endif; ?>
          </div>
        </section>

        <!-- Survey Form Card -->
        <section class="rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm p-space-lg">
          <form method="POST" action="<?= BASE_URL ?>/user/rate?id=<?= $ticketId ?>" id="rate-service-form" class="flex flex-col gap-space-lg">
            <input type="hidden" name="ticket_id" value="<?= $ticketId ?>">
            <input type="hidden" name="rating_stars" id="rating_stars" value="<?= (int) ($old_stars ?? 0) ?>">

            <!-- Star Rating Picker -->
            <div class="flex flex-col items-center text-center gap-3 py-2">
              <label class="font-headline-h3 text-headline-h3 text-on-surface">
                How satisfied are you with the technical support? <span class="text-error">*</span>
              </label>

              <div class="flex items-center gap-2" id="star-picker" role="radiogroup" aria-label="Rating from 1 to 5 stars">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                  <button type="button" data-star="<?= $i ?>"
                    class="star-btn p-1.5 rounded-xl hover:bg-surface-container-low transition-transform hover:scale-110 cursor-pointer"
                    title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">
                    <span class="material-symbols-outlined text-[40px] text-outline-variant transition-colors"
                      style="font-variation-settings: 'FILL' 1;">star</span>
                  </button>
                <?php endfor; ?>
              </div>

              <span id="star-label" class="font-body-medium text-body-medium text-on-surface-variant min-h-[22px]">
                Click a star to rate (1 - 5)
              </span>
              <p id="star-client-error" class="hidden text-error font-small-regular text-small-regular"></p>
            </div>

            <!-- Feedback Comment -->
            <div class="flex flex-col gap-1.5">
              <label for="feedback_comment" class="font-label-default text-label-default text-on-surface font-semibold">
                Additional Comments <span class="text-on-surface-variant font-normal">(Optional)</span>
              </label>
              <textarea id="feedback_comment" name="feedback_comment" rows="4"
                placeholder="Share your experience with the technician's response time, attitude, and repair quality..."
                class="p-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors resize-y"><?= htmlspecialchars($old_feedback ?? '') ?></textarea>
            </div>

            <div class="p-3 rounded-xl bg-surface-container-low/70 border border-surface-variant/60 flex items-center gap-2.5 text-[13px] text-on-surface-variant">
              <span class="material-symbols-outlined text-[18px] text-secondary shrink-0">info</span>
              <span>Submitting your rating will automatically mark this ticket as <strong>Closed</strong>.</span>
            </div>

            <div class="flex items-center justify-end gap-space-sm pt-space-xs border-t border-surface-variant/40">
              <a href="<?= BASE_URL ?>/user/tickets"
                class="h-10 px-space-md rounded-lg border border-surface-variant text-on-surface-variant hover:bg-surface-container-low font-body-medium text-body-medium flex items-center transition-colors">
                Cancel
              </a>
              <button type="submit"
                class="h-10 px-space-lg rounded-lg bg-[#059669] hover:bg-[#047857] text-white font-body-medium text-body-medium font-semibold flex items-center gap-2 shadow-sm transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>Submit Rating &amp; Close Ticket</span>
              </button>
            </div>
          </form>
        </section>

      </div>
    </div>
  </main>
</div>

<script>
  (function () {
    const ratingInput = document.getElementById('rating_stars');
    const starBtns = document.querySelectorAll('#star-picker .star-btn');
    const starLabel = document.getElementById('star-label');
    const errEl = document.getElementById('star-client-error');

    const labels = {
      1: '1 / 5 - Very Dissatisfied',
      2: '2 / 5 - Dissatisfied',
      3: '3 / 5 - Neutral',
      4: '4 / 5 - Satisfied',
      5: '5 / 5 - Very Satisfied'
    };

    function renderStars(count) {
      starBtns.forEach(function (btn) {
        const val = parseInt(btn.dataset.star, 10);
        const icon = btn.querySelector('.material-symbols-outlined');
        if (val <= count) {
          icon.classList.remove('text-outline-variant');
          icon.classList.add('text-[#F59E0B]');
        } else {
          icon.classList.remove('text-[#F59E0B]');
          icon.classList.add('text-outline-variant');
        }
      });
      if (count > 0 && labels[count]) {
        starLabel.textContent = labels[count];
        starLabel.classList.remove('text-on-surface-variant');
        starLabel.classList.add('text-[#B45309]', 'font-semibold');
      } else {
        starLabel.textContent = 'Click a star to rate (1 - 5)';
        starLabel.classList.add('text-on-surface-variant');
        starLabel.classList.remove('text-[#B45309]', 'font-semibold');
      }
    }

    starBtns.forEach(function (btn) {
      btn.addEventListener('mouseenter', function () {
        renderStars(parseInt(btn.dataset.star, 10));
      });
      btn.addEventListener('click', function () {
        const val = parseInt(btn.dataset.star, 10);
        ratingInput.value = val;
        errEl.classList.add('hidden');
        renderStars(val);
      });
    });

    document.getElementById('star-picker')?.addEventListener('mouseleave', function () {
      renderStars(parseInt(ratingInput.value || '0', 10));
    });

    // Khôi phục sao nếu reload form
    const initialStars = parseInt(ratingInput.value || '0', 10);
    if (initialStars > 0) renderStars(initialStars);

    document.getElementById('rate-service-form')?.addEventListener('submit', function (e) {
      const stars = parseInt(ratingInput.value || '0', 10);
      if (stars < 1 || stars > 5) {
        e.preventDefault();
        errEl.textContent = 'Please select a star rating between 1 and 5.';
        errEl.classList.remove('hidden');
      }
    });
  })();
</script>

<?php
require_once APPROOT . '/app/Views/layouts/user/footer.php';
?>

<?php
/**
 * ==============================================================================
 * VIEW: Technician - Asset Lookup & Repair History (Read-Only - FR-T05)
 * URL: /technician/assets
 * ==============================================================================
 */
$page_title         = $page_title ?? 'Asset History Lookup - Campus Helpdesk';
$breadcrumb_current = $breadcrumb_current ?? 'Asset Lookup';
$current_nav        = 'assets';

require_once APPROOT . '/app/Views/layouts/technician/header.php';
require_once APPROOT . '/app/Views/layouts/technician/sidebar.php';

$assets          = $assets ?? [];
$buildings       = $buildings ?? [];
$categories      = $categories ?? [];
$search          = $search ?? '';
$filter_category = (int) ($filter_category ?? 0);
$filter_building = $filter_building ?? '';
$filter_status   = $filter_status ?? '';
$filter_quick    = $filter_quick ?? 'all';

$assetStatusBadge = [
    'Active'         => 'bg-emerald-50 text-emerald-700',
    'Faulty'         => 'bg-error-container text-error',
    'Under_Repair'   => 'bg-amber-50 text-amber-700',
    'Decommissioned' => 'bg-slate-100 text-slate-600',
];
?>

<div class="pl-64">
  <main class="relative pt-24 pb-12 px-8 w-full min-h-screen bg-background">
    <div class="max-w-[1400px] mx-auto flex flex-col w-full gap-6">

      <!-- Page Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h1 class="font-headline-h1 text-headline-h1 text-primary font-bold tracking-tight">Asset Lookup &amp; Repair History</h1>
          <p class="font-body-default text-body-default text-on-surface-variant mt-1">
            Inspect campus equipment specifications, fault frequency, and past maintenance records.
          </p>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/50 text-xs font-semibold text-on-surface-variant shadow-sm">
          <span class="material-symbols-outlined text-[16px] text-secondary">visibility</span>
          <span>Read-Only Access</span>
        </span>
      </div>

      <!-- Main Card -->
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/40 shadow-sm overflow-hidden">

        <!-- Quick Filter Pills + Search Bar -->
        <div class="px-6 py-4 border-b border-surface-variant/30 bg-surface-container-low/40 flex flex-col gap-3">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-on-surface-variant mr-1">Quick View:</span>
            <?php
              $quickPills = [
                  'all'          => 'All Assets',
                  'my_repaired'  => 'My Repaired Assets',
                  'high_risk'    => 'High Risk (Faults ≥ 3)',
                  'under_repair' => 'Under Repair',
                  'active'       => 'Operational',
              ];
              foreach ($quickPills as $qKey => $qLabel):
                $isQuick = ($filter_quick === $qKey);
                $qUrl = BASE_URL . '/technician/assets?' . http_build_query([
                    'quick'       => $qKey,
                    'q'           => $search,
                    'building'    => $filter_building,
                    'category_id' => $filter_category,
                    'status'      => $filter_status,
                ]);
            ?>
              <a href="<?= htmlspecialchars($qUrl) ?>"
                 class="px-3 py-1.5 rounded-full text-xs font-semibold transition <?= $isQuick ? 'bg-primary text-on-primary shadow-xs' : 'bg-surface-container-lowest border border-surface-variant/50 text-on-surface-variant hover:bg-surface-container' ?>">
                <?= htmlspecialchars($qLabel) ?>
              </a>
            <?php endforeach; ?>
          </div>

          <form method="GET" action="<?= BASE_URL ?>/technician/assets" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="quick" value="<?= htmlspecialchars($filter_quick) ?>">
            <div class="relative flex-1 min-w-[220px]">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
              <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                     placeholder="Search asset code, name, or room..."
                     class="w-full pl-9 pr-3 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
            </div>

            <select name="building" class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
              <option value="">All Buildings</option>
              <?php foreach ($buildings as $b): ?>
                <option value="<?= htmlspecialchars($b) ?>" <?= ($filter_building === $b) ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
              <?php endforeach; ?>
            </select>

            <select name="category_id" class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
              <option value="0">All Categories</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['category_id'] ?>" <?= ($filter_category === (int) $cat['category_id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cat['category_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <select name="status" class="px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-surface-variant/60 text-sm text-on-surface focus:outline-none focus:border-primary">
              <option value="">All Statuses</option>
              <?php foreach (['Active', 'Faulty', 'Under_Repair', 'Decommissioned'] as $st): ?>
                <option value="<?= $st ?>" <?= ($filter_status === $st) ? 'selected' : '' ?>><?= str_replace('_', ' ', $st) ?></option>
              <?php endforeach; ?>
            </select>

            <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:opacity-90 transition cursor-pointer">
              Search
            </button>

            <?php if ($search !== '' || $filter_building !== '' || $filter_category > 0 || $filter_status !== ''): ?>
              <a href="<?= BASE_URL ?>/technician/assets"
                 class="px-3 py-2 rounded-xl text-sm font-medium text-on-surface-variant hover:bg-surface-container transition">
                Reset
              </a>
            <?php endif; ?>
          </form>
        </div>

        <!-- Assets Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-surface-container-low text-on-surface-variant uppercase font-caption text-caption tracking-wider">
                <th class="py-3.5 px-5">Asset Code</th>
                <th class="py-3.5 px-4">Equipment Name</th>
                <th class="py-3.5 px-4">Category</th>
                <th class="py-3.5 px-4">Location</th>
                <th class="py-3.5 px-4">Status</th>
                <th class="py-3.5 px-4">Faults (90d / Total)</th>
                <th class="py-3.5 px-5 text-right">Repair History</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-surface-variant/30 text-sm">
              <?php if (empty($assets)): ?>
                <tr>
                  <td colspan="7" class="py-16 px-6 text-center text-on-surface-variant">
                    <span class="material-symbols-outlined text-[42px] opacity-40 block mb-2">inventory_2</span>
                    <p class="font-semibold text-on-surface">No equipment found</p>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($assets as $a): ?>
                  <?php $stClass = $assetStatusBadge[$a['status']] ?? 'bg-slate-100 text-slate-600'; ?>
                  <tr class="hover:bg-surface-container-low/60 transition-colors">
                    <td class="py-3.5 px-5 whitespace-nowrap">
                      <span class="font-mono font-bold text-primary bg-surface-container px-2.5 py-1 rounded-lg">
                        <?= htmlspecialchars($a['asset_code']) ?>
                      </span>
                    </td>
                    <td class="py-3.5 px-4 font-semibold text-primary">
                      <?= htmlspecialchars($a['asset_name']) ?>
                    </td>
                    <td class="py-3.5 px-4 text-xs text-on-surface-variant">
                      <?= htmlspecialchars($a['category_name']) ?>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                      <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container text-xs font-medium text-on-surface">
                        <span class="material-symbols-outlined text-[14px] text-secondary">location_on</span>
                        <?= htmlspecialchars($a['room_number']) ?>
                      </span>
                      <span class="text-xs text-on-surface-variant ml-1"><?= htmlspecialchars($a['building']) ?></span>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                      <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $stClass ?>">
                        <?= htmlspecialchars(str_replace('_', ' ', $a['status'])) ?>
                      </span>
                    </td>
                    <td class="py-3.5 px-4 text-xs font-semibold text-on-surface">
                      <span><?= (int) ($a['failures_3m'] ?? 0) ?> / <?= (int) ($a['total_failures'] ?? $a['fault_count']) ?></span>
                      <?php if ((int) $a['fault_count'] >= 3): ?>
                        <span class="ml-1.5 px-2 py-0.5 rounded-full bg-error-container text-error text-[10px] font-bold">High Risk</span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3.5 px-5 text-right whitespace-nowrap">
                      <button type="button" onclick="openAssetHistory(<?= (int) $a['asset_id'] ?>)"
                              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container text-primary text-xs font-semibold hover:bg-secondary-fixed transition cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">history</span>
                        <span>View History</span>
                      </button>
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

<!-- Read-Only Asset Repair History Modal -->
<div id="asset-history-modal" class="hidden fixed inset-0 z-50 bg-primary/40 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-surface-container-lowest rounded-2xl max-w-2xl w-full max-h-[85vh] flex flex-col shadow-xl border border-surface-variant/40 overflow-hidden">
    <div class="px-6 py-4 border-b border-surface-variant/40 flex items-center justify-between">
      <div>
        <h3 id="modal-asset-title" class="text-base font-bold text-primary">Asset Repair History</h3>
        <p id="modal-asset-meta" class="text-xs text-on-surface-variant mt-0.5"></p>
      </div>
      <button type="button" onclick="closeAssetHistory()" class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-low cursor-pointer">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <div id="modal-history-body" class="p-6 overflow-y-auto flex-1">
      <p class="text-sm text-on-surface-variant text-center py-8">Loading repair history...</p>
    </div>
  </div>
</div>

<script>
  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function openAssetHistory(assetId) {
    const modal = document.getElementById('asset-history-modal');
    const titleEl = document.getElementById('modal-asset-title');
    const metaEl  = document.getElementById('modal-asset-meta');
    const bodyEl  = document.getElementById('modal-history-body');

    modal.classList.remove('hidden');
    titleEl.textContent = 'Asset Repair History';
    metaEl.textContent  = 'Loading...';
    bodyEl.innerHTML    = '<p class="text-sm text-on-surface-variant text-center py-8">Loading maintenance records...</p>';

    fetch('<?= BASE_URL ?>/technician/assetHistory?id=' + encodeURIComponent(assetId))
      .then(res => res.json())
      .then(data => {
        if (!data.ok) {
          bodyEl.innerHTML = '<p class="text-sm text-error text-center py-8">' + escapeHtml(data.error || 'Failed to load history.') + '</p>';
          return;
        }
        const a = data.asset;
        titleEl.textContent = a.asset_code + ' — ' + a.asset_name;
        metaEl.textContent  = a.category_name + ' · ' + a.room_number + ' (' + a.building + ', Floor ' + a.floor + ') · Status: ' + a.status.replace('_', ' ');

        if (!data.history || data.history.length === 0) {
          bodyEl.innerHTML = '<div class="text-center py-10 text-on-surface-variant text-sm">No maintenance tickets recorded for this asset yet.</div>';
          return;
        }

        bodyEl.innerHTML = '<div class="flex flex-col gap-3">' + data.history.map(item => `
          <div class="p-4 rounded-xl bg-surface-container-low/60 border border-surface-variant/40">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="font-mono text-xs font-bold bg-surface-container px-2 py-0.5 rounded text-primary">${escapeHtml(item.ticket_code)}</span>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-surface-container-high text-primary">${escapeHtml(item.status.replace('_', ' '))}</span>
                <span class="text-xs font-medium text-on-surface-variant">${escapeHtml(item.priority)} Priority</span>
              </div>
              <span class="text-[11px] text-on-surface-variant">${escapeHtml(item.created_at)}</span>
            </div>
            <div class="text-sm font-semibold text-primary mt-2">${escapeHtml(item.title)}</div>
            <p class="text-xs text-on-surface-variant mt-1">${escapeHtml(item.description)}</p>
            <div class="flex flex-wrap items-center justify-between gap-2 mt-2.5 pt-2 border-t border-surface-variant/30 text-[11px] text-on-surface-variant">
              <span>Technician: <strong class="text-on-surface">${escapeHtml(item.technician_name || 'Unassigned')}</strong></span>
              <span>${item.resolved_at ? 'Resolved: ' + escapeHtml(item.resolved_at) : 'Not resolved yet'}</span>
            </div>
            ${item.proof_image ? `<a href="<?= BASE_URL ?>/${escapeHtml(item.proof_image)}" target="_blank" class="inline-flex items-center gap-1 mt-2 text-xs font-semibold text-secondary hover:underline">View Resolution Proof</a>` : ''}
          </div>
        `).join('') + '</div>';
      })
      .catch(() => {
        bodyEl.innerHTML = '<p class="text-sm text-error text-center py-8">Network error while loading repair history.</p>';
      });
  }

  function closeAssetHistory() {
    document.getElementById('asset-history-modal').classList.add('hidden');
  }
</script>

<?php
require_once APPROOT . '/app/Views/layouts/technician/footer.php';
?>

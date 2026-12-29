<?php
/**
 * ==============================================================================
 * VIEW: Manager - Classroom Management -> All Assets Tab (Full CRUD)
 * Matches All assets.png shell (Classroom | All Assets tabs) without conflicting with Classrooms page
 * ==============================================================================
 */
require_once APPROOT . '/app/Views/layouts/manager/header.php';
require_once APPROOT . '/app/Views/layouts/manager/sidebar.php';

$stats            = $stats ?? ['total_rooms' => 0, 'active_rooms' => 0, 'inactive_rooms' => 0, 'total_assets' => 0, 'open_incidents' => 0];
$assets           = $assets ?? [];
$classrooms       = $classrooms ?? [];
$categories       = $categories ?? [];
$search           = $search ?? '';
$filter_category  = (int) ($filter_category ?? 0);
$filter_classroom = (int) ($filter_classroom ?? 0);
$filter_status    = $filter_status ?? '';

$statusBadges = [
    'Active'         => 'bg-emerald-50 text-emerald-700',
    'Faulty'         => 'bg-rose-50 text-rose-700',
    'Under_Repair'   => 'bg-amber-50 text-amber-700',
    'Decommissioned' => 'bg-slate-100 text-slate-600',
];
?>

<div class="pl-64">
  <main class="relative pt-20 pb-10 px-8 w-full min-h-screen bg-[#F1F5F9]">
    <div class="max-w-[1400px] mx-auto flex flex-col w-full gap-5">

      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h1 class="text-2xl font-bold text-[#0B2A5B] tracking-tight">Classroom Management</h1>
        <button type="button" onclick="openAssetModal()"
                class="inline-flex items-center gap-2 px-4 py-2 bg-[#0B2A5B] hover:bg-[#071B3D] text-white rounded-xl text-xs font-semibold shadow-xs cursor-pointer transition">
          <span class="material-symbols-outlined text-[17px]">add_circle</span>
          <span>Add New Asset</span>
        </button>
      </div>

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

      <!-- 3 Compact Summary KPI Cards (Matches All assets.png) -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl p-4 border border-slate-200/80 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Classrooms</span>
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#1E4FA3] flex items-center justify-center">
              <span class="material-symbols-outlined text-[18px]">meeting_room</span>
            </div>
          </div>
          <div class="mt-2 flex items-baseline gap-2">
            <span class="text-2xl font-bold text-[#0B2A5B]"><?= (int) $stats['total_rooms'] ?></span>
            <span class="text-xs text-slate-500">Rooms</span>
          </div>
          <div class="mt-2 flex items-center gap-3 text-[11px]">
            <span class="px-2 py-0.5 rounded-full bg-blue-50 text-[#0B2A5B] font-semibold">&bull; <?= (int) $stats['active_rooms'] ?> Active</span>
            <span class="text-slate-500">&bull; <?= (int) $stats['inactive_rooms'] ?> Inactive</span>
          </div>
        </div>

        <div class="bg-white rounded-xl p-4 border border-slate-200/80 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Assigned Equipment</span>
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
              <span class="material-symbols-outlined text-[18px]">devices</span>
            </div>
          </div>
          <div class="mt-2 flex items-baseline gap-2">
            <span class="text-2xl font-bold text-[#0B2A5B]"><?= (int) $stats['total_assets'] ?></span>
            <span class="text-xs text-slate-500">Assets</span>
          </div>
          <div class="mt-2 flex items-center gap-3 text-[11px]">
            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">&bull; <?= (int) ($stats['active_assets'] ?? 0) ?> Active</span>
            <span class="text-rose-600 font-medium">&bull; <?= (int) ($stats['faulty_assets'] ?? 0) ?> Faulty / Repair</span>
          </div>
        </div>

        <div class="bg-white rounded-xl p-4 border border-slate-200/80 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Open Incidents</span>
            <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
              <span class="material-symbols-outlined text-[18px]">warning</span>
            </div>
          </div>
          <div class="mt-2 flex items-baseline gap-2">
            <span class="text-2xl font-bold text-rose-600"><?= (int) $stats['open_incidents'] ?></span>
            <span class="text-xs text-slate-500">Tickets in progress</span>
          </div>
          <div class="mt-2 text-[11px] text-slate-500">
            Across <span class="font-semibold text-slate-700"><?= (int) ($stats['affected_rooms'] ?? 0) ?></span> affected room(s)
          </div>
        </div>
      </div>

      <!-- Main Card with Underline Tabs (Classroom | All Assets) -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 pt-3 border-b border-slate-200 flex items-center gap-6">
          <a href="<?= BASE_URL ?>/manager/classrooms"
             class="pb-3 pt-2 text-sm font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
            Classroom
          </a>
          <a href="<?= BASE_URL ?>/manager/assets"
             class="pb-3 pt-2 text-sm font-semibold border-b-2 border-[#0B2A5B] text-[#0B2A5B] transition">
            All Assets
          </a>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="<?= BASE_URL ?>/manager/assets" class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center gap-3">
          <div class="relative flex-1 min-w-[220px]">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]">search</span>
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search asset code, name, or room..."
                   class="w-full pl-9 pr-3 py-2 rounded-xl bg-white border border-slate-200 text-sm text-slate-800 focus:outline-none focus:border-[#0B2A5B]">
          </div>

          <select name="category_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
            <option value="0">All Types</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['category_id'] ?>" <?= $filter_category === (int) $cat['category_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['category_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="classroom_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
            <option value="0">All Rooms</option>
            <?php foreach ($classrooms as $room): ?>
              <option value="<?= (int) $room['classroom_id'] ?>" <?= $filter_classroom === (int) $room['classroom_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($room['room_number']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="status" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#0B2A5B]">
            <option value="">All Status</option>
            <?php foreach (['Active', 'Faulty', 'Under_Repair', 'Decommissioned'] as $st): ?>
              <option value="<?= $st ?>" <?= $filter_status === $st ? 'selected' : '' ?>><?= str_replace('_', ' ', $st) ?></option>
            <?php endforeach; ?>
          </select>

          <?php if ($search !== '' || $filter_category > 0 || $filter_classroom > 0 || $filter_status !== ''): ?>
            <a href="<?= BASE_URL ?>/manager/assets" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">Reset</a>
          <?php endif; ?>

          <!-- View Switcher: Card Grid | Table -->
          <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 border border-slate-200/80 ml-auto">
            <button type="button" id="btn-view-grid" onclick="setAssetView('grid')" title="Card Grid View"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition">
              <span class="material-symbols-outlined text-[16px]">grid_view</span>
              <span>Cards</span>
            </button>
            <button type="button" id="btn-view-table" onclick="setAssetView('table')" title="Table View"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition">
              <span class="material-symbols-outlined text-[16px]">table_rows</span>
              <span>Table</span>
            </button>
          </div>
        </form>

        <!-- CARD GRID VIEW -->
        <div id="assets-grid-view" class="p-6">
          <?php if (empty($assets)): ?>
            <div class="py-12 text-center text-slate-400 text-sm">No assets found.</div>
          <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
              <?php foreach ($assets as $asset):
                $badge = $statusBadges[$asset['status']] ?? $statusBadges['Active'];
                $jsonAsset = htmlspecialchars(json_encode($asset, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                $catLower = strtolower($asset['category_name']);
                $icon = 'devices';
                if (strpos($catLower, 'projector') !== false) $icon = 'videocam';
                elseif (strpos($catLower, 'air') !== false || strpos($catLower, 'cool') !== false) $icon = 'ac_unit';
                elseif (strpos($catLower, 'mic') !== false || strpos($catLower, 'audio') !== false) $icon = 'mic';
                elseif (strpos($catLower, 'network') !== false || strpos($catLower, 'wi-fi') !== false) $icon = 'wifi';
                elseif (strpos($catLower, 'computer') !== false || strpos($catLower, 'software') !== false) $icon = 'computer';
              ?>
                <div class="rounded-2xl border border-slate-200/80 bg-white hover:border-[#0B2A5B]/40 hover:shadow-md transition p-4 flex flex-col justify-between gap-3.5">
                  <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                      <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0B2A5B] flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]"><?= $icon ?></span>
                      </div>
                      <div class="min-w-0">
                        <div class="font-semibold text-slate-900 text-sm truncate" title="<?= htmlspecialchars($asset['asset_name']) ?>"><?= htmlspecialchars($asset['asset_name']) ?></div>
                        <div class="text-xs font-mono text-slate-400 mt-0.5"><?= htmlspecialchars($asset['asset_code']) ?></div>
                      </div>
                    </div>
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0 <?= $badge ?>">
                      <?= htmlspecialchars(str_replace('_', ' ', $asset['status'])) ?>
                    </span>
                  </div>

                  <div class="grid grid-cols-2 gap-2 py-2.5 px-3 rounded-xl bg-slate-50/90 text-xs">
                    <div>
                      <span class="text-[10px] uppercase font-semibold text-slate-400 block">Room</span>
                      <span class="font-medium text-slate-700"><?= htmlspecialchars($asset['room_number']) ?> (<?= htmlspecialchars($asset['building']) ?>)</span>
                    </div>
                    <div>
                      <span class="text-[10px] uppercase font-semibold text-slate-400 block">Type</span>
                      <span class="font-medium text-slate-700 truncate block"><?= htmlspecialchars($asset['category_name']) ?></span>
                    </div>
                  </div>

                  <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-xs">
                    <div class="text-slate-500">
                      Failures: <strong class="text-slate-800"><?= (int) ($asset['total_failures'] ?? 0) ?></strong>
                      <span class="text-slate-300 mx-1">&middot;</span>
                      3M: <strong class="text-slate-800"><?= (int) $asset['failures_3m'] ?></strong>
                    </div>
                    <div class="inline-flex items-center gap-1">
                      <button type="button" onclick="openAssetDetail(<?= $jsonAsset ?>)" title="View Details"
                              class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-[#0B2A5B] inline-flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-[17px]">visibility</span>
                      </button>
                      <button type="button" onclick="openAssetModal(<?= $jsonAsset ?>)" title="Edit Asset"
                              class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-[#0B2A5B] inline-flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-[17px]">edit</span>
                      </button>
                      <?php if ($asset['status'] !== 'Decommissioned'): ?>
                        <a href="<?= BASE_URL ?>/manager/deleteAsset/<?= (int) $asset['asset_id'] ?>"
                           onclick="return confirm('Decommission asset <?= htmlspecialchars($asset['asset_code']) ?>? It will be marked inactive while preserving history.');"
                           title="Decommission (Set Inactive)"
                           class="w-7 h-7 rounded-lg hover:bg-rose-50 text-slate-500 hover:text-rose-600 inline-flex items-center justify-center">
                          <span class="material-symbols-outlined text-[17px]">block</span>
                        </a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- TABLE VIEW -->
        <div id="assets-table-view" class="hidden overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-[#0B2A5B] text-white/95 text-[11px] uppercase tracking-wider font-bold divide-x divide-white/15">
                <th class="py-3.5 px-5 text-center w-12">#</th>
                <th class="py-3.5 px-5">Asset Name</th>
                <th class="py-3.5 px-5">Type</th>
                <th class="py-3.5 px-5 text-center">Room</th>
                <th class="py-3.5 px-5 text-center">Total Failures</th>
                <th class="py-3.5 px-5 text-center">Failures (3 Months)</th>
                <th class="py-3.5 px-5 text-center">Status</th>
                <th class="py-3.5 px-5 text-center">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
              <?php if (empty($assets)): ?>
                <tr><td colspan="8" class="py-12 text-center text-slate-400">No assets found.</td></tr>
              <?php else: ?>
                <?php foreach ($assets as $idx => $asset): ?>
                  <?php
                    $badge = $statusBadges[$asset['status']] ?? $statusBadges['Active'];
                    $jsonAsset = htmlspecialchars(json_encode($asset, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                  ?>
                  <tr class="hover:bg-slate-50/80 transition align-middle">
                    <td class="py-3.5 px-5 text-center font-semibold text-[#1E4FA3]"><?= $idx + 1 ?></td>
                    <td class="py-3.5 px-5">
                      <div class="font-semibold text-slate-900"><?= htmlspecialchars($asset['asset_name']) ?></div>
                      <div class="text-xs font-mono text-slate-400 mt-0.5"><?= htmlspecialchars($asset['asset_code']) ?></div>
                    </td>
                    <td class="py-3.5 px-5 text-slate-700"><?= htmlspecialchars($asset['category_name']) ?></td>
                    <td class="py-3.5 px-5 text-center font-medium text-slate-700"><?= htmlspecialchars($asset['room_number']) ?></td>
                    <td class="py-3.5 px-5 text-center font-semibold text-slate-800"><?= (int) ($asset['total_failures'] ?? 0) ?></td>
                    <td class="py-3.5 px-5 text-center font-semibold text-slate-700"><?= (int) $asset['failures_3m'] ?></td>
                    <td class="py-3.5 px-5 text-center">
                      <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold <?= $badge ?>">
                        <?= htmlspecialchars(str_replace('_', ' ', $asset['status'])) ?>
                      </span>
                    </td>
                    <td class="py-3.5 px-5 text-center whitespace-nowrap">
                      <div class="inline-flex items-center gap-1">
                        <button type="button" onclick="openAssetDetail(<?= $jsonAsset ?>)" title="View Details"
                                class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-[#0B2A5B] inline-flex items-center justify-center cursor-pointer transition">
                          <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                        <button type="button" onclick="openAssetModal(<?= $jsonAsset ?>)" title="Edit Asset"
                                class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-[#0B2A5B] inline-flex items-center justify-center cursor-pointer transition">
                          <span class="material-symbols-outlined text-[18px]">edit</span>
                        </button>
                        <?php if ($asset['status'] !== 'Decommissioned'): ?>
                          <a href="<?= BASE_URL ?>/manager/deleteAsset/<?= (int) $asset['asset_id'] ?>"
                             onclick="return confirm('Decommission asset <?= htmlspecialchars($asset['asset_code']) ?>? It will be marked inactive while preserving history.');"
                             title="Decommission (Set Inactive)"
                             class="w-8 h-8 rounded-lg hover:bg-rose-50 text-slate-500 hover:text-rose-600 inline-flex items-center justify-center transition">
                            <span class="material-symbols-outlined text-[18px]">block</span>
                          </a>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="px-6 py-3.5 border-t border-slate-200/80 bg-slate-50/70 text-xs text-slate-500">
          Showing <?= count($assets) > 0 ? '1-' . count($assets) : '0' ?> of <?= count($assets) ?> assets
        </div>
      </div>

    </div>
  </main>
</div>

<!-- Create / Edit Asset Modal -->
<div id="asset-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/80 w-full max-w-lg overflow-hidden">
    <div class="px-6 py-4 bg-[#0B2A5B] text-white flex items-center justify-between">
      <h2 id="asset-modal-title" class="text-base font-bold">Add New Asset</h2>
      <button type="button" onclick="closeAssetModal()" class="p-1 rounded-lg text-white/70 hover:text-white hover:bg-white/10 cursor-pointer">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <form id="asset-form" method="POST" action="<?= BASE_URL ?>/manager/saveAsset" class="p-6 space-y-4">
      <input type="hidden" name="asset_id" id="asset_id" value="0">

      <div>
        <label class="block text-[13px] font-medium text-slate-600 mb-1.5" for="asset_code">Asset Code *</label>
        <input type="text" id="asset_code" name="asset_code" required placeholder="e.g. AST-007"
               class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-[13px] text-slate-800 focus:outline-none focus:border-[#0B2A5B]">
      </div>

      <div>
        <label class="block text-[13px] font-medium text-slate-600 mb-1.5" for="asset_name">Asset Name *</label>
        <input type="text" id="asset_name" name="asset_name" required placeholder="e.g. Epson Projector EB-X51"
               class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-[13px] text-slate-800 focus:outline-none focus:border-[#0B2A5B]">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-[13px] font-medium text-slate-600 mb-1.5" for="classroom_id">Room *</label>
          <select id="classroom_id" name="classroom_id" required
                  class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-[13px] text-slate-800 focus:outline-none focus:border-[#0B2A5B]">
            <option value="">-- Select Room --</option>
            <?php foreach ($classrooms as $room): ?>
              <option value="<?= (int) $room['classroom_id'] ?>"><?= htmlspecialchars($room['room_number'] . ' (' . $room['building'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-[13px] font-medium text-slate-600 mb-1.5" for="category_id">Type / Category *</label>
          <select id="category_id" name="category_id" required
                  class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-[13px] text-slate-800 focus:outline-none focus:border-[#0B2A5B]">
            <option value="">-- Select Type --</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-[13px] font-medium text-slate-600 mb-1.5" for="status">Status *</label>
        <select id="status" name="status" required
                class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-[13px] text-slate-800 focus:outline-none focus:border-[#0B2A5B]">
          <option value="Active">Active</option>
          <option value="Faulty">Faulty</option>
          <option value="Under_Repair">Under Repair</option>
          <option value="Decommissioned">Decommissioned</option>
        </select>
      </div>

      <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
        <button type="button" onclick="closeAssetModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">Cancel</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-[#0B2A5B] hover:bg-[#071B3D] text-white text-sm font-semibold cursor-pointer">Save Asset</button>
      </div>
    </form>
  </div>
</div>

<!-- Asset Detail Modal -->
<div id="asset-detail-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/80 w-full max-w-md overflow-hidden">
    <div class="px-6 py-4 bg-[#0B2A5B] text-white flex items-center justify-between">
      <div>
        <h2 id="ad-name" class="text-base font-bold"></h2>
        <span id="ad-code" class="text-xs font-mono text-blue-200"></span>
      </div>
      <button type="button" onclick="document.getElementById('asset-detail-modal').classList.add('hidden')" class="p-1 rounded-lg text-white/70 hover:text-white hover:bg-white/10 cursor-pointer">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>
    <div class="p-6 space-y-3 text-sm text-slate-700">
      <div class="flex justify-between py-1.5 border-b border-slate-100"><span class="text-slate-400">Type / Category</span><span id="ad-cat" class="font-medium text-slate-800"></span></div>
      <div class="flex justify-between py-1.5 border-b border-slate-100"><span class="text-slate-400">Location</span><span id="ad-room" class="font-medium text-slate-800"></span></div>
      <div class="flex justify-between py-1.5 border-b border-slate-100"><span class="text-slate-400">Status</span><span id="ad-status" class="font-semibold"></span></div>
      <div class="flex justify-between py-1.5 border-b border-slate-100"><span class="text-slate-400">Total Failures</span><span id="ad-total" class="font-semibold text-slate-900"></span></div>
      <div class="flex justify-between py-1.5"><span class="text-slate-400">Failures (Last 3 Months)</span><span id="ad-3m" class="font-semibold text-slate-900"></span></div>
    </div>
    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end">
      <button type="button" onclick="document.getElementById('asset-detail-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-[#0B2A5B] text-white text-xs font-semibold cursor-pointer">Close</button>
    </div>
  </div>
</div>

<script>
  function setAssetView(mode) {
    const gridEl  = document.getElementById('assets-grid-view');
    const tableEl = document.getElementById('assets-table-view');
    const btnGrid = document.getElementById('btn-view-grid');
    const btnTbl  = document.getElementById('btn-view-table');

    if (mode === 'table') {
      gridEl.classList.add('hidden');
      tableEl.classList.remove('hidden');
      btnTbl.classList.add('bg-white', 'text-[#0B2A5B]', 'shadow-xs');
      btnTbl.classList.remove('text-slate-500');
      btnGrid.classList.remove('bg-white', 'text-[#0B2A5B]', 'shadow-xs');
      btnGrid.classList.add('text-slate-500');
    } else {
      tableEl.classList.add('hidden');
      gridEl.classList.remove('hidden');
      btnGrid.classList.add('bg-white', 'text-[#0B2A5B]', 'shadow-xs');
      btnGrid.classList.remove('text-slate-500');
      btnTbl.classList.remove('bg-white', 'text-[#0B2A5B]', 'shadow-xs');
      btnTbl.classList.add('text-slate-500');
    }
    try { localStorage.setItem('manager_assets_view', mode); } catch (e) {}
  }

  setAssetView((function () {
    try { return localStorage.getItem('manager_assets_view') || 'grid'; } catch (e) { return 'grid'; }
  })());

  function openAssetDetail(asset) {
    document.getElementById('ad-name').textContent = asset.asset_name;
    document.getElementById('ad-code').textContent = asset.asset_code;
    document.getElementById('ad-cat').textContent = asset.category_name;
    document.getElementById('ad-room').textContent = `Room ${asset.room_number} (${asset.building}, Floor ${asset.floor ?? ''})`;
    document.getElementById('ad-status').textContent = (asset.status || '').replace('_', ' ');
    document.getElementById('ad-total').textContent = asset.total_failures ?? 0;
    document.getElementById('ad-3m').textContent = asset.failures_3m ?? 0;
    document.getElementById('asset-detail-modal').classList.remove('hidden');
  }

  function openAssetModal(asset = null) {
    const titleEl = document.getElementById('asset-modal-title');
    if (asset) {
      titleEl.textContent = 'Edit Asset';
      document.getElementById('asset_id').value = asset.asset_id;
      document.getElementById('asset_code').value = asset.asset_code;
      document.getElementById('asset_name').value = asset.asset_name;
      document.getElementById('classroom_id').value = asset.classroom_id;
      document.getElementById('category_id').value = asset.category_id;
      document.getElementById('status').value = asset.status;
    } else {
      titleEl.textContent = 'Add New Asset';
      document.getElementById('asset-form').reset();
      document.getElementById('asset_id').value = 0;
    }
    document.getElementById('asset-modal').classList.remove('hidden');
  }

  function closeAssetModal() {
    document.getElementById('asset-modal').classList.add('hidden');
  }

  document.getElementById('asset-form').addEventListener('submit', function (e) {
    const code = document.getElementById('asset_code').value.trim();
    const name = document.getElementById('asset_name').value.trim();
    if (code.length < 3 || name.length < 2) {
      e.preventDefault();
      alert('Asset Code must be at least 3 characters and Asset Name at least 2 characters.');
    }
  });
</script>

<?php
require_once APPROOT . '/app/Views/layouts/manager/footer.php';
?>

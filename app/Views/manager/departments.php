<?php
/**
 * View: Departments Management (/master/departments)
 * - 4 thẻ thống kê: tổng phòng ban, đang hoạt động, danh mục liên kết, nhân sự thuộc phòng.
 * - Bảng phòng ban: tìm kiếm, lọc trạng thái, thêm/sửa bằng hộp thoại, bật/tắt is_active, xóa có xác nhận (FR-M05).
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

$rows = $rows ?? [];
$page_title = $page_title ?? 'Departments Management - Campus Helpdesk';
$breadcrumb_current = $breadcrumb_current ?? 'Departments Management';
$current_nav = $current_nav ?? 'departments';
$csrf_token = $csrf_token ?? '';
$flash = $flash ?? null;
$form_error = $form_error ?? null;

$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$base = BASE_URL . '/master/departments';

$total = count($rows);
$activeCount = 0;
$totalCategories = 0;
$totalStaff = 0;
foreach ($rows as $row) {
    if ((int) $row['is_active'] === 1) {
        $activeCount++;
    }
    $totalCategories += (int) ($row['category_count'] ?? 0);
    $totalStaff += (int) ($row['user_count'] ?? 0);
}
$inactiveCount = $total - $activeCount;

require_once APPROOT . '/app/Views/layouts/manager/header.php';
require_once APPROOT . '/app/Views/layouts/manager/sidebar.php';
?>

<div class="pl-64">
  <main class="relative pt-24 pb-12 px-8 w-full min-h-screen bg-background">
    <div class="max-w-[1400px] mx-auto flex flex-col w-full gap-6">

      <!-- Tiêu đề + nút thêm phòng ban -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-[28px] font-bold text-on-surface tracking-tight">Departments Management</h1>
            <span class="px-2.5 py-1 rounded-md bg-primary-fixed text-primary text-[11px] font-bold tracking-wider">FR-M05 ENFORCED</span>
          </div>
          <p class="mt-1 text-[14px] text-on-surface-variant">Manage campus departments responsible for handling incident categories and technical staff.</p>
        </div>
        <button type="button" class="js-open-create inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-primary text-white rounded-xl shadow-sm hover:bg-[#00225c] transition-colors font-medium text-[14px] shrink-0">
          <span class="material-symbols-outlined text-[20px]">add_circle</span>
          <span>Add Department</span>
        </button>
      </div>

      <?php if (is_array($flash) && !empty($flash['message'])): ?>
        <?php $flashOk = ($flash['type'] ?? '') === 'success'; ?>
        <div class="flex items-start gap-3 px-4 py-3 rounded-xl border <?= $flashOk ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-error-container border-error/20 text-on-error-container' ?>" role="status">
          <span class="material-symbols-outlined text-[20px]"><?= $flashOk ? 'check_circle' : 'error' ?></span>
          <p class="text-[14px] leading-6"><?= $e($flash['message']) ?></p>
        </div>
      <?php endif; ?>

      <!-- 4 thẻ thống kê -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <?php
          $cards = [
              ['Total Departments', $total, 'apartment', '<span class="px-2.5 py-0.5 rounded-full bg-primary-fixed text-primary font-medium">' . $activeCount . ' Active</span><span class="text-on-surface-variant">' . $inactiveCount . ' Inactive</span>'],
              ['Active Receiving', $activeCount, 'verified', '<span class="text-on-surface-variant">Open for ticket routing</span>'],
              ['Linked Categories', $totalCategories, 'category', '<span class="text-on-surface-variant">Protected from deletion (FR-M05)</span>'],
              ['Assigned Staff', $totalStaff, 'engineering', '<span class="text-on-surface-variant">Technicians &amp; department members</span>'],
          ];
        ?>
        <?php foreach ($cards as [$label, $value, $icon, $note]): ?>
          <div class="bg-surface-container-lowest rounded-2xl p-5 border border-surface-variant/30 border-b-4 border-b-primary shadow-sm">
            <div class="flex items-start justify-between">
              <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant"><?= $label ?></p>
                <p class="text-[28px] font-bold text-on-surface leading-tight mt-1"><?= (int) $value ?></p>
              </div>
              <span class="w-10 h-10 rounded-lg bg-primary-fixed text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[22px]"><?= $icon ?></span>
              </span>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px]"><?= $note ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Thanh tìm kiếm & lọc -->
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/30 shadow-sm p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 sm:max-w-[420px]">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
          <input id="dept-search" type="search" placeholder="Search department, code, contact..."
                 class="w-full h-10 pl-10 pr-3 bg-surface-container-low rounded-lg text-[14px] border border-transparent focus:border-primary focus:bg-white outline-none">
        </div>
        <select id="dept-status" class="h-10 px-3 pr-8 bg-surface-container-low rounded-lg text-[14px] text-on-surface border border-transparent focus:border-primary outline-none">
          <option value="all">All Status</option>
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>

      <!-- Bảng phòng ban -->
      <div class="bg-surface-container-lowest rounded-2xl border border-surface-variant/30 shadow-sm overflow-x-auto">
        <table class="w-full text-left">
          <thead>
            <tr class="bg-surface-container-low text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
              <th class="px-5 py-3">Dept Code</th>
              <th class="px-5 py-3">Department Name &amp; Scope</th>
              <th class="px-5 py-3">Contact Information</th>
              <th class="px-5 py-3 text-center">Linked Categories</th>
              <th class="px-5 py-3 text-center">Status</th>
              <th class="px-5 py-3 text-center">Actions</th>
            </tr>
          </thead>
          <tbody id="dept-body" class="divide-y divide-surface-variant/30">
            <?php foreach ($rows as $dept): ?>
              <?php
                $active = (int) $dept['is_active'] === 1;
                $linked = (int) ($dept['category_count'] ?? 0);
                $staff = (int) ($dept['user_count'] ?? 0);
                $record = [
                    'record_id' => (string) $dept['department_id'],
                    'department_code' => $dept['department_code'],
                    'department_name' => $dept['department_name'],
                    'description' => (string) ($dept['description'] ?? ''),
                    'contact_email' => (string) ($dept['contact_email'] ?? ''),
                    'contact_phone' => (string) ($dept['contact_phone'] ?? ''),
                    'is_active' => (string) (int) $dept['is_active'],
                ];
              ?>
              <tr class="hover:bg-surface-container-low/60 <?= $active ? '' : 'opacity-60' ?>"
                  data-status="<?= $active ? 1 : 0 ?>"
                  data-search="<?= $e(mb_strtolower($dept['department_code'] . ' ' . $dept['department_name'] . ' ' . ($dept['description'] ?? '') . ' ' . ($dept['contact_email'] ?? '') . ' ' . ($dept['contact_phone'] ?? ''))) ?>">
                <td class="px-5 py-4 text-[13px] font-bold font-mono text-[#1d4ed8]"><?= $e($dept['department_code']) ?></td>
                <td class="px-5 py-4 max-w-[320px]">
                  <p class="text-[13px] font-semibold text-on-surface"><?= $e($dept['department_name']) ?></p>
                  <?php if (!empty($dept['description'])): ?>
                    <p class="text-[12px] text-on-surface-variant truncate" title="<?= $e($dept['description']) ?>"><?= $e($dept['description']) ?></p>
                  <?php endif; ?>
                </td>
                <td class="px-5 py-4">
                  <p class="text-[13px] font-medium text-on-surface"><?= $e($dept['contact_email'] ?: '—') ?></p>
                  <?php if (!empty($dept['contact_phone'])): ?>
                    <p class="text-[12px] text-on-surface-variant"><?= $e($dept['contact_phone']) ?></p>
                  <?php endif; ?>
                </td>
                <td class="px-5 py-4 text-center">
                  <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[12px] font-medium <?= $linked > 0 ? 'bg-primary-fixed text-primary' : 'bg-slate-100 text-slate-500' ?>">
                    ● <?= $linked ?> <?= $linked === 1 ? 'Category' : 'Categories' ?>
                  </span>
                  <?php if ($staff > 0): ?>
                    <span class="block mt-1 text-[11px] text-on-surface-variant"><?= $staff ?> staff</span>
                  <?php endif; ?>
                </td>
                <td class="px-5 py-4 text-center">
                  <form method="post" action="<?= $base ?>" class="js-confirm-form inline"
                        data-confirm-title="<?= $e($active ? 'Deactivate Department' : 'Activate Department') ?>"
                        data-confirm-msg="<?= $e(($active ? 'Turn off ' : 'Turn on ') . $dept['department_name'] . '?') ?>"
                        data-confirm-btn="<?= $active ? 'Deactivate' : 'Activate' ?>">
                    <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
                    <input type="hidden" name="form_action" value="toggle">
                    <input type="hidden" name="record_id" value="<?= (int) $dept['department_id'] ?>">
                    <button type="submit" title="<?= $active ? 'Active' : 'Inactive' ?>"
                            class="relative inline-flex w-11 h-6 rounded-full transition-colors <?= $active ? 'bg-[#1d4ed8]' : 'bg-slate-300' ?>">
                      <span class="absolute top-0.5 <?= $active ? 'left-[22px]' : 'left-0.5' ?> w-5 h-5 rounded-full bg-white shadow"></span>
                    </button>
                  </form>
                </td>
                <td class="px-5 py-4">
                  <div class="flex items-center justify-center gap-3">
                    <button type="button" class="js-edit-dept text-[#1d4ed8] hover:text-primary" title="Edit"
                            data-record="<?= $e(json_encode($record, $jsonFlags)) ?>">
                      <span class="material-symbols-outlined text-[20px]">edit</span>
                    </button>
                    <form method="post" action="<?= $base ?>" class="js-confirm-form inline"
                          data-confirm-title="Delete Department"
                          data-confirm-msg="<?= $e('Delete department ' . $dept['department_name'] . '? This cannot be undone.') ?>"
                          data-confirm-btn="Delete" data-confirm-danger="1">
                      <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
                      <input type="hidden" name="form_action" value="delete">
                      <input type="hidden" name="record_id" value="<?= (int) $dept['department_id'] ?>">
                      <button type="submit" class="text-red-600 hover:text-red-800" title="Delete">
                        <span class="material-symbols-outlined text-[20px]">delete</span>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr id="dept-empty" class="<?= $rows ? 'hidden' : '' ?>">
              <td colspan="6" class="px-5 py-12 text-center text-[14px] text-on-surface-variant">No departments match your search.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<?php
$input = 'h-10 px-3 rounded-lg border border-outline-variant text-[14px] bg-white focus:border-primary outline-none';
$lbl = 'text-[11px] font-semibold uppercase tracking-wider text-on-surface';
?>

<!-- Hộp thoại Thêm / Sửa phòng ban -->
<div id="dept-modal" class="js-modal fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true">
  <div class="absolute inset-0 bg-black/40" data-close-modal></div>
  <form method="post" action="<?= $base ?>" class="relative w-full max-w-[500px] bg-white rounded-2xl shadow-xl px-8 py-7 flex flex-col gap-4">
    <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
    <input type="hidden" name="form_action" value="create">
    <input type="hidden" name="record_id" value="">
    <div>
      <h2 class="js-title text-[22px] font-bold text-on-surface">Add Department</h2>
      <p class="text-[13px] text-on-surface-variant">A receiving unit that handles routed incidents.</p>
    </div>
    <?php if (is_array($form_error) && !empty($form_error['errors'])): ?>
      <ul class="js-server-errors px-4 py-3 rounded-lg bg-error-container text-on-error-container text-[13px] list-disc list-inside">
        <?php foreach ($form_error['errors'] as $error): ?>
          <li><?= $e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <div class="grid grid-cols-3 gap-4">
      <label class="flex flex-col gap-1.5"><span class="<?= $lbl ?>">Code *</span>
        <input name="department_code" required maxlength="20" placeholder="IT" class="<?= $input ?> uppercase"></label>
      <label class="col-span-2 flex flex-col gap-1.5"><span class="<?= $lbl ?>">Department Name *</span>
        <input name="department_name" required maxlength="100" placeholder="IT Center" class="<?= $input ?>"></label>
    </div>
    <label class="flex flex-col gap-1.5"><span class="<?= $lbl ?>">Scope / Description</span>
      <input name="description" maxlength="255" placeholder="Technical infrastructure, software" class="<?= $input ?>"></label>
    <div class="grid grid-cols-2 gap-4">
      <label class="flex flex-col gap-1.5"><span class="<?= $lbl ?>">Contact Email</span>
        <input name="contact_email" type="email" maxlength="100" placeholder="it-support@campus.edu" class="<?= $input ?>"></label>
      <label class="flex flex-col gap-1.5"><span class="<?= $lbl ?>">Contact Phone</span>
        <input name="contact_phone" maxlength="20" placeholder="024..." class="<?= $input ?>"></label>
    </div>
    <label class="flex flex-col gap-1.5"><span class="<?= $lbl ?>">Status *</span>
      <select name="is_active" class="<?= $input ?>"><option value="1">Active</option><option value="0">Inactive</option></select></label>
    <p class="js-client-error hidden text-[13px] text-red-600"></p>
    <div class="grid grid-cols-2 gap-4 pt-2">
      <button type="button" data-close-modal class="h-10 text-[14px] font-medium text-on-surface hover:text-primary">Cancel</button>
      <button type="submit" class="js-submit h-10 rounded-lg bg-primary text-white text-[14px] font-medium hover:bg-[#00225c]">Create Department</button>
    </div>
  </form>
</div>

<!-- Hộp thoại xác nhận Xóa / Đổi trạng thái -->
<div id="confirm-modal" class="js-modal fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true">
  <div class="absolute inset-0 bg-black/40" data-close-modal></div>
  <div class="relative w-full max-w-[400px] bg-white rounded-2xl shadow-xl p-6 flex flex-col gap-4">
    <h3 id="confirm-title" class="text-[18px] font-bold text-on-surface">Confirm Action</h3>
    <p id="confirm-msg" class="text-[14px] text-on-surface-variant"></p>
    <div class="flex justify-end gap-3 pt-2">
      <button type="button" data-close-modal class="px-4 h-10 rounded-lg text-[14px] font-medium text-on-surface hover:bg-surface-container-low">Cancel</button>
      <button type="button" id="confirm-ok" class="px-5 h-10 rounded-lg text-white text-[14px] font-medium bg-primary hover:bg-[#00225c]">Confirm</button>
    </div>
  </div>
</div>

<script>
  (function () {
    const reopen = <?= json_encode($form_error, $jsonFlags) ?>;
    const modal = document.getElementById('dept-modal');
    const form = modal.querySelector('form');
    const confirmModal = document.getElementById('confirm-modal');
    let pendingForm = null;

    function openModal(mode, values) {
      const edit = mode === 'update';
      form.reset();
      Object.keys(values || {}).forEach(function (k) {
        if (form.elements[k]) form.elements[k].value = values[k];
      });
      if (!edit) form.elements.record_id.value = '';
      form.elements.form_action.value = edit ? 'update' : 'create';
      modal.querySelector('.js-title').textContent = edit ? 'Edit Department' : 'Add Department';
      modal.querySelector('.js-submit').textContent = edit ? 'Save Changes' : 'Create Department';
      modal.querySelector('.js-client-error').classList.add('hidden');
      modal.classList.remove('hidden'); modal.classList.add('flex');
      form.elements.department_code.focus();
    }

    function closeModals() {
      document.querySelectorAll('.js-modal').forEach(function (m) { m.classList.add('hidden'); m.classList.remove('flex'); });
      document.querySelectorAll('.js-server-errors').forEach(function (el) { el.remove(); });
      pendingForm = null;
    }

    document.querySelectorAll('.js-open-create').forEach(function (b) {
      b.addEventListener('click', function () { openModal('create', {}); });
    });
    document.querySelectorAll('.js-edit-dept').forEach(function (b) {
      b.addEventListener('click', function () { openModal('update', JSON.parse(b.dataset.record)); });
    });
    document.querySelectorAll('[data-close-modal]').forEach(function (el) { el.addEventListener('click', closeModals); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeModals(); });

    form.addEventListener('submit', function (ev) {
      const p = [];
      if (!/^[A-Za-z0-9_-]{2,20}$/.test(form.elements.department_code.value.trim())) p.push('Code must be 2–20 letters, numbers, - or _.');
      if (!form.elements.department_name.value.trim()) p.push('Enter the department name.');
      const mail = form.elements.contact_email.value.trim();
      if (mail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) p.push('Enter a valid contact email.');
      if (p.length) {
        ev.preventDefault();
        const el = form.querySelector('.js-client-error');
        el.textContent = p.join(' ');
        el.classList.remove('hidden');
      }
    });

    document.querySelectorAll('form.js-confirm-form').forEach(function (f) {
      f.addEventListener('submit', function (ev) {
        ev.preventDefault();
        pendingForm = f;
        document.getElementById('confirm-title').textContent = f.dataset.confirmTitle || 'Confirm Action';
        document.getElementById('confirm-msg').textContent = f.dataset.confirmMsg || 'Are you sure?';
        const okBtn = document.getElementById('confirm-ok');
        okBtn.textContent = f.dataset.confirmBtn || 'Confirm';
        okBtn.className = 'px-5 h-10 rounded-lg text-white text-[14px] font-medium '
          + (f.dataset.confirmDanger === '1' ? 'bg-red-600 hover:bg-red-700' : 'bg-primary hover:bg-[#00225c]');
        confirmModal.classList.remove('hidden'); confirmModal.classList.add('flex');
      });
    });
    document.getElementById('confirm-ok').addEventListener('click', function () {
      if (pendingForm) pendingForm.submit();
    });

    const search = document.getElementById('dept-search');
    const status = document.getElementById('dept-status');
    function apply() {
      const q = search.value.trim().toLowerCase();
      const s = status.value;
      let n = 0;
      document.querySelectorAll('#dept-body tr[data-search]').forEach(function (row) {
        const ok = (!q || row.dataset.search.indexOf(q) !== -1) && (s === 'all' || row.dataset.status === s);
        row.classList.toggle('hidden', !ok);
        if (ok) n++;
      });
      document.getElementById('dept-empty').classList.toggle('hidden', n !== 0);
    }
    search.addEventListener('input', apply);
    status.addEventListener('change', apply);

    if (reopen && reopen.values) {
      openModal(reopen.action === 'update' ? 'update' : 'create', reopen.values);
    }
  })();
</script>

<?php require_once APPROOT . '/app/Views/layouts/manager/footer.php'; ?>

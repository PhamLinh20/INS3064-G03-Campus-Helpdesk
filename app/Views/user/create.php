<?php
/**
 * View: Report an Issue (/user/create & /user/tickets/create)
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

$page_title = 'Report an Issue - Campus Helpdesk';
$breadcrumb_current = 'Report an Issue';
$current_nav = 'create';

require_once APPROOT . '/app/Views/layouts/user/header.php';
require_once APPROOT . '/app/Views/layouts/user/sidebar.php';

$buildings = $buildings ?? [];
$classrooms = $classrooms ?? [];
$assets = $assets ?? [];
$categories = $categories ?? [];
$old = $old ?? [];
?>

<div class="pl-64">
  <main class="relative pt-16 min-h-screen bg-surface">
    <div class="max-w-[960px] mx-auto px-margin py-space-xl">
      <div class="flex flex-col w-full gap-space-lg">

        <!-- Header -->
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm">
          <div class="flex flex-col gap-space-xs">
            <h1 class="font-headline-h1 text-headline-h1 text-on-surface tracking-tight">Report an Issue</h1>
            <p class="font-body-default text-body-default text-on-surface-variant">
              Submit a classroom equipment fault or facility issue for prompt technical support.
            </p>
          </div>
          <a href="<?= BASE_URL ?>/user/dashboard"
            class="self-start sm:self-auto h-9 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest hover:bg-surface-container-low text-on-surface-variant font-body-medium text-small-regular flex items-center gap-1.5 transition-colors">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            <span>Back to Dashboard</span>
          </a>
        </section>

        <!-- Success Banner -->
        <?php if (!empty($success)): ?>
          <div class="p-space-md rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#065F46] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-space-sm font-body-medium text-body-medium">
              <span class="material-symbols-outlined text-[22px] text-[#059669]">check_circle</span>
              <span><?= htmlspecialchars($success) ?></span>
            </div>
            <a href="<?= BASE_URL ?>/user/tickets"
              class="h-8 px-3 rounded-lg bg-[#059669] hover:bg-[#047857] text-white font-label-default text-label-default flex items-center gap-1 self-end sm:self-auto shrink-0 transition-colors">
              <span>View My Tickets</span>
              <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
          </div>
        <?php endif; ?>

        <!-- Error Banner -->
        <?php if (!empty($error)): ?>
          <div class="p-space-md rounded-xl bg-error-container border border-error/20 text-on-error-container flex items-center gap-space-sm font-body-medium text-body-medium">
            <span class="material-symbols-outlined text-[20px] text-error">error</span>
            <span><?= htmlspecialchars($error) ?></span>
          </div>
        <?php endif; ?>

        <!-- Report Form Card -->
        <section class="rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm p-space-lg">
          <form method="POST" action="<?= BASE_URL ?>/user/create" enctype="multipart/form-data" id="report-issue-form" class="flex flex-col gap-space-lg">

            <!-- Step 1: Location & Equipment -->
            <div class="flex flex-col gap-space-md">
              <div class="flex items-center gap-2 pb-2 border-b border-surface-variant/40">
                <span class="w-6 h-6 rounded-full bg-primary-container text-on-primary text-[12px] font-bold flex items-center justify-center">1</span>
                <h2 class="font-headline-h3 text-headline-h3 text-on-surface">Location &amp; Equipment</h2>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <!-- Building -->
                <div class="flex flex-col gap-1.5">
                  <label for="building" class="font-label-default text-label-default text-on-surface font-semibold">
                    Building <span class="text-error">*</span>
                  </label>
                  <select id="building" name="building" required
                    class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                    <option value="">-- Select Building --</option>
                    <?php foreach ($buildings as $b): ?>
                      <option value="<?= htmlspecialchars($b) ?>" <?= (($old['building'] ?? '') === $b) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- Classroom -->
                <div class="flex flex-col gap-1.5">
                  <label for="classroom_id" class="font-label-default text-label-default text-on-surface font-semibold">
                    Classroom / Lab <span class="text-error">*</span>
                  </label>
                  <select id="classroom_id" name="classroom_id" required
                    class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                    <option value="">-- Select Classroom --</option>
                  </select>
                </div>
              </div>

              <!-- Asset (Equipment) -->
              <div class="flex flex-col gap-1.5">
                <label for="asset_id" class="font-label-default text-label-default text-on-surface font-semibold">
                  Equipment / Asset <span class="text-on-surface-variant font-normal">(Optional if general facility issue)</span>
                </label>
                <select id="asset_id" name="asset_id"
                  class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                  <option value="">-- General Classroom / Other Facility (No specific asset) --</option>
                </select>
              </div>
            </div>

            <!-- Step 2: Issue Details -->
            <div class="flex flex-col gap-space-md">
              <div class="flex items-center gap-2 pb-2 border-b border-surface-variant/40">
                <span class="w-6 h-6 rounded-full bg-primary-container text-on-primary text-[12px] font-bold flex items-center justify-center">2</span>
                <h2 class="font-headline-h3 text-headline-h3 text-on-surface">Issue Details</h2>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <!-- Category -->
                <div class="flex flex-col gap-1.5">
                  <label for="category_id" class="font-label-default text-label-default text-on-surface font-semibold">
                    Issue Category <span class="text-error">*</span>
                  </label>
                  <select id="category_id" name="category_id" required
                    class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                      <option value="<?= (int) $cat['category_id'] ?>"
                        data-priority="<?= htmlspecialchars($cat['default_priority']) ?>"
                        <?= ((string) ($old['category_id'] ?? '') === (string) $cat['category_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name']) ?> (<?= htmlspecialchars($cat['department_name']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- Priority -->
                <div class="flex flex-col gap-1.5">
                  <label for="priority" class="font-label-default text-label-default text-on-surface font-semibold">
                    Urgency / Priority <span class="text-error">*</span>
                  </label>
                  <select id="priority" name="priority" required
                    class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                    <?php
                      $priorities = ['Low' => 'Low - Minor inconvenience', 'Medium' => 'Medium - Affects partial use', 'High' => 'High - Blocks teaching/learning', 'Critical' => 'Critical - Safety hazard / total outage'];
                      $selectedPrio = $old['priority'] ?? 'Medium';
                    ?>
                    <?php foreach ($priorities as $val => $label): ?>
                      <option value="<?= $val ?>" <?= ($selectedPrio === $val) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <!-- Title -->
              <div class="flex flex-col gap-1.5">
                <label for="title" class="font-label-default text-label-default text-on-surface font-semibold">
                  Issue Summary / Title <span class="text-error">*</span>
                </label>
                <input id="title" name="title" type="text" required maxlength="200"
                  value="<?= htmlspecialchars($old['title'] ?? '') ?>"
                  placeholder="e.g. Epson Projector flickering and HDMI port not detecting"
                  class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
              </div>

              <!-- Description -->
              <div class="flex flex-col gap-1.5">
                <label for="description" class="font-label-default text-label-default text-on-surface font-semibold">
                  Detailed Description <span class="text-error">*</span>
                </label>
                <textarea id="description" name="description" rows="4" required
                  placeholder="Describe what happened, when it started, and any error symptoms..."
                  class="p-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors resize-y"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
              </div>
            </div>

            <!-- Step 3: Photo Evidence -->
            <div class="flex flex-col gap-space-sm">
              <div class="flex items-center gap-2 pb-2 border-b border-surface-variant/40">
                <span class="w-6 h-6 rounded-full bg-primary-container text-on-primary text-[12px] font-bold flex items-center justify-center">3</span>
                <h2 class="font-headline-h3 text-headline-h3 text-on-surface">Attach Photo <span class="font-normal text-on-surface-variant text-[13px]">(Optional, max 5MB)</span></h2>
              </div>

              <label for="issue_image" id="dropzone"
                class="flex flex-col items-center justify-center gap-2 p-6 rounded-xl border-2 border-dashed border-surface-variant bg-surface-container-low/50 hover:bg-surface-container-low hover:border-secondary transition-colors cursor-pointer text-center">
                <span class="material-symbols-outlined text-[32px] text-secondary">add_a_photo</span>
                <div class="text-[13px] text-on-surface">
                  <span class="font-semibold text-secondary">Click to upload</span> or choose a photo of the faulty equipment
                </div>
                <span class="font-caption text-caption text-on-surface-variant">Supports JPG, PNG, WEBP &bull; Maximum size 5MB</span>
                <input id="issue_image" name="issue_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="hidden">
              </label>

              <!-- Preview Box -->
              <div id="image-preview-box" class="hidden items-center justify-between gap-3 p-3 rounded-xl border border-[#E2E8F0] bg-surface-container-low/40">
                <div class="flex items-center gap-3 min-w-0">
                  <img id="image-preview-thumb" src="" alt="Preview" class="w-14 h-14 rounded-lg object-cover border border-surface-variant shrink-0">
                  <div class="flex flex-col min-w-0">
                    <span id="image-preview-name" class="text-[13px] font-medium text-on-surface truncate"></span>
                    <span id="image-preview-size" class="text-[12px] text-on-surface-variant"></span>
                  </div>
                </div>
                <button type="button" id="remove-image-btn"
                  class="p-1.5 rounded-lg text-error hover:bg-error-container/50 transition-colors cursor-pointer" title="Remove photo">
                  <span class="material-symbols-outlined text-[20px]">delete</span>
                </button>
              </div>
              <p id="image-client-error" class="hidden text-error font-small-regular text-small-regular"></p>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center justify-end gap-space-sm pt-space-sm border-t border-surface-variant/40">
              <a href="<?= BASE_URL ?>/user/dashboard"
                class="h-10 px-space-md rounded-lg border border-surface-variant text-on-surface-variant hover:bg-surface-container-low font-body-medium text-body-medium flex items-center transition-colors">
                Cancel
              </a>
              <button type="submit"
                class="h-10 px-space-lg rounded-lg bg-primary-container hover:bg-primary text-on-primary font-body-medium text-body-medium font-semibold flex items-center gap-2 shadow-sm transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">send</span>
                <span>Submit Issue Report</span>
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
    const classrooms = <?= json_encode($classrooms, JSON_UNESCAPED_UNICODE) ?>;
    const assets = <?= json_encode($assets, JSON_UNESCAPED_UNICODE) ?>;
    const oldClassroomId = <?= json_encode((string) ($old['classroom_id'] ?? '')) ?>;
    const oldAssetId = <?= json_encode((string) ($old['asset_id'] ?? '')) ?>;

    const buildingSel = document.getElementById('building');
    const classroomSel = document.getElementById('classroom_id');
    const assetSel = document.getElementById('asset_id');
    const categorySel = document.getElementById('category_id');
    const prioritySel = document.getElementById('priority');

    function populateClassrooms(building, selectedId) {
      classroomSel.innerHTML = '<option value="">-- Select Classroom --</option>';
      const filtered = classrooms.filter(c => !building || c.building === building);
      filtered.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.classroom_id;
        opt.textContent = `${c.room_number} (Floor ${c.floor})`;
        if (String(c.classroom_id) === String(selectedId)) opt.selected = true;
        classroomSel.appendChild(opt);
      });
    }

    function populateAssets(classroomId, selectedAssetId) {
      assetSel.innerHTML = '<option value="">-- General Classroom / Other Facility (No specific asset) --</option>';
      if (!classroomId) return;
      const filtered = assets.filter(a => String(a.classroom_id) === String(classroomId));
      filtered.forEach(a => {
        const opt = document.createElement('option');
        opt.value = a.asset_id;
        opt.dataset.categoryId = a.category_id;
        opt.textContent = `${a.asset_code} - ${a.asset_name} (${a.status})`;
        if (String(a.asset_id) === String(selectedAssetId)) opt.selected = true;
        assetSel.appendChild(opt);
      });
    }

    buildingSel.addEventListener('change', function () {
      populateClassrooms(this.value, '');
      populateAssets('', '');
    });

    classroomSel.addEventListener('change', function () {
      populateAssets(this.value, '');
    });

    // Tự động chọn Category khi chọn Asset cụ thể
    assetSel.addEventListener('change', function () {
      const selectedOpt = this.options[this.selectedIndex];
      const catId = selectedOpt?.dataset?.categoryId;
      if (catId) {
        categorySel.value = catId;
        categorySel.dispatchEvent(new Event('change'));
      }
    });

    // Tự động gợi ý Priority mặc định theo Category
    categorySel.addEventListener('change', function () {
      const selectedOpt = this.options[this.selectedIndex];
      const defPrio = selectedOpt?.dataset?.priority;
      if (defPrio) {
        prioritySel.value = defPrio;
      }
    });

    // Khôi phục lại giá trị cũ nếu form bị lỗi và reload
    if (buildingSel.value) {
      populateClassrooms(buildingSel.value, oldClassroomId);
      if (oldClassroomId) {
        populateAssets(oldClassroomId, oldAssetId);
      }
    }

    // Xử lý preview & validate dung lượng ảnh (<= 5MB)
    const fileInput = document.getElementById('issue_image');
    const previewBox = document.getElementById('image-preview-box');
    const previewThumb = document.getElementById('image-preview-thumb');
    const previewName = document.getElementById('image-preview-name');
    const previewSize = document.getElementById('image-preview-size');
    const removeBtn = document.getElementById('remove-image-btn');
    const imgErr = document.getElementById('image-client-error');

    const MAX_BYTES = 5 * 1024 * 1024;
    const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    function clearImage() {
      fileInput.value = '';
      previewBox.classList.add('hidden');
      previewBox.classList.remove('flex');
      previewThumb.src = '';
    }

    fileInput.addEventListener('change', function () {
      imgErr.classList.add('hidden');
      imgErr.textContent = '';

      const file = this.files[0];
      if (!file) {
        clearImage();
        return;
      }

      if (!ALLOWED_TYPES.includes(file.type)) {
        clearImage();
        imgErr.textContent = 'Invalid file format. Only JPG, PNG, and WEBP images are allowed.';
        imgErr.classList.remove('hidden');
        return;
      }

      if (file.size > MAX_BYTES) {
        clearImage();
        imgErr.textContent = 'File size exceeds 5MB limit. Please choose a smaller image.';
        imgErr.classList.remove('hidden');
        return;
      }

      const reader = new FileReader();
      reader.onload = function (e) {
        previewThumb.src = e.target.result;
        previewName.textContent = file.name;
        previewSize.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
        previewBox.classList.remove('hidden');
        previewBox.classList.add('flex');
      };
      reader.readAsDataURL(file);
    });

    removeBtn.addEventListener('click', clearImage);
  })();
</script>

<?php
require_once APPROOT . '/app/Views/layouts/user/footer.php';
?>

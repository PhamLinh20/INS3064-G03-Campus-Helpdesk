<?php
/**
 * View: My Profile (/auth/profile & /user/profile)
 * Dùng chung cho cả 3 role (Student/Lecturer, Technician, Manager)
 */
if (!defined('APPROOT')) {
    define('APPROOT', dirname(__DIR__, 2));
}
if (!defined('BASE_URL')) {
    $configFile = APPROOT . '/config/config.php';
    if (file_exists($configFile)) {
        require_once $configFile;
    } else {
        define('BASE_URL', '');
    }
}

$role = $_SESSION['role'] ?? 'Student';
$layoutFolder = match ($role) {
    'Manager'    => 'manager',
    'Technician' => 'technician',
    default      => 'user',
};

$page_title = 'My Profile - Campus Helpdesk';
$breadcrumb_current = 'My Profile';
$current_nav = 'profile';

require_once APPROOT . '/app/Views/layouts/' . $layoutFolder . '/header.php';
require_once APPROOT . '/app/Views/layouts/' . $layoutFolder . '/sidebar.php';

$u = $user ?? [];
$fullName = $u['full_name'] ?? ($_SESSION['full_name'] ?? '');
$userCode = $u['user_code'] ?? ($_SESSION['user_code'] ?? 'N/A');
$email = $u['email'] ?? ($_SESSION['email'] ?? '');
$phone = $u['phone'] ?? '';
$deptName = $u['department_name'] ?? 'General / Campus-wide';
$lastLogin = !empty($u['last_login_at']) ? date('d/m/Y H:i', strtotime($u['last_login_at'])) : 'First session';
$actionUrl = $form_action ?? (BASE_URL . '/user/profile');
?>

<div class="pl-64">
  <main class="relative pt-16 min-h-screen bg-surface">
    <div class="max-w-[1000px] mx-auto px-margin py-space-xl">
      <div class="flex flex-col w-full gap-space-lg">

        <!-- Page Header -->
        <section class="flex flex-col gap-space-xs">
          <h1 class="font-headline-h1 text-headline-h1 text-on-surface tracking-tight">My Profile</h1>
          <p class="font-body-default text-body-default text-on-surface-variant">
            Manage your personal contact information and account security settings.
          </p>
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-space-lg items-start">

          <!-- Left Column: Account Summary Card -->
          <section class="lg:col-span-1 rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm p-space-lg flex flex-col items-center text-center gap-space-md">
            <div class="w-20 h-20 rounded-full bg-primary-container text-on-primary font-headline-h1 text-[24px] font-bold flex items-center justify-center shadow-md select-none">
              <?= htmlspecialchars($userInitials ?? 'U') ?>
            </div>
            <div class="flex flex-col gap-1 w-full">
              <h2 class="font-headline-h2 text-headline-h2 text-on-surface font-semibold truncate" title="<?= htmlspecialchars($fullName) ?>">
                <?= htmlspecialchars($fullName) ?>
              </h2>
              <p class="font-small-regular text-small-regular text-on-surface-variant truncate">
                <?= htmlspecialchars($email) ?>
              </p>
              <div class="mt-2 flex items-center justify-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full bg-surface-container-high text-primary-container font-label-default text-label-default font-semibold">
                  <?= htmlspecialchars($role) ?>
                </span>
                <span class="px-3 py-1 rounded-full bg-surface-container-low text-on-surface-variant font-label-default text-label-default">
                  <?= htmlspecialchars($userCode ?: 'N/A') ?>
                </span>
              </div>
            </div>

            <div class="w-full pt-space-md border-t border-surface-variant/40 flex flex-col gap-2 text-left text-[13px]">
              <div class="flex items-center justify-between gap-2">
                <span class="text-on-surface-variant">Department</span>
                <span class="font-medium text-on-surface text-right"><?= htmlspecialchars($deptName) ?></span>
              </div>
              <div class="flex items-center justify-between gap-2">
                <span class="text-on-surface-variant">Last Login</span>
                <span class="font-medium text-on-surface text-right"><?= htmlspecialchars($lastLogin) ?></span>
              </div>
            </div>
          </section>

          <!-- Right Column: Edit Profile & Change Password Forms -->
          <div class="lg:col-span-2 flex flex-col gap-space-lg">

            <!-- Card 1: Personal Information -->
            <section class="rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm p-space-lg">
              <div class="flex items-center gap-space-sm pb-space-md border-b border-surface-variant/40 mb-space-md">
                <span class="material-symbols-outlined text-secondary text-[22px]">badge</span>
                <h3 class="font-headline-h3 text-headline-h3 text-on-surface">Personal Information</h3>
              </div>

              <form method="POST" action="<?= htmlspecialchars($actionUrl) ?>" class="flex flex-col gap-space-md" id="profile-info-form">
                <input type="hidden" name="action" value="update_profile">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                  <!-- User Code (Read-only) -->
                  <div class="flex flex-col gap-1.5">
                    <label class="font-label-default text-label-default text-on-surface-variant">User / Student ID</label>
                    <input type="text" value="<?= htmlspecialchars($userCode) ?>" disabled
                      class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-low text-on-surface-variant cursor-not-allowed">
                  </div>

                  <!-- Role (Read-only) -->
                  <div class="flex flex-col gap-1.5">
                    <label class="font-label-default text-label-default text-on-surface-variant">System Role</label>
                    <input type="text" value="<?= htmlspecialchars($role) ?>" disabled
                      class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-low text-on-surface-variant cursor-not-allowed">
                  </div>
                </div>

                <!-- Email (Read-only) -->
                <div class="flex flex-col gap-1.5">
                  <label class="font-label-default text-label-default text-on-surface-variant">Campus Email <span class="text-outline">(Cannot be changed)</span></label>
                  <input type="email" value="<?= htmlspecialchars($email) ?>" disabled
                    class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-low text-on-surface-variant cursor-not-allowed">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                  <!-- Full Name -->
                  <div class="flex flex-col gap-1.5">
                    <label for="full_name" class="font-label-default text-label-default text-on-surface">
                      Full Name <span class="text-error">*</span>
                    </label>
                    <input id="full_name" name="full_name" type="text" required maxlength="100"
                      value="<?= htmlspecialchars($fullName) ?>"
                      class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                  </div>

                  <!-- Phone Number -->
                  <div class="flex flex-col gap-1.5">
                    <label for="phone" class="font-label-default text-label-default text-on-surface">Phone Number</label>
                    <input id="phone" name="phone" type="tel" maxlength="20" placeholder="e.g. 0903000001"
                      value="<?= htmlspecialchars($phone) ?>"
                      class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                  </div>
                </div>

                <div class="flex justify-end pt-space-xs">
                  <button type="submit"
                    class="h-10 px-space-lg rounded-lg bg-secondary hover:bg-on-secondary-container text-on-secondary font-body-medium text-body-medium flex items-center gap-2 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>Save Changes</span>
                  </button>
                </div>
              </form>
            </section>

            <!-- Card 2: Account Password & Active Session -->
            <section class="rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm p-space-lg flex flex-col gap-space-md">
              <!-- Account Password Row -->
              <div class="p-space-md rounded-xl border border-[#E2E8F0] bg-surface-container-lowest flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                <div class="flex items-start gap-space-md">
                  <div class="w-10 h-10 rounded-xl bg-surface-container-low text-secondary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">lock_reset</span>
                  </div>
                  <div class="flex flex-col gap-0.5">
                    <div class="flex items-center gap-3 flex-wrap">
                      <h3 class="font-headline-h3 text-headline-h3 text-on-surface">Account Password</h3>
                      <span class="text-on-surface-variant tracking-widest text-[14px] select-none">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                    </div>
                    <p class="font-small-regular text-small-regular text-on-surface-variant">
                      Protected with bcrypt hashing &bull; Strength: <span class="text-secondary font-medium">Strong</span>
                    </p>
                  </div>
                </div>

                <button type="button" id="open-password-modal-btn"
                  class="h-10 px-space-md rounded-lg bg-surface-container-low hover:bg-surface-container text-secondary font-body-medium text-body-medium flex items-center justify-center gap-2 transition-colors cursor-pointer shrink-0">
                  <span class="material-symbols-outlined text-[18px]">key</span>
                  <span>Change Password</span>
                </button>
              </div>

              <!-- Active Session & Login Audit -->
              <div class="flex flex-col gap-2">
                <span class="font-caption text-caption uppercase tracking-wider text-on-surface-variant font-semibold">
                  Active Session &amp; Login Audit
                </span>
                <div class="rounded-xl border border-[#E2E8F0] bg-surface-container-low/40 divide-y divide-[#E2E8F0]">
                  <div class="px-space-md py-3 flex items-center justify-between gap-2 text-[13px]">
                    <div class="flex items-center gap-2.5 text-on-surface">
                      <span class="material-symbols-outlined text-[18px] text-on-surface-variant">computer</span>
                      <span class="font-medium">Campus Web Portal (<?= htmlspecialchars($role) ?> Session)</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-[#D1FAE5] text-[#059669] font-caption text-caption font-semibold">Active</span>
                  </div>
                  <div class="px-space-md py-3 flex items-center justify-between gap-2 text-[13px]">
                    <div class="flex items-center gap-2.5 text-on-surface-variant">
                      <span class="material-symbols-outlined text-[18px] text-on-surface-variant">schedule</span>
                      <span>Current Session Started</span>
                    </div>
                    <span class="font-medium text-on-surface"><?= htmlspecialchars($lastLogin) ?></span>
                  </div>
                </div>
              </div>

              <div class="pt-space-xs border-t border-surface-variant/40 flex items-center gap-1.5 text-secondary font-small-regular text-small-regular">
                <span class="material-symbols-outlined text-[16px]">help</span>
                <span>Campus Security Policy: Never share your portal password with others.</span>
              </div>
            </section>

          </div>
        </div>

      </div>
    </div>
  </main>
</div>

<!-- Change Password Modal Pop-up -->
<?php $openPasswordModalOnLoad = (!empty($error) && ($_POST['action'] ?? '') === 'change_password'); ?>
<div id="change-password-modal"
  class="fixed inset-0 z-50 <?= $openPasswordModalOnLoad ? 'flex' : 'hidden' ?> items-center justify-center p-4 bg-on-surface/50 backdrop-blur-xs">
  <div class="w-full max-w-md rounded-2xl bg-surface-container-lowest border border-[#E2E8F0] shadow-2xl p-space-lg flex flex-col gap-space-md">

    <!-- Back / Close link -->
    <button type="button" id="close-password-modal-top"
      class="self-start flex items-center gap-1.5 text-on-surface-variant hover:text-on-surface font-small-regular text-small-regular transition-colors cursor-pointer">
      <span class="material-symbols-outlined text-[16px]">arrow_back</span>
      <span>Back to Profile Settings</span>
    </button>

    <!-- Modal Header -->
    <div class="flex items-center gap-3">
      <div class="w-11 h-11 rounded-xl bg-primary-container text-on-primary flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-[24px]">lock_reset</span>
      </div>
      <div>
        <h2 class="font-headline-h2 text-headline-h2 text-on-surface font-semibold">Change Password</h2>
      </div>
    </div>

    <?php if ($openPasswordModalOnLoad): ?>
      <div class="p-3 rounded-lg bg-error-container text-on-error-container text-[13px] flex items-center gap-2">
        <span class="material-symbols-outlined text-[18px] text-error shrink-0">error</span>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <!-- Modal Form -->
    <form method="POST" action="<?= htmlspecialchars($actionUrl) ?>" class="flex flex-col gap-space-md" id="change-password-form">
      <input type="hidden" name="action" value="change_password">

      <!-- Old Password -->
      <div class="flex flex-col gap-1.5">
        <label for="current_password" class="font-label-default text-label-default text-on-surface font-semibold">
          Old Password
        </label>
        <div class="relative">
          <input id="current_password" name="current_password" type="password" required
            placeholder="Enter current password"
            class="w-full h-11 pl-3.5 pr-10 rounded-xl border border-surface-variant bg-surface-container-low/60 text-on-surface focus:bg-surface-container-lowest focus:border-secondary outline-none transition-colors">
          <button type="button" data-toggle-pw="current_password"
            class="toggle-pw-btn absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface cursor-pointer" title="Show/Hide password">
            <span class="material-symbols-outlined text-[20px]">visibility</span>
          </button>
        </div>
      </div>

      <!-- New Password + Strength Meter -->
      <div class="flex flex-col gap-1.5">
        <label for="new_password" class="font-label-default text-label-default text-on-surface font-semibold">
          New Password
        </label>
        <div class="relative">
          <input id="new_password" name="new_password" type="password" required minlength="6"
            placeholder="Enter new password"
            class="w-full h-11 pl-3.5 pr-10 rounded-xl border border-surface-variant bg-surface-container-low/60 text-on-surface focus:bg-surface-container-lowest focus:border-secondary outline-none transition-colors">
          <button type="button" data-toggle-pw="new_password"
            class="toggle-pw-btn absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface cursor-pointer" title="Show/Hide password">
            <span class="material-symbols-outlined text-[20px]">visibility</span>
          </button>
        </div>
        <!-- Strength Bar -->
        <div class="flex items-center gap-3 mt-1">
          <div class="flex-1 h-1.5 rounded-full bg-surface-container-high overflow-hidden">
            <div id="pw-strength-bar" class="h-full w-0 rounded-full transition-all duration-200 bg-outline"></div>
          </div>
          <span id="pw-strength-label" class="font-caption text-caption text-on-surface-variant min-w-[56px] text-right">No entry</span>
        </div>
        <p class="flex items-center gap-1.5 font-small-regular text-small-regular text-on-surface-variant mt-0.5">
          <span class="material-symbols-outlined text-[15px] text-secondary">info</span>
          <span>Password must be at least 6 characters long</span>
        </p>
      </div>

      <!-- Confirm New Password -->
      <div class="flex flex-col gap-1.5">
        <label for="confirm_password" class="font-label-default text-label-default text-on-surface font-semibold">
          Confirm New Password
        </label>
        <div class="relative">
          <input id="confirm_password" name="confirm_password" type="password" required minlength="6"
            placeholder="Re-enter new password"
            class="w-full h-11 pl-3.5 pr-10 rounded-xl border border-surface-variant bg-surface-container-low/60 text-on-surface focus:bg-surface-container-lowest focus:border-secondary outline-none transition-colors">
          <button type="button" data-toggle-pw="confirm_password"
            class="toggle-pw-btn absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface cursor-pointer" title="Show/Hide password">
            <span class="material-symbols-outlined text-[20px]">visibility</span>
          </button>
        </div>
      </div>

      <p id="pw-client-error" class="hidden text-error font-small-regular text-small-regular"></p>

      <div class="flex flex-col gap-2 pt-1">
        <button type="submit"
          class="w-full h-11 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-body-medium text-body-medium font-semibold transition-colors cursor-pointer">
          Update Password
        </button>
        <button type="button" id="close-password-modal-btn"
          class="w-full h-9 rounded-xl text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low font-body-medium text-body-medium transition-colors cursor-pointer">
          Cancel
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  (function () {
    const modal = document.getElementById('change-password-modal');
    const openBtn = document.getElementById('open-password-modal-btn');
    const closeTop = document.getElementById('close-password-modal-top');
    const closeBtn = document.getElementById('close-password-modal-btn');

    function openModal() {
      modal.classList.remove('hidden');
      modal.classList.add('flex');
      document.getElementById('current_password')?.focus();
    }

    function closeModal() {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }

    openBtn?.addEventListener('click', openModal);
    closeTop?.addEventListener('click', closeModal);
    closeBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });

    // Toggle ẩn/hiện mật khẩu
    document.querySelectorAll('.toggle-pw-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const input = document.getElementById(btn.getAttribute('data-toggle-pw'));
        const icon = btn.querySelector('.material-symbols-outlined');
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        if (icon) icon.textContent = isPassword ? 'visibility_off' : 'visibility';
      });
    });

    // Đo độ mạnh mật khẩu real-time
    const newPwInput = document.getElementById('new_password');
    const bar = document.getElementById('pw-strength-bar');
    const label = document.getElementById('pw-strength-label');

    newPwInput?.addEventListener('input', function () {
      const val = newPwInput.value;
      if (!val) {
        bar.style.width = '0%';
        bar.className = 'h-full rounded-full transition-all duration-200 bg-outline';
        label.textContent = 'No entry';
        return;
      }

      let score = 0;
      if (val.length >= 6) score++;
      if (val.length >= 10) score++;
      if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
      if (/[0-9]/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;

      const levels = [
        { width: '25%', color: 'bg-error', text: 'Weak' },
        { width: '50%', color: 'bg-[#D97706]', text: 'Fair' },
        { width: '75%', color: 'bg-secondary', text: 'Good' },
        { width: '100%', color: 'bg-[#059669]', text: 'Strong' }
      ];
      const idx = Math.min(Math.max(score - 1, 0), 3);
      bar.style.width = levels[idx].width;
      bar.className = 'h-full rounded-full transition-all duration-200 ' + levels[idx].color;
      label.textContent = levels[idx].text;
    });

    // Client-side validation khi submit
    document.getElementById('change-password-form')?.addEventListener('submit', function (e) {
      const newPw = newPwInput.value;
      const confirmPw = document.getElementById('confirm_password').value;
      const errEl = document.getElementById('pw-client-error');

      errEl.classList.add('hidden');
      errEl.textContent = '';

      if (newPw.length < 6) {
        e.preventDefault();
        errEl.textContent = 'New password must be at least 6 characters long.';
        errEl.classList.remove('hidden');
        return;
      }

      if (newPw !== confirmPw) {
        e.preventDefault();
        errEl.textContent = 'New password and confirmation do not match.';
        errEl.classList.remove('hidden');
      }
    });
  })();
</script>

<?php
require_once APPROOT . '/app/Views/layouts/' . $layoutFolder . '/footer.php';
?>

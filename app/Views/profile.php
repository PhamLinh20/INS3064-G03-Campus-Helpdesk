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

            <!-- Card 2: Change Password -->
            <section class="rounded-xl bg-surface-container-lowest border border-[#E2E8F0] shadow-sm p-space-lg">
              <div class="flex items-center gap-space-sm pb-space-md border-b border-surface-variant/40 mb-space-md">
                <span class="material-symbols-outlined text-secondary text-[22px]">lock_reset</span>
                <h3 class="font-headline-h3 text-headline-h3 text-on-surface">Change Password</h3>
              </div>

              <form method="POST" action="<?= htmlspecialchars($actionUrl) ?>" class="flex flex-col gap-space-md" id="change-password-form">
                <input type="hidden" name="action" value="change_password">

                <div class="flex flex-col gap-1.5">
                  <label for="current_password" class="font-label-default text-label-default text-on-surface">
                    Current Password <span class="text-error">*</span>
                  </label>
                  <input id="current_password" name="current_password" type="password" required
                    placeholder="Enter your current password"
                    class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                  <div class="flex flex-col gap-1.5">
                    <label for="new_password" class="font-label-default text-label-default text-on-surface">
                      New Password <span class="text-error">*</span>
                    </label>
                    <input id="new_password" name="new_password" type="password" required minlength="6"
                      placeholder="Minimum 6 characters"
                      class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label for="confirm_password" class="font-label-default text-label-default text-on-surface">
                      Confirm New Password <span class="text-error">*</span>
                    </label>
                    <input id="confirm_password" name="confirm_password" type="password" required minlength="6"
                      placeholder="Re-enter new password"
                      class="h-10 px-3 rounded-lg border border-surface-variant bg-surface-container-lowest text-on-surface focus:border-secondary outline-none transition-colors">
                  </div>
                </div>

                <p id="pw-client-error" class="hidden text-error font-small-regular text-small-regular"></p>

                <div class="flex justify-end pt-space-xs">
                  <button type="submit"
                    class="h-10 px-space-lg rounded-lg bg-primary-container hover:bg-primary text-on-primary font-body-medium text-body-medium flex items-center gap-2 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">key</span>
                    <span>Update Password</span>
                  </button>
                </div>
              </form>
            </section>

          </div>
        </div>

      </div>
    </div>
  </main>
</div>

<script>
  // Client-side validation cho form đổi mật khẩu
  document.getElementById('change-password-form')?.addEventListener('submit', function (e) {
    const newPw = document.getElementById('new_password').value;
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
</script>

<?php
require_once APPROOT . '/app/Views/layouts/' . $layoutFolder . '/footer.php';
?>

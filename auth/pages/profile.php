<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$userId = require_login_page();
$user = auth_find_user_by_id($userId);
if ($user === null) {
    auth_logout();
    header('Location: login.php');
    exit;
}

$public = auth_public_user($user);
$prefs = auth_get_preferences($userId);

auth_render_header('Profile', 'profile');
?>
<section class="ss-card ss-auth-card">
  <p class="ss-eyebrow">Your account</p>
  <h1>Profile</h1>
  <p class="ss-lead">Student ID is fixed after sign-up. You can update your display name and gender.</p>

  <div id="auth-alert" class="ss-alert" hidden></div>

  <form id="profile-form" class="ss-form" novalidate>
    <label class="ss-field">
      <span>Student ID</span>
      <input type="text" value="<?= htmlspecialchars($public['student_id'], ENT_QUOTES, 'UTF-8') ?>" disabled>
    </label>

    <label class="ss-field">
      <span>Full name</span>
      <input type="text" name="full_name" maxlength="120" required
             value="<?= htmlspecialchars($public['full_name'], ENT_QUOTES, 'UTF-8') ?>">
    </label>

    <label class="ss-field">
      <span>Gender</span>
      <select name="gender">
        <?php
        $genders = [
            '' => 'Prefer not to say now',
            'female' => 'Female',
            'male' => 'Male',
            'other' => 'Other',
            'prefer_not_to_say' => 'Prefer not to say',
        ];
        $currentGender = (string) ($public['gender'] ?? '');
        foreach ($genders as $value => $label):
        ?>
          <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
            <?= $currentGender === $value ? 'selected' : '' ?>>
            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="ss-field">
      <span>Role</span>
      <input type="text" value="<?= htmlspecialchars($public['role'], ENT_QUOTES, 'UTF-8') ?>" disabled>
    </label>

    <button type="submit" class="ss-btn">Save profile</button>
  </form>

  <div class="ss-summary">
    <h2>Study preferences snapshot</h2>
    <?php if ($prefs === null): ?>
      <p class="ss-hint">No preferences saved yet. <a href="preferences.php">Set them now</a>.</p>
    <?php else: ?>
      <ul>
        <li>Room type: <strong><?= htmlspecialchars((string) ($prefs['room_type'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></strong></li>
        <li>Temperature: <strong><?= htmlspecialchars((string) ($prefs['temperature'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></strong></li>
        <li>Study time: <strong><?= htmlspecialchars((string) ($prefs['study_time'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></strong></li>
      </ul>
      <p class="ss-foot"><a href="preferences.php">Edit preferences</a></p>
    <?php endif; ?>
  </div>
</section>
<script>
  document.addEventListener('DOMContentLoaded', () => StudySpotAuth.bindProfileForm());
</script>
<?php
auth_render_footer();

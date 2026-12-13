<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$userId = require_login_page();
$prefs = auth_get_preferences($userId) ?? [
    'temperature' => null,
    'room_type' => null,
    'study_time' => null,
    'needs_step_free' => false,
    'needs_elevator' => false,
    'needs_adjustable_desk' => false,
    'needs_low_sensory' => false,
];

auth_render_header('Preferences', 'preferences');
?>
<section class="ss-card ss-auth-card">
  <p class="ss-eyebrow">Study preferences</p>
  <h1>Make yourself comfortable</h1>
  <p class="ss-lead">These answers help recommend quiet rooms, group spaces, and the right temperature.</p>

  <div id="auth-alert" class="ss-alert" hidden></div>

  <form id="preferences-form" class="ss-form" novalidate>
    <label class="ss-field">
      <span>Room type</span>
      <select name="room_type">
        <option value="" <?= empty($prefs['room_type']) ? 'selected' : '' ?>>No preference</option>
        <option value="quiet" <?= ($prefs['room_type'] ?? '') === 'quiet' ? 'selected' : '' ?>>Quiet study room</option>
        <option value="group" <?= ($prefs['room_type'] ?? '') === 'group' ? 'selected' : '' ?>>Group discussion space</option>
      </select>
    </label>

    <label class="ss-field">
      <span>Temperature</span>
      <select name="temperature">
        <option value="" <?= empty($prefs['temperature']) ? 'selected' : '' ?>>No preference</option>
        <option value="cool" <?= ($prefs['temperature'] ?? '') === 'cool' ? 'selected' : '' ?>>Cool</option>
        <option value="comfortable" <?= ($prefs['temperature'] ?? '') === 'comfortable' ? 'selected' : '' ?>>Comfortable</option>
        <option value="warm" <?= ($prefs['temperature'] ?? '') === 'warm' ? 'selected' : '' ?>>Warm</option>
      </select>
    </label>

    <label class="ss-field">
      <span>Preferred study time</span>
      <select name="study_time">
        <option value="" <?= empty($prefs['study_time']) ? 'selected' : '' ?>>No preference</option>
        <option value="morning" <?= ($prefs['study_time'] ?? '') === 'morning' ? 'selected' : '' ?>>Morning</option>
        <option value="afternoon" <?= ($prefs['study_time'] ?? '') === 'afternoon' ? 'selected' : '' ?>>Afternoon</option>
        <option value="evening" <?= ($prefs['study_time'] ?? '') === 'evening' ? 'selected' : '' ?>>Evening</option>
        <option value="late_night" <?= ($prefs['study_time'] ?? '') === 'late_night' ? 'selected' : '' ?>>Late night</option>
      </select>
    </label>

    <div class="ss-checks">
      <label>
        <input type="checkbox" name="needs_step_free" value="1"
          <?= !empty($prefs['needs_step_free']) ? 'checked' : '' ?>>
        Step-free access
      </label>
      <label>
        <input type="checkbox" name="needs_elevator" value="1"
          <?= !empty($prefs['needs_elevator']) ? 'checked' : '' ?>>
        Elevator nearby
      </label>
      <label>
        <input type="checkbox" name="needs_adjustable_desk" value="1"
          <?= !empty($prefs['needs_adjustable_desk']) ? 'checked' : '' ?>>
        Adjustable desk
      </label>
      <label>
        <input type="checkbox" name="needs_low_sensory" value="1"
          <?= !empty($prefs['needs_low_sensory']) ? 'checked' : '' ?>>
        Low-sensory space
      </label>
    </div>

    <button type="submit" class="ss-btn">Save preferences</button>
    <p class="ss-foot"><a href="profile.php">Back to profile</a></p>
  </form>
</section>
<script>
  document.addEventListener('DOMContentLoaded', () => StudySpotAuth.bindPreferencesForm());
</script>
<?php
auth_render_footer();

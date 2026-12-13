<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

if (current_user_id() !== null) {
    header('Location: profile.php');
    exit;
}

auth_render_header('Sign up', 'signup');
?>
<section class="ss-card ss-auth-card">
  <p class="ss-eyebrow">Create account</p>
  <h1>Join StudySpot</h1>
  <p class="ss-lead">Register with your student ID, then tell us how you like to study.</p>

  <div id="auth-alert" class="ss-alert" hidden></div>

  <form id="signup-form" class="ss-form" novalidate>
    <fieldset class="ss-fieldset">
      <legend>Account</legend>

      <label class="ss-field">
        <span>Student ID</span>
        <input type="text" name="student_id" maxlength="30" required autocomplete="username" placeholder="e.g. 10001">
      </label>

      <label class="ss-field">
        <span>Full name</span>
        <input type="text" name="full_name" maxlength="120" required autocomplete="name" placeholder="Your name">
      </label>

      <label class="ss-field">
        <span>Gender <em>(optional — helps room occupancy info)</em></span>
        <select name="gender">
          <option value="">Prefer not to say now</option>
          <option value="female">Female</option>
          <option value="male">Male</option>
          <option value="other">Other</option>
          <option value="prefer_not_to_say">Prefer not to say</option>
        </select>
      </label>

      <label class="ss-field">
        <span>Password</span>
        <input type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="At least 8 characters">
      </label>

      <label class="ss-field">
        <span>Confirm password</span>
        <input type="password" name="password_confirm" minlength="8" required autocomplete="new-password">
      </label>
    </fieldset>

    <fieldset class="ss-fieldset">
      <legend>Make yourself comfortable</legend>
      <p class="ss-hint">These preferences power room recommendations later.</p>

      <label class="ss-field">
        <span>Room type</span>
        <select name="room_type">
          <option value="">No preference yet</option>
          <option value="quiet">Quiet study room</option>
          <option value="group">Group discussion space</option>
        </select>
      </label>

      <label class="ss-field">
        <span>Temperature</span>
        <select name="temperature">
          <option value="">No preference yet</option>
          <option value="cool">Cool</option>
          <option value="comfortable">Comfortable</option>
          <option value="warm">Warm</option>
        </select>
      </label>

      <label class="ss-field">
        <span>Preferred study time</span>
        <select name="study_time">
          <option value="">No preference yet</option>
          <option value="morning">Morning</option>
          <option value="afternoon">Afternoon</option>
          <option value="evening">Evening</option>
          <option value="late_night">Late night</option>
        </select>
      </label>

      <div class="ss-checks">
        <label><input type="checkbox" name="needs_step_free" value="1"> Step-free access</label>
        <label><input type="checkbox" name="needs_elevator" value="1"> Elevator nearby</label>
        <label><input type="checkbox" name="needs_adjustable_desk" value="1"> Adjustable desk</label>
        <label><input type="checkbox" name="needs_low_sensory" value="1"> Low-sensory space</label>
      </div>
    </fieldset>

    <button type="submit" class="ss-btn">Create account</button>
    <p class="ss-foot">Already have an account? <a href="login.php">Log in</a></p>
  </form>
</section>
<script>
  document.addEventListener('DOMContentLoaded', () => StudySpotAuth.bindSignupForm());
</script>
<?php
auth_render_footer();

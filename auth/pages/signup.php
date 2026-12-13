<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

if (current_user_id() !== null) {
    header('Location: /Konde_group4/index.php');
    exit;
}

auth_render_gateway_start('Sign Up', 'signup');
?>
      <h1 class="ss-gateway-title">Create your account</h1>
      <p class="ss-gateway-lead">Join StudySpot to discover study rooms that match your preferences.</p>

      <div id="auth-alert" class="ss-alert" hidden></div>

      <form id="signup-form" class="ss-form ss-gateway-form-fields" novalidate>
        <label class="ss-field">
          <span>Full name</span>
          <input type="text" name="full_name" maxlength="120" required autocomplete="name" placeholder="Enter your full name">
        </label>

        <label class="ss-field">
          <span>Student ID</span>
          <input type="text" name="student_id" maxlength="30" required autocomplete="username" placeholder="Enter your student ID">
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
          <div class="ss-input-wrap">
            <input type="password" name="password" id="signup-password" minlength="8" required autocomplete="new-password" placeholder="Create a password">
            <button type="button" class="ss-eye-btn" data-toggle-password="signup-password" aria-label="Show password">
              <svg class="ss-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="ss-eye-shut" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path d="M3 3l18 18"/><path d="M10.6 10.6A3 3 0 0 0 12 15a3 3 0 0 0 2.4-1.2"/><path d="M9.9 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-4.2 4.8"/><path d="M6.1 6.1A17.3 17.3 0 0 0 2 12s3.5 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg>
            </button>
          </div>
        </label>

        <label class="ss-field">
          <span>Confirm password</span>
          <div class="ss-input-wrap">
            <input type="password" name="password_confirm" id="signup-password-confirm" minlength="8" required autocomplete="new-password" placeholder="Re-enter your password">
            <button type="button" class="ss-eye-btn" data-toggle-password="signup-password-confirm" aria-label="Show password">
              <svg class="ss-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="ss-eye-shut" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path d="M3 3l18 18"/><path d="M10.6 10.6A3 3 0 0 0 12 15a3 3 0 0 0 2.4-1.2"/><path d="M9.9 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-4.2 4.8"/><path d="M6.1 6.1A17.3 17.3 0 0 0 2 12s3.5 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg>
            </button>
          </div>
        </label>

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

        <label class="ss-terms">
          <input type="checkbox" name="agree_terms" value="1" required>
          <span>I agree to the <a href="#">Terms and Conditions</a> and <a href="#">Privacy Policy</a>.</span>
        </label>

        <button type="submit" class="ss-btn ss-btn-block">Create Account</button>
        <p class="ss-foot ss-foot-center">Already have an account? <a href="login.php">Log In</a></p>
      </form>
    </section>
<?php
auth_render_gateway_end();

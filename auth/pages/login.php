<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

if (current_user_id() !== null) {
    header('Location: /Konde_group4/index.php');
    exit;
}

$next = (string) ($_GET['next'] ?? '/Konde_group4/index.php');
if ($next === '' || str_contains($next, '://') || str_starts_with($next, '//')) {
    $next = '/Konde_group4/index.php';
}

auth_render_gateway_start('Log In', 'login');
?>
      <h1 class="ss-gateway-title">Welcome back</h1>
      <p class="ss-gateway-lead">Log in with your student ID to find rooms that fit how you study.</p>

      <div id="auth-alert" class="ss-alert" hidden></div>

      <form id="login-form" class="ss-form ss-gateway-form-fields" novalidate>
        <input type="hidden" name="next" value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>">

        <label class="ss-field">
          <span>Student ID</span>
          <input type="text" name="student_id" maxlength="30" required autocomplete="username" placeholder="Enter your student ID">
        </label>

        <label class="ss-field">
          <span>Password</span>
          <div class="ss-input-wrap">
            <input type="password" name="password" id="login-password" required autocomplete="current-password" placeholder="Enter your password">
            <button type="button" class="ss-eye-btn" data-toggle-password="login-password" aria-label="Show password">
              <svg class="ss-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="ss-eye-shut" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path d="M3 3l18 18"/><path d="M10.6 10.6A3 3 0 0 0 12 15a3 3 0 0 0 2.4-1.2"/><path d="M9.9 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-4.2 4.8"/><path d="M6.1 6.1A17.3 17.3 0 0 0 2 12s3.5 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg>
            </button>
          </div>
        </label>

        <button type="submit" class="ss-btn ss-btn-block">Log In</button>
        <p class="ss-foot ss-foot-center">New here? <a href="signup.php">Sign Up</a></p>
      </form>
    </section>
<?php
auth_render_gateway_end();

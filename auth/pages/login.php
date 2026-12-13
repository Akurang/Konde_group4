<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

if (current_user_id() !== null) {
    header('Location: profile.php');
    exit;
}

$next = (string) ($_GET['next'] ?? 'profile.php');
if ($next === '' || str_contains($next, '://') || str_starts_with($next, '//')) {
    $next = 'profile.php';
}

auth_render_header('Log in', 'login');
?>
<section class="ss-card ss-auth-card">
  <p class="ss-eyebrow">Welcome back</p>
  <h1>Log in to StudySpot</h1>
  <p class="ss-lead">Use your student ID and password.</p>

  <div id="auth-alert" class="ss-alert" hidden></div>

  <form id="login-form" class="ss-form" novalidate>
    <input type="hidden" name="next" value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>">

    <label class="ss-field">
      <span>Student ID</span>
      <input type="text" name="student_id" maxlength="30" required autocomplete="username" placeholder="e.g. 10001">
    </label>

    <label class="ss-field">
      <span>Password</span>
      <input type="password" name="password" required autocomplete="current-password">
    </label>

    <button type="submit" class="ss-btn">Log in</button>
    <p class="ss-foot">New here? <a href="signup.php">Create an account</a></p>
  </form>
</section>
<script>
  document.addEventListener('DOMContentLoaded', () => StudySpotAuth.bindLoginForm());
</script>
<?php
auth_render_footer();

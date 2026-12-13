<?php
declare(strict_types=1);

/**
 * Minimal HTML shell for auth pages.
 */
function auth_render_header(string $title, string $active = ''): void
{
    $userId = current_user_id();
    $name = $_SESSION['full_name'] ?? '';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> · StudySpot</title>
  <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body class="ss-page">
  <header class="ss-topbar">
    <a class="ss-brand" href="login.php">
      <span class="ss-brand-mark" aria-hidden="true"></span>
      StudySpot
    </a>
    <nav class="ss-nav" aria-label="Auth">
      <?php if ($userId === null): ?>
        <a href="login.php" <?= $active === 'login' ? 'aria-current="page"' : '' ?>>Log in</a>
        <a href="signup.php" <?= $active === 'signup' ? 'aria-current="page"' : '' ?>>Sign up</a>
      <?php else: ?>
        <a href="profile.php" <?= $active === 'profile' ? 'aria-current="page"' : '' ?>>Profile</a>
        <a href="preferences.php" <?= $active === 'preferences' ? 'aria-current="page"' : '' ?>>Preferences</a>
        <a href="logout.php">Log out</a>
      <?php endif; ?>
    </nav>
    <?php if ($userId !== null && $name !== ''): ?>
      <span class="ss-userchip"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></span>
    <?php endif; ?>
  </header>
  <main class="ss-main">
<?php
}

function auth_render_footer(bool $withJs = true): void
{
    ?>
  </main>
  <?php if ($withJs): ?>
  <script src="../assets/js/auth.js"></script>
  <?php endif; ?>
</body>
</html>
<?php
}

<?php
declare(strict_types=1);

/**
 * Minimal HTML shell for authenticated auth pages (profile / preferences).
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
    <a class="ss-brand" href="profile.php">
      <span class="ss-brand-mark" aria-hidden="true"></span>
      <span class="ss-brand-text">StudySpot</span>
    </a>
    <nav class="ss-nav" aria-label="Auth">
      <?php if ($userId === null): ?>
        <a href="login.php" <?= $active === 'login' ? 'aria-current="page"' : '' ?>>Log In</a>
        <a href="signup.php" <?= $active === 'signup' ? 'aria-current="page"' : '' ?>>Sign Up</a>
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

/**
 * Split-screen gateway shell (login / signup) matching the Figma design.
 */
function auth_render_gateway_start(string $title, string $active): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> · StudySpot</title>
  <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body class="ss-page ss-gateway">
  <div class="ss-gateway-shell">
    <section class="ss-gateway-form" aria-label="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
      <nav class="ss-auth-tabs" aria-label="Account">
        <a href="login.php" class="ss-auth-tab<?= $active === 'login' ? ' is-active' : '' ?>">Log In</a>
        <a href="signup.php" class="ss-auth-tab<?= $active === 'signup' ? ' is-active' : '' ?>">Sign Up</a>
      </nav>

      <div class="ss-gateway-brand">
        <span class="ss-brand-mark" aria-hidden="true"></span>
        <span class="ss-brand-text">StudySpot</span>
      </div>
<?php
}

function auth_render_promo_panel(): void
{
    ?>
    <aside class="ss-promo" aria-label="About StudySpot">
      <div class="ss-promo-inner">
        <div class="ss-promo-brand">
          <span class="ss-brand-mark" aria-hidden="true"></span>
          <div>
            <div class="ss-brand-text">StudySpot</div>
            <p class="ss-promo-eyebrow">Your campus study companion</p>
          </div>
        </div>

        <h2 class="ss-promo-title">Find your focus.<br>Make room for what’s next.</h2>
        <div class="ss-promo-rule" aria-hidden="true"></div>
        <p class="ss-promo-copy">The right room can change your whole study session. Your next great idea starts here.</p>

        <div class="ss-feature-grid">
          <article class="ss-feature-card">
            <span class="ss-feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 10.5V20h16V10.5M2 10l10-7 10 7M9 20v-6h6v6"/></svg>
            </span>
            <div>
              <h3>Study rooms</h3>
              <p>Room to do your best work</p>
            </div>
          </article>
          <article class="ss-feature-card">
            <span class="ss-feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12.5a7 7 0 0 1 14 0"/><path d="M8.5 12.5a3.5 3.5 0 0 1 7 0"/><circle cx="12" cy="16" r="1.2" fill="currentColor" stroke="none"/></svg>
            </span>
            <div>
              <h3>Reliable Wi‑Fi</h3>
              <p>Stay connected to your work</p>
            </div>
          </article>
          <article class="ss-feature-card">
            <span class="ss-feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v10"/><path d="M9 8h6"/><path d="M8 21h8"/><path d="M10 13h4l-1 8h-2l-1-8z"/></svg>
            </span>
            <div>
              <h3>Power nearby</h3>
              <p>Keep your ideas charged</p>
            </div>
          </article>
          <article class="ss-feature-card">
            <span class="ss-feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 18h6"/><path d="M10 21h4"/><path d="M12 3a5 5 0 0 0-3 9c.6.7 1 1.5 1 2.5h4c0-1 .4-1.8 1-2.5a5 5 0 0 0-3-9z"/></svg>
            </span>
            <div>
              <h3>Better lighting</h3>
              <p>Find your brighter corner</p>
            </div>
          </article>
          <article class="ss-feature-card ss-feature-wide">
            <span class="ss-feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11z"/><circle cx="12" cy="10" r="2.2"/></svg>
            </span>
            <div>
              <h3>Easy to find</h3>
              <p>Your campus, mapped out</p>
            </div>
          </article>
        </div>

        <p class="ss-promo-foot">A little quiet. A lot of possibility.</p>
      </div>
    </aside>
<?php
}

function auth_render_gateway_end(bool $withJs = true): void
{
    auth_render_promo_panel();
    ?>
  </div>
  <?php if ($withJs): ?>
  <script src="../assets/js/auth.js"></script>
  <?php endif; ?>
</body>
</html>
<?php
}

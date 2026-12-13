<?php
declare(strict_types=1);

/**
 * Shared top navigation. Expects includes/bootstrap.php already loaded.
 */
function render_app_nav(string $active = ''): void
{
    $base = app_base();
    $name = (string) ($_SESSION['full_name'] ?? '');
    $loggedIn = current_user_id() !== null;
    $items = [
        'home'        => [$base . '/index.php', 'Home'],
        'rooms'       => [$base . '/rooms/index.php', 'Rooms'],
        'checkin'     => [$base . '/checkin-checkout/pages/check-in.html', 'Check-in'],
        'conditions'  => [$base . '/modules/room_conditions/pages/conditions.php', 'Conditions'],
        'reviews'     => [$base . '/reviews-recommendations/pages/recommendations.html', 'Reviews'],
        'profile'     => [$base . '/auth/pages/profile.php', 'Profile'],
    ];
    ?>
<header class="ss-app-topbar">
  <a class="ss-app-brand" href="<?= htmlspecialchars($base . '/index.php', ENT_QUOTES, 'UTF-8') ?>">
    <span class="ss-app-mark" aria-hidden="true"></span>
    StudySpot
  </a>
  <nav class="ss-app-nav" aria-label="Main">
    <?php foreach ($items as $key => [$href, $label]): ?>
      <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
         <?= $active === $key ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="ss-app-user">
    <?php if ($loggedIn): ?>
      <?php if ($name !== ''): ?>
        <span class="ss-app-chip"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
      <a href="<?= htmlspecialchars($base . '/auth/pages/logout.php', ENT_QUOTES, 'UTF-8') ?>">Log out</a>
    <?php else: ?>
      <a href="<?= htmlspecialchars($base . '/auth/pages/login.php', ENT_QUOTES, 'UTF-8') ?>">Log in</a>
    <?php endif; ?>
  </div>
</header>
<?php
}

<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/nav.php';

require_login_redirect();
$base = app_base();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>StudySpot</title>
  <link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css', ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="ss-app">
<?php render_app_nav('home'); ?>
<main class="ss-app-main">
  <section class="ss-app-hero">
    <h1>Find your focus</h1>
    <p>Browse study rooms, check in when you arrive, check conditions, and leave reviews for the next student.</p>
  </section>

  <div class="ss-app-grid">
    <a class="ss-app-tile" href="<?= htmlspecialchars($base . '/rooms/index.php', ENT_QUOTES, 'UTF-8') ?>">
      <h2>Rooms</h2>
      <p>See capacity, occupancy, and book a time slot.</p>
    </a>
    <a class="ss-app-tile" href="<?= htmlspecialchars($base . '/checkin-checkout/pages/check-in.html', ENT_QUOTES, 'UTF-8') ?>">
      <h2>Check-in</h2>
      <p>Confirm you are in the room with QR, code, or location.</p>
    </a>
    <a class="ss-app-tile" href="<?= htmlspecialchars($base . '/modules/room_conditions/pages/conditions.php', ENT_QUOTES, 'UTF-8') ?>">
      <h2>Conditions</h2>
      <p>Wi‑Fi, lighting, power status, and energy estimates.</p>
    </a>
    <a class="ss-app-tile" href="<?= htmlspecialchars($base . '/reviews-recommendations/pages/recommendations.html', ENT_QUOTES, 'UTF-8') ?>">
      <h2>Reviews</h2>
      <p>Ratings and rooms matched to your study preferences.</p>
    </a>
    <a class="ss-app-tile" href="<?= htmlspecialchars($base . '/auth/pages/profile.php', ENT_QUOTES, 'UTF-8') ?>">
      <h2>Profile</h2>
      <p>Your account and study preferences.</p>
    </a>
  </div>
</main>
</body>
</html>

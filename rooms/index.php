<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/../includes/nav.php';

require_login_redirect();
$base = app_base();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Rooms · StudySpot</title>
  <link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css', ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="ss-app">
<?php render_app_nav('rooms'); ?>
<main>
  <header class="rooms-page-header">
    <h1>Study rooms</h1>
    <p>Find a space, pick a time, and book it. Check in when you arrive.</p>
  </header>

  <div id="msg" class="msg" hidden></div>

  <section>
    <h2>My bookings</h2>
    <div id="mine">Loading...</div>
  </section>

  <section>
    <h2>Select a space</h2>
    <div class="filters">
      <input id="q" placeholder="Search by name or building" oninput="render()">
      <select id="type" onchange="render()">
        <option value="">All types</option>
        <option value="quiet">Quiet</option>
        <option value="group">Group</option>
      </select>
      <select id="size" onchange="render()">
        <option value="">Any size</option>
        <option value="small">Small (up to 20)</option>
        <option value="medium">Medium (21 to 60)</option>
        <option value="large">Large (over 60)</option>
      </select>
    </div>
    <div id="grid" class="grid">Loading...</div>
  </section>
</main>
<script>
  window.STUDYSPOT_CHECKIN_URL = <?= json_encode($base . '/checkin-checkout/pages/check-in.html', JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="assets/app.js"></script>
</body>
</html>

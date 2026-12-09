<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Study Spot</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header><h1>Study Spot</h1><p>Find a space, pick a time, and confirm your booking.</p></header>
<main>
  <div id="msg" class="msg" hidden></div>

  <section>
    <h2>My bookings</h2>
    <div id="mine">Loading...</div>
  </section>

  <section>
    <h2>Select a space</h2>
    <div class="filters">
      <input id="q" placeholder="Search by name or location" oninput="render()">
      <select id="type" onchange="render()">
        <option value="">All types</option><option>Hall</option><option>Classroom</option>
        <option>Lounge</option><option>Library</option><option>Seminar Room</option>
      </select>
      <select id="size" onchange="render()">
        <option value="">Any size</option><option value="small">Small (up to 20)</option>
        <option value="medium">Medium (21 to 60)</option><option value="large">Large (over 60)</option>
      </select>
    </div>
    <div id="grid" class="grid">Loading...</div>
  </section>
</main>
<script src="assets/app.js"></script>
</body>
</html>

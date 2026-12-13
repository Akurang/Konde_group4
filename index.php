<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Study Spot · Ashesi</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="bg" aria-hidden="true"></div>
<header class="glass bar">
  <img class="logo" src="assets/ashesi-logo.png" alt="Ashesi University"
       onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'wordmark',textContent:'Ashesi'}))">
  <div><h1>Study Spot</h1><p>Find a space, pick a time, and confirm your booking.</p></div>
</header>
<main>
  <div id="msg" class="msg glass" role="status" hidden></div>

  <section>
    <h2>My bookings</h2>
    <div id="mine" class="list">Loading...</div>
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
<div id="modal" class="overlay" hidden onclick="if(event.target===this)closeRoom()"><div class="sheet glass" id="sheet"></div></div>
<script src="assets/app.js"></script>
</body>
</html>

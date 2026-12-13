<?php
require __DIR__ . '/../includes/bootstrap.php';
rc_page_start('Room conditions', 'conditions');
?>
<div class="rc-head">
  <div>
    <h1>Room conditions</h1>
    <p>Check Wi-Fi, lighting and power before you head to a study room.</p>
  </div>
</div>
<div class="rc-toolbar">
  <input class="rc-search" id="room-search" type="search" placeholder="Search rooms or buildings" aria-label="Search rooms">
  <button class="rc-chip" data-filter="all" aria-pressed="true">All rooms</button>
  <button class="rc-chip" data-filter="issues" aria-pressed="false">Has an issue</button>
  <button class="rc-chip" data-filter="wifi" aria-pressed="false">Poor Wi-Fi</button>
  <button class="rc-chip" data-filter="lighting" aria-pressed="false">Poor lighting</button>
  <button class="rc-chip" data-filter="power" aria-pressed="false">Power outage</button>
</div>
<p class="rc-small" id="summary" aria-live="polite">Loading rooms…</p>
<div class="rc-grid" id="rooms-grid"></div>
<?php rc_page_end(['rc-conditions.js']); ?>

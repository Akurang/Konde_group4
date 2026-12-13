/* =====================================================================
   "Your next focus session" card for the Room details page.

   How to use it on any page (e.g. Person 2's room details):
     <link rel="stylesheet" href="/checkin-checkout/assets/css/checkin.css">
     <div data-checkin-room data-room-id="1"></div>
     <script src="/checkin-checkout/assets/js/checkin-common.js"></script>
     <script src="/checkin-checkout/assets/js/checkin-widget.js"></script>

   Shows live occupancy, a Check in / Check out button and a link to scan
   the QR code. Refreshes the seat count every 30 seconds.
   ===================================================================== */
(function () {
  'use strict';
  var C = window.StudySpotCheckin;

  async function render(container) {
    var roomId = parseInt(container.getAttribute('data-room-id'), 10);
    if (!roomId) return;
    var data;
    try {
      data = await C.api('status.php?room_id=' + roomId);
    } catch (e) {
      container.textContent = 'Occupancy could not be loaded. ' + e.message;
      return;
    }
    var room = data.room;
    var here = data.visit && data.visit.room.id === roomId;
    container.textContent = '';

    container.appendChild(C.el('span', 'ss-pill' + (here ? ' ss-pill--here' : room.is_full ? ' ss-pill--full' : ''),
      here ? 'You’re here' : room.is_full ? 'Full' : room.occupied > 0 ? 'Partially occupied' : 'Available'));
    var title = C.el('h2', 'ss-card-title', 'Your next focus session');
    title.style.margin = '10px 0 0';
    container.appendChild(title);
    container.appendChild(C.occupancy(room));

    var actions = C.el('div', 'ss-actions');
    if (!data.logged_in) {
      actions.appendChild(C.el('p', 'ss-hint', 'Log in to check in.'));
    } else if (here) {
      var out = C.el('button', 'ss-btn ss-btn--block', 'Check out');
      out.type = 'button';
      out.addEventListener('click', async function () {
        out.disabled = true;
        try { await C.api('checkout.php', { method: 'POST', body: {} }); } catch (e) { window.alert(e.message); }
        render(container);
      });
      actions.appendChild(out);
    } else {
      var go = C.el('a', 'ss-btn ss-btn--block', data.visit ? 'Checked in to ' + data.visit.room.name : 'Check in');
      go.href = C.pageUrl('check-in.html?room=' + roomId);
      if (room.is_full || data.visit) { go.removeAttribute('href'); go.setAttribute('aria-disabled', 'true'); go.style.opacity = '.55'; }
      actions.appendChild(go);
    }
    container.appendChild(actions);
    if (!here) {
      container.appendChild(C.el('p', 'ss-hint', 'Already at the room? Scan the QR code by the door with your phone camera.'));
    }
  }

  function mount(container) {
    container.classList.add('ss-card');
    container.textContent = 'Loading…';
    render(container);
    setInterval(function () { if (!document.hidden) render(container); }, 30000);
  }

  function init() { document.querySelectorAll('[data-checkin-room]').forEach(mount); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();

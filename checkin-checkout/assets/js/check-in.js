/* =====================================================================
   Check-in page: pages/check-in.html
     ?room=1&t=<token>   opened by scanning the room's QR code
     ?room=1             opened from Room details (code or location needed)
     (nothing)           type the code printed by the door
   ===================================================================== */
(function () {
  'use strict';
  var C = window.StudySpotCheckin;
  var params = new URLSearchParams(window.location.search);
  var token = params.get('t') || '';
  var roomId = parseInt(params.get('room'), 10) || null;

  var root = document.getElementById('checkin-root');
  var alertBox = document.getElementById('checkin-alert');

  function showAlert(message, ok) {
    alertBox.hidden = !message;
    alertBox.className = 'ss-alert' + (ok ? ' ss-alert--ok' : '');
    alertBox.textContent = message || '';
  }

  function button(label, className, onClick) {
    var b = C.el('button', 'ss-btn ' + (className || ''), label);
    b.type = 'button';
    b.addEventListener('click', async function () {
      b.disabled = true;
      try { await onClick(); } finally { b.disabled = false; }
    });
    return b;
  }

  async function doCheckIn(body) {
    try {
      var data = await C.api('checkin.php', { method: 'POST', body: body });
      showAlert('You’re checked in to ' + data.visit.room.name + '. Enjoy your study session!', true);
      // Drop the secret token from the address bar once used.
      if (token) history.replaceState(null, '', 'check-in.html?room=' + data.visit.room.id);
      token = '';
      roomId = data.visit.room.id;
      load();
    } catch (e) {
      showAlert(e.message);
      if (e.status === 409) load();
    }
  }

  async function doCheckOut() {
    try {
      var data = await C.api('checkout.php', { method: 'POST', body: {} });
      showAlert('Checked out of ' + data.visit.room.name + ' after ' + C.duration(data.visit.minutes) + '. Thanks!', true);
      load();
    } catch (e) {
      showAlert(e.message);
    }
  }

  function roomCard(room, visit) {
    var card = C.el('section', 'ss-card');
    var here = visit && visit.room.id === room.id;
    var pill = C.el('span', 'ss-pill' + (here ? ' ss-pill--here' : room.is_full ? ' ss-pill--full' : ''),
      here ? 'You’re here' : room.is_full ? 'Full' : room.occupied > 0 ? 'Partially occupied' : 'Available');
    card.appendChild(pill);
    var title = C.el('h2', 'ss-card-title', room.name);
    title.style.margin = '10px 0 2px';
    card.appendChild(title);
    card.appendChild(C.el('div', 'ss-room-line',
      C.roomLine(room) + ' · ' + (room.room_type === 'group' ? 'Group discussion room' : 'Quiet room')));
    card.appendChild(C.occupancy(room));

    var actions = C.el('div', 'ss-actions');
    if (here) {
      actions.appendChild(button('Check out', 'ss-btn--block', doCheckOut));
    } else if (visit) {
      var p = C.el('p', 'ss-hint', 'You are still checked in to ' + visit.room.name + '. Check out there first.');
      card.appendChild(p);
      actions.appendChild(button('Check out of ' + visit.room.name, 'ss-btn--ghost', doCheckOut));
    } else if (token) {
      var go = button('Check in', 'ss-btn--block', function () { return doCheckIn({ token: token }); });
      go.disabled = room.is_full;
      actions.appendChild(go);
    }
    card.appendChild(actions);
    return card;
  }

  function proofCard(room) {
    var card = C.el('section', 'ss-card');
    card.appendChild(C.el('h2', 'ss-card-title', room ? 'Prove you’re in the room' : 'Check in to a room'));
    card.appendChild(C.el('p', 'ss-hint',
      'Scan the QR code by the door with your phone camera, or type the 6-character code printed under it.'));

    var form = C.el('form', 'ss-code-row');
    form.style.marginTop = '14px';
    var input = C.el('input', 'ss-input');
    input.id = 'room-code';
    input.maxLength = 7;
    input.placeholder = 'e.g. RNK204';
    input.autocomplete = 'off';
    input.setAttribute('aria-label', 'Room code');
    var submit = C.el('button', 'ss-btn', 'Check in');
    submit.type = 'submit';
    form.appendChild(input);
    form.appendChild(submit);
    form.addEventListener('submit', async function (ev) {
      ev.preventDefault();
      if (!input.value.trim()) { showAlert('Type the room code first.'); input.focus(); return; }
      submit.disabled = true;
      var body = { code: input.value.trim() };
      if (room) body.room_id = room.id;
      await doCheckIn(body);
      submit.disabled = false;
    });
    card.appendChild(form);

    if (room && room.location_checkin) {
      card.appendChild(C.el('div', 'ss-divider', 'or'));
      card.appendChild(button('Use my location', 'ss-btn--ghost ss-btn--block', async function () {
        showAlert('Finding your location…', true);
        try {
          var loc = await C.getLocation();
          await doCheckIn({ room_id: room.id, location: loc });
        } catch (e) {
          showAlert(e.message);
        }
      }));
    }
    return card;
  }

  async function load() {
    var query = token ? '?t=' + encodeURIComponent(token) : roomId ? '?room_id=' + roomId : '';
    var data;
    try {
      data = await C.api('status.php' + query);
    } catch (e) {
      root.textContent = '';
      showAlert(e.message);
      if (e.status === 404) { token = ''; roomId = null; root.appendChild(proofCard(null)); }
      return;
    }
    root.textContent = '';
    if (!data.logged_in) {
      showAlert('Please log in to check in.');
      return;
    }
    var room = data.room || (data.visit && data.visit.room);
    if (room) root.appendChild(roomCard(room, data.visit));
    // Ask for a code (or location) unless the student is already checked in,
    // arrived with a QR token, or the room is full.
    if (!data.visit && !token && !(room && room.is_full)) root.appendChild(proofCard(data.room || null));
  }

  load();
})();

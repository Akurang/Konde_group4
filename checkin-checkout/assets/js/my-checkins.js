/* My check-ins page: current visit with a live timer, this week's totals, the log. */
(function () {
  'use strict';
  var C = window.StudySpotCheckin;
  var currentBox = document.getElementById('current-visit');
  var statsBox = document.getElementById('week-stats');
  var logBox = document.getElementById('checkin-log');
  var alertBox = document.getElementById('checkin-alert');
  var timer = null;

  function showAlert(message, ok) {
    alertBox.hidden = !message;
    alertBox.className = 'ss-alert' + (ok ? ' ss-alert--ok' : '');
    alertBox.textContent = message || '';
  }

  function renderCurrent(visit) {
    clearInterval(timer);
    currentBox.textContent = '';
    if (!visit) {
      var empty = C.el('section', 'ss-card');
      empty.appendChild(C.el('h2', 'ss-card-title', 'You’re not checked in'));
      empty.appendChild(C.el('p', 'ss-hint', 'When you arrive at a room, scan its QR code or type its code to check in.'));
      var go = C.el('a', 'ss-btn', 'Check in with a code');
      go.href = 'check-in.html';
      go.style.marginTop = '12px';
      empty.appendChild(go);
      currentBox.appendChild(empty);
      return;
    }
    var card = C.el('section', 'ss-card ss-visit');
    card.appendChild(C.el('span', 'ss-pill ss-pill--here', 'Checked in'));
    var title = C.el('h2', 'ss-card-title', visit.room.name);
    title.style.margin = '10px 0 2px';
    card.appendChild(title);
    card.appendChild(C.el('div', 'ss-room-line', C.roomLine(visit.room) + ' · since ' + C.when(visit.checked_in_at)));
    var clock = C.el('div', 'ss-timer');
    clock.style.marginTop = '12px';
    clock.setAttribute('aria-live', 'off');
    card.appendChild(clock);
    // Count from the server's figure, so a wrong clock on the phone doesn't matter.
    var start = Date.now() - visit.seconds_so_far * 1000;
    var tick = function () { clock.textContent = C.clock((Date.now() - start) / 1000); };
    tick();
    timer = setInterval(tick, 1000);

    var actions = C.el('div', 'ss-actions');
    var out = C.el('button', 'ss-btn', 'Check out');
    out.type = 'button';
    out.addEventListener('click', async function () {
      out.disabled = true;
      try {
        var data = await C.api('checkout.php', { method: 'POST', body: {} });
        showAlert('Checked out of ' + data.visit.room.name + ' after ' + C.duration(data.visit.minutes) + '.', true);
        load();
      } catch (e) {
        showAlert(e.message);
        out.disabled = false;
      }
    });
    actions.appendChild(out);
    card.appendChild(actions);
    currentBox.appendChild(card);
  }

  function stat(num, label) {
    var c = C.el('div', 'ss-card ss-stat');
    c.appendChild(C.el('div', 'ss-stat-num', num));
    c.appendChild(C.el('div', 'ss-stat-label', label));
    return c;
  }

  function renderHistory(data) {
    statsBox.textContent = '';
    statsBox.appendChild(stat(String(data.this_week.visits), 'visits in the last 7 days'));
    statsBox.appendChild(stat(C.duration(data.this_week.minutes), 'studied in the last 7 days'));

    logBox.textContent = '';
    var card = C.el('section', 'ss-card');
    card.appendChild(C.el('h2', 'ss-card-title', 'Your check-in log'));
    if (data.visits.length === 0) {
      card.appendChild(C.el('p', 'ss-empty', 'No visits yet.'));
    } else {
      var ul = C.el('ul', 'ss-log');
      data.visits.forEach(function (v) {
        var li = C.el('li');
        li.appendChild(C.el('span', 'ss-log-dot'));
        var main = C.el('div', 'ss-log-main');
        main.appendChild(C.el('div', 'ss-log-room', v.room.name));
        var line = C.when(v.checked_in_at) + (v.is_open ? ' · still here'
          : ' – ' + C.when(v.checked_out_at).replace(/^.*, /, '') + (v.auto_closed ? ' · closed automatically' : ''));
        main.appendChild(C.el('div', 'ss-log-when', line));
        li.appendChild(main);
        li.appendChild(C.el('span', 'ss-log-len', C.duration(v.minutes)));
        ul.appendChild(li);
      });
      card.appendChild(ul);
    }
    logBox.appendChild(card);
  }

  async function load() {
    try {
      var results = await Promise.all([C.api('status.php'), C.api('history.php')]);
      if (!results[0].logged_in) { showAlert('Please log in to see your check-ins.'); return; }
      renderCurrent(results[0].visit);
      renderHistory(results[1]);
    } catch (e) {
      showAlert(e.status === 401 ? 'Please log in to see your check-ins.' : e.message);
    }
  }

  load();
})();

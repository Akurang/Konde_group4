/* =====================================================================
   StudySpot - shared helpers for the check-in / check-out pages.
   Load this before any other check-in script.
   Text from the server is inserted with textContent (never innerHTML).
   ===================================================================== */
(function (window) {
  'use strict';

  // Where the PHP API lives. Another module can set
  // window.STUDYSPOT_CHECKIN_API (e.g. "/checkin-checkout/api/") first.
  function apiBase() {
    if (window.STUDYSPOT_CHECKIN_API) return window.STUDYSPOT_CHECKIN_API.replace(/\/?$/, '/');
    var script = document.querySelector('script[src*="checkin-common.js"]');
    if (script) return new URL('../../api/', script.src).href;
    return '../api/';
  }

  function pageUrl(name) {
    var script = document.querySelector('script[src*="checkin-common.js"]');
    return script ? new URL('../../pages/' + name, script.src).href : name;
  }

  async function api(path, options) {
    options = options || {};
    var init = { method: options.method || 'GET', credentials: 'same-origin', headers: {} };
    if (options.body !== undefined) {
      init.headers['Content-Type'] = 'application/json';
      init.body = JSON.stringify(options.body);
    }
    var response;
    try {
      response = await fetch(apiBase() + path, init);
    } catch (e) {
      throw new Error('Could not reach the server. Check your connection.');
    }
    var payload = null;
    try { payload = await response.json(); } catch (e) { /* not JSON */ }
    if (!response.ok || !payload || !payload.ok) {
      var err = new Error((payload && payload.error) || 'Something went wrong (' + response.status + ').');
      err.status = response.status;
      err.data = payload && payload.data;
      throw err;
    }
    return payload.data;
  }

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }

  /** 135 -> "2 h 15 min", 40 -> "40 min" */
  function duration(minutes) {
    minutes = Math.max(0, Math.round(minutes));
    var h = Math.floor(minutes / 60), m = minutes % 60;
    if (h === 0) return m + ' min';
    return h + ' h' + (m ? ' ' + m + ' min' : '');
  }

  /** seconds -> "1:05:09" */
  function clock(seconds) {
    seconds = Math.max(0, Math.floor(seconds));
    var h = Math.floor(seconds / 3600), m = Math.floor(seconds / 60) % 60, s = seconds % 60;
    return h + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
  }

  function parseDate(value) {
    return new Date(String(value).replace(' ', 'T'));
  }

  /** "Today, 2:10 PM", "Yesterday, 9:05 AM", "Mon 21 Oct, 9:05 AM" */
  function when(value) {
    var d = parseDate(value);
    if (isNaN(d)) return '';
    var time = d.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
    var today = new Date(); today.setHours(0, 0, 0, 0);
    var day = new Date(d); day.setHours(0, 0, 0, 0);
    var diff = Math.round((today - day) / 86400000);
    if (diff === 0) return 'Today, ' + time;
    if (diff === 1) return 'Yesterday, ' + time;
    return d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }) + ', ' + time;
  }

  /** The "12/20 seats occupied" text and bar. */
  function occupancy(room) {
    var wrap = el('div', 'ss-occ');
    var text = el('div', 'ss-occ-text');
    var left = el('span');
    var strong = el('strong', '', room.occupied + '/' + room.capacity);
    left.appendChild(strong);
    left.appendChild(document.createTextNode(' seats occupied'));
    text.appendChild(left);
    text.appendChild(el('span', '', room.is_full ? 'Full' : room.free_seats + ' free right now'));
    wrap.appendChild(text);
    var bar = el('div', 'ss-occ-bar' + (room.is_full ? ' is-full' : ''));
    var fill = el('span');
    fill.style.width = Math.min(100, Math.round((room.occupied / Math.max(1, room.capacity)) * 100)) + '%';
    bar.appendChild(fill);
    wrap.appendChild(bar);
    wrap.setAttribute('role', 'img');
    wrap.setAttribute('aria-label', room.occupied + ' of ' + room.capacity + ' seats occupied');
    return wrap;
  }

  function roomLine(room) {
    return [room.building, room.floor].filter(Boolean).join(' · ');
  }

  /** Ask the browser for the phone's position. Resolves {lat, lng, accuracy}. */
  function getLocation() {
    return new Promise(function (resolve, reject) {
      if (!navigator.geolocation) {
        reject(new Error('This browser cannot share your location. Use the room code instead.'));
        return;
      }
      navigator.geolocation.getCurrentPosition(function (pos) {
        resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: pos.coords.accuracy });
      }, function (err) {
        reject(new Error(err.code === 1
          ? 'Location permission was refused. Use the room code instead.'
          : 'Your location could not be found. Use the room code instead.'));
      }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });
  }

  window.StudySpotCheckin = {
    api: api, el: el, duration: duration, clock: clock, when: when,
    occupancy: occupancy, roomLine: roomLine, getLocation: getLocation, pageUrl: pageUrl
  };
})(window);

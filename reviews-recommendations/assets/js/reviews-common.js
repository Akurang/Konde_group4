/* =====================================================================
   StudySpot - shared helpers for the reviews & recommendations pages.
   Load this before any other reviews script.
   Everything user-written is inserted with textContent (never innerHTML),
   so a review can't inject HTML or scripts into the page.
   ===================================================================== */
(function (window) {
  'use strict';

  // Where the PHP API lives. Pages inside reviews-recommendations/pages/
  // use the default; another module can set window.STUDYSPOT_REVIEWS_API
  // (e.g. "/reviews-recommendations/api/") before loading this file.
  function apiBase() {
    if (window.STUDYSPOT_REVIEWS_API) return window.STUDYSPOT_REVIEWS_API.replace(/\/?$/, '/');
    var script = document.querySelector('script[src*="reviews-common.js"]');
    if (script) return new URL('../../api/', script.src).href;
    return '../api/';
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
      throw err;
    }
    return payload.data;
  }

  /** <span class="ss-stars">★★★★☆</span> for a rating (rounded to nearest whole star). */
  function stars(rating) {
    var wrap = el('span', 'ss-stars');
    var full = Math.round(Number(rating) || 0);
    wrap.setAttribute('aria-label', (rating == null ? 'No' : rating) + ' out of 5 stars');
    wrap.setAttribute('role', 'img');
    for (var i = 1; i <= 5; i++) {
      var s = el('span', i <= full ? '' : 'is-empty', '★');
      s.setAttribute('aria-hidden', 'true');
      wrap.appendChild(s);
    }
    return wrap;
  }

  /** document.createElement with class and text in one go. */
  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }

  /** "2 days ago", "just now", or a date for older items. */
  function timeAgo(value) {
    var date = new Date(String(value).replace(' ', 'T'));
    if (isNaN(date)) return '';
    var seconds = Math.round((Date.now() - date.getTime()) / 1000);
    if (seconds < 60) return 'just now';
    function ago(n, unit) { return n + ' ' + unit + (n === 1 ? '' : 's') + ' ago'; }
    if (seconds < 3600) return ago(Math.floor(seconds / 60), 'minute');
    if (seconds < 86400) return ago(Math.floor(seconds / 3600), 'hour');
    if (seconds < 604800) return ago(Math.floor(seconds / 86400), 'day');
    if (seconds < 4 * 604800) return ago(Math.floor(seconds / 604800), 'week');
    return date.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
  }

  function roomTypeLabel(type) {
    return type === 'group' ? 'Group discussion room' : 'Quiet room';
  }

  /** URL of a page inside reviews-recommendations/pages/. */
  function pageUrl(name) {
    var script = document.querySelector('script[src*="reviews-common.js"]');
    return script ? new URL('../../pages/' + name, script.src).href : name;
  }

  window.StudySpotReviews = {
    api: api, stars: stars, el: el, timeAgo: timeAgo,
    roomTypeLabel: roomTypeLabel, pageUrl: pageUrl
  };
})(window);

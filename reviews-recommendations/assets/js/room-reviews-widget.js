/* =====================================================================
   "What students are saying" card for the Room details page.

   How to use it on any page (e.g. Person 2's room details):
     <link rel="stylesheet" href="/reviews-recommendations/assets/css/reviews.css">
     <div data-room-reviews data-room-id="1"></div>
     <script src="/reviews-recommendations/assets/js/reviews-common.js"></script>
     <script src="/reviews-recommendations/assets/js/room-reviews-widget.js"></script>

   Optional: data-limit="3" shows fewer reviews before "Show more".
   ===================================================================== */
(function () {
  'use strict';
  var R = window.StudySpotReviews;

  function renderSummary(summary) {
    var wrap = R.el('div', 'ss-summary');

    var left = R.el('div');
    left.appendChild(R.el('div', 'ss-summary-score',
      summary.avg_rating == null ? '–' : summary.avg_rating.toFixed(1)));
    left.appendChild(R.stars(summary.avg_rating));
    var count = summary.review_count;
    var meta = count === 0 ? 'No reviews yet'
      : summary.verified_count === count
        ? count + ' verified student review' + (count === 1 ? '' : 's')
        : count + ' review' + (count === 1 ? '' : 's') + ' · ' + summary.verified_count + ' verified';
    left.appendChild(R.el('div', 'ss-summary-meta', meta));
    wrap.appendChild(left);

    if (count > 0) {
      var bars = R.el('div', 'ss-bars');
      [5, 4, 3, 2, 1].forEach(function (star) {
        var n = summary.distribution[star] || 0;
        var row = R.el('div', 'ss-bar-row');
        row.appendChild(R.el('span', '', star + '★'));
        var bar = R.el('div', 'ss-bar');
        var fill = R.el('span');
        fill.style.width = Math.round((n / count) * 100) + '%';
        bar.appendChild(fill);
        row.appendChild(bar);
        row.appendChild(R.el('span', '', String(n)));
        bars.appendChild(row);
      });
      wrap.appendChild(bars);
    }
    return wrap;
  }

  function renderReview(review) {
    var item = R.el('article', 'ss-review');
    var top = R.el('div', 'ss-review-top');
    var who = R.el('div');
    who.appendChild(R.el('span', 'ss-review-author', review.author + (review.is_mine ? ' (you)' : '')));
    who.appendChild(document.createTextNode(' · '));
    who.appendChild(R.stars(review.rating));
    if (review.is_verified) who.appendChild(R.el('span', 'ss-badge', 'Verified visit'));
    top.appendChild(who);
    top.appendChild(R.el('span', 'ss-review-date', R.timeAgo(review.created_at)));
    item.appendChild(top);
    if (review.comment) item.appendChild(R.el('p', 'ss-review-text', '“' + review.comment + '”'));
    return item;
  }

  async function mount(container) {
    var roomId = parseInt(container.getAttribute('data-room-id'), 10);
    var pageSize = parseInt(container.getAttribute('data-limit'), 10) || 5;
    if (!roomId) return;

    container.classList.add('ss-card');
    container.textContent = 'Loading reviews…';

    var data;
    try {
      data = await R.api('reviews.php?room_id=' + roomId + '&limit=' + pageSize);
    } catch (e) {
      container.textContent = 'Reviews could not be loaded. ' + e.message;
      return;
    }

    container.textContent = '';
    var head = R.el('div', 'ss-reviews-head');
    head.appendChild(R.el('h2', 'ss-card-title', 'What students are saying'));
    if (data.logged_in) {
      var btn = R.el('a', 'ss-btn ss-btn--ghost ss-btn--small',
        data.my_review ? 'Edit your review' : 'Write a review');
      btn.href = R.pageUrl('write-review.html?room_id=' + roomId);
      if (!data.can_review && !data.my_review) {
        btn.removeAttribute('href');
        btn.setAttribute('aria-disabled', 'true');
        btn.title = 'Check in to this room first to leave a review';
        btn.style.opacity = '.55';
      }
      head.appendChild(btn);
    }
    container.appendChild(head);
    container.appendChild(renderSummary(data.summary));

    var list = R.el('div');
    if (data.reviews.length === 0) {
      list.appendChild(R.el('p', 'ss-empty', 'Be the first to review this room after your visit.'));
    }
    data.reviews.forEach(function (r) { list.appendChild(renderReview(r)); });
    container.appendChild(list);

    var offset = data.reviews.length;
    if (offset < data.summary.review_count) {
      var more = R.el('button', 'ss-btn ss-btn--ghost ss-btn--small', 'Show more reviews');
      more.type = 'button';
      more.addEventListener('click', async function () {
        more.disabled = true;
        try {
          var next = await R.api('reviews.php?room_id=' + roomId + '&limit=' + pageSize + '&offset=' + offset);
          next.reviews.forEach(function (r) { list.appendChild(renderReview(r)); });
          offset += next.reviews.length;
          if (offset >= data.summary.review_count || next.reviews.length === 0) more.remove();
          else more.disabled = false;
        } catch (e) {
          more.textContent = 'Try again';
          more.disabled = false;
        }
      });
      container.appendChild(more);
    }
  }

  function init() {
    document.querySelectorAll('[data-room-reviews]').forEach(mount);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();

  window.StudySpotReviews.mountRoomReviews = mount;
})();

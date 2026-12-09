/* Reviews page: every review the logged-in student has written. */
(function () {
  'use strict';
  var R = window.StudySpotReviews;
  var list = document.getElementById('my-reviews');
  var count = document.getElementById('my-reviews-count');

  function render(reviews) {
    list.textContent = '';
    count.textContent = reviews.length === 0 ? ''
      : reviews.length + ' review' + (reviews.length === 1 ? '' : 's');

    if (reviews.length === 0) {
      var empty = R.el('div', 'ss-card');
      empty.appendChild(R.el('p', 'ss-empty', 'You haven’t reviewed any rooms yet. After you check out of a room, come back and tell other students how it was.'));
      var link = R.el('a', 'ss-btn', 'Find a room');
      link.href = 'recommendations.html';
      empty.appendChild(link);
      list.appendChild(empty);
      return;
    }

    reviews.forEach(function (review) {
      var card = R.el('article', 'ss-card');
      var top = R.el('div', 'ss-review-top');
      var title = R.el('div');
      title.appendChild(R.el('h2', 'ss-card-title', review.room.name));
      top.appendChild(title);
      top.appendChild(R.el('span', 'ss-review-date',
        (review.updated_at !== review.created_at ? 'Edited ' : '') + R.timeAgo(review.updated_at)));
      card.appendChild(top);

      var line = R.el('div', 'ss-room-line',
        review.room.building + (review.room.floor ? ' · ' + review.room.floor : ''));
      line.appendChild(R.el('span', 'ss-badge ss-badge--type', R.roomTypeLabel(review.room.room_type)));
      if (review.is_verified) line.appendChild(R.el('span', 'ss-badge', 'Verified visit'));
      card.appendChild(line);

      var rating = R.el('div');
      rating.style.marginTop = '10px';
      rating.appendChild(R.stars(review.rating));
      card.appendChild(rating);
      if (review.comment) card.appendChild(R.el('p', 'ss-review-text', '“' + review.comment + '”'));

      var actions = R.el('div', 'ss-my-review-actions');
      var edit = R.el('a', 'ss-btn ss-btn--ghost ss-btn--small', 'Edit');
      edit.href = 'write-review.html?room_id=' + review.room.id;
      var del = R.el('button', 'ss-btn ss-btn--ghost ss-btn--small', 'Delete');
      del.type = 'button';
      del.addEventListener('click', async function () {
        if (!window.confirm('Delete your review of ' + review.room.name + '?')) return;
        del.disabled = true;
        try {
          await R.api('reviews.php', { method: 'DELETE', body: { id: review.id } });
          load();
        } catch (e) {
          del.disabled = false;
          window.alert(e.message);
        }
      });
      actions.appendChild(edit);
      actions.appendChild(del);
      card.appendChild(actions);
      list.appendChild(card);
    });
  }

  async function load() {
    try {
      var data = await R.api('reviews.php?mine=1');
      render(data.reviews);
    } catch (e) {
      list.textContent = '';
      list.appendChild(R.el('div', 'ss-alert', e.status === 401 ? 'Please log in to see your reviews.' : e.message));
    }
  }

  load();
})();

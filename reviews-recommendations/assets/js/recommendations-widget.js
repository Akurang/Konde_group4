/* =====================================================================
   "Recommended for you" room cards.

   Use on any page (e.g. the Room dashboard):
     <div data-recommendations data-limit="3"></div>
     <script src=".../reviews-common.js"></script>
     <script src=".../recommendations-widget.js"></script>

   Optional: data-room-link="/rooms/details.php?id={id}" sets where
   "View room" goes ({id} is replaced with the room id). By default it
   opens this module's demo room page.
   ===================================================================== */
(function () {
  'use strict';
  var R = window.StudySpotReviews;

  function card(item, roomLink) {
    var room = item.room;
    var c = R.el('article', 'ss-card ss-rec-card');

    var photo = R.el('div', 'ss-rec-photo', room.photo_url ? '' : 'Room photo');
    if (room.photo_url) photo.style.backgroundImage = 'url("' + encodeURI(room.photo_url) + '")';
    photo.appendChild(R.el('span', 'ss-rec-match', item.score + '% match'));
    c.appendChild(photo);

    var body = R.el('div', 'ss-rec-body');
    body.appendChild(R.el('h3', 'ss-rec-name', room.name));
    body.appendChild(R.el('div', 'ss-room-line',
      room.building + (room.floor ? ' · ' + room.floor : '') + ' · ' + R.roomTypeLabel(room.room_type)));

    var rating = R.el('div', 'ss-room-line');
    rating.appendChild(R.stars(item.avg_rating));
    rating.appendChild(document.createTextNode(item.review_count
      ? ' ' + item.avg_rating.toFixed(1) + ' (' + item.review_count + ')'
      : ' No reviews yet'));
    body.appendChild(rating);

    if (item.reasons.length) {
      var ul = R.el('ul', 'ss-rec-reasons');
      item.reasons.slice(0, 3).forEach(function (reason) { ul.appendChild(R.el('li', '', reason)); });
      body.appendChild(ul);
    }

    var foot = R.el('div', 'ss-rec-foot');
    foot.appendChild(R.el('span', 'ss-room-line',
      room.current_occupancy + '/' + room.capacity + ' seats occupied'));
    var view = R.el('a', 'ss-btn ss-btn--small', 'View room');
    view.href = roomLink.replace('{id}', encodeURIComponent(room.id));
    foot.appendChild(view);
    body.appendChild(foot);

    c.appendChild(body);
    return c;
  }

  async function mount(container) {
    var limit = parseInt(container.getAttribute('data-limit'), 10) || 6;
    var roomLink = container.getAttribute('data-room-link') || R.pageUrl('room-reviews-demo.html?room_id={id}');
    container.textContent = 'Finding rooms for you…';

    var data;
    try {
      data = await R.api('recommendations.php?limit=' + limit);
    } catch (e) {
      container.textContent = '';
      container.appendChild(R.el('div', 'ss-alert',
        e.status === 401 ? 'Log in to see rooms picked for you.' : e.message));
      return;
    }

    container.textContent = '';
    if (!data.has_preferences) {
      container.appendChild(R.el('div', 'ss-alert',
        'Tell us how you like to study (in your profile) to get better matches. For now, these are the best-rated rooms with free seats.'));
    }
    if (data.rooms.length === 0) {
      container.appendChild(R.el('p', 'ss-empty', 'No rooms match right now – they may all be full. Try again soon.'));
      return;
    }
    var grid = R.el('div', 'ss-rec-grid');
    data.rooms.forEach(function (item) { grid.appendChild(card(item, roomLink)); });
    container.appendChild(grid);
  }

  function init() {
    document.querySelectorAll('[data-recommendations]').forEach(mount);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();

  window.StudySpotReviews.mountRecommendations = mount;
})();

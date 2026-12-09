/* Write / edit a review: pages/write-review.html?room_id=1 */
(function () {
  'use strict';
  var R = window.StudySpotReviews;
  var LABELS = ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'];

  var params = new URLSearchParams(window.location.search);
  var roomId = parseInt(params.get('room_id'), 10);

  var form = document.getElementById('review-form');
  var alertBox = document.getElementById('review-alert');
  var roomName = document.getElementById('room-name');
  var picker = document.getElementById('star-picker');
  var caption = document.getElementById('star-caption');
  var comment = document.getElementById('review-comment');
  var counter = document.getElementById('comment-count');
  var submit = document.getElementById('review-submit');
  var del = document.getElementById('review-delete');
  var back = document.getElementById('back-link');

  var rating = 0;
  var existingId = null;
  var maxLength = parseInt(comment.getAttribute('maxlength'), 10) || 1000;

  function showAlert(message, ok) {
    alertBox.hidden = false;
    alertBox.className = 'ss-alert' + (ok ? ' ss-alert--ok' : '');
    alertBox.textContent = message;
  }

  // ----- star picker (buttons, so it works with keyboard and screen readers)
  var buttons = [];
  for (var i = 1; i <= 5; i++) {
    (function (value) {
      var b = R.el('button', 'ss-star-btn', '★');
      b.type = 'button';
      b.setAttribute('aria-label', value + ' star' + (value === 1 ? '' : 's') + ' – ' + LABELS[value]);
      b.addEventListener('click', function () { setRating(value); });
      b.addEventListener('mouseenter', function () { paint(value); });
      b.addEventListener('mouseleave', function () { paint(rating); });
      picker.insertBefore(b, caption);
      buttons.push(b);
    })(i);
  }

  function paint(value) {
    buttons.forEach(function (b, idx) { b.classList.toggle('is-on', idx < value); });
    caption.textContent = value ? LABELS[value] : 'Tap a star';
  }

  function setRating(value) {
    rating = value;
    buttons.forEach(function (b, idx) { b.setAttribute('aria-pressed', String(idx + 1 === value)); });
    paint(value);
  }

  comment.addEventListener('input', function () {
    counter.textContent = comment.value.length + ' / ' + maxLength;
  });

  // ----- load the room and any existing review
  async function load() {
    if (!roomId) {
      showAlert('No room selected. Open this page from a room’s details.');
      form.hidden = true;
      return;
    }
    back.href = 'room-reviews-demo.html?room_id=' + roomId;
    try {
      var data = await R.api('reviews.php?room_id=' + roomId + '&limit=1');
      roomName.textContent = data.room.name;
      document.title = 'Review ' + data.room.name + ' – StudySpot';
      if (!data.logged_in) {
        showAlert('Please log in to write a review.');
        form.hidden = true;
        return;
      }
      if (data.my_review) {
        existingId = data.my_review.id;
        setRating(data.my_review.rating);
        comment.value = data.my_review.comment || '';
        comment.dispatchEvent(new Event('input'));
        submit.textContent = 'Update review';
        del.hidden = false;
      } else if (!data.can_review) {
        showAlert('You can review this room after you have checked in to it.');
        form.hidden = true;
      }
    } catch (e) {
      showAlert(e.message);
      form.hidden = true;
    }
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (!rating) {
      showAlert('Choose a star rating first.');
      buttons[0].focus();
      return;
    }
    submit.disabled = true;
    try {
      var data = await R.api('reviews.php', {
        method: 'POST',
        body: { room_id: roomId, rating: rating, comment: comment.value }
      });
      existingId = data.review.id;
      del.hidden = false;
      submit.textContent = 'Update review';
      showAlert(data.created ? 'Thanks! Your review is posted.' : 'Your review has been updated.', true);
    } catch (e) {
      showAlert(e.message);
    } finally {
      submit.disabled = false;
    }
  });

  del.addEventListener('click', async function () {
    if (!existingId) return;
    del.disabled = true;
    try {
      await R.api('reviews.php', { method: 'DELETE', body: { id: existingId } });
      existingId = null;
      setRating(0);
      comment.value = '';
      comment.dispatchEvent(new Event('input'));
      submit.textContent = 'Post review';
      del.hidden = true;
      showAlert('Your review was deleted.', true);
    } catch (e) {
      showAlert(e.message);
    } finally {
      del.disabled = false;
    }
  });

  paint(0);
  load();
})();

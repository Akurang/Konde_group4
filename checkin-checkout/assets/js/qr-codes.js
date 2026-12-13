/* Printable QR sheet: one card per room with its QR code and printed code.
   Uses the qrcodejs library (loaded from cdnjs in qr-codes.html). */
(function () {
  'use strict';
  var C = window.StudySpotCheckin;
  var grid = document.getElementById('qr-grid');

  async function load() {
    var data;
    try {
      data = await C.api('room-codes.php');
    } catch (e) {
      grid.textContent = '';
      grid.appendChild(C.el('div', 'ss-alert', e.message));
      return;
    }
    grid.textContent = '';
    if (data.rooms.length === 0) {
      grid.appendChild(C.el('p', 'ss-empty', 'No room has a code yet. Run: php tools/generate_codes.php'));
      return;
    }
    data.rooms.forEach(function (room) {
      // The QR code opens the check-in page with the room's secret token.
      var url = C.pageUrl('check-in.html?room=' + room.room_id + '&t=' + room.token);
      var card = C.el('article', 'ss-card ss-qr-card');
      card.appendChild(C.el('div', 'ss-eyebrow', 'StudySpot check-in'));
      card.appendChild(C.el('h2', 'ss-card-title', room.name));
      card.appendChild(C.el('div', 'ss-room-line', C.roomLine(room)));
      var box = C.el('div', 'ss-qr-box');
      card.appendChild(box);
      if (window.QRCode) {
        new window.QRCode(box, { text: url, width: 320, height: 320, correctLevel: window.QRCode.CorrectLevel.M });
      } else {
        box.appendChild(C.el('p', 'ss-hint', 'QR library did not load (no internet?).'));
      }
      card.appendChild(C.el('div', 'ss-hint', 'No camera? Enter this code:'));
      card.appendChild(C.el('div', 'ss-qr-code', room.code));
      grid.appendChild(card);
    });
  }

  load();
})();

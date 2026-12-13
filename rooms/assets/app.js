const $ = s => document.querySelector(s);
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let rooms = [], mine = [], openId = null;
const checkinUrl = window.STUDYSPOT_CHECKIN_URL || '../checkin-checkout/pages/check-in.html';

async function api(action, data = {}) {
  const r = await fetch('api.php', { method: 'POST', body: new URLSearchParams({ action, ...data }) });
  return r.json();
}
const today = () => new Date().toLocaleDateString('en-CA');
const size = c => c <= 20 ? 'small' : c <= 60 ? 'medium' : 'large';
function msg(t) { const m = $('#msg'); m.textContent = t; m.hidden = false; window.scrollTo(0, 0); }

async function loadRooms() { rooms = (await api('rooms')).rooms || []; render(); }
async function loadMine() { mine = (await api('mine')).bookings || []; renderMine(); }
function refreshAll() { loadRooms(); loadMine(); }

function render() {
  const q = $('#q').value.toLowerCase(), t = $('#type').value, s = $('#size').value;
  const list = rooms.filter(r => {
    const loc = (r.location || r.building || '') + ' ' + (r.floor || '');
    return (!q || (r.name + ' ' + loc).toLowerCase().includes(q))
      && (!t || r.room_type === t)
      && (!s || size(+r.capacity) === s);
  });
  $('#grid').innerHTML = list.map(card).join('') || '<p>No rooms match your search.</p>';
}

function card(r) {
  const open = openId == r.room_id, m = r.status === 'maintenance';
  const loc = [r.building || r.location, r.floor].filter(Boolean).join(' · ');
  return `<div class="card ${open ? 'open' : ''}">
    <div class="top" onclick="toggle(${r.room_id})">
      <div><b>${esc(r.name)}</b><span class="tag">${esc(r.room_type)}</span></div>
      <div class="sub">${esc(loc)}</div>
      <div>Capacity: ${+r.capacity} people${r.layout ? ' · ' + esc(r.layout) : ''}</div>
      <div class="occ">${m ? 'Under maintenance' : `In the room now: ${+r.present_now}/${+r.capacity} · Booked for later: ${+r.upcoming}`}</div>
    </div>${open ? details(r, m) : ''}</div>`;
}

function details(r, m) {
  return `<div class="more">
    <p>${esc(r.description || '')}</p>
    <p>${r.has_computers == 1 ? 'Has computers. ' : ''}Status: ${esc(r.status || 'open')}</p>
    <b>Booked slots on the chosen day</b><div id="sched">Loading...</div>
    ${m ? '<p>This room cannot be booked right now.</p>' : `
    <div class="form">
      <label>Day <input type="date" id="d" min="${today()}" value="${today()}" onchange="loadSched()"></label>
      <label>Start <input type="time" id="t" value="09:00" step="900"></label>
      <label>Duration <select id="dur"><option value="30">30 min</option><option value="60" selected>1 hour</option>
        <option value="90">1.5 hours</option><option value="120">2 hours</option><option value="180">3 hours</option><option value="240">4 hours</option></select></label>
      <button onclick="book(${r.room_id})">Book this room</button>
    </div>
    <p class="note">When you arrive, use the <a href="${esc(checkinUrl)}">Check-in</a> page (QR, code, or location) so occupancy stays accurate. You can book up to 3 rooms per day and bookings cannot overlap.</p>`}
  </div>`;
}

function toggle(id) { openId = openId == id ? null : id; render(); if (openId) loadSched(); }

async function loadSched() {
  const d = $('#d') ? $('#d').value : today();
  const r = await api('schedule', { room_id: openId, date: d });
  const slots = r.slots || [];
  $('#sched').innerHTML = slots.length
    ? slots.map(s => `${esc(s.start)} to ${esc(s.end)}: ${+s.students} student(s)`).join('<br>')
    : 'No bookings yet, the room is free.';
}

async function book(id) {
  const r = await api('book', { room_id: id, date: $('#d').value, time: $('#t').value, duration: $('#dur').value });
  msg(r.error || r.ok); refreshAll();
}

function renderMine() {
  $('#mine').innerHTML = mine.length ? mine.map(b => `<div class="bk">
    <b>${esc(b.name)}</b> · ${esc(b.day)} ${esc(b.start)} to ${esc(b.end)} <span class="tag">${esc(String(b.status).replace('_', ' '))}</span>
    ${b.status === 'booked' ? `<div>
      <a class="btn-link" href="${esc(checkinUrl)}">Go to check-in</a>
      <button class="ghost" onclick="cancel(${b.booking_id})">Cancel</button>
    </div>` : ''}
  </div>`).join('') : '<p>You have no bookings yet.</p>';
}

async function cancel(id) { const r = await api('cancel', { booking_id: id }); msg(r.error || r.ok); refreshAll(); }

setInterval(() => {
  const a = document.activeElement;
  if (a && ['INPUT', 'SELECT'].includes(a.tagName) && a.closest('#grid,#mine')) return;
  refreshAll();
}, 30000);

refreshAll();

const $ = s => document.querySelector(s);
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let rooms = [], mine = [], lastRooms = '', sel = null;

async function api(action, data = {}) {
  try {
    const r = await fetch('api.php', { method: 'POST', body: new URLSearchParams({ action, ...data }) });
    return await r.json();
  } catch (e) { return { error: 'Could not reach the server. Check that Apache and MySQL are running.' }; }
}
const ymd = d => d.toLocaleDateString('en-CA');
const today = () => ymd(new Date());
const size = c => c <= 20 ? 'small' : c <= 60 ? 'medium' : 'large';
const hhmm = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
const toMin = t => +t.slice(0, 2) * 60 + +t.slice(3, 5);
function msg(t) { const m = $('#msg'); m.textContent = t; m.hidden = false; window.scrollTo(0, 0); }
const pos = () => new Promise((ok, no) => navigator.geolocation.getCurrentPosition(p => ok(p.coords), no, { enableHighAccuracy: true, timeout: 10000 }));

async function loadRooms() {
  const res = await api('rooms');
  if (res.error) { $('#grid').innerHTML = `<p>${esc(res.error)}</p>`; return; }
  const r = res.rooms, j = JSON.stringify(r);
  if (j !== lastRooms) { lastRooms = j; rooms = r; render(); }   // only redraw when something changed
}
async function loadMine() {
  const res = await api('mine');
  if (res.error) { $('#mine').innerHTML = `<p>${esc(res.error)}</p>`; return; }
  mine = res.bookings; renderMine();
}
function refreshAll() { loadRooms(); loadMine(); }

/* ---------- photo carousel: swipe by hand, loops by itself ---------- */
function carousel(r) {
  const p = r.photos || [];
  if (!p.length) return `<div class="car"><div class="ph">${esc(r.name)}</div></div>`;
  return `<div class="car" data-n="${p.length}"><div class="track">${p.map((u, i) =>
    `<img src="${esc(u)}" alt="${esc(r.name)} photo ${i + 1}" loading="lazy" draggable="false">`).join('')}</div>
    ${p.length > 1 ? `<div class="dots">${p.map((_, i) => `<i class="${i ? '' : 'on'}"></i>`).join('')}</div>` : ''}</div>`;
}
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
document.addEventListener('pointerdown', e => { const c = e.target.closest('.car'); if (c) c._t = Date.now(); });
document.addEventListener('scroll', e => {
  const t = e.target; if (!t.classList || !t.classList.contains('track')) return;
  const i = Math.round(t.scrollLeft / t.clientWidth);
  t.parentElement.querySelectorAll('.dots i').forEach((d, k) => d.classList.toggle('on', k === i));
}, true);
setInterval(() => {
  if (reduceMotion || document.hidden) return;
  document.querySelectorAll('.car[data-n]').forEach(c => {
    if (c.matches(':hover') || Date.now() - (c._t || 0) < 6000) return;   // pause while the student is looking
    const t = c.firstElementChild, w = t.clientWidth, n = +c.dataset.n, i = Math.round(t.scrollLeft / w);
    if (i + 1 < n) return t.scrollTo({ left: (i + 1) * w, behavior: 'smooth' });
    t.style.transition = 'opacity .3s'; t.style.opacity = 0;                // wrap back to the first photo
    setTimeout(() => { t.scrollLeft = 0; t.style.opacity = 1; }, 300);
  });
}, 4000);

/* ---------- room cards ---------- */
function render() {
  const q = $('#q').value.toLowerCase(), t = $('#type').value, s = $('#size').value;
  const list = rooms.filter(r => (!q || (r.name + r.location).toLowerCase().includes(q))
    && (!t || r.room_type === t) && (!s || size(+r.capacity) === s));
  $('#grid').innerHTML = list.map(card).join('') || '<p>No rooms match your search.</p>';
}
function card(r) {
  const m = r.status === 'maintenance';
  return `<div class="card glass" tabindex="0" role="button" onclick="openRoom(${r.room_id})" onkeydown="if(event.key==='Enter')openRoom(${r.room_id})">
    ${carousel(r)}
    <div class="info">
      <div><b>${esc(r.name)}</b><span class="tag">${esc(r.room_type)}</span></div>
      <div class="sub">${esc(r.location)} · ${+r.capacity} people${r.layout ? ' · ' + esc(r.layout) : ''}</div>
      <div class="occ ${m ? 'warn' : ''}">${m ? 'Under maintenance' : `In the room now: ${+r.present_now}/${+r.capacity} · Booked for later: ${+r.upcoming}`}</div>
    </div></div>`;
}

/* ---------- booking sheet ---------- */
const DURS = [[30, '30 min'], [60, '1 hour'], [90, '1.5 hours'], [120, '2 hours'], [180, '3 hours'], [240, '4 hours']];
function openRoom(id) {
  const r = rooms.find(x => x.room_id == id); if (!r) return;
  sel = { r, date: today(), time: '', dur: 60, slots: [], err: '' };
  const m = r.status === 'maintenance';
  $('#sheet').innerHTML = `<button class="close" onclick="closeRoom()" aria-label="Close">×</button><div class="scroll">${carousel(r)}
    <div class="body"><h3>${esc(r.name)}<span class="tag">${esc(r.room_type)}</span></h3>
      <div class="sub">${esc(r.location)} · ${+r.capacity} people${r.has_computers == 1 ? ' · Has computers' : ''}${r.layout ? ' · ' + esc(r.layout) : ''}</div>
      ${r.description ? `<p>${esc(r.description)}</p>` : ''}
      <div id="pane">${m ? '<p>This room cannot be booked right now.</p>' : ''}</div>
      <p class="how">Your check-in and check-out codes are shown inside the room. Check in opens 10 minutes before your start and your booking is released 10 minutes after it starts if you have not checked in. Check out with the room's check-out code when you leave. You can book up to 3 rooms per day and bookings cannot overlap.</p>
    </div></div>`;
  $('#modal').hidden = false; document.body.style.overflow = 'hidden';
  if (!m) { pane(); loadSched(); }
}
function closeRoom() { $('#modal').hidden = true; document.body.style.overflow = ''; sel = null; }
document.addEventListener('keydown', e => { if (e.key === 'Escape' && sel) closeRoom(); });

async function loadSched() {
  const d = sel.date, r = await api('schedule', { room_id: sel.r.room_id, date: d });
  if (!sel || sel.date !== d) return;
  if (r.error) { sel.err = r.error; return pane(); }
  sel.slots = r.slots.map(s => ({ a: toMin(s.start), b: toMin(s.end), n: +s.students })); pane();
}
function slotState(s) {
  const e = s + sel.dur, now = new Date(), nowMin = now.getHours() * 60 + now.getMinutes();
  const load = sel.slots.filter(x => x.a < e && x.b > s).reduce((t, x) => t + x.n, 0);
  return { off: e > 22 * 60 || (sel.date === today() && s < nowMin) || load >= +sel.r.capacity, part: load > 0 };
}
function pane() {
  const days = [...Array(14)].map((_, i) => { const d = new Date(); d.setDate(d.getDate() + i); return d; });
  const fmt = (d, o) => d.toLocaleDateString('en-GB', o);
  let times = '';
  for (let s = 7 * 60; s <= 21 * 60 + 30; s += 30) {
    const st = slotState(s), on = sel.time === hhmm(s);
    times += `<button class="chip ${on ? 'on' : ''} ${st.part ? 'part' : ''}" ${st.off ? 'disabled' : ''} onclick="pick('time','${hhmm(s)}')">${hhmm(s)}</button>`;
  }
  const ok = sel.time && !slotState(toMin(sel.time)).off, dl = DURS.find(x => x[0] === sel.dur)[1];
  $('#pane').innerHTML = `<div class="lbl">Day</div><div class="dates">${days.map((d, i) => `
      <button class="chip day ${ymd(d) === sel.date ? 'on' : ''}" onclick="pick('date','${ymd(d)}')"><small>${i ? fmt(d, { weekday: 'short' }) : 'Today'}</small>${d.getDate()}<small>${fmt(d, { month: 'short' })}</small></button>`).join('')}</div>
    <div class="lbl">How long</div><div class="durs">${DURS.map(([m, l]) => `<button class="chip ${m === sel.dur ? 'on' : ''}" onclick="pick('dur',${m})">${l}</button>`).join('')}</div>
    <div class="lbl">Start time</div><div class="times">${times}</div>
    <div class="legend">Underlined in gold: partly booked. Crossed out: full or not available.</div>
    <div class="sum">${ok ? `${fmt(new Date(sel.date + 'T00:00'), { weekday: 'long', day: 'numeric', month: 'short' })}, ${sel.time} – ${hhmm(toMin(sel.time) + sel.dur)} (${dl})` : 'Choose a start time'}</div>
    ${sel.err ? `<div class="msg" style="margin:0 0 10px">${esc(sel.err)}</div>` : ''}
    <button ${ok ? '' : 'disabled'} onclick="book()">Book this room</button>`;
}
function pick(k, v) {
  sel.err = ''; sel[k === 'dur' ? 'dur' : k] = k === 'dur' ? +v : v;
  if (k === 'date') { sel.time = ''; sel.slots = []; pane(); loadSched(); } else pane();
}
async function book() {
  const r = await api('book', { room_id: sel.r.room_id, date: sel.date, time: sel.time, duration: sel.dur });
  if (r.error) { sel.err = r.error; return pane(); }
  closeRoom(); msg(r.ok); refreshAll();
}

/* ---------- my bookings ---------- */
function renderMine() {
  $('#mine').innerHTML = mine.length ? mine.map(b => `<div class="bk glass">
    <div><b>${esc(b.name)}</b><span class="tag">${esc(b.status.replace('_', ' '))}</span>
      <div class="sub" style="margin:2px 0 0">${esc(b.day)} · ${esc(b.start)} to ${esc(b.end)}</div></div>
    ${b.status === 'booked' ? `<div class="acts"><input id="c${b.booking_id}" placeholder="Check-in code" autocomplete="off">
      <button onclick="checkin(${b.booking_id},'code')">Check in</button>
      <button class="ghost" onclick="checkin(${b.booking_id},'gps')">Use my location</button>
      <button class="ghost" onclick="cancel(${b.booking_id})">Cancel</button></div>` : ''}
    ${b.status === 'checked_in' ? `<div class="acts"><input id="o${b.booking_id}" placeholder="Check-out code" autocomplete="off">
      <button onclick="checkout(${b.booking_id})">Check out</button></div>` : ''}
  </div>`).join('') : '<p>You have no bookings yet. Pick a space below to get started.</p>';
}
async function checkin(id, method) {
  const data = { booking_id: id, method };
  try {
    if (method === 'code') data.code = $('#c' + id).value;
    else { const c = await pos(); data.lat = c.latitude; data.lng = c.longitude; }
  } catch (e) { return msg('Could not get your location. Allow location access or use the check-in code.'); }
  const r = await api('checkin', data); msg(r.error || r.ok); refreshAll();
}
async function checkout(id) { const r = await api('checkout', { booking_id: id, code: $('#o' + id).value }); msg(r.error || r.ok); refreshAll(); }
async function cancel(id) { const r = await api('cancel', { booking_id: id }); msg(r.error || r.ok); refreshAll(); }

// Refresh live occupancy every 30 seconds, unless the student is typing a code.
setInterval(() => {
  const a = document.activeElement;
  if (a && a.tagName === 'INPUT' && a.closest('#mine')) return;
  refreshAll();
}, 30000);

// While checked in, check location every minute and check out automatically if the student leaves.
setInterval(async () => {
  if (!mine.some(b => b.status === 'checked_in')) return;
  try {
    const c = await pos();
    const r = await api('autocheckout', { lat: c.latitude, lng: c.longitude });
    if (r.left) { msg('You have left the room, so you were checked out.'); refreshAll(); }
  } catch (e) {}
}, 60000);

refreshAll();

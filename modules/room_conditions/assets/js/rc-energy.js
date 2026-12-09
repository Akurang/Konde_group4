/* rc-energy.js - per-room energy estimate, live controls and formula working. */
(function () {
  'use strict';
  const root = document.getElementById('energy-root');
  const qs = new URLSearchParams(location.search);
  let roomId = parseInt(qs.get('room_id') || '0', 10);
  let rooms = [], data = null, resultsEl, controlsEl;
  const timers = {};
  function debounce(key, fn, ms) { clearTimeout(timers[key]); timers[key] = setTimeout(fn, ms || 400); }
  function fail(e) { root.replaceChildren(RC.el('div', { class: 'rc-empty', role: 'alert', text: e.message })); }

  async function init() {
    try { rooms = (await RC.api('get_conditions.php')).rooms; } catch (e) { return fail(e); }
    if (!rooms.length) { root.replaceChildren(RC.el('div', { class: 'rc-empty', text: 'No rooms found.' })); return; }
    if (!rooms.some(function (r) { return r.room_id === roomId; })) roomId = rooms[0].room_id;
    await load();
    setInterval(refresh, 30000);
  }
  async function load() {
    try { data = (await RC.api('get_energy_estimate.php?room_id=' + roomId)).data; build(); } catch (e) { fail(e); }
  }
  async function refresh() {
    if (document.hidden) return;
    try { data = (await RC.api('get_energy_estimate.php?room_id=' + roomId)).data; renderResults(); } catch (e) { /* keep last view */ }
  }
  async function send(file, body, okMsg) {
    try {
      data = (await RC.api(file, { body: body })).data;
      renderResults();
      if (okMsg) RC.toast(okMsg, 'success');
    } catch (e) { RC.toast(e.message, 'error'); await load(); }
  }

  /* ---------- page skeleton ---------- */
  function build() {
    const sel = RC.el('select', { 'aria-label': 'Choose room' },
      rooms.map(function (r) { return RC.el('option', { value: r.room_id, text: r.name, selected: r.room_id === roomId }); }));
    sel.value = roomId;
    sel.addEventListener('change', function () {
      roomId = parseInt(sel.value, 10);
      history.replaceState(null, '', '?room_id=' + roomId);
      load();
    });
    const r = data.room;
    resultsEl = RC.el('div', { class: 'rc-stack' });
    controlsEl = RC.el('div', { class: 'rc-stack' });
    root.replaceChildren(
      RC.el('div', { class: 'rc-head' },
        RC.el('div', null,
          RC.el('div', { class: 'rc-crumbs' }, RC.el('a', { href: RC.base + '/pages/conditions.php', text: 'Room conditions' }), ' / Energy'),
          RC.el('h1', { text: r.name }),
          RC.el('p', { text: [r.building, r.floor ? 'Floor ' + r.floor : null].filter(Boolean).join(' · ') })),
        RC.el('div', null, RC.el('label', { text: 'Room ' }), sel)),
      RC.el('div', { class: 'rc-cols' }, resultsEl, controlsEl));
    renderControls();
    renderResults();
  }

  function kv(k, v) { return RC.el('div', { class: 'rc-kv' }, RC.el('span', { class: 'rc-kv-k', text: k }), RC.el('span', { class: 'rc-kv-v', text: v })); }

  /* ---------- results (re-rendered after every change) ---------- */
  function renderResults() {
    const e = data.estimate, c = data.conditions, ac = e.ac, o = data.occupancy;
    const total = e.devices_kwh + e.ac_kwh;
    const devPct = total > 0 ? Math.round(e.devices_kwh / total * 100) : 0;
    const nodes = [];

    nodes.push(RC.el('div', { class: 'rc-badges' }, RC.badge('wifi', c.wifi), RC.badge('lighting', c.lighting), RC.badge('power', c.power)));
    if (e.power_outage) nodes.push(RC.el('div', { class: 'rc-banner', role: 'alert', text: 'Power outage reported. Estimated use is 0 kWh until power is restored (it would be ' + RC.kwh(e.would_be_kwh) + ' kWh with power).' }));

    nodes.push(RC.el('section', { class: 'rc-panel rc-hero', 'aria-live': 'polite' },
      RC.el('span', { class: 'rc-tag', text: 'Estimate, not a meter reading' }),
      RC.el('div', { class: 'rc-kwh' }, RC.kwh(e.total_kwh), RC.el('small', { text: ' kWh ' + RC.perLabel(e.period_hours) })),
      RC.el('div', { class: 'rc-split', role: 'img', 'aria-label': 'Devices ' + devPct + '%, air conditioning ' + (total > 0 ? 100 - devPct : 0) + '%' },
        total > 0 ? [RC.el('span', { class: 'dev', style: 'width:' + devPct + '%' }), RC.el('span', { class: 'acx', style: 'width:' + (100 - devPct) + '%' })] : null),
      RC.el('div', { class: 'rc-legend' },
        RC.el('span', null, RC.el('i', { class: 'rc-dot', style: 'background:var(--brand)' }), 'Devices ' + RC.kwh(e.devices_kwh) + ' kWh'),
        RC.el('span', null, RC.el('i', { class: 'rc-dot', style: 'background:#2F5E8C' }), 'Air conditioning ' + RC.kwh(e.ac_kwh) + ' kWh'))));

    const factors = [
      kv('Devices in use', e.devices.reduce(function (s, d) { return s + d.quantity; }, 0) + ' (' + e.devices_total_watts + ' W combined)'),
      kv('Air conditioning', !ac.has_ac ? 'Not installed' : (ac.on ? 'On, ' + ac.set_temp_c + ' °C set-point, ' + ac.rated_kw + ' kW rated' : 'Off')),
      kv('People checked in', String(o.count)),
      kv('Temperature preferences', o.with_preference ? o.with_preference + ' saved, average ' + o.avg_pref_c + ' °C' : 'None saved')
    ];
    if (ac.on) {
      factors.push(kv('Effective AC temperature', ac.effective_temp_c + ' °C' + (ac.preference_applied ? ' (lowered by colder occupant preference)' : '')));
      factors.push(kv('AC load factor', String(ac.load_factor)));
    }
    e.devices.forEach(function (d) { factors.push(kv(d.name + ' × ' + d.quantity, RC.kwh(d.kwh) + ' kWh')); });
    nodes.push(RC.el('section', { class: 'rc-panel' }, RC.el('h2', { text: 'What is driving this estimate' }), factors));

    const c2 = e.constants;
    nodes.push(RC.el('details', { class: 'rc-panel rc-formula' },
      RC.el('summary', { text: 'How this is calculated' }),
      RC.el('p', { class: 'rc-small', text: 'Working for this room right now:' }),
      RC.el('ol', null, e.steps.map(function (s) { return RC.el('li', { text: s }); })),
      RC.el('pre', { text:
        'Devices   E = Σ(watts × quantity) ÷ 1000 × hours\n' +
        'Eff. temp T_eff = T_set − max(0, T_set − T_pref) × ' + c2.w + '\n' +
        'AC load   LF = clamp(' + c2.lf_ref + ' + ' + c2.k + ' × (' + c2.t_ref + ' − T_eff), ' + c2.lf_min + ', ' + c2.lf_max + ')\n' +
        'AC energy E = rated kW × LF × hours\n' +
        'Total     E = devices + AC   (0 during a power outage)' }),
      RC.el('p', { class: 'rc-small', text: 'Power ratings and constants are set by admins, so real consumption will differ. This is a model, not a reading from an electricity meter.' })));

    resultsEl.replaceChildren.apply(resultsEl, nodes);
  }

  /* ---------- controls (built once per room so typing is never interrupted) ---------- */
  function renderControls() {
    const s = data.settings, m = data.can_manage;
    const panels = [];

    // Devices
    const rows = data.devices.map(function (d) {
      const input = RC.el('input', { type: 'number', min: 0, max: s.max_device_qty, step: 1, value: d.quantity, disabled: !m, 'aria-label': d.name + ' quantity' });
      const err = RC.el('div', { class: 'rc-field-error', role: 'alert' });
      function commit(v, typed) {
        if (typed && v === '') return;              // user is mid-edit
        v = Number(v);
        if (!Number.isInteger(v) || v < 0 || v > s.max_device_qty) { err.textContent = 'Enter a whole number from 0 to ' + s.max_device_qty + '.'; return; }
        err.textContent = ''; if (!typed) input.value = v;
        debounce('dev' + d.device_type_id, function () {
          send('update_devices.php', { room_id: roomId, devices: [{ device_type_id: d.device_type_id, quantity: v }] });
        });
      }
      input.addEventListener('input', function () { commit(input.value, true); });
      const minus = RC.el('button', { type: 'button', 'aria-label': 'Fewer ' + d.name, disabled: !m, text: '−', onclick: function () { commit(Math.max(0, Number(input.value || 0) - 1)); } });
      const plus  = RC.el('button', { type: 'button', 'aria-label': 'More ' + d.name, disabled: !m, text: '+', onclick: function () { commit(Math.min(s.max_device_qty, Number(input.value || 0) + 1)); } });
      return RC.el('div', null,
        RC.el('div', { class: 'rc-dev-row' },
          RC.el('div', null, RC.el('div', { text: d.name }), RC.el('div', { class: 'rc-small', text: d.power_watts + ' W each' })),
          RC.el('div', { class: 'rc-stepper' }, minus, input, plus)), err);
    });
    panels.push(RC.el('section', { class: 'rc-panel' }, RC.el('h2', { text: 'Devices in use' }),
      m ? null : RC.el('p', { class: 'rc-small', text: 'Staff and admins update the devices in use.' }), rows));

    // Air conditioning
    const hasAc = RC.el('input', { type: 'checkbox', checked: data.ac.has_ac, disabled: !m, id: 'ac-has' });
    const acOn  = RC.el('input', { type: 'checkbox', checked: data.ac.ac_on, disabled: !m || !data.ac.has_ac, id: 'ac-on' });
    const temp  = RC.el('input', { type: 'number', min: s.ac_min_temp_c, max: s.ac_max_temp_c, step: 0.5, value: data.ac.set_temp_c, disabled: !m, id: 'ac-temp' });
    const kw    = RC.el('input', { type: 'number', min: 0.1, max: 20, step: 0.1, value: data.ac.rated_power_kw, disabled: !m, id: 'ac-kw' });
    const acErr = RC.el('div', { class: 'rc-field-error', role: 'alert' });
    function saveAc() {
      acOn.disabled = !m || !hasAc.checked;
      const t = Number(temp.value), p = Number(kw.value);
      if (temp.value === '' || t < s.ac_min_temp_c || t > s.ac_max_temp_c) { acErr.textContent = 'Temperature must be ' + s.ac_min_temp_c + ' to ' + s.ac_max_temp_c + ' °C.'; return; }
      if (kw.value === '' || p < 0.1 || p > 20) { acErr.textContent = 'Rated power must be 0.1 to 20 kW.'; return; }
      acErr.textContent = '';
      debounce('ac', function () {
        send('update_ac.php', { room_id: roomId, has_ac: hasAc.checked, ac_on: hasAc.checked && acOn.checked, set_temp_c: t, rated_power_kw: p });
      });
    }
    [hasAc, acOn, temp, kw].forEach(function (i) { i.addEventListener('input', saveAc); });
    panels.push(RC.el('section', { class: 'rc-panel' }, RC.el('h2', { text: 'Air conditioning' }),
      RC.el('label', { class: 'rc-check', for: 'ac-has' }, hasAc, 'This room has air conditioning'),
      RC.el('label', { class: 'rc-check', for: 'ac-on' }, acOn, 'Air conditioning is on'),
      RC.el('div', { class: 'rc-field' }, RC.el('label', { for: 'ac-temp', text: 'Set-point (°C)' }), temp),
      RC.el('div', { class: 'rc-field' }, RC.el('label', { for: 'ac-kw', text: 'Rated power (kW)' }), kw), acErr));

    // My preference
    const pref = RC.el('input', { type: 'number', min: s.ac_min_temp_c, max: s.ac_max_temp_c, step: 0.5, id: 'pref-temp', value: data.my_preference_c === null ? '' : data.my_preference_c });
    const pErr = RC.el('div', { class: 'rc-field-error', role: 'alert' });
    const saveBtn = RC.el('button', { type: 'button', class: 'rc-btn primary', text: 'Save my preference', onclick: function () {
      const v = Number(pref.value);
      if (pref.value === '' || v < s.ac_min_temp_c || v > s.ac_max_temp_c) { pErr.textContent = 'Enter a temperature from ' + s.ac_min_temp_c + ' to ' + s.ac_max_temp_c + ' °C.'; return; }
      pErr.textContent = '';
      send('save_temp_preference.php', { room_id: roomId, preferred_temp_c: v }, 'Preference saved');
    } });
    panels.push(RC.el('section', { class: 'rc-panel' }, RC.el('h2', { text: 'Your temperature preference' }),
      RC.el('p', { class: 'rc-small', text: 'Colder preferences from people checked in nudge the air conditioning load up in the estimate.' }),
      RC.el('div', { class: 'rc-field' }, RC.el('label', { for: 'pref-temp', text: 'Preferred temperature (°C)' }), pref, pErr), saveBtn));

    controlsEl.replaceChildren.apply(controlsEl, panels);
  }

  init();
})();

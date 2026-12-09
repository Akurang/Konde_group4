/* rc-conditions.js - room conditions dashboard. */
(function () {
  'use strict';
  const grid = document.getElementById('rooms-grid');
  const summary = document.getElementById('summary');
  const search = document.getElementById('room-search');
  const chips = document.querySelectorAll('[data-filter]');
  let rooms = [], filter = 'all', canManage = false;
  const openEdit = new Set();

  const FILTERS = {
    all:      function () { return true; },
    issues:   function (r) { return hasIssue(r); },
    wifi:     function (r) { return r.conditions.wifi === 'poor'; },
    lighting: function (r) { return r.conditions.lighting === 'poor'; },
    power:    function (r) { return r.conditions.power === 'outage'; }
  };
  function hasIssue(r) { return r.conditions.wifi !== 'good' || r.conditions.lighting !== 'good' || r.conditions.power !== 'available'; }

  async function load() {
    try {
      const d = await RC.api('get_conditions.php');
      rooms = d.rooms; canManage = d.can_manage;
      render();
    } catch (e) {
      grid.replaceChildren(RC.el('div', { class: 'rc-empty', role: 'alert', text: e.message }));
    }
  }

  async function change(room, type, value, select) {
    select.disabled = true;
    try {
      await RC.api('update_condition.php', { body: { room_id: room.room_id, condition_type: type, value: value } });
      RC.toast('Updated ' + room.name, 'success');
      await load();
    } catch (e) { RC.toast(e.message, 'error'); await load(); }
  }

  function editRow(room, type, options) {
    const sel = RC.el('select', { 'aria-label': RC.STATUS[type].label + ' for ' + room.name },
      options.map(function (o) { return RC.el('option', { value: o[0], text: o[1], selected: room.conditions[type] === o[0] }); }));
    sel.value = room.conditions[type];
    sel.addEventListener('change', function () { change(room, type, sel.value, sel); });
    return RC.el('div', { class: 'rc-edit-row' }, RC.el('label', { text: RC.STATUS[type].label }), sel);
  }

  function card(r) {
    const pct = r.capacity ? Math.min(100, Math.round(r.occupants / r.capacity * 100)) : 0;
    const where = [r.building, r.floor ? 'Floor ' + r.floor : null].filter(Boolean).join(' · ');
    const acText = !r.ac.has_ac ? 'No air conditioning' : (r.ac.ac_on ? 'AC on at ' + r.ac.set_temp_c + ' °C' : 'AC off');
    const energy = r.energy.power_outage
      ? RC.el('strong', { text: 'No power' })
      : RC.el('strong', { text: '≈ ' + RC.kwh(r.energy.total_kwh) + ' kWh' });

    const node = RC.el('article', { class: 'rc-card' },
      RC.el('div', { class: 'rc-card-top', text: where || 'Study room' }),
      RC.el('div', { class: 'rc-card-body' },
        RC.el('h2', { text: r.name }),
        RC.el('div', { class: 'rc-badges' }, RC.badge('wifi', r.conditions.wifi), RC.badge('lighting', r.conditions.lighting), RC.badge('power', r.conditions.power)),
        RC.el('div', null,
          RC.el('div', { class: 'rc-small', text: r.capacity ? r.occupants + ' of ' + r.capacity + ' seats occupied' : r.occupants + ' checked in' }),
          r.capacity ? RC.el('div', { class: 'rc-meter', role: 'img', 'aria-label': pct + '% occupied' }, RC.el('span', { style: 'width:' + pct + '%' })) : null),
        RC.el('div', { class: 'rc-small', text: acText }),
        RC.el('div', { class: 'rc-energy-line' },
          RC.el('span', { class: 'rc-small', text: 'Estimated energy ' + RC.perLabel(r.energy.period_hours) }), energy),
        canManage ? RC.el('details', { class: 'rc-edit', open: openEdit.has(r.room_id) },
          RC.el('summary', { text: 'Update conditions' }),
          editRow(r, 'wifi', [['good', 'Good'], ['average', 'Average'], ['poor', 'Poor']]),
          editRow(r, 'lighting', [['good', 'Good'], ['poor', 'Poor']]),
          editRow(r, 'power', [['available', 'Available'], ['outage', 'Power Outage']])) : null,
        RC.el('div', { class: 'rc-actions' },
          RC.el('a', { class: 'rc-btn primary', href: RC.base + '/pages/room_energy.php?room_id=' + r.room_id, text: 'View energy details' }))));
    const det = node.querySelector('details');
    if (det) det.addEventListener('toggle', function () { det.open ? openEdit.add(r.room_id) : openEdit.delete(r.room_id); });
    return node;
  }

  function render() {
    const q = search.value.trim().toLowerCase();
    const shown = rooms.filter(function (r) {
      return FILTERS[filter](r) && (!q || (r.name + ' ' + (r.building || '')).toLowerCase().indexOf(q) !== -1);
    });
    const issues = rooms.filter(hasIssue).length;
    summary.textContent = rooms.length + ' rooms · ' + issues + (issues === 1 ? ' room has' : ' rooms have') + ' a reported issue';
    if (!shown.length) {
      grid.replaceChildren(RC.el('div', { class: 'rc-empty', text: rooms.length ? 'No rooms match this filter. Try clearing the search.' : 'No rooms found. Rooms are created by the room management module.' }));
      return;
    }
    grid.replaceChildren.apply(grid, shown.map(card));
  }

  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      filter = c.dataset.filter;
      chips.forEach(function (x) { x.setAttribute('aria-pressed', x === c ? 'true' : 'false'); });
      render();
    });
  });
  search.addEventListener('input', render);
  load();
  setInterval(function () { if (!document.hidden && !document.activeElement.matches('select')) load(); }, 30000);
})();

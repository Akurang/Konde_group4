/* rc-common.js - shared helpers: API calls, DOM builder, icons, status badges, toasts. */
(function () {
  'use strict';
  const RC = window.RC = window.RC || {};

  const ICONS = {
    wifi: '<path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/>',
    bulb: '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2V17h6v-.3c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z"/>',
    bolt: '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>'
  };

  RC.icon = function (name, size) {
    size = size || 16;
    const s = document.createElement('span');
    s.className = 'rc-icon';
    s.innerHTML = '<svg viewBox="0 0 24 24" width="' + size + '" height="' + size + '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[name] || '') + '</svg>';
    return s;
  };

  /** el('div', {class:'x', text:'hi', onclick:fn}, child, 'text', ...) - never uses innerHTML for data. */
  RC.el = function (tag, props) {
    const node = document.createElement(tag);
    props = props || {};
    Object.keys(props).forEach(function (k) {
      const v = props[k];
      if (v === null || v === undefined || v === false) return;
      if (k === 'class') node.className = v;
      else if (k === 'text') node.textContent = v;
      else if (k.indexOf('on') === 0 && typeof v === 'function') node.addEventListener(k.slice(2), v);
      else if (k === 'value' || k === 'checked' || k === 'disabled' || k === 'open') node[k] = v;
      else node.setAttribute(k, v === true ? '' : v);
    });
    (function add(list) {
      list.forEach(function (c) {
        if (c === null || c === undefined || c === false) return;
        if (Array.isArray(c)) add(c);
        else node.appendChild(c.nodeType ? c : document.createTextNode(String(c)));
      });
    })(Array.prototype.slice.call(arguments, 2));
    return node;
  };

  RC.api = async function (path, opts) {
    opts = opts || {};
    const init = { method: opts.method || 'GET', headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (opts.body !== undefined) {
      init.method = 'POST';
      init.headers['Content-Type'] = 'application/json';
      init.body = JSON.stringify(opts.body);
    }
    let res;
    try { res = await fetch(RC.base + '/api/' + path, init); }
    catch (e) { throw new Error('Network error. Check your connection and try again.'); }
    let data;
    try { data = await res.json(); }
    catch (e) { throw new Error('Unexpected server response (' + res.status + ').'); }
    if (!res.ok || !data.ok) throw new Error(data.error || 'Request failed.');
    return data;
  };

  RC.toast = function (msg, type) {
    const t = RC.el('div', { class: 'rc-toast ' + (type || ''), role: 'status', text: msg });
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, type === 'error' ? 6000 : 2500);
  };

  RC.STATUS = {
    wifi:     { label: 'Wi-Fi',       icon: 'wifi', values: { good: ['Good', 'good'], average: ['Average', 'warn'], poor: ['Poor', 'bad'] } },
    lighting: { label: 'Lighting',    icon: 'bulb', values: { good: ['Good', 'good'], poor: ['Poor', 'bad'] } },
    power:    { label: 'Electricity', icon: 'bolt', values: { available: ['Available', 'good'], outage: ['Power Outage', 'bad'] } }
  };

  RC.badge = function (type, value) {
    const m = RC.STATUS[type];
    const v = m.values[value] || [value, 'warn'];
    return RC.el('span', { class: 'rc-badge ' + v[1] },
      RC.icon(m.icon, 14), RC.el('span', { class: 'rc-badge-label', text: m.label + ': ' }), RC.el('strong', { text: v[0] }));
  };

  RC.perLabel = function (hours) { return Number(hours) === 1 ? 'per hour' : 'over ' + hours + ' h'; };
  RC.kwh = function (n) { return Number(n).toFixed(2); };
})();

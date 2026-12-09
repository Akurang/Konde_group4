/* rc-admin.js - save formula constants and device power ratings (admin only). */
(function () {
  'use strict';
  async function post(body, btn, msgEl, reload) {
    btn.disabled = true; msgEl.textContent = '';
    try {
      await RC.api('admin_save.php', { body: body });
      RC.toast('Saved', 'success');
      if (reload) location.reload();
    } catch (e) { msgEl.textContent = e.message; }
    finally { btn.disabled = false; }
  }

  document.querySelectorAll('form[data-setting]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      const input = document.querySelector('input[form="' + f.id + '"]');
      const btn = document.querySelector('button[form="' + f.id + '"]');
      const msg = document.getElementById(f.id + '-err');
      if (input.value === '' || !isFinite(Number(input.value))) { msg.textContent = 'Enter a number.'; return; }
      post({ action: 'setting', key: f.dataset.setting, value: Number(input.value) }, btn, msg, false);
    });
  });

  document.querySelectorAll('form[data-device]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      const q = function (n) { return document.querySelector('[form="' + f.id + '"][name="' + n + '"]'); };
      const btn = document.querySelector('button[form="' + f.id + '"]');
      const msg = document.getElementById(f.id + '-err');
      const name = q('name').value.trim(), watts = Number(q('power_watts').value);
      if (!name) { msg.textContent = 'Enter a device name.'; return; }
      if (q('power_watts').value === '' || !isFinite(watts) || watts <= 0) { msg.textContent = 'Enter a power rating above 0 W.'; return; }
      const id = f.dataset.device ? Number(f.dataset.device) : null;
      post({ action: 'device', device_type_id: id, name: name, power_watts: watts, is_active: q('is_active').checked }, btn, msg, id === null);
    });
  });
})();

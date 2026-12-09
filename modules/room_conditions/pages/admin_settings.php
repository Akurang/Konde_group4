<?php
require __DIR__ . '/../includes/bootstrap.php';
rc_page_start('Energy settings', 'admin', true);

$settings = rc_db()->query('SELECT setting_key, setting_value, description FROM rc_settings ORDER BY setting_key')->fetchAll();
$devices  = rc_db()->query('SELECT device_type_id, name, power_watts, is_active FROM rc_device_types ORDER BY name')->fetchAll();
$rules    = rc_setting_rules();
// Forms live outside the tables (a <form> cannot sit inside a <tr>); inputs attach to them with the form="" attribute.
?>
<div class="rc-head">
  <div>
    <h1>Energy settings</h1>
    <p>Power ratings and constants used in every room's estimate. Changes apply straight away.</p>
  </div>
</div>

<section class="rc-panel" style="margin-bottom:18px">
  <h2>Formula constants</h2>
  <div class="rc-scroll"><table class="rc-table">
    <tr><th>Setting</th><th>Value</th><th>Allowed range</th><th></th></tr>
    <?php foreach ($settings as $s): $k = $s['setting_key']; $r = $rules[$k] ?? null; ?>
    <tr>
      <td><strong><?= rc_h($k) ?></strong><div class="rc-small"><?= rc_h($s['description']) ?></div></td>
      <?php if ($r): ?>
      <td><input type="number" form="s-<?= rc_h($k) ?>" step="any" min="<?= rc_h($r[0]) ?>" max="<?= rc_h($r[1]) ?>" value="<?= rc_h($s['setting_value'] + 0) ?>" aria-label="<?= rc_h($k) ?>"><div class="rc-field-error" id="s-<?= rc_h($k) ?>-err" role="alert"></div></td>
      <td class="rc-small"><?= rc_h($r[0]) ?> to <?= rc_h($r[1]) ?></td>
      <td><button class="rc-btn" type="submit" form="s-<?= rc_h($k) ?>">Save</button></td>
      <?php else: ?><td colspan="3" class="rc-small">Not editable here</td><?php endif; ?>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php foreach ($settings as $s): if (isset($rules[$s['setting_key']])): ?>
  <form id="s-<?= rc_h($s['setting_key']) ?>" data-setting="<?= rc_h($s['setting_key']) ?>"></form>
  <?php endif; endforeach; ?>
</section>

<section class="rc-panel">
  <h2>Device power ratings</h2>
  <div class="rc-scroll"><table class="rc-table">
    <tr><th>Device</th><th>Watts</th><th>Available</th><th></th></tr>
    <?php foreach ($devices as $d): $id = (int) $d['device_type_id']; ?>
    <tr>
      <td><input type="text" form="d-<?= $id ?>" name="name" maxlength="60" value="<?= rc_h($d['name']) ?>" aria-label="Device name"></td>
      <td><input type="number" form="d-<?= $id ?>" name="power_watts" min="0.1" max="10000" step="any" value="<?= rc_h($d['power_watts'] + 0) ?>" aria-label="Watts"><div class="rc-field-error" id="d-<?= $id ?>-err" role="alert"></div></td>
      <td><input type="checkbox" form="d-<?= $id ?>" name="is_active" <?= $d['is_active'] ? 'checked' : '' ?> aria-label="Available for rooms"></td>
      <td><button class="rc-btn" type="submit" form="d-<?= $id ?>">Save</button></td>
    </tr>
    <?php endforeach; ?>
    <tr>
      <td><input type="text" form="d-new" name="name" maxlength="60" placeholder="New device name" aria-label="New device name"></td>
      <td><input type="number" form="d-new" name="power_watts" min="0.1" max="10000" step="any" placeholder="Watts" aria-label="New device watts"><div class="rc-field-error" id="d-new-err" role="alert"></div></td>
      <td><input type="checkbox" form="d-new" name="is_active" checked aria-label="Available for rooms"></td>
      <td><button class="rc-btn primary" type="submit" form="d-new">Add device</button></td>
    </tr>
  </table></div>
  <?php foreach ($devices as $d): ?><form id="d-<?= (int) $d['device_type_id'] ?>" data-device="<?= (int) $d['device_type_id'] ?>"></form><?php endforeach; ?>
  <form id="d-new" data-device=""></form>
</section>
<?php rc_page_end(['rc-admin.js']); ?>

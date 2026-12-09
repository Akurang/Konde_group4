<?php
/**
 * POST api/admin_save.php (admin only)
 *   {action:'setting', key, value}
 *   {action:'device', device_type_id?, name, power_watts, is_active}
 */
require __DIR__ . '/../includes/bootstrap.php';
rc_api_boot();
rc_require_method('POST');
rc_api_require_admin();
$in  = rc_json_body();
$pdo = rc_db();

$action = rc_v_enum($in['action'] ?? null, ['setting', 'device'], 'action');

if ($action === 'setting') {
    $rules = rc_setting_rules();
    $key   = rc_v_enum($in['key'] ?? null, array_keys($rules), 'Setting');
    $val   = rc_v_float($in['value'] ?? null, (float) $rules[$key][0], (float) $rules[$key][1], 'Value');

    $cur = rc_get_settings();
    $cur[$key] = $val;
    if ($cur['min_load_factor'] > $cur['max_load_factor']) { rc_error('Minimum load factor cannot exceed the maximum.', 422); }
    if ($cur['ac_min_temp_c'] >= $cur['ac_max_temp_c'])   { rc_error('Lowest AC temperature must be below the highest.', 422); }

    $pdo->prepare('UPDATE rc_settings SET setting_value = ? WHERE setting_key = ?')->execute([(string) $val, $key]);
    rc_ok(['saved' => $key, 'value' => $val]);
}

// action === 'device'
$name  = rc_v_string($in['name'] ?? null, 1, 60, 'Device name');
$watts = rc_v_float($in['power_watts'] ?? null, 0.1, 10000, 'Power rating (W)');
$active = rc_v_bool($in['is_active'] ?? 1, 'is_active');
try {
    if (!empty($in['device_type_id'])) {
        $id = rc_v_int($in['device_type_id'], 1, PHP_INT_MAX, 'device_type_id');
        $pdo->prepare('UPDATE rc_device_types SET name = ?, power_watts = ?, is_active = ? WHERE device_type_id = ?')
            ->execute([$name, $watts, $active, $id]);
    } else {
        $pdo->prepare('INSERT INTO rc_device_types (name, power_watts, is_active) VALUES (?, ?, ?)')
            ->execute([$name, $watts, $active]);
        $id = (int) $pdo->lastInsertId();
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') { rc_error('A device with that name already exists.', 422); }
    throw $e;
}
rc_ok(['saved' => 'device', 'device_type_id' => $id]);

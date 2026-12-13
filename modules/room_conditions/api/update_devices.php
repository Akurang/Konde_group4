<?php
/** POST api/update_devices.php {room_id, devices: [{device_type_id, quantity}]} (staff/admin) */
require __DIR__ . '/../includes/bootstrap.php';
rc_api_boot();
rc_require_method('POST');
$user = rc_api_require_manager();
$in   = rc_json_body();

$roomId = rc_v_int($in['room_id'] ?? null, 1, PHP_INT_MAX, 'room_id');
$list   = $in['devices'] ?? null;
if (!is_array($list) || !$list || count($list) > 50) { rc_error('devices must be a list of 1 to 50 items.', 422); }

$maxQty = (int) rc_get_settings()['max_device_qty'];
$items  = [];
foreach ($list as $d) {
    if (!is_array($d)) { rc_error('Each device must be an object.', 422); }
    $items[] = [
        rc_v_int($d['device_type_id'] ?? null, 1, PHP_INT_MAX, 'device_type_id'),
        rc_v_int($d['quantity'] ?? null, 0, $maxQty, 'Quantity'),
    ];
}

rc_require_room($roomId);
rc_ensure_room_rows($roomId);
try {
    rc_update_devices($roomId, $items, $user['id']);
} catch (InvalidArgumentException $e) {
    rc_error($e->getMessage(), 422);
}
$payload = rc_room_payload($roomId, $user);
rc_save_snapshot($roomId, $payload['estimate']);
rc_ok(['data' => $payload]);

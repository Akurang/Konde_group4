<?php
/** POST api/update_condition.php {room_id, condition_type: wifi|lighting|power, value} (staff/admin) */
require __DIR__ . '/../includes/bootstrap.php';
rc_api_boot();
rc_require_method('POST');
$user = rc_api_require_manager();
$in   = rc_json_body();

$roomId = rc_v_int($in['room_id'] ?? null, 1, PHP_INT_MAX, 'room_id');
$type   = rc_v_enum($in['condition_type'] ?? null, ['wifi', 'lighting', 'power'], 'condition_type');
$allowed = ['wifi' => ['good', 'average', 'poor'], 'lighting' => ['good', 'poor'], 'power' => ['available', 'outage']];
$value  = rc_v_enum($in['value'] ?? null, $allowed[$type], 'value');

rc_require_room($roomId);
rc_ensure_room_rows($roomId);
rc_update_condition($roomId, $type, $value, $user['id']);
rc_ok(['data' => rc_room_payload($roomId, $user)]);

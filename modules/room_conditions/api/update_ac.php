<?php
/** POST api/update_ac.php {room_id, has_ac, ac_on, set_temp_c, rated_power_kw} (staff/admin) */
require __DIR__ . '/../includes/bootstrap.php';
rc_api_boot();
rc_require_method('POST');
$user = rc_api_require_manager();
$in   = rc_json_body();
$s    = rc_get_settings();

$roomId = rc_v_int($in['room_id'] ?? null, 1, PHP_INT_MAX, 'room_id');
$hasAc  = rc_v_bool($in['has_ac'] ?? null, 'has_ac');
$acOn   = rc_v_bool($in['ac_on'] ?? null, 'ac_on');
$temp   = rc_v_float($in['set_temp_c'] ?? null, $s['ac_min_temp_c'], $s['ac_max_temp_c'], 'AC temperature');
$kw     = rc_v_float($in['rated_power_kw'] ?? null, 0.1, 20, 'AC rated power (kW)');

rc_require_room($roomId);
rc_ensure_room_rows($roomId);
rc_update_ac($roomId, $hasAc, $acOn, round($temp, 1), round($kw, 2), $user['id']);
$payload = rc_room_payload($roomId, $user);
rc_save_snapshot($roomId, $payload['estimate']);
rc_ok(['data' => $payload]);

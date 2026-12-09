<?php
/** POST api/save_temp_preference.php {room_id, preferred_temp_c} (any logged-in user, own preference only) */
require __DIR__ . '/../includes/bootstrap.php';
rc_api_boot();
rc_require_method('POST');
$user = rc_api_require_user();
$in   = rc_json_body();
$s    = rc_get_settings();

$roomId = rc_v_int($in['room_id'] ?? null, 1, PHP_INT_MAX, 'room_id');
$temp   = rc_v_float($in['preferred_temp_c'] ?? null, $s['ac_min_temp_c'], $s['ac_max_temp_c'], 'Preferred temperature');

rc_require_room($roomId);
try {
    rc_save_pref($user['id'], $roomId, round($temp, 1));
} catch (PDOException $e) {
    if ($e->getCode() === '23000') { rc_error('Your user account was not found, so the preference could not be saved.', 422); }
    throw $e;
}
rc_ok(['data' => rc_room_payload($roomId, $user)]);

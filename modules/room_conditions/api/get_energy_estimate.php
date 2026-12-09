<?php
/** GET api/get_energy_estimate.php?room_id=1 -> full room payload with the estimate and its working. */
require __DIR__ . '/../includes/bootstrap.php';
rc_api_boot();
rc_require_method('GET');
$user   = rc_api_require_user();
$roomId = rc_v_int($_GET['room_id'] ?? null, 1, PHP_INT_MAX, 'room_id');
rc_ok(['data' => rc_room_payload($roomId, $user)]);

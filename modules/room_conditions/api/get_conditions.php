<?php
/** GET api/get_conditions.php -> every room with conditions, AC, occupancy and the energy estimate. */
require __DIR__ . '/../includes/bootstrap.php';
rc_api_boot();
rc_require_method('GET');
$user = rc_api_require_user();

rc_sync_new_rooms();
$out = [];
foreach (rc_get_rooms() as $room) {
    $p = rc_room_payload($room['room_id'], $user, $room);
    $out[] = [
        'room_id'     => $room['room_id'],
        'name'        => $room['name'],
        'building'    => $room['building'],
        'floor'       => $room['floor'],
        'capacity'    => $room['capacity'],
        'occupants'   => $p['occupancy']['count'],
        'conditions'  => $p['conditions'],
        'ac'          => $p['ac'],
        'energy'      => ['total_kwh' => $p['estimate']['total_kwh'], 'period_hours' => $p['estimate']['period_hours'], 'power_outage' => $p['estimate']['power_outage']],
    ];
}
rc_ok(['rooms' => $out, 'can_manage' => rc_can_manage($user)]);

<?php
function q($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }

// Runs on every request: releases no-shows and closes finished sessions.
function cleanup() {
    $now = date('Y-m-d H:i:s');
    q("UPDATE bookings SET status='no_show' WHERE status='booked' AND DATE_ADD(start_dt, INTERVAL " . GRACE_MIN . " MINUTE) < ?", [$now]);
    q("UPDATE bookings SET status='checked_out', checked_out_at=end_dt WHERE status='checked_in' AND end_dt < ?", [$now]);
}

function get_rooms() {
    $now = date('Y-m-d H:i:s');
    return q("SELECT r.room_id, r.name, r.location, r.capacity, r.room_type, r.layout, r.description, r.has_computers, r.status,
        (SELECT COUNT(*) FROM bookings b WHERE b.room_id=r.room_id AND b.status='checked_in') AS present_now,
        (SELECT COUNT(*) FROM bookings b WHERE b.room_id=r.room_id AND b.status='booked' AND b.end_dt > ?) AS upcoming
        FROM rooms r ORDER BY r.room_type, r.name", [$now])->fetchAll();
}

function distance_m($lat1, $lng1, $lat2, $lng2) {
    $R = 6371000; $a = deg2rad($lat2 - $lat1); $b = deg2rad($lng2 - $lng1);
    $x = sin($a / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($b / 2) ** 2;
    return 2 * $R * asin(sqrt($x));
}

// Is the student's position at the room (or on campus if the room has no coordinates)?
function is_near($room, $lat, $lng) {
    $has = $room['lat'] !== null && $room['lng'] !== null;
    $tl = $has ? (float)$room['lat'] : CAMPUS_LAT;
    $tg = $has ? (float)$room['lng'] : CAMPUS_LNG;
    return distance_m((float)$lat, (float)$lng, $tl, $tg) <= ($has ? ROOM_RADIUS_M : CAMPUS_RADIUS_M);
}

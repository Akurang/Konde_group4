<?php
// Always answer with JSON, even when something goes wrong (a PHP warning or a database error
// used to come back as HTML and silently break the buttons).
ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json');
function out($d) { echo json_encode($d); exit; }
function fail($m) { http_response_code(400); out(['error' => $m]); }
set_exception_handler(function ($e) {
    error_log('StudySpot: ' . $e->getMessage());
    http_response_code(500);
    out(['error' => 'Something went wrong on the server.' . (defined('DEBUG') && DEBUG ? ' [' . $e->getMessage() . ']' : '')]);
});
set_error_handler(function ($no, $str, $file, $line) {
    if ($no & (E_DEPRECATED | E_USER_DEPRECATED)) return true;
    throw new ErrorException($str, 0, $no, $file, $line); });
require 'config.php';
require 'functions.php';

cleanup();
$a = $_POST['action'] ?? '';
$sid = student_id();
$now = date('Y-m-d H:i:s');

switch ($a) {
case 'rooms':
    $rooms = get_rooms();
    foreach ($rooms as &$r) $r['photos'] = room_photos($r['room_id'], $r['name']);
    out(['rooms' => $rooms]);

case 'schedule':
    $slots = q("SELECT DATE_FORMAT(start_dt,'%H:%i') AS start, DATE_FORMAT(end_dt,'%H:%i') AS end, COUNT(*) AS students
        FROM bookings WHERE room_id=? AND DATE(start_dt)=? AND status IN ('booked','checked_in')
        GROUP BY start_dt, end_dt ORDER BY start_dt", [(int)($_POST['room_id'] ?? 0), $_POST['date'] ?? ''])->fetchAll();
    out(['slots' => $slots]);

case 'mine':
    $rows = q("SELECT b.booking_id, r.name, b.status, DATE_FORMAT(b.start_dt,'%a %d %b') AS day,
        DATE_FORMAT(b.start_dt,'%H:%i') AS start, DATE_FORMAT(b.end_dt,'%H:%i') AS end
        FROM bookings b JOIN rooms r ON r.room_id=b.room_id
        WHERE b.student_id=? AND DATE(b.start_dt) >= ? AND b.status <> 'cancelled'
        ORDER BY b.start_dt LIMIT 30", [$sid, date('Y-m-d')])->fetchAll();
    out(['bookings' => $rows]);

case 'book':
    $rid = (int)($_POST['room_id'] ?? 0);
    $date = $_POST['date'] ?? ''; $time = $_POST['time'] ?? ''; $dur = (int)($_POST['duration'] ?? 0);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) fail('Pick a valid day and time.');
    if ($dur < 30 || $dur > 240) fail('Duration must be between 30 minutes and 4 hours.');
    $s = strtotime("$date $time"); $e = $s + $dur * 60;
    if (!$s || $s < time() - 60) fail('Pick a time in the future.');
    if ($s < strtotime("$date 07:00") || $e > strtotime("$date 22:00")) fail('Bookings must fall between 07:00 and 22:00.');
    $room = q("SELECT * FROM rooms WHERE room_id=?", [$rid])->fetch();
    if (!$room) fail('Room not found.');
    if ($room['status'] === 'maintenance') fail('This room is under maintenance.');
    $sd = date('Y-m-d H:i:s', $s); $ed = date('Y-m-d H:i:s', $e);
    if (q("SELECT COUNT(*) FROM bookings WHERE student_id=? AND DATE(start_dt)=? AND status IN ('booked','checked_in','checked_out')", [$sid, $date])->fetchColumn() >= MAX_PER_DAY)
        fail('You can book a maximum of ' . MAX_PER_DAY . ' rooms per day.');
    if (q("SELECT COUNT(*) FROM bookings WHERE student_id=? AND status IN ('booked','checked_in') AND start_dt < ? AND end_dt > ?", [$sid, $ed, $sd])->fetchColumn() > 0)
        fail('You already have a booking at that time. You can only be in one room at a time.');
    if (q("SELECT COUNT(*) FROM bookings WHERE room_id=? AND status IN ('booked','checked_in') AND start_dt < ? AND end_dt > ?", [$rid, $ed, $sd])->fetchColumn() >= $room['capacity'])
        fail('This room is full for that time. Try another time or room.');
    q("INSERT INTO bookings (room_id, student_id, start_dt, end_dt) VALUES (?,?,?,?)", [$rid, $sid, $sd, $ed]);
    out(['ok' => "Booked {$room['name']} on $date from $time for $dur minutes. Check in within " . GRACE_MIN . " minutes of the start or the booking is released."]);

case 'cancel':
    $bid = (int)($_POST['booking_id'] ?? 0);
    try {
        $n = q("UPDATE bookings SET status='cancelled' WHERE booking_id=? AND student_id=? AND status='booked'", [$bid, $sid])->rowCount();
    } catch (PDOException $e) {
        // The status column in your database may not have a 'cancelled' value: remove the booking instead.
        $n = q("DELETE FROM bookings WHERE booking_id=? AND student_id=? AND status='booked'", [$bid, $sid])->rowCount();
    }
    if (!$n) fail('This booking can no longer be cancelled. It may already be checked in, cancelled or released.');
    out(['ok' => 'Booking cancelled.']);

case 'checkin':
    $b = q("SELECT b.*, r.checkin_code, r.lat, r.lng FROM bookings b JOIN rooms r ON r.room_id=b.room_id
        WHERE b.booking_id=? AND b.student_id=?", [(int)($_POST['booking_id'] ?? 0), $sid])->fetch();
    if (!$b) fail('Booking not found.');
    if ($b['status'] !== 'booked') fail('This booking can no longer be checked in (it may have been released).');
    $st = strtotime($b['start_dt']);
    if (time() < $st - 600) fail('Check in opens 10 minutes before your start time.');
    if (($_POST['method'] ?? '') === 'code') {
        if (!code_ok($b['checkin_code'], $_POST['code'] ?? '')) fail('That check-in code is not correct for this room.');
    } else {
        if (!isset($_POST['lat'], $_POST['lng']) || !is_near($b, $_POST['lat'], $_POST['lng'])) fail('Your location does not match this room.');
    }
    q("UPDATE bookings SET status='checked_in', checked_in_at=? WHERE booking_id=?", [$now, $b['booking_id']]);
    out(['ok' => 'You are checked in. Your presence is recorded.']);

case 'checkout':
    $b = q("SELECT b.booking_id, b.status, r.checkout_code FROM bookings b JOIN rooms r ON r.room_id=b.room_id
        WHERE b.booking_id=? AND b.student_id=?", [(int)($_POST['booking_id'] ?? 0), $sid])->fetch();
    if (!$b || $b['status'] !== 'checked_in') fail('This booking is not checked in.');
    if (!code_ok($b['checkout_code'], $_POST['code'] ?? '')) fail('That check-out code is not correct for this room.');
    q("UPDATE bookings SET status='checked_out', checked_out_at=? WHERE booking_id=?", [$now, $b['booking_id']]);
    out(['ok' => 'You are checked out. Thank you.']);

case 'autocheckout':
    $left = 0;
    foreach (q("SELECT b.booking_id, r.lat, r.lng FROM bookings b JOIN rooms r ON r.room_id=b.room_id WHERE b.student_id=? AND b.status='checked_in'", [$sid])->fetchAll() as $b) {
        if (isset($_POST['lat'], $_POST['lng']) && !is_near($b, $_POST['lat'], $_POST['lng'])) {
            q("UPDATE bookings SET status='checked_out', checked_out_at=? WHERE booking_id=?", [$now, $b['booking_id']]);
            $left++;
        }
    }
    out(['left' => $left]);

default:
    fail('Unknown action.');
}

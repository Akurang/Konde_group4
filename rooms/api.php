<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $d): never
{
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $m): never
{
    http_response_code(400);
    out(['error' => $m]);
}

cleanup();
$a = $_POST['action'] ?? '';
$sid = student_id();
$now = date('Y-m-d H:i:s');
$checkinUrl = app_url('checkin-checkout/pages/check-in.html');

switch ($a) {
case 'rooms':
    out(['rooms' => get_rooms()]);

case 'schedule':
    $slots = q(
        "SELECT DATE_FORMAT(start_dt,'%H:%i') AS start, DATE_FORMAT(end_dt,'%H:%i') AS end, COUNT(*) AS students
         FROM bookings
         WHERE room_id = ? AND DATE(start_dt) = ? AND status IN ('booked','checked_in')
         GROUP BY start_dt, end_dt ORDER BY start_dt",
        [(int) ($_POST['room_id'] ?? 0), $_POST['date'] ?? '']
    )->fetchAll();
    out(['slots' => $slots]);

case 'mine':
    $rows = q(
        "SELECT b.booking_id, r.name, b.status, DATE_FORMAT(b.start_dt,'%a %d %b') AS day,
                DATE_FORMAT(b.start_dt,'%H:%i') AS start, DATE_FORMAT(b.end_dt,'%H:%i') AS end
         FROM bookings b
         JOIN rooms r ON r.id = b.room_id
         WHERE b.user_id = ? AND DATE(b.start_dt) >= ? AND b.status <> 'cancelled'
         ORDER BY b.start_dt LIMIT 30",
        [$sid, date('Y-m-d')]
    )->fetchAll();
    out(['bookings' => $rows]);

case 'book':
    $rid = (int) ($_POST['room_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $dur = (int) ($_POST['duration'] ?? 0);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
        fail('Pick a valid day and time.');
    }
    if ($dur < 30 || $dur > 240) {
        fail('Duration must be between 30 minutes and 4 hours.');
    }
    $s = strtotime("$date $time");
    $e = $s + $dur * 60;
    if (!$s || $s < time() - 60) {
        fail('Pick a time in the future.');
    }
    if ($s < strtotime("$date 07:00") || $e > strtotime("$date 22:00")) {
        fail('Bookings must fall between 07:00 and 22:00.');
    }
    $room = q('SELECT * FROM rooms WHERE id = ?', [$rid])->fetch();
    if (!$room) {
        fail('Room not found.');
    }
    if (($room['status'] ?? 'open') === 'maintenance') {
        fail('This room is under maintenance.');
    }
    $sd = date('Y-m-d H:i:s', $s);
    $ed = date('Y-m-d H:i:s', $e);
    if (q(
        "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND DATE(start_dt) = ?
         AND status IN ('booked','checked_in','checked_out')",
        [$sid, $date]
    )->fetchColumn() >= MAX_PER_DAY) {
        fail('You can book a maximum of ' . MAX_PER_DAY . ' rooms per day.');
    }
    if (q(
        "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('booked','checked_in')
         AND start_dt < ? AND end_dt > ?",
        [$sid, $ed, $sd]
    )->fetchColumn() > 0) {
        fail('You already have a booking at that time. You can only be in one room at a time.');
    }
    if (q(
        "SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status IN ('booked','checked_in')
         AND start_dt < ? AND end_dt > ?",
        [$rid, $ed, $sd]
    )->fetchColumn() >= (int) $room['capacity']) {
        fail('This room is full for that time. Try another time or room.');
    }
    q(
        'INSERT INTO bookings (room_id, user_id, start_dt, end_dt) VALUES (?,?,?,?)',
        [$rid, $sid, $sd, $ed]
    );
    out([
        'ok' => "Booked {$room['name']} on $date from $time for $dur minutes. "
            . "When you arrive, check in on the Check-in page ({$checkinUrl}). "
            . 'Bookings without check-in may be released after ' . GRACE_MIN . ' minutes.',
    ]);

case 'cancel':
    q(
        "UPDATE bookings SET status='cancelled'
         WHERE booking_id = ? AND user_id = ? AND status = 'booked'",
        [(int) ($_POST['booking_id'] ?? 0), $sid]
    );
    out(['ok' => 'Booking cancelled.']);

case 'checkin':
case 'checkout':
case 'autocheckout':
    fail('Presence is handled by the Check-in module. Open ' . $checkinUrl);

default:
    fail('Unknown action.');
}

<?php
/**
 * GET api/occupancy.php[?room_id=1]
 *   -> live occupancy (capacity, occupied, free_seats, is_full) for every
 *      room, or one. Public: no login needed. For Person 2's room cards.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/checkins.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_error('Method not allowed.', 405);
}

close_stale_visits();
$roomId = isset($_GET['room_id']) ? positive_int($_GET['room_id']) : null;
if (isset($_GET['room_id']) && $roomId === null) {
    json_error('room_id must be a positive number.');
}

json_response(['rooms' => all_occupancy($roomId)]);

<?php
/**
 * GET api/status.php
 *   -> where the logged-in student is checked in right now (or null).
 * GET api/status.php?room_id=1 | ?t=<QR token> | ?code=RNK204
 *   -> also that room's live occupancy, so the check-in page can show it.
 *      A token or code is only used to find the room; it is never sent back.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/checkins.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_error('Method not allowed.', 405);
}

close_stale_visits();

$room = null;
if (isset($_GET['t']) && is_string($_GET['t'])) {
    $settings = settings_by_token($_GET['t']);
    if ($settings === null) {
        json_error('This QR code is not valid any more. Enter the room code instead.', 404);
    }
    $room = room_summary((int) $settings['room_id']);
} elseif (isset($_GET['code']) && is_string($_GET['code'])) {
    $settings = settings_by_code($_GET['code']);
    if ($settings === null) {
        json_error('That room code was not recognised.', 404);
    }
    $room = room_summary((int) $settings['room_id']);
} elseif (isset($_GET['room_id'])) {
    $roomId = positive_int($_GET['room_id']);
    $room = $roomId !== null ? room_summary($roomId) : null;
    if ($room === null) {
        json_error('Room not found.', 404);
    }
}
if ($room !== null) {
    $room['location_checkin'] = $room['has_location'] && app_config()['allow_location_checkin'];
}

$userId = current_user_id();
json_response([
    'logged_in' => $userId !== null,
    'visit'     => $userId !== null ? open_visit($userId) : null,
    'room'      => $room,
]);

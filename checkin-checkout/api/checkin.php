<?php
/**
 * POST api/checkin.php
 *   {"token":"<from QR code>"}                       check in by scanning
 *   {"code":"RNK204"}                                check in with the printed code
 *   {"room_id":1,"location":{"lat":..,"lng":..,"accuracy":..}}  check in by location
 * -> 201 with the open visit, or an error (room full, already checked in, wrong code...).
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/checkins.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    json_error('Method not allowed.', 405);
}

$userId = require_login();
$body = read_json_body();
close_stale_visits();

[$roomId, $method] = resolve_proof($body);
$visit = check_in($userId, $roomId, $method);

json_response(['visit' => $visit], 201);

<?php
/**
 * GET api/room-codes.php
 *   -> every room's printed code and QR token, for the printable QR sheet.
 *      Admins only (or anyone while dev_allow_code_sheet is on).
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/checkins.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_error('Method not allowed.', 405);
}

if (!is_admin() && !app_config()['dev_allow_code_sheet']) {
    json_error('Only staff can print room QR codes.', 403);
}

json_response(['rooms' => room_codes()]);

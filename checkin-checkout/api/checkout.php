<?php
/**
 * POST api/checkout.php   {}
 * -> the finished visit with its length in minutes.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/checkins.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    json_error('Method not allowed.', 405);
}

$userId = require_login();
read_json_body(); // must be a JSON request, even if empty: {}
close_stale_visits();

json_response(['visit' => check_out($userId)]);

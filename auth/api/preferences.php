<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    json_response([
        'preferences' => auth_get_preferences($userId),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$result = auth_save_preferences($userId, request_body());
if (!$result['ok']) {
    json_error($result['error'] ?? 'Could not save preferences.', 400);
}

json_response([
    'preferences' => $result['preferences'],
]);

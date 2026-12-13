<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$userId = require_login();
$user = auth_find_user_by_id($userId);
if ($user === null) {
    json_error('User not found.', 404);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = auth_update_profile($userId, request_body());
    if (!$result['ok']) {
        json_error($result['error'] ?? 'Could not update profile.', 400);
    }
    json_response([
        'user'        => $result['user'],
        'preferences' => auth_get_preferences($userId),
    ]);
}

json_response([
    'user'        => auth_public_user($user),
    'preferences' => auth_get_preferences($userId),
]);

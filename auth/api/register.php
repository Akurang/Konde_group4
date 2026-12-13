<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

if (current_user_id() !== null) {
    json_error('You are already logged in.', 400);
}

$result = auth_register(request_body());
if (!$result['ok']) {
    json_error($result['error'] ?? 'Registration failed.', 400);
}

json_response([
    'user'         => $result['user'],
    'preferences'  => auth_get_preferences((int) $result['user']['id']),
    'redirect'     => '/Konde_group4/index.php',
]);

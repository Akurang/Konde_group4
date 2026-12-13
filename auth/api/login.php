<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$body = request_body();
$studentId = (string) ($body['student_id'] ?? '');
$password  = (string) ($body['password'] ?? '');

$result = auth_login($studentId, $password);
if (!$result['ok']) {
    json_error($result['error'] ?? 'Login failed.', 401);
}

$next = (string) ($body['next'] ?? app_config()['default_after_login'] ?? '/Konde_group4/index.php');
// Allow same-app relative paths or absolute paths under this host (no open redirects).
if ($next === '' || str_contains($next, '://') || str_starts_with($next, '//')) {
    $next = '/Konde_group4/index.php';
}

json_response([
    'user'     => $result['user'],
    'redirect' => $next,
]);

<?php
/**
 * Person 2 rooms module — uses the shared app DB + real login session.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();

define('MAX_PER_DAY', 3);
define('GRACE_MIN', 10);

/**
 * Logged-in users.id.
 * HTML pages should call require_login_redirect() themselves.
 * API callers get JSON 401 (no anonymous fallback).
 */
function student_id(): int
{
    $id = current_user_id();
    if ($id === null) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Please log in first.']);
        exit;
    }
    return $id;
}

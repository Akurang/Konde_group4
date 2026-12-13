<?php
/**
 * GET api/history.php[?limit=20]
 *   -> the logged-in student's check-in log (newest first) and this week's totals.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/checkins.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_error('Method not allowed.', 405);
}

$userId = require_login();
close_stale_visits();
$limit = min(positive_int($_GET['limit'] ?? null) ?? 20, 100);

json_response(visit_history($userId, $limit));

<?php
/**
 * Recommendations API
 *
 * GET api/recommendations.php[?limit=5]
 *   -> rooms ranked for the logged-in student, each with a score (0-100)
 *      and the reasons it was picked.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/recommendations.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_error('Method not allowed.', 405);
}

$userId = require_login();
$limit = min(positive_int($_GET['limit'] ?? null) ?? 5, 20);

json_response(recommend_rooms($userId, $limit));

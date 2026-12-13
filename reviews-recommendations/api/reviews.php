<?php
/**
 * Reviews & ratings API
 *
 * GET    api/reviews.php?room_id=1[&limit=20&offset=0]
 *          -> rating summary + reviews for a room (+ the viewer's own review)
 * GET    api/reviews.php?mine=1
 *          -> every review the logged-in student has written
 * POST   api/reviews.php   {"room_id":1, "rating":5, "comment":"..."}
 *          -> create the student's review, or update it if they already reviewed this room
 * DELETE api/reviews.php   {"id": 12}
 *          -> delete one of the student's own reviews
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/reviews.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($method) {
    case 'GET':
        if (isset($_GET['mine'])) {
            $userId = require_login();
            json_response(['reviews' => user_reviews($userId)]);
        }

        $roomId = positive_int($_GET['room_id'] ?? null);
        if ($roomId === null) {
            json_error('room_id is required.');
        }
        $room = room_exists($roomId);
        if ($room === null) {
            json_error('Room not found.', 404);
        }

        $limit = min(positive_int($_GET['limit'] ?? null) ?? 20, 50);
        $offset = isset($_GET['offset']) && ctype_digit((string) $_GET['offset']) ? (int) $_GET['offset'] : 0;
        $viewer = current_user_id();
        $config = app_config();

        json_response([
            'room'       => ['id' => (int) $room['id'], 'name' => $room['name']],
            'summary'    => room_rating_summary($roomId),
            'reviews'    => room_reviews($roomId, $viewer, $limit, $offset),
            'my_review'  => $viewer !== null ? user_review_for_room($viewer, $roomId) : null,
            'can_review' => $viewer !== null
                && (!$config['require_checkin_to_review'] || has_checked_in($viewer, $roomId)),
            'logged_in'  => $viewer !== null,
        ]);

    case 'POST':
        $userId = require_login();
        $body = read_json_body();
        $config = app_config();

        $roomId = positive_int($body['room_id'] ?? null);
        if ($roomId === null || room_exists($roomId) === null) {
            json_error('Choose a valid room.', 422);
        }

        $rating = $body['rating'] ?? null;
        if (!is_int($rating) && !(is_string($rating) && ctype_digit($rating))) {
            json_error('Rating must be a whole number from 1 to 5.', 422);
        }
        $rating = (int) $rating;
        if ($rating < 1 || $rating > 5) {
            json_error('Rating must be a whole number from 1 to 5.', 422);
        }

        $comment = $body['comment'] ?? null;
        if ($comment !== null && !is_string($comment)) {
            json_error('Comment must be text.', 422);
        }
        $comment = $comment !== null ? trim($comment) : null;
        if ($comment === '') {
            $comment = null;
        }
        if ($comment !== null && mb_strlen($comment) > $config['max_comment_length']) {
            json_error('Keep your review under ' . $config['max_comment_length'] . ' characters.', 422);
        }

        if ($config['require_checkin_to_review'] && !has_checked_in($userId, $roomId)) {
            json_error('You can review a room after you have checked in to it.', 403);
        }

        [$review, $created] = save_review($userId, $roomId, $rating, $comment);
        json_response([
            'review'  => $review,
            'created' => $created,
            'summary' => room_rating_summary($roomId),
        ], $created ? 201 : 200);

    case 'DELETE':
        $userId = require_login();
        $body = read_json_body();
        $reviewId = positive_int($body['id'] ?? null);
        if ($reviewId === null) {
            json_error('id is required.');
        }
        if (!delete_review($userId, $reviewId)) {
            json_error('Review not found.', 404);
        }
        json_response(['deleted' => $reviewId]);

    default:
        header('Allow: GET, POST, DELETE');
        json_error('Method not allowed.', 405);
}

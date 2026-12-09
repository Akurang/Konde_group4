<?php
/**
 * Database logic for reviews and ratings.
 * Kept separate from api/ so other modules can reuse these functions,
 * e.g. Person 2 can call room_rating_summary($roomId) on a room card.
 */

declare(strict_types=1);

/** "Maya Kumi" -> "Maya K." so full names aren't shown publicly. */
function short_name(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    if (count($parts) === 0 || $parts[0] === '') {
        return 'Student';
    }
    $first = $parts[0];
    $last = count($parts) > 1 ? end($parts) : '';
    return $last !== '' ? $first . ' ' . mb_strtoupper(mb_substr($last, 0, 1)) . '.' : $first;
}

function room_exists(int $roomId): ?array
{
    $stmt = db()->prepare('SELECT id, name, building, floor, room_type FROM rooms WHERE id = ?');
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();
    return $room ?: null;
}

function has_checked_in(int $userId, int $roomId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM checkins WHERE user_id = ? AND room_id = ? LIMIT 1');
    $stmt->execute([$userId, $roomId]);
    return (bool) $stmt->fetchColumn();
}

/** Average, count and 1-5 star breakdown for one room. */
function room_rating_summary(int $roomId): array
{
    $stmt = db()->prepare(
        'SELECT rating, COUNT(*) AS n, SUM(is_verified) AS verified
           FROM reviews WHERE room_id = ? GROUP BY rating'
    );
    $stmt->execute([$roomId]);

    $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    $total = 0;
    $sum = 0;
    $verified = 0;
    foreach ($stmt->fetchAll() as $row) {
        $rating = (int) $row['rating'];
        $n = (int) $row['n'];
        $distribution[$rating] = $n;
        $total += $n;
        $sum += $rating * $n;
        $verified += (int) $row['verified'];
    }

    return [
        'room_id'        => $roomId,
        'review_count'   => $total,
        'verified_count' => $verified,
        'avg_rating'     => $total > 0 ? round($sum / $total, 1) : null,
        'distribution'   => $distribution,
    ];
}

/** Newest reviews for a room, with the author's short name. */
function room_reviews(int $roomId, ?int $viewerId, int $limit = 20, int $offset = 0): array
{
    $stmt = db()->prepare(
        'SELECT rv.id, rv.user_id, rv.rating, rv.comment, rv.is_verified,
                rv.created_at, rv.updated_at, u.full_name
           FROM reviews rv
           JOIN users u ON u.id = rv.user_id
          WHERE rv.room_id = ?
          ORDER BY rv.created_at DESC, rv.id DESC
          LIMIT ? OFFSET ?'
    );
    $stmt->bindValue(1, $roomId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();

    return array_map(fn(array $r) => format_review($r, $viewerId), $stmt->fetchAll());
}

function format_review(array $r, ?int $viewerId): array
{
    return [
        'id'          => (int) $r['id'],
        'rating'      => (int) $r['rating'],
        'comment'     => $r['comment'],
        'is_verified' => (bool) $r['is_verified'],
        'author'      => short_name($r['full_name'] ?? ''),
        'is_mine'     => $viewerId !== null && (int) $r['user_id'] === $viewerId,
        'created_at'  => $r['created_at'],
        'updated_at'  => $r['updated_at'],
    ];
}

/** The given student's review of a room, or null. */
function user_review_for_room(int $userId, int $roomId): ?array
{
    $stmt = db()->prepare(
        'SELECT rv.*, u.full_name FROM reviews rv JOIN users u ON u.id = rv.user_id
          WHERE rv.user_id = ? AND rv.room_id = ?'
    );
    $stmt->execute([$userId, $roomId]);
    $row = $stmt->fetch();
    return $row ? format_review($row, $userId) : null;
}

/** All reviews written by one student, newest first, with room details. */
function user_reviews(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT rv.id, rv.user_id, rv.room_id, rv.rating, rv.comment, rv.is_verified,
                rv.created_at, rv.updated_at, u.full_name,
                r.name AS room_name, r.building, r.floor, r.room_type
           FROM reviews rv
           JOIN users u ON u.id = rv.user_id
           JOIN rooms r ON r.id = rv.room_id
          WHERE rv.user_id = ?
          ORDER BY rv.updated_at DESC, rv.id DESC'
    );
    $stmt->execute([$userId]);

    return array_map(function (array $r) use ($userId) {
        $review = format_review($r, $userId);
        $review['room'] = [
            'id'        => (int) $r['room_id'],
            'name'      => $r['room_name'],
            'building'  => $r['building'],
            'floor'     => $r['floor'],
            'room_type' => $r['room_type'],
        ];
        return $review;
    }, $stmt->fetchAll());
}

/**
 * Create the student's review of a room, or update it if one exists.
 * Returns [review, created(bool)].
 */
function save_review(int $userId, int $roomId, int $rating, ?string $comment): array
{
    $verified = has_checked_in($userId, $roomId) ? 1 : 0;
    $existing = user_review_for_room($userId, $roomId);

    $stmt = db()->prepare(
        'INSERT INTO reviews (user_id, room_id, rating, comment, is_verified)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment),
                                 is_verified = VALUES(is_verified)'
    );
    $stmt->execute([$userId, $roomId, $rating, $comment, $verified]);

    return [user_review_for_room($userId, $roomId), $existing === null];
}

/** Delete one of the student's own reviews. Returns false if not theirs / not found. */
function delete_review(int $userId, int $reviewId): bool
{
    $stmt = db()->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?');
    $stmt->execute([$reviewId, $userId]);
    return $stmt->rowCount() > 0;
}

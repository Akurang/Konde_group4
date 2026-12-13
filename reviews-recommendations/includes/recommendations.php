<?php
/**
 * Room recommendations based on a student's study preferences.
 *
 * Each room gets a score out of 100:
 *   Room type matches preference (quiet / group) ..... 35
 *   Average rating from other students ............... 25
 *   Free seats right now ............................. 20
 *   Temperature matches preference ................... 10
 *   Number of reviews (how well-tested the room is) .. 10
 *
 * Rooms are left out when they are full, or when they don't meet an
 * accessibility need the student ticked (step-free access, elevator,
 * height-adjustable desk, low-sensory environment).
 */

declare(strict_types=1);

const REC_WEIGHT_TYPE        = 35;
const REC_WEIGHT_RATING      = 25;
const REC_WEIGHT_SEATS       = 20;
const REC_WEIGHT_TEMPERATURE = 10;
const REC_WEIGHT_POPULARITY  = 10;
const REC_POPULAR_AT_REVIEWS = 20; // this many reviews earns the full popularity score

/** Maps preference flags to the room column that satisfies them. */
const REC_ACCESSIBILITY = [
    'needs_step_free'       => ['is_step_free',        'step-free access'],
    'needs_elevator'        => ['has_elevator',        'an elevator nearby'],
    'needs_adjustable_desk' => ['has_adjustable_desk', 'height-adjustable desks'],
    'needs_low_sensory'     => ['is_low_sensory',      'a low-sensory environment'],
];

function user_preferences(int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM user_preferences WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Every room with its rating summary. */
function rooms_with_ratings(): array
{
    return db()->query(
        'SELECT r.*, COUNT(rv.id) AS review_count, AVG(rv.rating) AS avg_rating
           FROM rooms r
           LEFT JOIN reviews rv ON rv.room_id = r.id
          GROUP BY r.id'
    )->fetchAll();
}

/**
 * Score one room for one set of preferences (null = no preferences yet).
 * Pure function: no database access, so it is easy to test.
 * Returns null when the room should not be recommended.
 */
function score_room(array $room, ?array $prefs): ?array
{
    $capacity = max(0, (int) $room['capacity']);
    $occupied = max(0, (int) $room['current_occupancy']);
    $free = max(0, $capacity - $occupied);
    if ($capacity === 0 || $free === 0) {
        return null; // full rooms are never recommended
    }

    foreach (REC_ACCESSIBILITY as $need => [$column]) {
        if ($prefs !== null && !empty($prefs[$need]) && empty($room[$column])) {
            return null;
        }
    }

    $score = 0.0;
    $reasons = [];

    // Room type
    $wantType = $prefs['room_type'] ?? null;
    if ($wantType === null) {
        $score += REC_WEIGHT_TYPE / 2;
    } elseif ($room['room_type'] === $wantType) {
        $score += REC_WEIGHT_TYPE;
        $reasons[] = $wantType === 'quiet'
            ? 'Quiet room, as you prefer'
            : 'Group discussion room, as you prefer';
    }

    // Rating (a room nobody has rated yet gets a neutral half score)
    $count = (int) $room['review_count'];
    $avg = $count > 0 ? (float) $room['avg_rating'] : null;
    if ($avg === null) {
        $score += REC_WEIGHT_RATING / 2;
    } else {
        $score += REC_WEIGHT_RATING * (($avg - 1) / 4);
        if ($avg >= 4.0) {
            $reasons[] = sprintf('Rated %.1f by %d student%s', $avg, $count, $count === 1 ? '' : 's');
        }
    }

    // Free seats
    $freeShare = $free / $capacity;
    $score += REC_WEIGHT_SEATS * $freeShare;
    if ($freeShare >= 0.5) {
        $reasons[] = $free . ' of ' . $capacity . ' seats free';
    } elseif ($free <= 2) {
        $reasons[] = 'Only ' . $free . ' seat' . ($free === 1 ? '' : 's') . ' left';
    }

    // Temperature
    $wantTemp = $prefs['temperature'] ?? null;
    if ($wantTemp !== null && ($room['temperature'] ?? null) === $wantTemp) {
        $score += REC_WEIGHT_TEMPERATURE;
        $reasons[] = ucfirst($wantTemp) . ' temperature';
    } elseif ($wantTemp === null) {
        $score += REC_WEIGHT_TEMPERATURE / 2;
    }

    // Popularity
    $score += REC_WEIGHT_POPULARITY * min($count, REC_POPULAR_AT_REVIEWS) / REC_POPULAR_AT_REVIEWS;

    // Accessibility needs that are met
    foreach (REC_ACCESSIBILITY as $need => [$column, $label]) {
        if ($prefs !== null && !empty($prefs[$need]) && !empty($room[$column])) {
            $reasons[] = 'Has ' . $label;
        }
    }

    return [
        'room' => [
            'id'                => (int) $room['id'],
            'name'              => $room['name'],
            'building'          => $room['building'],
            'floor'             => $room['floor'],
            'room_type'         => $room['room_type'],
            'capacity'          => $capacity,
            'current_occupancy' => $occupied,
            'free_seats'        => $free,
            'photo_url'         => $room['photo_url'] ?? null,
        ],
        'avg_rating'   => $avg !== null ? round($avg, 1) : null,
        'review_count' => $count,
        'score'        => (int) round($score),
        'reasons'      => $reasons,
    ];
}

/** Rooms for a student, best match first. */
function recommend_rooms(int $userId, int $limit = 5): array
{
    $prefs = user_preferences($userId);
    $results = [];
    foreach (rooms_with_ratings() as $room) {
        $scored = score_room($room, $prefs);
        if ($scored !== null) {
            $results[] = $scored;
        }
    }

    usort($results, function (array $a, array $b): int {
        return [$b['score'], $b['avg_rating'] ?? 0, $b['room']['free_seats']]
           <=> [$a['score'], $a['avg_rating'] ?? 0, $a['room']['free_seats']];
    });

    return [
        'has_preferences' => $prefs !== null,
        'rooms'           => array_slice($results, 0, $limit),
    ];
}

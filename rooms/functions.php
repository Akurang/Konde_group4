<?php
declare(strict_types=1);

function q(string $sql, array $p = []): PDOStatement
{
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return $s;
}

/** Releases no-shows and closes finished booking windows. */
function cleanup(): void
{
    $now = date('Y-m-d H:i:s');
    q(
        'UPDATE bookings SET status=\'no_show\'
         WHERE status=\'booked\' AND DATE_ADD(start_dt, INTERVAL ' . GRACE_MIN . ' MINUTE) < ?',
        [$now]
    );
    q(
        'UPDATE bookings SET status=\'checked_out\', checked_out_at=end_dt
         WHERE status=\'checked_in\' AND end_dt < ?',
        [$now]
    );
}

/**
 * Room cards. Occupancy comes from Person 3's room_occupancy view (checkins),
 * not from booking status.
 */
function get_rooms(): array
{
    $now = date('Y-m-d H:i:s');
    return q(
        "SELECT r.id AS room_id, r.name, r.building AS location, r.building, r.floor,
                r.capacity, r.room_type, r.layout, r.description, r.has_computers, r.status,
                COALESCE(o.occupied, 0) AS present_now,
                (SELECT COUNT(*) FROM bookings b
                   WHERE b.room_id = r.id AND b.status = 'booked' AND b.end_dt > ?) AS upcoming
         FROM rooms r
         LEFT JOIN room_occupancy o ON o.room_id = r.id
         ORDER BY r.room_type, r.name",
        [$now]
    )->fetchAll();
}

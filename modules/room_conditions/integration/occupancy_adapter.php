<?php
/**
 * integration/occupancy_adapter.php
 * ONLY file that reads the Check-in member's table. Read-only.
 * "Currently in the room" = check-out column IS NULL.
 */
declare(strict_types=1);

/** @return int[] user ids currently checked in to the room */
function rc_get_active_occupants(int $roomId): array
{
    $c  = rc_config()['integration']['checkins'];
    $st = rc_db()->prepare(
        'SELECT DISTINCT ' . rc_q($c['user_id']) . ' FROM ' . rc_q($c['table'])
        . ' WHERE ' . rc_q($c['room_id']) . ' = ? AND ' . rc_q($c['check_out']) . ' IS NULL'
    );
    $st->execute([$roomId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

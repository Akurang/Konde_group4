<?php
/**
 * integration/rooms_adapter.php
 * ONLY file that reads the Rooms member's table. Names come from config['integration']['rooms'].
 * Read-only: this module never writes to the rooms table.
 */
declare(strict_types=1);

function rc_q(string $identifier): string
{
    return '`' . str_replace('`', '', $identifier) . '`';
}

function rc_room_select(): string
{
    $r = rc_config()['integration']['rooms'];
    $opt = function ($col, $alias) {
        return $col ? rc_q($col) . " AS $alias" : "NULL AS $alias";
    };
    return 'SELECT ' . rc_q($r['id']) . ' AS room_id, ' . rc_q($r['name']) . ' AS name, '
        . $opt($r['building'] ?? null, 'building') . ', '
        . $opt($r['floor'] ?? null, 'floor') . ', '
        . $opt($r['capacity'] ?? null, 'capacity')
        . ' FROM ' . rc_q($r['table']);
}

function rc_get_rooms(): array
{
    $r = rc_config()['integration']['rooms'];
    $rows = rc_db()->query(rc_room_select() . ' ORDER BY ' . rc_q($r['name']))->fetchAll();
    foreach ($rows as &$row) {
        $row['room_id']  = (int) $row['room_id'];
        $row['capacity'] = $row['capacity'] === null ? null : (int) $row['capacity'];
    }
    return $rows;
}

function rc_get_room(int $roomId): ?array
{
    $r  = rc_config()['integration']['rooms'];
    $st = rc_db()->prepare(rc_room_select() . ' WHERE ' . rc_q($r['id']) . ' = ?');
    $st->execute([$roomId]);
    $row = $st->fetch();
    if (!$row) { return null; }
    $row['room_id']  = (int) $row['room_id'];
    $row['capacity'] = $row['capacity'] === null ? null : (int) $row['capacity'];
    return $row;
}

/** Makes sure every room (including ones added later by the Rooms member) has its rc_ rows. */
function rc_sync_new_rooms(): void
{
    $r   = rc_config()['integration']['rooms'];
    $pdo = rc_db();
    $pdo->exec('INSERT IGNORE INTO rc_room_conditions (room_id) SELECT ' . rc_q($r['id']) . ' FROM ' . rc_q($r['table']));
    $st = $pdo->prepare('INSERT IGNORE INTO rc_ac_settings (room_id, rated_power_kw) SELECT ' . rc_q($r['id']) . ', ? FROM ' . rc_q($r['table']));
    $st->execute([(float) rc_get_settings()['default_ac_rated_kw']]);
}

<?php
/** includes/services.php - database logic for conditions, devices, AC, preferences and the energy payload. */
declare(strict_types=1);

/** Allowed range for each admin-editable constant: [min, max]. */
function rc_setting_rules(): array
{
    return [
        'period_hours'        => [0.25, 24],
        'ref_temp_c'          => [16, 30],
        'ref_load_factor'     => [0, 1],
        'load_per_degree'     => [0, 0.2],
        'min_load_factor'     => [0, 1],
        'max_load_factor'     => [0.1, 1],
        'pref_weight'         => [0, 1],
        'default_ac_rated_kw' => [0.1, 20],
        'ac_min_temp_c'       => [10, 25],
        'ac_max_temp_c'       => [20, 35],
        'max_device_qty'      => [1, 1000],
    ];
}

function rc_get_settings(): array
{
    static $cache = null;
    if ($cache !== null) { return $cache; }
    $s = EnergyCalculator::defaults();
    foreach (rc_db()->query('SELECT setting_key, setting_value FROM rc_settings') as $row) {
        if (array_key_exists($row['setting_key'], $s) && is_numeric($row['setting_value'])) {
            $s[$row['setting_key']] = (float) $row['setting_value'];
        }
    }
    return $cache = $s;
}

function rc_ensure_room_rows(int $roomId): void
{
    $pdo = rc_db();
    $pdo->prepare('INSERT IGNORE INTO rc_room_conditions (room_id) VALUES (?)')->execute([$roomId]);
    $pdo->prepare('INSERT IGNORE INTO rc_ac_settings (room_id, rated_power_kw) VALUES (?, ?)')
        ->execute([$roomId, rc_get_settings()['default_ac_rated_kw']]);
}

function rc_require_room(int $roomId): array
{
    $room = rc_get_room($roomId);
    if (!$room) { rc_error('Room not found.', 404); }
    return $room;
}

function rc_get_devices(int $roomId): array
{
    $st = rc_db()->prepare(
        'SELECT d.device_type_id, d.name, d.power_watts, COALESCE(rd.quantity, 0) AS quantity
           FROM rc_device_types d
           LEFT JOIN rc_room_devices rd ON rd.device_type_id = d.device_type_id AND rd.room_id = ?
          WHERE d.is_active = 1 OR rd.quantity > 0
          ORDER BY d.name'
    );
    $st->execute([$roomId]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $out[] = [
            'device_type_id' => (int) $r['device_type_id'],
            'name'           => $r['name'],
            'power_watts'    => (float) $r['power_watts'],
            'quantity'       => (int) $r['quantity'],
        ];
    }
    return $out;
}

function rc_get_pref_temps(int $roomId, array $userIds): array
{
    if (!$userIds) { return []; }
    $in = implode(',', array_fill(0, count($userIds), '?'));
    $st = rc_db()->prepare("SELECT preferred_temp_c FROM rc_temp_preferences WHERE room_id = ? AND user_id IN ($in)");
    $st->execute(array_merge([$roomId], $userIds));
    return array_map('floatval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Everything the UI needs about one room, including the fresh estimate. */
function rc_room_payload(int $roomId, array $user, ?array $room = null): array
{
    $room = $room ?: rc_require_room($roomId);
    rc_ensure_room_rows($roomId);
    $pdo = rc_db();
    $s   = rc_get_settings();

    $st = $pdo->prepare('SELECT wifi_status, lighting_status, power_status, updated_at FROM rc_room_conditions WHERE room_id = ?');
    $st->execute([$roomId]);
    $c = $st->fetch();

    $st = $pdo->prepare('SELECT has_ac, ac_on, set_temp_c, rated_power_kw FROM rc_ac_settings WHERE room_id = ?');
    $st->execute([$roomId]);
    $a = $st->fetch();

    $devices   = rc_get_devices($roomId);
    $occupants = rc_get_active_occupants($roomId);
    $prefs     = rc_get_pref_temps($roomId, $occupants);

    $ac = [
        'has_ac'         => (bool) $a['has_ac'],
        'ac_on'          => (bool) $a['ac_on'],
        'set_temp_c'     => (float) $a['set_temp_c'],
        'rated_power_kw' => (float) $a['rated_power_kw'],
    ];

    $estimate = EnergyCalculator::calculate([
        'devices'      => $devices,
        'ac'           => ['has_ac' => $ac['has_ac'], 'ac_on' => $ac['ac_on'], 'set_temp_c' => $ac['set_temp_c'], 'rated_power_kw' => $ac['rated_power_kw']],
        'preferences'  => $prefs,
        'power_status' => $c['power_status'],
    ], $s);

    $st = $pdo->prepare('SELECT preferred_temp_c FROM rc_temp_preferences WHERE user_id = ? AND room_id = ?');
    $st->execute([$user['id'], $roomId]);
    $mine = $st->fetchColumn();

    return [
        'room'       => $room,
        'conditions' => ['wifi' => $c['wifi_status'], 'lighting' => $c['lighting_status'], 'power' => $c['power_status'], 'updated_at' => $c['updated_at']],
        'ac'         => $ac,
        'devices'    => $devices,
        'occupancy'  => ['count' => count($occupants), 'with_preference' => count($prefs), 'avg_pref_c' => $estimate['ac']['avg_pref_c']],
        'my_preference_c' => $mine === false ? null : (float) $mine,
        'settings'   => [
            'ac_min_temp_c' => $s['ac_min_temp_c'], 'ac_max_temp_c' => $s['ac_max_temp_c'],
            'max_device_qty' => (int) $s['max_device_qty'], 'period_hours' => $s['period_hours'],
        ],
        'estimate'   => $estimate,
        'can_manage' => rc_can_manage($user),
    ];
}

function rc_save_snapshot(int $roomId, array $estimate): void
{
    rc_db()->prepare('INSERT INTO rc_energy_snapshots (room_id, estimated_kwh, period_hours, breakdown_json) VALUES (?, ?, ?, ?)')
        ->execute([$roomId, $estimate['total_kwh'], $estimate['period_hours'], json_encode($estimate)]);
}

function rc_update_condition(int $roomId, string $type, string $value, int $userId): void
{
    $col = ['wifi' => 'wifi_status', 'lighting' => 'lighting_status', 'power' => 'power_status'][$type]; // whitelisted
    $pdo = rc_db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT $col FROM rc_room_conditions WHERE room_id = ? FOR UPDATE");
        $st->execute([$roomId]);
        $old = $st->fetchColumn();
        if ($old !== $value) {
            $pdo->prepare("UPDATE rc_room_conditions SET $col = ?, updated_by = ? WHERE room_id = ?")->execute([$value, $userId, $roomId]);
            $pdo->prepare('INSERT INTO rc_condition_log (room_id, condition_type, old_value, new_value, changed_by) VALUES (?, ?, ?, ?, ?)')
                ->execute([$roomId, $type, $old === false ? null : $old, $value, $userId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** @param array $items list of [device_type_id, quantity] already validated */
function rc_update_devices(int $roomId, array $items, int $userId): void
{
    $pdo = rc_db();
    $pdo->beginTransaction();
    try {
        $check = $pdo->prepare('SELECT 1 FROM rc_device_types WHERE device_type_id = ? AND is_active = 1');
        $del   = $pdo->prepare('DELETE FROM rc_room_devices WHERE room_id = ? AND device_type_id = ?');
        $up    = $pdo->prepare('INSERT INTO rc_room_devices (room_id, device_type_id, quantity, updated_by) VALUES (?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), updated_by = VALUES(updated_by)');
        foreach ($items as [$typeId, $qty]) {
            if ($qty === 0) { $del->execute([$roomId, $typeId]); continue; }
            $check->execute([$typeId]);
            if (!$check->fetchColumn()) { throw new InvalidArgumentException("Unknown or inactive device type $typeId."); }
            $up->execute([$roomId, $typeId, $qty, $userId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function rc_update_ac(int $roomId, int $hasAc, int $acOn, float $setTemp, float $ratedKw, int $userId): void
{
    rc_db()->prepare('UPDATE rc_ac_settings SET has_ac = ?, ac_on = ?, set_temp_c = ?, rated_power_kw = ?, updated_by = ? WHERE room_id = ?')
        ->execute([$hasAc, $hasAc ? $acOn : 0, $setTemp, $ratedKw, $userId, $roomId]);
}

function rc_save_pref(int $userId, int $roomId, float $temp): void
{
    rc_db()->prepare('INSERT INTO rc_temp_preferences (user_id, room_id, preferred_temp_c) VALUES (?, ?, ?)
                      ON DUPLICATE KEY UPDATE preferred_temp_c = VALUES(preferred_temp_c)')
        ->execute([$userId, $roomId, $temp]);
}

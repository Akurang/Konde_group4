<?php
/**
 * Check-in / check-out logic.
 * Kept separate from api/ so other modules can reuse these functions,
 * e.g. Person 2 can call room_summary($roomId) to show live occupancy.
 */

declare(strict_types=1);

/** Thrown for problems the student should see (room full, wrong code...). */
final class CheckinError extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 400, public readonly array $extra = [])
    {
        parent::__construct($message);
    }
}

// ---------------------------------------------------------------- occupancy

/** Set rooms.current_occupancy to the real number of open visits in one room. */
function sync_room_occupancy(int $roomId): void
{
    db()->prepare(
        'UPDATE rooms SET current_occupancy =
           (SELECT COUNT(*) FROM checkins WHERE room_id = ? AND checked_out_at IS NULL)
         WHERE id = ?'
    )->execute([$roomId, $roomId]);
}

function sync_all_occupancy(): void
{
    db()->exec(
        'UPDATE rooms r SET current_occupancy =
           (SELECT COUNT(*) FROM checkins c WHERE c.room_id = r.id AND c.checked_out_at IS NULL)'
    );
}

/**
 * Close visits the student forgot to check out of, so a room never looks
 * full because of people who left hours ago. Called at the start of every
 * request, so no scheduled job is needed.
 */
function close_stale_visits(): int
{
    $hours = (int) app_config()['max_visit_hours'];
    $stmt = db()->prepare(
        'UPDATE checkins
            SET checked_out_at = checked_in_at + INTERVAL ? HOUR, auto_closed = 1
          WHERE checked_out_at IS NULL AND checked_in_at < NOW() - INTERVAL ? HOUR'
    );
    $stmt->execute([$hours, $hours]);
    $closed = $stmt->rowCount();
    if ($closed > 0) {
        sync_all_occupancy();
    }
    return $closed;
}

// -------------------------------------------------------------------- rooms

/** Public facts about a room, with live occupancy. */
function room_summary(int $roomId): ?array
{
    $stmt = db()->prepare(
        'SELECT r.id, r.name, r.building, r.floor, r.room_type, r.capacity,
                (SELECT COUNT(*) FROM checkins c WHERE c.room_id = r.id AND c.checked_out_at IS NULL) AS occupied,
                s.latitude IS NOT NULL AND s.longitude IS NOT NULL AS has_location
           FROM rooms r
           LEFT JOIN room_checkin_settings s ON s.room_id = r.id
          WHERE r.id = ?'
    );
    $stmt->execute([$roomId]);
    $row = $stmt->fetch();
    return $row ? format_room($row) : null;
}

function format_room(array $row): array
{
    $capacity = (int) $row['capacity'];
    $occupied = (int) $row['occupied'];
    return [
        'id'           => (int) $row['id'],
        'name'         => $row['name'],
        'building'     => $row['building'],
        'floor'        => $row['floor'],
        'room_type'    => $row['room_type'],
        'capacity'     => $capacity,
        'occupied'     => $occupied,
        'free_seats'   => max(0, $capacity - $occupied),
        'is_full'      => $occupied >= $capacity,
        'has_location' => (bool) ($row['has_location'] ?? false),
    ];
}

/** Live occupancy for every room (or one), for dashboards and room cards. */
function all_occupancy(?int $roomId = null): array
{
    $sql = 'SELECT r.id, r.name, r.building, r.floor, r.room_type, r.capacity,
                   COUNT(c.id) AS occupied, 0 AS has_location
              FROM rooms r
              LEFT JOIN checkins c ON c.room_id = r.id AND c.checked_out_at IS NULL';
    $params = [];
    if ($roomId !== null) {
        $sql .= ' WHERE r.id = ?';
        $params[] = $roomId;
    }
    $sql .= ' GROUP BY r.id ORDER BY r.name';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return array_map(function (array $row) {
        $room = format_room($row);
        unset($room['has_location']);
        return $room;
    }, $stmt->fetchAll());
}

function settings_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM room_checkin_settings WHERE token = ?');
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

function settings_by_code(string $code): ?array
{
    $code = strtoupper(preg_replace('/[\s-]+/', '', $code));
    if (!preg_match('/^[A-Z0-9]{6}$/', $code)) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM room_checkin_settings WHERE code = ?');
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

function settings_for_room(int $roomId): ?array
{
    $stmt = db()->prepare('SELECT * FROM room_checkin_settings WHERE room_id = ?');
    $stmt->execute([$roomId]);
    return $stmt->fetch() ?: null;
}

/** Distance in metres between two points on Earth (haversine formula). */
function distance_m(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(min(1.0, sqrt($a)));
}

// ------------------------------------------------------------------- visits

/** The student's open visit (they are in a room now), or null. */
function open_visit(int $userId): ?array
{
    $stmt = db()->prepare(
        'SELECT c.id, c.room_id, c.method, c.checked_in_at,
                TIMESTAMPDIFF(SECOND, c.checked_in_at, NOW()) AS seconds_so_far
           FROM checkins c
          WHERE c.user_id = ? AND c.checked_out_at IS NULL'
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    return [
        'id'             => (int) $row['id'],
        'room'           => room_summary((int) $row['room_id']),
        'method'         => $row['method'],
        'checked_in_at'  => $row['checked_in_at'],
        'seconds_so_far' => (int) $row['seconds_so_far'],
    ];
}

/**
 * Work out which room the student is proving they are in, and how.
 * Returns [roomId, method]. Throws CheckinError if the proof is missing or wrong.
 *
 * Accepted proof (any one):
 *   token    - from the room's QR code
 *   code     - the 6-character code printed under the QR code
 *   location - {lat, lng, accuracy} within the room's radius (needs room_id)
 */
function resolve_proof(array $input): array
{
    $config = app_config();
    $roomId = positive_int($input['room_id'] ?? null);

    if (isset($input['token']) && is_string($input['token']) && $input['token'] !== '') {
        $settings = settings_by_token($input['token']);
        if ($settings === null) {
            throw new CheckinError('This QR code is not valid any more. Ask staff or enter the room code.', 422);
        }
        if ($roomId !== null && $roomId !== (int) $settings['room_id']) {
            throw new CheckinError('This QR code belongs to a different room.', 422);
        }
        return [(int) $settings['room_id'], 'qr'];
    }

    if (isset($input['code']) && is_string($input['code']) && trim($input['code']) !== '') {
        $settings = settings_by_code($input['code']);
        if ($settings === null) {
            throw new CheckinError('That room code was not recognised. Check the sign by the door.', 422);
        }
        if ($roomId !== null && $roomId !== (int) $settings['room_id']) {
            throw new CheckinError('That code belongs to a different room.', 422);
        }
        return [(int) $settings['room_id'], 'code'];
    }

    if (isset($input['location']) && is_array($input['location'])) {
        if (!$config['allow_location_checkin']) {
            throw new CheckinError('Location check-in is turned off. Scan the QR code instead.', 422);
        }
        if ($roomId === null) {
            throw new CheckinError('Choose a room first.', 422);
        }
        $lat = $input['location']['lat'] ?? null;
        $lng = $input['location']['lng'] ?? null;
        $acc = $input['location']['accuracy'] ?? 0;
        if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180 || !is_numeric($acc)) {
            throw new CheckinError('Your location could not be read.', 422);
        }
        $settings = settings_for_room($roomId);
        if ($settings === null || $settings['latitude'] === null || $settings['longitude'] === null) {
            throw new CheckinError('This room can only be checked in to with its QR code or room code.', 422);
        }
        $distance = distance_m((float) $lat, (float) $lng, (float) $settings['latitude'], (float) $settings['longitude']);
        $allowed = (int) $settings['radius_m'] + min(max(0.0, (float) $acc), (float) $config['max_location_slack_m']);
        if ($distance > $allowed) {
            throw new CheckinError(
                sprintf('You seem to be about %d m from this room. Move closer or scan the QR code.', (int) round($distance)),
                403,
                ['distance_m' => (int) round($distance)]
            );
        }
        return [$roomId, 'location'];
    }

    throw new CheckinError('Scan the room’s QR code or enter the room code to check in.', 422);
}

/**
 * Check the student in. Everything happens in one transaction; if MySQL
 * reports a deadlock (two check-ins at the same instant), it is retried.
 */
function check_in(int $userId, int $roomId, string $method): array
{
    for ($attempt = 1; ; $attempt++) {
        try {
            check_in_once($userId, $roomId, $method);
            return open_visit($userId);
        } catch (PDOException $e) {
            if ($e->getCode() === '40001' && $attempt < 3) {
                usleep(50000 * $attempt);
                continue;
            }
            throw $e;
        }
    }
}

function check_in_once(int $userId, int $roomId, string $method): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Lock the room row first, so two students can't both take the
        // last seat: the second waits here until the first has finished.
        $stmt = $pdo->prepare('SELECT capacity FROM rooms WHERE id = ? FOR UPDATE');
        $stmt->execute([$roomId]);
        $capacity = $stmt->fetchColumn();
        if ($capacity === false) {
            throw new CheckinError('Room not found.', 404);
        }

        $stmt = $pdo->prepare('SELECT room_id FROM checkins WHERE user_id = ? AND checked_out_at IS NULL FOR UPDATE');
        $stmt->execute([$userId]);
        $current = $stmt->fetchColumn();
        if ($current !== false) {
            $here = (int) $current === $roomId;
            $room = room_summary((int) $current);
            throw new CheckinError(
                $here ? 'You are already checked in to this room.'
                      : 'You are still checked in to ' . ($room['name'] ?? 'another room') . '. Check out there first.',
                409,
                ['current_room' => $room]
            );
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM checkins WHERE room_id = ? AND checked_out_at IS NULL');
        $stmt->execute([$roomId]);
        if ((int) $stmt->fetchColumn() >= (int) $capacity) {
            throw new CheckinError('This room is full right now. Try another room or come back later.', 409);
        }

        $pdo->prepare('INSERT INTO checkins (user_id, room_id, method) VALUES (?, ?, ?)')
            ->execute([$userId, $roomId, $method]);
        sync_room_occupancy($roomId);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') { // the one-open-visit key caught a double check-in
            throw new CheckinError('You are already checked in somewhere. Refresh the page.', 409);
        }
        throw $e;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Check the student out of their open visit. */
function check_out(int $userId): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, room_id FROM checkins WHERE user_id = ? AND checked_out_at IS NULL FOR UPDATE');
        $stmt->execute([$userId]);
        $visit = $stmt->fetch();
        if (!$visit) {
            throw new CheckinError('You are not checked in to any room.', 404);
        }
        $pdo->prepare('UPDATE checkins SET checked_out_at = NOW() WHERE id = ?')->execute([$visit['id']]);
        sync_room_occupancy((int) $visit['room_id']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $stmt = db()->prepare(
        'SELECT id, room_id, checked_in_at, checked_out_at,
                TIMESTAMPDIFF(MINUTE, checked_in_at, checked_out_at) AS minutes
           FROM checkins WHERE id = ?'
    );
    $stmt->execute([$visit['id']]);
    $row = $stmt->fetch();
    return [
        'id'             => (int) $row['id'],
        'room'           => room_summary((int) $row['room_id']),
        'checked_in_at'  => $row['checked_in_at'],
        'checked_out_at' => $row['checked_out_at'],
        'minutes'        => (int) $row['minutes'],
    ];
}

/** The student's check-in log, newest first, with totals. */
function visit_history(int $userId, int $limit = 20): array
{
    $stmt = db()->prepare(
        'SELECT c.id, c.room_id, r.name AS room_name, r.building, r.floor, c.method,
                c.checked_in_at, c.checked_out_at, c.auto_closed,
                TIMESTAMPDIFF(MINUTE, c.checked_in_at, COALESCE(c.checked_out_at, NOW())) AS minutes
           FROM checkins c
           JOIN rooms r ON r.id = c.room_id
          WHERE c.user_id = ?
          ORDER BY c.checked_in_at DESC, c.id DESC
          LIMIT ?'
    );
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $visits = array_map(fn(array $r) => [
        'id'             => (int) $r['id'],
        'room'           => ['id' => (int) $r['room_id'], 'name' => $r['room_name'], 'building' => $r['building'], 'floor' => $r['floor']],
        'method'         => $r['method'],
        'checked_in_at'  => $r['checked_in_at'],
        'checked_out_at' => $r['checked_out_at'],
        'is_open'        => $r['checked_out_at'] === null,
        'auto_closed'    => (bool) $r['auto_closed'],
        'minutes'        => (int) $r['minutes'],
    ], $stmt->fetchAll());

    $stmt = db()->prepare(
        'SELECT COUNT(*) AS visits,
                COALESCE(SUM(TIMESTAMPDIFF(MINUTE, checked_in_at, COALESCE(checked_out_at, NOW()))), 0) AS minutes
           FROM checkins
          WHERE user_id = ? AND checked_in_at >= NOW() - INTERVAL 7 DAY'
    );
    $stmt->execute([$userId]);
    $week = $stmt->fetch();

    return [
        'visits'    => $visits,
        'this_week' => ['visits' => (int) $week['visits'], 'minutes' => (int) $week['minutes']],
    ];
}

/** Codes and tokens for the printable QR sheet (admins only). */
function room_codes(): array
{
    return array_map(fn(array $r) => [
        'room_id'  => (int) $r['id'],
        'name'     => $r['name'],
        'building' => $r['building'],
        'floor'    => $r['floor'],
        'code'     => $r['code'],
        'token'    => $r['token'],
    ], db()->query(
        'SELECT r.id, r.name, r.building, r.floor, s.code, s.token
           FROM rooms r JOIN room_checkin_settings s ON s.room_id = r.id
          ORDER BY r.building, r.name'
    )->fetchAll());
}

/** Send a CheckinError to the browser as {"ok":false,"error":...,"data":{...}}. */
function checkin_error_response(CheckinError $e): never
{
    http_response_code($e->status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => false, 'error' => $e->getMessage(), 'data' => $e->extra ?: null], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Turn a CheckinError thrown anywhere in an API file into a JSON reply. */
set_exception_handler(function (Throwable $e): void {
    if ($e instanceof CheckinError) {
        checkin_error_response($e);
    }
    error_log('[studyspot-checkin] ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['ok' => false, 'error' => 'Something went wrong on the server.']);
});

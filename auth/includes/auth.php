<?php
/**
 * Auth domain helpers: register, login, logout, profile, preferences.
 */

declare(strict_types=1);

/** @return list<string> */
function auth_allowed_genders(): array
{
    return ['female', 'male', 'other', 'prefer_not_to_say'];
}

/** @return list<string> */
function auth_allowed_roles(): array
{
    return ['student', 'staff', 'admin'];
}

/** @return list<string> */
function auth_allowed_temperatures(): array
{
    return ['cool', 'comfortable', 'warm'];
}

/** @return list<string> */
function auth_allowed_room_types(): array
{
    return ['quiet', 'group'];
}

/** @return list<string> */
function auth_allowed_study_times(): array
{
    return ['morning', 'afternoon', 'evening', 'late_night'];
}

/**
 * Establish the session keys teammates already expect.
 * - user_id  → Persons 2, 3, 4, 5
 * - role     → Person 4 (student|staff|admin)
 * - is_admin → Person 3 QR admin sheet
 */
function auth_establish_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']  = (int) $user['id'];
    $_SESSION['role']     = (string) ($user['role'] ?? 'student');
    $_SESSION['is_admin'] = ($_SESSION['role'] === 'admin');
    $_SESSION['full_name'] = (string) ($user['full_name'] ?? '');
    $_SESSION['student_id'] = (string) ($user['student_id'] ?? '');
}

function auth_clear_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
}

/**
 * @return array{ok:bool, error?:string, user?:array}
 */
function auth_register(array $input): array
{
    $studentId = trim((string) ($input['student_id'] ?? ''));
    $fullName  = trim((string) ($input['full_name'] ?? ''));
    $password  = (string) ($input['password'] ?? '');
    $gender    = $input['gender'] ?? null;
    $gender    = ($gender === '' || $gender === null) ? null : (string) $gender;

    $minLen = (int) (app_config()['min_password_length'] ?? 8);

    if ($studentId === '' || $fullName === '' || $password === '') {
        return ['ok' => false, 'error' => 'Student ID, full name, and password are required.'];
    }
    if (strlen($studentId) > 30) {
        return ['ok' => false, 'error' => 'Student ID is too long.'];
    }
    if (strlen($fullName) > 120) {
        return ['ok' => false, 'error' => 'Full name is too long.'];
    }
    if (strlen($password) < $minLen) {
        return ['ok' => false, 'error' => "Password must be at least {$minLen} characters."];
    }
    if ($gender !== null && !in_array($gender, auth_allowed_genders(), true)) {
        return ['ok' => false, 'error' => 'Invalid gender option.'];
    }

    $prefs = auth_normalize_preferences($input['preferences'] ?? $input);

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $check = $pdo->prepare('SELECT id FROM users WHERE student_id = ? LIMIT 1');
        $check->execute([$studentId]);
        if ($check->fetch()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'That student ID is already registered.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare(
            'INSERT INTO users (student_id, full_name, password_hash, gender, role)
             VALUES (?, ?, ?, ?, \'student\')'
        );
        $ins->execute([$studentId, $fullName, $hash, $gender]);
        $userId = (int) $pdo->lastInsertId();

        auth_upsert_preferences($pdo, $userId, $prefs);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Could not create account. Please try again.'];
    }

    $user = auth_find_user_by_id($userId);
    if ($user === null) {
        return ['ok' => false, 'error' => 'Account created but could not load profile.'];
    }

    auth_establish_session($user);
    return ['ok' => true, 'user' => auth_public_user($user)];
}

/**
 * @return array{ok:bool, error?:string, user?:array}
 */
function auth_login(string $studentId, string $password): array
{
    $studentId = trim($studentId);
    if ($studentId === '' || $password === '') {
        return ['ok' => false, 'error' => 'Student ID and password are required.'];
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE student_id = ? LIMIT 1');
    $stmt->execute([$studentId]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid student ID or password.'];
    }

    auth_establish_session($user);
    return ['ok' => true, 'user' => auth_public_user($user)];
}

function auth_logout(): void
{
    auth_clear_session();
}

function auth_find_user_by_id(int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function auth_public_user(array $user): array
{
    return [
        'id'         => (int) $user['id'],
        'student_id' => (string) $user['student_id'],
        'full_name'  => (string) $user['full_name'],
        'gender'     => $user['gender'] ?? null,
        'role'       => (string) ($user['role'] ?? 'student'),
        'created_at' => (string) ($user['created_at'] ?? ''),
    ];
}

function auth_get_preferences(int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM user_preferences WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    return [
        'user_id'               => (int) $row['user_id'],
        'temperature'           => $row['temperature'],
        'room_type'             => $row['room_type'],
        'study_time'            => $row['study_time'],
        'needs_step_free'       => (int) $row['needs_step_free'] === 1,
        'needs_elevator'        => (int) $row['needs_elevator'] === 1,
        'needs_adjustable_desk' => (int) $row['needs_adjustable_desk'] === 1,
        'needs_low_sensory'     => (int) $row['needs_low_sensory'] === 1,
    ];
}

/**
 * @return array{temperature:?string, room_type:?string, study_time:?string, needs_step_free:int, needs_elevator:int, needs_adjustable_desk:int, needs_low_sensory:int}
 */
function auth_normalize_preferences(array $input): array
{
    $temperature = $input['temperature'] ?? null;
    $roomType    = $input['room_type'] ?? null;
    $studyTime   = $input['study_time'] ?? null;

    $temperature = ($temperature === '' || $temperature === null) ? null : (string) $temperature;
    $roomType    = ($roomType === '' || $roomType === null) ? null : (string) $roomType;
    $studyTime   = ($studyTime === '' || $studyTime === null) ? null : (string) $studyTime;

    if ($temperature !== null && !in_array($temperature, auth_allowed_temperatures(), true)) {
        throw new InvalidArgumentException('Invalid temperature preference.');
    }
    if ($roomType !== null && !in_array($roomType, auth_allowed_room_types(), true)) {
        throw new InvalidArgumentException('Invalid room type preference.');
    }
    if ($studyTime !== null && !in_array($studyTime, auth_allowed_study_times(), true)) {
        throw new InvalidArgumentException('Invalid study time preference.');
    }

    return [
        'temperature'           => $temperature,
        'room_type'             => $roomType,
        'study_time'            => $studyTime,
        'needs_step_free'       => !empty($input['needs_step_free']) ? 1 : 0,
        'needs_elevator'        => !empty($input['needs_elevator']) ? 1 : 0,
        'needs_adjustable_desk' => !empty($input['needs_adjustable_desk']) ? 1 : 0,
        'needs_low_sensory'     => !empty($input['needs_low_sensory']) ? 1 : 0,
    ];
}

function auth_upsert_preferences(PDO $pdo, int $userId, array $prefs): void
{
    $sql = 'INSERT INTO user_preferences
                (user_id, temperature, room_type, study_time,
                 needs_step_free, needs_elevator, needs_adjustable_desk, needs_low_sensory)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                temperature = VALUES(temperature),
                room_type = VALUES(room_type),
                study_time = VALUES(study_time),
                needs_step_free = VALUES(needs_step_free),
                needs_elevator = VALUES(needs_elevator),
                needs_adjustable_desk = VALUES(needs_adjustable_desk),
                needs_low_sensory = VALUES(needs_low_sensory)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $userId,
        $prefs['temperature'],
        $prefs['room_type'],
        $prefs['study_time'],
        $prefs['needs_step_free'],
        $prefs['needs_elevator'],
        $prefs['needs_adjustable_desk'],
        $prefs['needs_low_sensory'],
    ]);
}

/**
 * @return array{ok:bool, error?:string, user?:array}
 */
function auth_update_profile(int $userId, array $input): array
{
    $fullName = trim((string) ($input['full_name'] ?? ''));
    $gender   = $input['gender'] ?? null;
    $gender   = ($gender === '' || $gender === null) ? null : (string) $gender;

    if ($fullName === '') {
        return ['ok' => false, 'error' => 'Full name is required.'];
    }
    if (strlen($fullName) > 120) {
        return ['ok' => false, 'error' => 'Full name is too long.'];
    }
    if ($gender !== null && !in_array($gender, auth_allowed_genders(), true)) {
        return ['ok' => false, 'error' => 'Invalid gender option.'];
    }

    $stmt = db()->prepare('UPDATE users SET full_name = ?, gender = ? WHERE id = ?');
    $stmt->execute([$fullName, $gender, $userId]);

    $user = auth_find_user_by_id($userId);
    if ($user === null) {
        return ['ok' => false, 'error' => 'User not found.'];
    }

    $_SESSION['full_name'] = $user['full_name'];
    return ['ok' => true, 'user' => auth_public_user($user)];
}

/**
 * @return array{ok:bool, error?:string, preferences?:array}
 */
function auth_save_preferences(int $userId, array $input): array
{
    try {
        $prefs = auth_normalize_preferences($input);
    } catch (InvalidArgumentException $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }

    auth_upsert_preferences(db(), $userId, $prefs);
    $saved = auth_get_preferences($userId);
    return ['ok' => true, 'preferences' => $saved];
}

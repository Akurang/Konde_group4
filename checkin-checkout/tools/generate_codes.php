<?php
/**
 * Create a check-in code and QR token for every room that doesn't have one.
 *
 *   php tools/generate_codes.php               only rooms without codes
 *   php tools/generate_codes.php --regenerate  new codes for ALL rooms
 *                                              (old printed QR codes stop working)
 *
 * Run from the command line only.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/bootstrap.php';

// No 0/O or 1/I, so codes are easy to read off a sign.
const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

function new_code(): string
{
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= CODE_ALPHABET[random_int(0, strlen(CODE_ALPHABET) - 1)];
    }
    return $code;
}

$regenerate = in_array('--regenerate', $argv, true);
$sql = $regenerate
    ? 'SELECT id, name FROM rooms'
    : 'SELECT r.id, r.name FROM rooms r LEFT JOIN room_checkin_settings s ON s.room_id = r.id WHERE s.room_id IS NULL';

$upsert = db()->prepare(
    'INSERT INTO room_checkin_settings (room_id, code, token) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE code = VALUES(code), token = VALUES(token)'
);

$count = 0;
foreach (db()->query($sql)->fetchAll() as $room) {
    for ($try = 0; $try < 5; $try++) {
        try {
            $upsert->execute([$room['id'], new_code(), bin2hex(random_bytes(16))]);
            $count++;
            echo "Room {$room['id']} ({$room['name']}): done\n";
            break;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000' || $try === 4) {
                throw $e; // a clash with another room's code: try a new one
            }
        }
    }
}
echo $count === 0 ? "Every room already has a code.\n" : "$count room(s) updated.\n";

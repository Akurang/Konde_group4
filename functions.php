<?php
function q($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }

// Runs on every request: releases no-shows and closes finished sessions.
function cleanup() {
    $now = date('Y-m-d H:i:s');
    q("UPDATE bookings SET status='no_show' WHERE status='booked' AND DATE_ADD(start_dt, INTERVAL " . GRACE_MIN . " MINUTE) < ?", [$now]);
    q("UPDATE bookings SET status='checked_out', checked_out_at=end_dt WHERE status='checked_in' AND end_dt < ?", [$now]);
}

function get_rooms() {
    $now = date('Y-m-d H:i:s');
    return q("SELECT r.room_id, r.name, r.location, r.capacity, r.room_type, r.layout, r.description, r.has_computers, r.status,
        (SELECT COUNT(*) FROM bookings b WHERE b.room_id=r.room_id AND b.status='checked_in') AS present_now,
        (SELECT COUNT(*) FROM bookings b WHERE b.room_id=r.room_id AND b.status='booked' AND b.end_dt > ?) AS upcoming
        FROM rooms r ORDER BY r.room_type, r.name", [$now])->fetchAll();
}

function distance_m($lat1, $lng1, $lat2, $lng2) {
    $R = 6371000; $a = deg2rad($lat2 - $lat1); $b = deg2rad($lng2 - $lng1);
    $x = sin($a / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($b / 2) ** 2;
    return 2 * $R * asin(sqrt($x));
}

// Is the student's position at the room (or on campus if the room has no coordinates)?
function is_near($room, $lat, $lng) {
    $has = $room['lat'] !== null && $room['lng'] !== null;
    $tl = $has ? (float)$room['lat'] : CAMPUS_LAT;
    $tg = $has ? (float)$room['lng'] : CAMPUS_LNG;
    return distance_m((float)$lat, (float)$lng, $tl, $tg) <= ($has ? ROOM_RADIUS_M : CAMPUS_RADIUS_M);
}

// ---- Room photos -------------------------------------------------------------------------
// Pictures live in assets/rooms/<any folder>/ and are matched to a room by NAME, so the folders
// can stay exactly as you named them. "jackson 115" matches "D & B Jackson Hall 115": every word of
// the folder name must appear in the room name (case, punctuation and extra words are ignored,
// numbers must be identical). A folder named after the room_id (e.g. 7) also works.
function slug_tokens($x) {
    $s = preg_replace('/(?<=\d)(?=[a-z])|(?<=[a-z])(?=\d)/', '-', strtolower((string)$x));   // 207A -> 207-a
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return $s === '' ? [] : explode('-', $s);
}

function tok_match($f, $r) {
    if ($f === $r) return true;
    if (preg_match('/\d/', $f . $r)) return false;                       // numbers must match exactly
    $alias = ['apt' => 'apartment', 'apts' => 'apartment', 'apartments' => 'apartment'];
    if (($alias[$f] ?? $f) === ($alias[$r] ?? $r)) return true;
    if (strlen($f) >= 3 && strlen($r) >= 3 && (strpos($r, $f) === 0 || strpos($f, $r) === 0)) return true;
    return strlen($f) >= 5 && strlen($r) >= 5 && levenshtein($f, $r) <= 1;       // one typo is fine
}

function photo_dirs() {
    static $dirs = null;
    if ($dirs === null) {
        $dirs = [];
        foreach (@scandir(__DIR__ . '/assets/rooms') ?: [] as $d) {
            if ($d[0] === '.' || !is_dir(__DIR__ . "/assets/rooms/$d")) continue;
            $k = implode('-', slug_tokens($d));
            if ($k !== '' && !isset($dirs[$k])) $dirs[$k] = $d;
        }
    }
    return $dirs;
}

// Rooms that have no photos of their own and borrow another folder's photos.
// 'words in the room name' => 'folder (or room) to borrow from'
const PHOTO_ALIASES = [
    'seminar room 1' => 'library',
    'seminar room 2' => 'library',
];

function words_in($small, $big) {      // are all words of $small found in $big?
    foreach ($small as $f) {
        $hit = false;
        foreach ($big as $r) if (tok_match($f, $r)) { $hit = true; break; }
        if (!$hit) return false;
    }
    return true;
}

function find_dir($id, $name) {
    $dirs = photo_dirs();
    $R = slug_tokens($name);
    if (isset($dirs[implode('-', $R)])) return $dirs[implode('-', $R)];       // exact name
    if (isset($dirs[(string)(int)$id])) return $dirs[(string)(int)$id];      // folder named by room_id
    $best = null; $score = 0;
    foreach ($dirs as $k => $d) {
        if (ctype_digit($k)) continue;
        $F = explode('-', $k);
        if (words_in($F, $R) && count($F) > $score) { $best = $d; $score = count($F); }
    }
    return $best;
}

function room_dir($id, $name = '') {
    $R = slug_tokens($name);
    foreach (PHOTO_ALIASES as $words => $target)
        if (words_in(slug_tokens($words), $R)) { $d = find_dir(0, $target); if ($d !== null) return $d; }
    return find_dir($id, $name);
}

function room_photos($id, $name = '') {
    $dir = room_dir($id, $name);
    if ($dir === null) return [];
    $f = array_filter(scandir(__DIR__ . "/assets/rooms/$dir"), fn($n) => preg_match('/\.(jpe?g|png|webp)$/i', $n));
    natsort($f);
    return array_map(fn($n) => 'assets/rooms/' . rawurlencode($dir) . '/' . rawurlencode($n), array_values($f));
}

// Codes are compared ignoring case, spaces and dashes ("in-4827" = "IN4827").
function code_ok($real, $given) {
    $n = fn($x) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$x));
    return $real !== null && $real !== '' && hash_equals($n($real), $n($given));
}

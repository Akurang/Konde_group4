<?php
/**
 * StudySpot - Check-in / Check-out module settings.
 *
 * Every value can be overridden with an environment variable, so the
 * Integration Lead can point all modules at the same database without
 * editing this file.
 */

return [
    'db' => [
        'host'    => getenv('STUDYSPOT_DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('STUDYSPOT_DB_PORT') ?: '3306',
        'name'    => getenv('STUDYSPOT_DB_NAME') ?: 'studyspot',
        'user'    => getenv('STUDYSPOT_DB_USER') ?: 'root',
        'pass'    => getenv('STUDYSPOT_DB_PASS') !== false ? getenv('STUDYSPOT_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    // A visit still open after this many hours is closed automatically
    // (the student forgot to check out). Keeps occupancy honest.
    'max_visit_hours' => 12,

    // Allow "Use my location" as proof of presence, for rooms that have
    // coordinates in room_checkin_settings.
    'allow_location_checkin' => getenv('STUDYSPOT_ALLOW_LOCATION') !== '0',

    // The phone's reported accuracy is added to the room's radius, but
    // never more than this many metres (stops a vague fix from counting).
    'max_location_slack_m' => 50,

    // The printable QR-code sheet lists every room's secret token, so only
    // admins may open it. Person 1 should set $_SESSION['is_admin'] = true
    // for admin accounts. During development this lets anyone see it.
    'dev_allow_code_sheet' => getenv('STUDYSPOT_DEV_CODE_SHEET') !== '0',

    // Until Person 1's login exists, pretend this user is logged in.
    // MUST be null (unset) in the final, integrated app.
    'dev_user_id' => getenv('STUDYSPOT_DEV_USER_ID') !== false
        ? (int) getenv('STUDYSPOT_DEV_USER_ID')
        : null,
];

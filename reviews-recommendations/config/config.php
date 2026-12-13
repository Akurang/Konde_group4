<?php
/**
 * StudySpot - Reviews & Recommendations module settings.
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

    // Only students who have checked in to a room (Person 3's `checkins`
    // table) may review it. Set to false while check-in isn't built yet.
    'require_checkin_to_review' => getenv('STUDYSPOT_REQUIRE_CHECKIN') !== '0',

    // Until Person 1's login exists, pretend this user is logged in.
    // MUST be null (unset) in the final, integrated app.
    'dev_user_id' => getenv('STUDYSPOT_DEV_USER_ID') !== false
        ? (int) getenv('STUDYSPOT_DEV_USER_ID')
        : null,

    'max_comment_length' => 1000,
];

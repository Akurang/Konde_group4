<?php
/**
 * StudySpot - Auth module settings (Person 1).
 *
 * Override with environment variables so the Integration Lead can point
 * every module at the same database without editing this file.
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

    // Minimum password length for sign-up / future password change.
    'min_password_length' => 8,

    // Where to send the user after a successful login when no ?next= is given.
    'default_after_login' => '/Konde_group4/index.php',
];

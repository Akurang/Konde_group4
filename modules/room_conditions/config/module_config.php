<?php
/**
 * config/module_config.php
 * Room Conditions & Energy Monitoring Module (StudySpot, Member 4)
 *
 * Integration settings aligned with Person 1 auth + shared rooms.id contract.
 */
return [

    'db' => [
        'host'    => getenv('STUDYSPOT_DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('STUDYSPOT_DB_PORT') ?: 3306),
        'name'    => getenv('STUDYSPOT_DB_NAME') ?: 'studyspot',
        'user'    => getenv('STUDYSPOT_DB_USER') ?: 'root',
        'pass'    => getenv('STUDYSPOT_DB_PASS') !== false ? getenv('STUDYSPOT_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    'debug' => getenv('STUDYSPOT_RC_DEBUG') === '1',

    // Main app provides the shared top nav via index / rooms pages.
    'show_chrome'  => true,
    'app_home_url' => getenv('STUDYSPOT_APP_BASE') ?: '/Konde_group4/',
    'login_url'    => (getenv('STUDYSPOT_APP_BASE') ?: '/Konde_group4') . '/auth/pages/login.php',

    'integration' => [
        'rooms' => [
            'table'    => 'rooms',
            'id'       => 'id',
            'name'     => 'name',
            'building' => 'building',
            'floor'    => 'floor',
            'capacity' => 'capacity',
        ],
        'users' => [
            'table' => 'users',
            'id'    => 'id',
            'name'  => 'full_name',
        ],
        'checkins' => [
            'table'     => 'checkins',
            'room_id'   => 'room_id',
            'user_id'   => 'user_id',
            'check_out' => 'checked_out_at',
        ],
        'session' => [
            'user_id' => 'user_id',
            'role'    => 'role',
        ],
    ],

    'manager_roles' => ['staff', 'admin'],
    'admin_roles'   => ['admin'],

    // Real Person 1 sessions only in the integrated app.
    'dev_fake_login' => [
        'enabled' => false,
        'user_id' => 1,
        'role'    => 'admin',
    ],
];

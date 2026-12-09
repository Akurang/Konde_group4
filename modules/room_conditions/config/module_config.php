<?php
/**
 * config/module_config.php
 * Room Conditions & Energy Monitoring Module (StudySpot, Member 4)
 *
 * The ONLY file you edit to point this module at the team's database and
 * at the other members' table/column names.
 */
return [

    // ---- Database connection (use the team's shared credentials) --------
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'studyspot',   // XAMPP default user below has no password
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // Show detailed errors in API responses. Set to false in production.
    'debug' => true,

    // Layout: true = standalone sidebar/header (solo dev).
    // Set false when the main app already provides its own header/sidebar.
    'show_chrome'  => true,
    'app_home_url' => '/studyspot/',            // "Back to StudySpot" link
    'login_url'    => '/studyspot/login.php',   // where logged-out users go

    // ---- Where other members' data lives (used ONLY by integration/*) ---
    'integration' => [
        'rooms' => [
            'table'  => 'rooms',
            'id'     => 'room_id',
            'name'   => 'room_name',
            'building' => 'building',
            'floor'  => 'floor',
            'capacity' => 'capacity',
        ],
        'users' => [
            'table' => 'users',
            'id'    => 'user_id',
            'name'  => 'full_name',
        ],
        'checkins' => [
            'table'     => 'checkins',
            'room_id'   => 'room_id',
            'user_id'   => 'user_id',
            'check_out' => 'check_out_time',   // NULL = still checked in
        ],
        // Session keys set by the authentication module
        'session' => [
            'user_id' => 'user_id',
            'role'    => 'role',
        ],
    ],

    // Which roles may change conditions, devices and AC settings
    'manager_roles' => ['staff', 'admin'],
    'admin_roles'   => ['admin'],

    // Standalone testing only: when true and no session exists, act as this
    // user. MUST be false when merged into the main app.
    'dev_fake_login' => [
        'enabled' => true,
        'user_id' => 1,
        'role'    => 'admin',
    ],
];

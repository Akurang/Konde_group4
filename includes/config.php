<?php
/**
 * Shared StudySpot app settings (integration).
 * Override with STUDYSPOT_* environment variables.
 */
declare(strict_types=1);

return [
    // Web path to this project under the XAMPP htdocs folder (no trailing slash).
    'app_base' => getenv('STUDYSPOT_APP_BASE') ?: '/Konde_group4',

    'db' => [
        'host'    => getenv('STUDYSPOT_DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('STUDYSPOT_DB_PORT') ?: '3306',
        'name'    => getenv('STUDYSPOT_DB_NAME') ?: 'studyspot',
        'user'    => getenv('STUDYSPOT_DB_USER') ?: 'root',
        'pass'    => getenv('STUDYSPOT_DB_PASS') !== false ? getenv('STUDYSPOT_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    'timezone' => 'Africa/Accra',
];

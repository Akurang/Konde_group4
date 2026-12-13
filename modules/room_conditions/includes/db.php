<?php
/**
 * includes/db.php
 * PDO connection helpers for the Room Conditions module.
 *
 * rc_config()  -> module settings array
 * rc_db()      -> shared PDO connection (prepared statements, exceptions on)
 */
declare(strict_types=1);

function rc_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/module_config.php';
    }
    return $config;
}

function rc_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = rc_config();
    $db  = $cfg['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'], (int) $db['port'], $db['name'], $db['charset']
    );

    try {
        $pdo = new PDO($dsn, $db['user'], $db['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
        ]);
    } catch (PDOException $e) {
        error_log('[room_conditions] DB connection failed: ' . $e->getMessage());
        $detail = !empty($cfg['debug']) ? ' (' . $e->getMessage() . ')' : '';
        throw new RuntimeException('Could not connect to the database.' . $detail);
    }

    return $pdo;
}

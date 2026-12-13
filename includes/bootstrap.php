<?php
/**
 * Shared bootstrap for the integrated StudySpot app shell.
 * Module APIs keep their own bootstraps; this powers index.php / nav / rooms.
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    return $config;
}

function app_base(): string
{
    return rtrim((string) app_config()['app_base'], '/');
}

function app_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return app_base() . ($path !== '' ? '/' . $path : '');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = app_config()['db'];
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}";
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function current_user_id(): ?int
{
    if (isset($_SESSION['user_id'])) {
        return (int) $_SESSION['user_id'];
    }
    return null;
}

function require_login_redirect(): int
{
    $id = current_user_id();
    if ($id === null) {
        $next = $_SERVER['REQUEST_URI'] ?? app_url('index.php');
        header('Location: ' . app_url('auth/pages/login.php') . '?next=' . rawurlencode($next));
        exit;
    }
    return $id;
}

date_default_timezone_set((string) (app_config()['timezone'] ?? 'Africa/Accra'));

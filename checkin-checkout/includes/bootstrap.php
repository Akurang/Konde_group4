<?php
/**
 * Shared helpers for the check-in / check-out API.
 * Every file in api/ starts with: require __DIR__ . '/../includes/bootstrap.php';
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/config.php';
    }
    return $config;
}

/** One PDO connection per request, with exceptions and real prepared statements. */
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

/**
 * The logged-in student's users.id.
 * Person 1's login should set $_SESSION['user_id'] after a successful sign-in.
 */
function current_user_id(): ?int
{
    if (isset($_SESSION['user_id'])) {
        return (int) $_SESSION['user_id'];
    }
    $dev = app_config()['dev_user_id'];
    return $dev !== null ? (int) $dev : null;
}

function require_login(): int
{
    $id = current_user_id();
    if ($id === null) {
        json_error('Please log in first.', 401);
    }
    return $id;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $status = 400): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Body of a POST/PUT/DELETE request as an array.
 * Requiring JSON means a form on another website can't submit to this API
 * (browsers won't send a cross-site JSON request without permission).
 */
function read_json_body(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') !== 0) {
        json_error('Send the request as JSON.', 415);
    }
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body)) {
        json_error('The request body is not valid JSON.');
    }
    return $body;
}

/** Positive integer from a value, or null. */
function positive_int(mixed $value): ?int
{
    if (is_int($value) && $value > 0) {
        return $value;
    }
    if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
        return (int) $value;
    }
    return null;
}

/** Turn unexpected errors into a JSON 500 instead of an HTML stack trace. */
set_exception_handler(function (Throwable $e): void {
    error_log('[studyspot-checkin] ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['ok' => false, 'error' => 'Something went wrong on the server.']);
});

function is_admin(): bool
{
    return !empty($_SESSION['is_admin']);
}

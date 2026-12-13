<?php
/** includes/response.php - JSON helpers for the api/ endpoints. */
declare(strict_types=1);

function rc_json(array $data, int $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

function rc_ok(array $data = [])
{
    rc_json(['ok' => true] + $data, 200);
}

function rc_error(string $message, int $status = 400, array $extra = [])
{
    rc_json(['ok' => false, 'error' => $message] + $extra, $status);
}

function rc_require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        rc_error('Method not allowed.', 405);
    }
}

/** Reads a JSON body. Requiring application/json also blocks plain cross-site form posts. */
function rc_json_body(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') === false) {
        rc_error('Content-Type must be application/json.', 415);
    }
    $data = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($data)) {
        rc_error('Request body is not valid JSON.', 400);
    }
    return $data;
}

/** Call at the top of every endpoint: turns uncaught exceptions into JSON errors. */
function rc_api_boot(): void
{
    set_exception_handler(function (Throwable $e) {
        error_log('[room_conditions] ' . $e);
        $debug = !empty(rc_config()['debug']);
        rc_error($debug ? $e->getMessage() : 'Something went wrong on the server. Please try again.', 500);
    });
}

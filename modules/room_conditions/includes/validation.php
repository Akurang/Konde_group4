<?php
/** includes/validation.php - server-side input validation. Each function returns a clean value or sends a 422 JSON error. */
declare(strict_types=1);

function rc_v_int($v, int $min, int $max, string $label): int
{
    if (is_string($v)) { $v = trim($v); }
    if (is_bool($v) || is_array($v) || filter_var($v, FILTER_VALIDATE_INT) === false) {
        rc_error("$label must be a whole number.", 422);
    }
    $i = (int) $v;
    if ($i < $min || $i > $max) {
        rc_error("$label must be between $min and $max.", 422);
    }
    return $i;
}

function rc_v_float($v, float $min, float $max, string $label): float
{
    if (is_bool($v) || is_array($v) || !is_numeric($v)) {
        rc_error("$label must be a number.", 422);
    }
    $f = (float) $v;
    if (!is_finite($f) || $f < $min || $f > $max) {
        rc_error("$label must be between $min and $max.", 422);
    }
    return $f;
}

function rc_v_enum($v, array $allowed, string $label): string
{
    if (!is_string($v) || !in_array($v, $allowed, true)) {
        rc_error("$label must be one of: " . implode(', ', $allowed) . '.', 422);
    }
    return $v;
}

function rc_v_bool($v, string $label): int
{
    if ($v === true || $v === 1 || $v === '1') { return 1; }
    if ($v === false || $v === 0 || $v === '0') { return 0; }
    rc_error("$label must be true or false.", 422);
}

function rc_v_string($v, int $min, int $max, string $label): string
{
    if (!is_string($v)) { rc_error("$label must be text.", 422); }
    $v = trim($v);
    $len = function_exists('mb_strlen') ? mb_strlen($v) : strlen($v);
    if ($len < $min || $len > $max) {
        rc_error("$label must be $min to $max characters.", 422);
    }
    return $v;
}

<?php
/**
 * integration/auth_adapter.php
 * ONLY file that knows how the authentication module stores the logged-in user.
 * Reads $_SESSION keys named in config['integration']['session'].
 */
declare(strict_types=1);

/** @return array|null ['id' => int, 'role' => string] */
function rc_current_user(): ?array
{
    static $user = false;
    if ($user !== false) { return $user; }

    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    $cfg  = rc_config();
    $keys = $cfg['integration']['session'];

    if (!empty($_SESSION[$keys['user_id']])) {
        return $user = [
            'id'   => (int) $_SESSION[$keys['user_id']],
            'role' => strtolower((string) ($_SESSION[$keys['role']] ?? 'student')),
        ];
    }

    // Standalone testing only (config dev_fake_login). Use ?dev_role=student|staff|admin to switch.
    $dev = $cfg['dev_fake_login'];
    if (!empty($dev['enabled'])) {
        $ids = ['admin' => 1, 'staff' => 2, 'student' => 3];
        if (isset($_GET['dev_role']) && isset($ids[$_GET['dev_role']])) {
            $_SESSION['rc_dev_role'] = $_GET['dev_role'];
        }
        $role = $_SESSION['rc_dev_role'] ?? $dev['role'];
        $id   = $ids[$role] ?? (int) $dev['user_id'];
        return $user = ['id' => $id, 'role' => $role, 'dev' => true];
    }
    return $user = null;
}

function rc_can_manage(?array $user): bool
{
    return $user !== null && in_array($user['role'], rc_config()['manager_roles'], true);
}

function rc_is_admin(?array $user): bool
{
    return $user !== null && in_array($user['role'], rc_config()['admin_roles'], true);
}

function rc_api_require_user(): array
{
    $u = rc_current_user();
    if ($u === null) { rc_error('Please log in to continue.', 401); }
    return $u;
}

function rc_api_require_manager(): array
{
    $u = rc_api_require_user();
    if (!rc_can_manage($u)) { rc_error('Only staff or admins can change this.', 403); }
    return $u;
}

function rc_api_require_admin(): array
{
    $u = rc_api_require_user();
    if (!rc_is_admin($u)) { rc_error('Only admins can change this.', 403); }
    return $u;
}

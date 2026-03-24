<?php
/**
 * includes/auth.php
 * Session startup + role-based access guards.
 * FIXED v2: handles all 4 roles (admin, staff, manager, employee).
 *
 * Usage:  require_role('admin');   or   require_role('staff');
 *         require_role('*')  — any authenticated user
 */

if (session_status() === PHP_SESSION_NONE) {
    $is_https = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) &&
                 $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 3600,
        'path'     => '/',
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.gc_maxlifetime', 3600);
    session_start();
}

/**
 * Valid roles in the system.
 */
const VALID_ROLES = ['admin', 'staff', 'manager', 'employee'];

/**
 * Staff-level roles (access staff portal).
 */
const STAFF_ROLES = ['staff', 'manager', 'employee'];

/**
 * Ensure the visitor is logged in with the required role.
 * Redirects to login.php if not authenticated.
 *
 * @param string $role  'admin' | 'staff' | '*' (any authenticated user)
 */
function require_role(string $role = '*'): void {
    if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        // Determine correct relative path to login.php
        $depth = substr_count($_SERVER['PHP_SELF'] ?? '', '/') - 1;
        $prefix = str_repeat('../', max(0, $depth - 1));
        header("Location: {$prefix}login.php");
        exit();
    }

    $user_role = $_SESSION['user_role'] ?? '';

    if (!in_array($user_role, VALID_ROLES, true)) {
        // Unknown role — log out and redirect
        session_destroy();
        header('Location: ../login.php');
        exit();
    }

    if ($role === '*') return;

    // 'admin' requires exactly admin role
    if ($role === 'admin' && $user_role !== 'admin') {
        $redirect = in_array($user_role, STAFF_ROLES) ? '../staff/dashboard.php' : '../login.php';
        header("Location: $redirect");
        exit();
    }

    // 'staff' allows staff, manager, employee
    if ($role === 'staff' && !in_array($user_role, STAFF_ROLES, true)) {
        header('Location: ../admin/dashboard.php');
        exit();
    }
}

/** Returns the currently logged-in user's name (safe for HTML output). */
function current_user_name(): string {
    return htmlspecialchars($_SESSION['user_name'] ?? 'User', ENT_QUOTES);
}

/** Returns initials for avatar display. */
function current_user_initials(): string {
    $name  = $_SESSION['user_name'] ?? 'U';
    $parts = explode(' ', trim($name));
    $init  = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $init .= strtoupper(substr(end($parts), 0, 1));
    return $init;
}

/** Returns the current user's email (safe for HTML output). */
function current_user_email(): string {
    return htmlspecialchars($_SESSION['user_email'] ?? '', ENT_QUOTES);
}

/** Returns the current user's display role label. */
function current_user_role(): string {
    $labels = [
        'admin'    => 'Administrator',
        'staff'    => 'Staff',
        'manager'  => 'Manager',
        'employee' => 'Employee',
    ];
    $role = $_SESSION['user_role'] ?? 'user';
    return htmlspecialchars($labels[$role] ?? ucfirst($role), ENT_QUOTES);
}

/** Returns the current user's raw role string. */
function current_user_role_raw(): string {
    return $_SESSION['user_role'] ?? '';
}

/** Returns the current user's ID. */
function current_user_id(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

/** Returns true if current user is an admin. */
function is_admin(): bool {
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

/** Returns true if current user has staff-level access. */
function is_staff(): bool {
    return in_array($_SESSION['user_role'] ?? '', STAFF_ROLES, true);
}

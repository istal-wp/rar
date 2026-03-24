<?php
/**
 * staff/includes/auth.php — FIXED v2
 * Delegates to canonical auth.php. Kept for backwards compatibility.
 * Also fixes the old bug: rejected manager/employee role.
 */
if (!function_exists('require_role')) {
    require_once dirname(dirname(__DIR__)) . '/includes/auth.php';
}

// Guard: staff-level access (staff, manager, employee)
require_role('staff');

// Expose legacy variables for pages that reference $user_name etc.
$user_name  = $_SESSION['user_name']  ?? 'Staff';
$user_email = $_SESSION['user_email'] ?? '';
$user_role  = $_SESSION['user_role']  ?? 'staff';

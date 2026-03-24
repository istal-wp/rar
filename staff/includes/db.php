<?php
/**
 * staff/includes/db.php — FIXED v2
 * Thin wrapper that delegates to the canonical db() from /includes/db.php.
 * Kept for backwards compatibility with staff/ pages that require_once this file.
 */
if (!function_exists('db')) {
    require_once dirname(dirname(__DIR__)) . '/includes/db.php';
}
// Expose $pdo for legacy pages that use $pdo directly
$pdo = db();

<?php
/**
 * includes/activity_log.php
 * Write a row to audit_logs.
 * Called after any significant create / update / delete action.
 */

if (!function_exists('log_activity')) {

    /**
     * @param string $action     Human-readable action label, e.g. 'create_project'
     * @param string $table_name Target table, e.g. 'projects'
     * @param int    $record_id  Affected record PK (0 if not applicable)
     * @param string $details    Optional JSON or text details
     */
    function log_activity(
        string $action,
        string $table_name  = '',
        int    $record_id   = 0,
        string $details     = '',
        array  $old_values  = [],
        array  $new_values  = []
    ): void {
        try {
            if (!function_exists('db')) {
                require_once dirname(__DIR__) . '/includes/db.php';
            }
            $pdo          = db();
            $performed_by = $_SESSION['user_name'] ?? ($_SESSION['user_email'] ?? 'system');
            $ip_address   = $_SERVER['REMOTE_ADDR'] ?? '';
            $user_agent   = $_SERVER['HTTP_USER_AGENT'] ?? '';

            $pdo->prepare(
                "INSERT INTO audit_logs
                    (action, table_name, record_id, performed_by, ip_address,
                     user_agent, old_values, new_values, details)
                 VALUES (?,?,?,?,?,?,?,?,?)"
            )->execute([
                $action,
                $table_name,
                $record_id,
                $performed_by,
                $ip_address,
                $user_agent,
                $old_values ? json_encode($old_values) : null,
                $new_values ? json_encode($new_values) : null,
                $details ?: null,
            ]);

        } catch (Throwable $e) {
            error_log('log_activity failed: ' . $e->getMessage());
        }
    }
}

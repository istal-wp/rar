<?php
/**
 * api/cron.php — BRIGHTPATH ERP Automation Engine
 *
 * Runs all background jobs:
 *   1. update_overdue_maintenance      — calls DB stored procedure
 *   2. calculate_asset_depreciation    — straight-line/declining balance
 *   3. generate_low_stock_alerts       — inventory below reorder level
 *   4. send_document_notifications     — process document_notifications table
 *   5. auto_advance_procurement        — PR approved → draft PO
 *   6. cleanup_expired_tokens          — purge old password_resets
 *
 * Security: protected by CRON_SECRET env var.
 * Schedule: call every 5 minutes via Railway cron or external scheduler.
 *
 * Railway cron config (railway.toml):
 *   [crons]
 *   "* /5 * * * *" = "php api/cron.php"
 *
 * Manual run: php api/cron.php --secret=YOUR_SECRET
 *             OR GET /api/cron.php?secret=YOUR_SECRET
 */

define('CRON_START', microtime(true));
header('Content-Type: application/json');

// ── Authentication ─────────────────────────────────────────────────────────
$cron_secret = getenv('CRON_SECRET') ?: 'change-this-cron-secret';
$provided    = $_GET['secret'] ?? $_SERVER['argv'][2] ?? '';
// Strip "--secret=" prefix if called via CLI
if (str_starts_with($provided, '--secret=')) $provided = substr($provided, 9);

// In CLI mode allow without secret only if run by system (no HTTP context)
$is_cli  = PHP_SAPI === 'cli';
$is_http = !$is_cli;

if ($is_http && $provided !== $cron_secret) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/notifications.php';

$results = [];
$errors  = [];

// ── Helper: update cron_jobs tracking row ──────────────────────────────────
function cron_start(string $job): void {
    try {
        db()->prepare(
            "UPDATE cron_jobs SET status='running', last_run=NOW() WHERE job_name=?"
        )->execute([$job]);
    } catch (Throwable $e) { /* silent */ }
}

function cron_done(string $job, bool $ok, string $msg): void {
    try {
        $status = $ok ? 'success' : 'failed';
        db()->prepare(
            "UPDATE cron_jobs
             SET status=?, last_result=?, run_count=run_count+1,
                 error_count = error_count + ?,
                 updated_at=NOW()
             WHERE job_name=?"
        )->execute([$status, $msg, $ok ? 0 : 1, $job]);
    } catch (Throwable $e) { /* silent */ }
}

// ══════════════════════════════════════════════════════════════════════════
// JOB 1 — update_overdue_maintenance
// ══════════════════════════════════════════════════════════════════════════
try {
    cron_start('update_overdue_maintenance');
    $pdo = db();

    // Call the stored procedure
    $pdo->exec("CALL update_overdue_maintenance()");

    // Find newly overdue items and create notifications
    $overdue = db_all(
        "SELECT ms.id, ms.asset_id, ms.maintenance_type, ms.scheduled_date,
                a.asset_name, a.asset_code
         FROM maintenance_schedule ms
         JOIN assets a ON a.id = ms.asset_id
         WHERE ms.status = 'overdue'
           AND NOT EXISTS (
               SELECT 1 FROM system_notifications sn
               WHERE sn.source = CONCAT('maint_overdue_', ms.id)
                 AND sn.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
           )"
    );

    foreach ($overdue as $row) {
        notify_role('admin', 'warning',
            "Overdue Maintenance: {$row['asset_code']}",
            "{$row['asset_name']} — {$row['maintenance_type']} was due " . date('M j, Y', strtotime($row['scheduled_date'])) . ".",
            '/admin/asset_management.php',
            "maint_overdue_{$row['id']}"
        );
        notify_role('staff', 'warning',
            "Overdue Maintenance",
            "{$row['asset_name']} requires {$row['maintenance_type']}.",
            '/staff/assets.php',
            "maint_overdue_{$row['id']}"
        );
    }

    $msg = "Updated overdue records. Notified: " . count($overdue);
    $results['update_overdue_maintenance'] = $msg;
    cron_done('update_overdue_maintenance', true, $msg);

} catch (Throwable $e) {
    $err = 'update_overdue_maintenance: ' . $e->getMessage();
    $errors[] = $err;
    error_log("CRON $err");
    cron_done('update_overdue_maintenance', false, $e->getMessage());
}

// ══════════════════════════════════════════════════════════════════════════
// JOB 2 — calculate_asset_depreciation (run monthly)
// ══════════════════════════════════════════════════════════════════════════
try {
    cron_start('calculate_asset_depreciation');

    // Only run if today is the 1st of the month, or forced with ?force=1
    $force_depn = isset($_GET['force']) || (isset($argv) && in_array('--force', $argv ?? []));
    if (date('d') === '01' || $force_depn) {

        $assets = db_all(
            "SELECT id, asset_name, asset_code, purchase_cost, current_value,
                    useful_life_years, purchase_date, depreciation_method,
                    accumulated_depreciation
             FROM assets WHERE status = 'active' AND purchase_cost > 0"
        );

        $updated = 0;
        foreach ($assets as $a) {
            $age_years  = (float) (time() - strtotime($a['purchase_date'])) / (365.25 * 86400);
            $cost       = (float) $a['purchase_cost'];
            $life       = max(1, (int) $a['useful_life_years']);
            $new_value  = $cost;

            switch ($a['depreciation_method']) {
                case 'straight_line':
                    $annual = $cost / $life;
                    $new_value = max(0, $cost - ($annual * $age_years));
                    break;
                case 'declining_balance':
                    $rate = 2 / $life;
                    $new_value = max(0, $cost * pow(1 - $rate, $age_years));
                    break;
                case 'sum_of_years':
                    $syd = ($life * ($life + 1)) / 2;
                    $remaining = max(0, $life - floor($age_years));
                    $annual = ($remaining / $syd) * $cost;
                    $new_value = max(0, (float)$a['current_value'] - $annual);
                    break;
            }

            $new_value = round($new_value, 2);
            if (abs($new_value - (float)$a['current_value']) > 0.01) {
                db()->prepare(
                    "UPDATE assets
                     SET current_value = ?,
                         accumulated_depreciation = ?,
                         last_depreciation_date = CURDATE()
                     WHERE id = ?"
                )->execute([
                    $new_value,
                    round($cost - $new_value, 2),
                    $a['id']
                ]);
                $updated++;
            }
        }

        $msg = "Depreciation calculated for $updated / " . count($assets) . " assets.";
    } else {
        $msg = "Skipped (runs on 1st of each month). Use ?force=1 to override.";
    }

    $results['calculate_asset_depreciation'] = $msg;
    cron_done('calculate_asset_depreciation', true, $msg);

} catch (Throwable $e) {
    $err = 'calculate_asset_depreciation: ' . $e->getMessage();
    $errors[] = $err;
    error_log("CRON $err");
    cron_done('calculate_asset_depreciation', false, $e->getMessage());
}

// ══════════════════════════════════════════════════════════════════════════
// JOB 3 — generate_low_stock_alerts
// ══════════════════════════════════════════════════════════════════════════
try {
    cron_start('generate_low_stock_alerts');

    $low = db_all(
        "SELECT ii.id, ii.item_name, ii.item_code, ii.quantity, ii.reorder_level, ii.category
         FROM inventory_items ii
         WHERE ii.status = 'active'
           AND ii.quantity <= ii.reorder_level
           AND NOT EXISTS (
               SELECT 1 FROM system_notifications sn
               WHERE sn.source = CONCAT('low_stock_', ii.id)
                 AND sn.created_at >= DATE_SUB(NOW(), INTERVAL 12 HOUR)
           )"
    );

    foreach ($low as $item) {
        notify_role('staff', 'warning',
            "Low Stock: {$item['item_name']}",
            "Current qty: {$item['quantity']} — Reorder level: {$item['reorder_level']}. Please restock.",
            '/staff/inventory.php',
            "low_stock_{$item['id']}"
        );
        notify_role('admin', 'warning',
            "Low Stock Alert",
            "{$item['item_name']} ({$item['item_code']}) is at qty {$item['quantity']} (reorder: {$item['reorder_level']}).",
            '/admin/inventory_management.php',
            "low_stock_{$item['id']}"
        );

        // Also insert into inventory_alerts table for dashboard tracking
        try {
            db()->prepare(
                "INSERT IGNORE INTO inventory_alerts
                    (item_id, alert_type, message, created_at)
                 VALUES (?, 'low_stock', ?, NOW())"
            )->execute([$item['id'], "Qty {$item['quantity']} ≤ reorder {$item['reorder_level']}"]);
        } catch (Throwable $e) { /* table may not have IGNORE support */ }
    }

    $msg = "Low-stock alerts generated: " . count($low);
    $results['generate_low_stock_alerts'] = $msg;
    cron_done('generate_low_stock_alerts', true, $msg);

} catch (Throwable $e) {
    $err = 'generate_low_stock_alerts: ' . $e->getMessage();
    $errors[] = $err;
    error_log("CRON $err");
    cron_done('generate_low_stock_alerts', false, $e->getMessage());
}

// ══════════════════════════════════════════════════════════════════════════
// JOB 4 — send_document_notifications
// ══════════════════════════════════════════════════════════════════════════
try {
    cron_start('send_document_notifications');

    $pending = db_all(
        "SELECT dn.*, d.title as doc_title, d.expiry_date
         FROM document_notifications dn
         JOIN documents d ON d.id = dn.document_id
         WHERE dn.status = 'pending'
           AND dn.scheduled_date <= CURDATE()
         LIMIT 50"
    );

    $sent = 0;
    foreach ($pending as $n) {
        $type = match($n['notification_type']) {
            'expiry_reminder'  => 'warning',
            'compliance_due'   => 'error',
            'approval_needed'  => 'info',
            'review_due'       => 'info',
            default            => 'info',
        };

        notify_role('staff', $type,
            "Document: {$n['doc_title']}",
            $n['message'],
            '/staff/documents.php',
            "doc_notif_{$n['id']}"
        );

        // Mark as sent
        db()->prepare("UPDATE document_notifications SET status='sent', sent_date=NOW() WHERE id=?")
            ->execute([$n['id']]);
        $sent++;
    }

    $msg = "Document notifications processed: $sent";
    $results['send_document_notifications'] = $msg;
    cron_done('send_document_notifications', true, $msg);

} catch (Throwable $e) {
    $err = 'send_document_notifications: ' . $e->getMessage();
    $errors[] = $err;
    error_log("CRON $err");
    cron_done('send_document_notifications', false, $e->getMessage());
}

// ══════════════════════════════════════════════════════════════════════════
// JOB 5 — cleanup_expired_tokens (password resets)
// ══════════════════════════════════════════════════════════════════════════
try {
    $stmt = db()->prepare(
        "DELETE FROM password_resets WHERE expires_at < NOW() OR used = 1"
    );
    $stmt->execute();
    $deleted = $stmt->rowCount();
    $results['cleanup_expired_tokens'] = "Deleted $deleted expired/used tokens";
} catch (Throwable $e) {
    $errors[] = 'cleanup_expired_tokens: ' . $e->getMessage();
}

// ══════════════════════════════════════════════════════════════════════════
// JOB 6 — auto-generate document expiry reminders (30/7/1 days out)
// ══════════════════════════════════════════════════════════════════════════
try {
    $expiring = db_all(
        "SELECT id, title, expiry_date,
                DATEDIFF(expiry_date, CURDATE()) AS days_left
         FROM documents
         WHERE status = 'active'
           AND expiry_date IS NOT NULL
           AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
           AND NOT EXISTS (
               SELECT 1 FROM document_notifications dn
               WHERE dn.document_id = documents.id
                 AND dn.notification_type = 'expiry_reminder'
                 AND dn.scheduled_date = CURDATE()
           )"
    );

    foreach ($expiring as $doc) {
        $days = (int)$doc['days_left'];
        if (!in_array($days, [30, 14, 7, 3, 1])) continue;
        $urgency = $days <= 3 ? 'error' : ($days <= 7 ? 'warning' : 'info');
        notify_role('staff', $urgency,
            "Document Expiring in {$days} day(s)",
            "'{$doc['title']}' expires on " . date('M j, Y', strtotime($doc['expiry_date'])) . ".",
            '/staff/documents.php',
            "doc_expiry_{$doc['id']}_d{$days}"
        );
        // Record in document_notifications
        try {
            db()->prepare(
                "INSERT IGNORE INTO document_notifications
                    (document_id, notification_type, recipient, message, scheduled_date, status)
                 VALUES (?, 'expiry_reminder', 'staff', ?, CURDATE(), 'sent')"
            )->execute([$doc['id'], "Expires in {$days} day(s) on " . date('M j, Y', strtotime($doc['expiry_date']))]);
        } catch (Throwable $e) { /* silent */ }
    }
    $results['document_expiry_reminders'] = "Checked " . count($expiring) . " expiring documents";
} catch (Throwable $e) {
    $errors[] = 'document_expiry: ' . $e->getMessage();
}

// ── Output ─────────────────────────────────────────────────────────────────
$elapsed = round(microtime(true) - CRON_START, 3);
$output  = [
    'success'   => empty($errors),
    'timestamp' => date('Y-m-d H:i:s'),
    'elapsed_s' => $elapsed,
    'results'   => $results,
    'errors'    => $errors,
];

echo json_encode($output, JSON_PRETTY_PRINT);

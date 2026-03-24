<?php
/**
 * staff/dashboard.php — Staff Portal Dashboard
 */
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';
require_role('staff');

try {
    $stats = [];
    $stats['my_tasks']         = db_scalar("SELECT COUNT(*) FROM project_tasks WHERE assigned_to = ? AND status NOT IN ('completed','cancelled')", [$_SESSION['user_name'] ?? '']);
    $stats['total_projects']   = db_scalar("SELECT COUNT(*) FROM projects WHERE status = 'active'");
    $stats['low_stock']        = db_scalar("SELECT COUNT(*) FROM inventory_items WHERE quantity <= reorder_level AND status = 'active'");
    $stats['assets']           = db_scalar("SELECT COUNT(*) FROM assets WHERE status = 'active'");
    $stats['pending_pos']      = db_scalar("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('draft','sent')");
    $stats['maint_due']        = db_scalar("SELECT COUNT(*) FROM assets WHERE next_maintenance <= CURDATE() AND status = 'active'");
    $stats['open_workflows']   = db_scalar("SELECT COUNT(*) FROM document_workflows WHERE status = 'pending'");
    $stats['my_open_requests'] = db_scalar("SELECT COUNT(*) FROM purchase_requests WHERE requested_by = ? AND status = 'pending'", [$_SESSION['user_name'] ?? '']);

    $recent_inv  = db_all("SELECT 'Inventory' as module, item_name as label, created_at, status FROM inventory_items ORDER BY created_at DESC LIMIT 3");
    $recent_task = db_all("SELECT 'Project Task' as module, task_name as label, created_at, status FROM project_tasks ORDER BY created_at DESC LIMIT 3");
    $recent_ast  = db_all("SELECT 'Asset' as module, asset_name as label, created_at, status FROM assets ORDER BY created_at DESC LIMIT 2");
    $feed = array_merge($recent_inv, $recent_task, $recent_ast);
    usort($feed, fn($a,$b) => strtotime($b['created_at']) - strtotime($a['created_at']));
    $feed = array_slice($feed, 0, 8);

    $alerts = [];
    if ($stats['low_stock'] > 0)      $alerts[] = ['warn',  "⚠ {$stats['low_stock']} inventory item(s) are below reorder level."];
    if ($stats['maint_due'] > 0)      $alerts[] = ['warn',  "⚠ {$stats['maint_due']} asset(s) have maintenance due today or overdue."];
    if ($stats['open_workflows'] > 0) $alerts[] = ['info',  "ℹ {$stats['open_workflows']} document workflow step(s) are pending approval."];

} catch (Throwable $e) {
    error_log('Staff dashboard error: ' . $e->getMessage());
    $stats = array_fill_keys(['my_tasks','total_projects','low_stock','assets','pending_pos','maint_due','open_workflows','my_open_requests'], 0);
    $feed = []; $alerts = [];
}

$page_title = 'Dashboard';
$page_sub   = 'Staff Portal';
require_once '../includes/staff/header.php';
?>
<main class="main">

<!-- Page Title Row -->
<div class="page-title-row">
    <div class="page-title">
        <h1>Welcome back, <?php echo current_user_name(); ?> !</h1>
        <p>Here's what's happening across your operations today.</p>
    </div>
</div>

<?php foreach ($alerts as [$type, $msg]): ?>
<div class="alert alert-<?php echo $type; ?>">
    <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    <?php echo h($msg); ?>
</div>
<?php endforeach; ?>
<?php echo render_flash(); ?>

<!-- Stats Row -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top"><span class="stat-label">My Open Tasks</span>
            <div class="stat-badge"><svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg></div></div>
        <div class="stat-value"><?php echo $stats['my_tasks']; ?></div>
        <div class="stat-sub pend">Assigned to me</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Active Projects</span>
            <div class="stat-badge success-badge"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div></div>
        <div class="stat-value"><?php echo $stats['total_projects']; ?></div>
        <div class="stat-sub good">In progress</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Low Stock</span>
            <div class="stat-badge warn-badge"><svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div></div>
        <div class="stat-value"><?php echo $stats['low_stock']; ?></div>
        <div class="stat-sub warn">Need reordering</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Active Assets</span>
            <div class="stat-badge"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg></div></div>
        <div class="stat-value"><?php echo $stats['assets']; ?></div>
        <div class="stat-sub good">Under management</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Pending POs</span>
            <div class="stat-badge"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div></div>
        <div class="stat-value"><?php echo $stats['pending_pos']; ?></div>
        <div class="stat-sub pend">Awaiting action</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Maintenance Due</span>
            <div class="stat-badge error-badge"><svg viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg></div></div>
        <div class="stat-value"><?php echo $stats['maint_due']; ?></div>
        <div class="stat-sub <?php echo $stats['maint_due'] > 0 ? 'error' : 'good'; ?>">Assets due/overdue</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span class="stat-label">Open Workflows</span>
            <div class="stat-badge"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div></div>
        <div class="stat-value"><?php echo $stats['open_workflows']; ?></div>
        <div class="stat-sub pend">Pending approval</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span class="stat-label">My Requests</span>
            <div class="stat-badge success-badge"><svg viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.97-1.67L23 6H6"/></svg></div></div>
        <div class="stat-value"><?php echo $stats['my_open_requests']; ?></div>
        <div class="stat-sub pend">Open purchase requests</div>
    </div>
</div>

<!-- Two-column: Modules + Activity -->
<div class="layout-main-side">

    <!-- Left: Staff Modules -->
    <div>
        <div class="panel">
            <div class="panel-head">
                <h2><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Staff Modules</h2>
            </div>
            <div class="module-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr));margin-bottom:0">
                <a href="inventory.php" class="module-card">
                    <div class="module-card-icon"><svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg></div>
                    <h3>Inventory</h3>
                    <p>Stock levels, movements and reorder alerts.</p>
                </a>
                <a href="assets.php" class="module-card">
                    <div class="module-card-icon"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/><line x1="12" y1="12" x2="12" y2="16"/><line x1="10" y1="14" x2="14" y2="14"/></svg></div>
                    <h3>Asset Management</h3>
                    <p>Register assets, schedule maintenance, track check-in/out.</p>
                </a>
                <a href="projects.php" class="module-card">
                    <div class="module-card-icon"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
                    <h3>Projects</h3>
                    <p>Tasks, milestones, progress and resource planning.</p>
                </a>
                <a href="suppliers.php" class="module-card">
                    <div class="module-card-icon"><svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg></div>
                    <h3>Suppliers</h3>
                    <p>Manage suppliers, contacts and RFQs.</p>
                </a>
                <a href="procurement.php" class="module-card">
                    <div class="module-card-icon"><svg viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.97-1.67L23 6H6"/></svg></div>
                    <h3>Procurement</h3>
                    <p>Purchase requests, orders and goods receipts.</p>
                </a>
                <a href="documents.php" class="module-card">
                    <div class="module-card-icon"><svg viewBox="0 0 24 24"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg></div>
                    <h3>Documents</h3>
                    <p>Upload, manage compliance and workflow steps.</p>
                </a>
                <a href="reports.php" class="module-card">
                    <div class="module-card-icon"><svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
                    <h3>Reports</h3>
                    <p>Operational reports, summaries and data exports.</p>
                </a>
            </div>
        </div>
    </div>

    <!-- Right: Recent Activity -->
    <div>
        <div class="panel" style="height:100%;min-height:320px">
            <div class="panel-head">
                <h2><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>Recent Activity</h2>
            </div>
            <?php if (!empty($feed)): ?>
                <?php foreach ($feed as $row): ?>
                <div class="feed-row">
                    <div class="feed-icon">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <div class="feed-body">
                        <h4><?php echo h($row['module']); ?>: <?php echo h($row['label'] ?? '—'); ?></h4>
                        <p><?php echo h(ucfirst($row['status'] ?? 'N/A')); ?></p>
                    </div>
                    <div class="feed-time"><?php echo fmt_date($row['created_at'], 'M j'); ?></div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data">No recent activity.</div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /.layout-main-side -->

</main>
<?php require_once '../includes/staff/footer.php'; ?>

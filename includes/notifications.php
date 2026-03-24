<?php
/**
 * includes/notifications.php
 * In-app notification system for BRIGHTPATH ERP.
 *
 * Usage:
 *   notify_user($user_id, 'info', 'Title', 'Message', '/link');
 *   notify_role('admin', 'warning', 'Low Stock', '3 items below reorder level', '/staff/inventory.php');
 *   notify_all('success', 'System', 'Maintenance complete.');
 *   $count = unread_notification_count();      // for current user
 *   $notifs = get_notifications(10);           // latest N for current user
 *   mark_notifications_read($ids);
 */

if (!function_exists('notify_user')) {

    /**
     * Send an in-app notification to a specific user.
     */
    function notify_user(
        int    $user_id,
        string $type,           // info | warning | error | success
        string $title,
        string $message,
        string $link   = '',
        string $source = ''
    ): void {
        _insert_notification($user_id, null, $type, $title, $message, $link, $source);
    }

    /**
     * Send an in-app notification to all users with a given role.
     */
    function notify_role(
        string $role,
        string $type,
        string $title,
        string $message,
        string $link   = '',
        string $source = ''
    ): void {
        _insert_notification(null, $role, $type, $title, $message, $link, $source);
    }

    /**
     * Broadcast notification to all users.
     */
    function notify_all(
        string $type,
        string $title,
        string $message,
        string $link   = '',
        string $source = ''
    ): void {
        _insert_notification(null, '*', $type, $title, $message, $link, $source);
    }

    /**
     * Internal insert — never call directly.
     */
    function _insert_notification(
        ?int    $user_id,
        ?string $role_target,
        string  $type,
        string  $title,
        string  $message,
        string  $link,
        string  $source
    ): void {
        try {
            if (!function_exists('db')) require_once dirname(__DIR__) . '/includes/db.php';
            db()->prepare(
                "INSERT INTO system_notifications
                    (user_id, role_target, type, title, message, link, source)
                 VALUES (?,?,?,?,?,?,?)"
            )->execute([$user_id, $role_target, $type, $title, $message, $link ?: null, $source ?: null]);
        } catch (Throwable $e) {
            error_log('notify failed: ' . $e->getMessage());
        }
    }

    /**
     * Count unread notifications for the current logged-in user.
     * Matches: user_id = me  OR  role_target = my_role  OR  role_target = '*'
     */
    function unread_notification_count(): int {
        try {
            if (!function_exists('db')) require_once dirname(__DIR__) . '/includes/db.php';
            $uid  = $_SESSION['user_id']   ?? 0;
            $role = $_SESSION['user_role'] ?? '';
            return (int) db_scalar(
                "SELECT COUNT(*) FROM system_notifications
                 WHERE is_read = 0
                   AND (user_id = ? OR role_target = ? OR role_target = '*')",
                [$uid, $role]
            );
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Fetch latest N notifications for the current user (newest first).
     */
    function get_notifications(int $limit = 20): array {
        try {
            if (!function_exists('db')) require_once dirname(__DIR__) . '/includes/db.php';
            $uid  = $_SESSION['user_id']   ?? 0;
            $role = $_SESSION['user_role'] ?? '';
            return db_all(
                "SELECT * FROM system_notifications
                 WHERE user_id = ? OR role_target = ? OR role_target = '*'
                 ORDER BY created_at DESC LIMIT ?",
                [$uid, $role, $limit]
            );
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Mark specific notification IDs as read for the current user.
     * @param int[] $ids
     */
    function mark_notifications_read(array $ids): void {
        if (empty($ids)) return;
        try {
            if (!function_exists('db')) require_once dirname(__DIR__) . '/includes/db.php';
            $ph = implode(',', array_fill(0, count($ids), '?'));
            db()->prepare("UPDATE system_notifications SET is_read = 1 WHERE id IN ($ph)")
                 ->execute($ids);
        } catch (Throwable $e) {
            error_log('mark_read failed: ' . $e->getMessage());
        }
    }

    /**
     * Mark ALL notifications as read for the current user.
     */
    function mark_all_notifications_read(): void {
        try {
            if (!function_exists('db')) require_once dirname(__DIR__) . '/includes/db.php';
            $uid  = $_SESSION['user_id']   ?? 0;
            $role = $_SESSION['user_role'] ?? '';
            db()->prepare(
                "UPDATE system_notifications SET is_read = 1
                 WHERE is_read = 0
                   AND (user_id = ? OR role_target = ? OR role_target = '*')"
            )->execute([$uid, $role]);
        } catch (Throwable $e) {
            error_log('mark_all_read failed: ' . $e->getMessage());
        }
    }

    /**
     * Render the notification bell widget HTML.
     * Inject this inside .header-right in any header include.
     */
    function render_notification_bell(): string {
        $count   = unread_notification_count();
        $notifs  = get_notifications(10);
        $badge   = $count > 0
            ? "<span class=\"notif-badge\">" . ($count > 99 ? '99+' : $count) . "</span>"
            : '';

        $items = '';
        if (empty($notifs)) {
            $items = '<div class="notif-empty">No notifications yet</div>';
        } else {
            foreach ($notifs as $n) {
                $dot   = $n['is_read'] ? '' : '<span class="notif-dot"></span>';
                $icon  = match($n['type']) {
                    'warning' => '#f59e0b',
                    'error'   => '#ef4444',
                    'success' => '#22c55e',
                    default   => '#3d7fff',
                };
                $link  = $n['link'] ? "href=\"" . htmlspecialchars($n['link'], ENT_QUOTES) . "\"" : "href=\"#\"";
                $ago   = function_exists('time_ago') ? time_ago($n['created_at']) : date('M j', strtotime($n['created_at']));
                $items .= "<a $link class=\"notif-item" . ($n['is_read'] ? '' : ' notif-unread') . "\" data-id=\"{$n['id']}\">"
                        . "<span class=\"notif-icon\" style=\"background:{$icon}20;color:{$icon}\"><svg viewBox=\"0 0 24 24\" width=\"13\" height=\"13\" stroke=\"currentColor\" fill=\"none\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9\"/><path d=\"M13.73 21a2 2 0 01-3.46 0\"/></svg></span>"
                        . "<div class=\"notif-content\"><div class=\"notif-title\">" . htmlspecialchars($n['title'], ENT_QUOTES) . "$dot</div>"
                        . "<div class=\"notif-msg\">" . htmlspecialchars(mb_substr($n['message'], 0, 80), ENT_QUOTES) . (mb_strlen($n['message']) > 80 ? '…' : '') . "</div>"
                        . "<div class=\"notif-time\">$ago</div></div></a>";
            }
        }

        $markAll = $count > 0
            ? "<button class=\"notif-mark-all\" onclick=\"notifMarkAll()\">Mark all read</button>"
            : '';

        $apiPrefix = (($_SESSION['user_role'] ?? 'staff') === 'admin') ? '../' : '';

        return <<<HTML
<div class="notif-wrap" id="notifWrap">
    <button class="notif-bell" id="notifBtn" onclick="toggleNotif()" aria-label="Notifications ($count unread)">
        <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
        $badge
    </button>
    <div class="notif-panel" id="notifPanel">
        <div class="notif-head"><span>Notifications</span>$markAll</div>
        <div class="notif-list">$items</div>
    </div>
</div>
<style>
.notif-wrap{position:relative;}
.notif-bell{position:relative;background:none;border:1.5px solid var(--border,#dde3ef);border-radius:9px;padding:.45rem .55rem;cursor:pointer;display:flex;align-items:center;transition:border-color .2s;color:var(--muted,#6b7a99);}
.notif-bell:hover,.notif-bell.active{border-color:var(--accent,#3d7fff);color:var(--accent,#3d7fff);}
.notif-badge{position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;border-radius:99px;font-size:.6rem;font-weight:700;min-width:16px;height:16px;display:flex;align-items:center;justify-content:center;padding:0 3px;line-height:1;border:2px solid #fff;}
.notif-panel{position:absolute;right:0;top:calc(100% + 8px);width:340px;background:#fff;border:1.5px solid var(--border,#dde3ef);border-radius:12px;box-shadow:0 8px 32px rgba(15,31,61,.14);z-index:600;display:none;overflow:hidden;}
.notif-panel.open{display:block;}
.notif-head{display:flex;justify-content:space-between;align-items:center;padding:.75rem 1rem;border-bottom:1px solid var(--border,#dde3ef);font-size:.8rem;font-weight:600;color:var(--navy,#0f1f3d);}
.notif-mark-all{background:none;border:none;cursor:pointer;font-size:.73rem;color:var(--accent,#3d7fff);font-family:inherit;padding:0;}
.notif-mark-all:hover{text-decoration:underline;}
.notif-list{max-height:360px;overflow-y:auto;}
.notif-item{display:flex;gap:10px;padding:.75rem 1rem;text-decoration:none;color:inherit;transition:background .15s;border-bottom:1px solid #f1f5f9;}
.notif-item:last-child{border-bottom:none;}
.notif-item:hover{background:#f8faff;}
.notif-unread{background:#f0f6ff;}
.notif-icon{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:2px;}
.notif-content{flex:1;min-width:0;}
.notif-title{font-size:.8rem;font-weight:600;color:var(--navy,#0f1f3d);display:flex;align-items:center;gap:6px;margin-bottom:.2rem;}
.notif-dot{width:6px;height:6px;border-radius:50%;background:var(--accent,#3d7fff);flex-shrink:0;}
.notif-msg{font-size:.75rem;color:var(--muted,#6b7a99);line-height:1.4;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.notif-time{font-size:.7rem;color:#aab1c5;margin-top:.2rem;}
.notif-empty{padding:2rem 1rem;text-align:center;font-size:.82rem;color:var(--muted,#6b7a99);}
</style>
<script>
function toggleNotif(){
    var p=document.getElementById('notifPanel'),b=document.getElementById('notifBtn');
    var open=p.classList.toggle('open');
    b.classList.toggle('active',open);
    if(open) document.addEventListener('click',notifClickaway);
    else document.removeEventListener('click',notifClickaway);
}
function notifClickaway(e){
    var w=document.getElementById('notifWrap');
    if(w&&!w.contains(e.target)){document.getElementById('notifPanel').classList.remove('open');document.getElementById('notifBtn').classList.remove('active');document.removeEventListener('click',notifClickaway);}
}
function notifMarkAll(){
    fetch('{$apiPrefix}api/notifications.php?action=mark_all',{method:'POST'})
        .then(function(){location.reload();});
}
// Mark individual as read on click
document.querySelectorAll('.notif-item[data-id]').forEach(function(el){
    el.addEventListener('click',function(){
        fetch('{$apiPrefix}api/notifications.php?action=mark_one&id='+this.dataset.id,{method:'POST'});
    });
});
</script>
HTML;
    }
}

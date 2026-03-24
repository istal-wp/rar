<?php
/**
 * includes/staff/header.php
 * Reusable staff page header / topbar + sidebar layout.
 */
$page_title = $page_title ?? 'Staff Portal';
$page_sub   = $page_sub   ?? 'Staff Portal';
$back_url   = $back_url   ?? '';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($page_title); ?> — BRIGHTPATH</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        /* ── DESIGN TOKENS ─────────────────────────────────────────── */
        :root {
            --navy:    #0f1f3d;
            --blue:    #1a3a6e;
            --accent:  #3d7fff;
            --steel:   #2c4a8a;
            --white:   #ffffff;
            --off:     #f4f6fb;
            --border:  #e2e8f0;
            --text:    #1a2540;
            --muted:   #6b7a99;
            --success: #15803d;
            --warn:    #b45309;
            --error:   #c53030;
            --sidebar-w: 240px;
            --topbar-h:  60px;
        }
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body {
            font-family:'DM Sans',sans-serif;
            background:var(--off);
            min-height:100vh;
            color:var(--text);
            display:flex;
            flex-direction:column;
        }

        /* ── TOPBAR ─────────────────────────────────────────────────── */
        .topbar {
            position:fixed; top:0; left:0; right:0; z-index:600;
            height:var(--topbar-h);
            background:#fff;
            border-bottom:1px solid var(--border);
            display:flex; align-items:center; justify-content:space-between;
            padding:0 1.5rem 0 calc(var(--sidebar-w) + 1.5rem);
            box-shadow:0 1px 6px rgba(15,31,61,.06);
        }
        .topbar-left { display:flex; align-items:center; gap:10px; }
        .topbar-title { font-size:.97rem; font-weight:600; color:var(--navy); }
        .topbar-sub   { font-size:.78rem; color:var(--muted); margin-left:6px; }
        .topbar-right { display:flex; align-items:center; gap:.75rem; }
        .btn-back {
            display:flex; align-items:center; gap:6px;
            padding:.38rem .85rem; background:none; border:1.5px solid var(--border);
            border-radius:8px; font-size:.8rem; font-weight:500;
            font-family:'DM Sans',sans-serif; color:var(--muted);
            cursor:pointer; text-decoration:none; transition:border-color .2s,color .2s;
        }
        .btn-back svg { width:13px; height:13px; stroke:currentColor; fill:none; stroke-width:2.2; stroke-linecap:round; stroke-linejoin:round; }
        .btn-back:hover { border-color:var(--accent); color:var(--accent); }

        /* Profile pill */
        .profile-wrap { position:relative; }
        .user-pill {
            display:flex; align-items:center; gap:8px;
            padding:.3rem .75rem .3rem .3rem;
            background:var(--off); border:1.5px solid var(--border); border-radius:99px;
            cursor:pointer; transition:border-color .2s,box-shadow .2s; user-select:none;
        }
        .user-pill:hover { border-color:var(--accent); box-shadow:0 2px 10px rgba(61,127,255,.12); }
        .user-avatar {
            width:28px; height:28px; border-radius:50%;
            background:linear-gradient(135deg,#0f1f3d,#2c4a8a);
            display:flex; align-items:center; justify-content:center;
            font-family:'DM Mono',monospace; font-size:.68rem; font-weight:600; color:#fff; flex-shrink:0;
        }
        .user-name   { font-size:.82rem; font-weight:500; color:#1a2540; }
        .pill-caret  { width:13px; height:13px; stroke:#6b7a99; fill:none; stroke-width:2.2; stroke-linecap:round; stroke-linejoin:round; transition:transform .2s; flex-shrink:0; }
        .profile-wrap.open .pill-caret { transform:rotate(180deg); }
        .profile-dropdown {
            display:none; position:absolute; top:calc(100% + 10px); right:0;
            width:275px; background:#fff; border:1px solid var(--border);
            border-radius:14px; box-shadow:0 12px 40px rgba(15,31,61,.18);
            z-index:700; overflow:hidden; animation:dropIn .18s ease;
        }
        .profile-wrap.open .profile-dropdown { display:block; }
        @keyframes dropIn { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
        .pd-head { padding:1.1rem 1.3rem .9rem; background:linear-gradient(135deg,#0f1f3d,#2c4a8a); display:flex; align-items:center; gap:11px; }
        .pd-avatar { width:42px; height:42px; border-radius:50%; background:rgba(255,255,255,.18); border:2px solid rgba(255,255,255,.3); display:flex; align-items:center; justify-content:center; font-family:'DM Mono',monospace; font-size:.88rem; font-weight:700; color:#fff; flex-shrink:0; }
        .pd-info-name  { font-size:.93rem; font-weight:600; color:#fff; }
        .pd-info-email { font-size:.73rem; color:rgba(255,255,255,.6); margin-top:1px; word-break:break-all; }
        .pd-body { padding:.65rem 1.3rem; }
        .pd-row { display:flex; align-items:center; gap:10px; padding:.48rem 0; border-bottom:1px solid #f4f6fb; font-size:.8rem; }
        .pd-row:last-child { border-bottom:none; }
        .pd-row svg { width:13px; height:13px; stroke:#6b7a99; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; flex-shrink:0; }
        .pd-row-label { color:#6b7a99; min-width:55px; }
        .pd-row-val   { color:#1a2540; font-weight:500; margin-left:auto; text-align:right; }
        .pd-role-badge { display:inline-block; padding:.16rem .5rem; border-radius:99px; font-size:.68rem; font-weight:600; text-transform:uppercase; letter-spacing:.04em; background:rgba(21,128,61,.1); color:#15803d; }
        .pd-foot   { padding:.65rem 1.3rem .9rem; border-top:1px solid var(--border); }
        .pd-logout {
            display:flex; align-items:center; justify-content:center; gap:7px;
            width:100%; padding:.55rem; border-radius:8px;
            background:rgba(197,48,48,.07); border:1.5px solid rgba(197,48,48,.2);
            color:#c53030; font-size:.82rem; font-weight:600; font-family:'DM Sans',sans-serif;
            cursor:pointer; text-decoration:none; transition:background .2s,border-color .2s;
        }
        .pd-logout svg { width:13px; height:13px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .pd-logout:hover { background:rgba(197,48,48,.14); border-color:#c53030; }

        /* ── SIDEBAR ────────────────────────────────────────────────── */
        .sidebar {
            position:fixed; top:0; left:0; bottom:0; z-index:650;
            width:var(--sidebar-w);
            background:#fff;
            border-right:1px solid var(--border);
            display:flex; flex-direction:column;
            overflow-y:auto;
            box-shadow:2px 0 12px rgba(15,31,61,.05);
        }
        .sidebar-brand {
            display:flex; align-items:center; gap:10px;
            padding:0 1.1rem;
            height:var(--topbar-h);
            border-bottom:1px solid var(--border);
            flex-shrink:0;
            text-decoration:none;
        }
        .sidebar-brand-mark {
            width:34px; height:34px; flex-shrink:0;
            background:linear-gradient(135deg,#0f1f3d,#2c4a8a);
            border-radius:8px; display:flex; align-items:center; justify-content:center;
        }
        .sidebar-brand-mark svg { width:18px; height:18px; stroke:rgba(255,255,255,.92); fill:none; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
        .sidebar-brand-text h1 { font-size:.92rem; font-weight:600; color:#0f1f3d; letter-spacing:.04em; }
        .sidebar-brand-text p  { font-size:.63rem; color:#6b7a99; letter-spacing:.08em; text-transform:uppercase; font-family:'DM Mono',monospace; }

        .sidebar-section { padding:.85rem 1rem .3rem; }
        .sidebar-section-label { font-size:.65rem; font-weight:600; color:#a0aec0; text-transform:uppercase; letter-spacing:.1em; padding:0 .4rem; margin-bottom:.4rem; }
        .nav-item {
            display:flex; align-items:center; gap:9px;
            padding:.58rem .85rem;
            border-radius:9px;
            font-size:.84rem; font-weight:500; color:var(--muted);
            text-decoration:none;
            transition:background .15s,color .15s;
            margin-bottom:2px;
        }
        .nav-item svg { width:16px; height:16px; stroke:currentColor; fill:none; stroke-width:1.9; stroke-linecap:round; stroke-linejoin:round; flex-shrink:0; }
        .nav-item:hover { background:#f0f4ff; color:var(--accent); }
        .nav-item.active { background:linear-gradient(135deg,rgba(61,127,255,.12),rgba(61,127,255,.06)); color:var(--accent); font-weight:600; }
        .nav-item.active svg { stroke:var(--accent); }

        .sidebar-footer {
            margin-top:auto;
            padding:.85rem 1rem 1rem;
            border-top:1px solid var(--border);
            flex-shrink:0;
        }
        .nav-item-danger { color:#c53030 !important; }
        .nav-item-danger:hover { background:rgba(197,48,48,.07) !important; color:#c53030 !important; }

        /* ── PAGE WRAPPER ───────────────────────────────────────────── */
        .page-wrapper {
            margin-left:var(--sidebar-w);
            padding-top:var(--topbar-h);
            min-height:100vh;
            display:flex;
            flex-direction:column;
        }
        .main {
            flex:1;
            max-width:1440px;
            width:100%;
            margin:0 auto;
            padding:1.75rem 1.75rem 3rem;
        }

        /* ── PAGE TITLE ─────────────────────────────────────────────── */
        .page-title { margin-bottom:1.5rem; }
        .page-title h1 { font-size:1.5rem; font-weight:600; color:var(--navy); margin-bottom:.2rem; }
        .page-title p  { font-size:.86rem; color:var(--muted); }
        .page-title-row {
            display:flex; justify-content:space-between; align-items:flex-start;
            margin-bottom:1.5rem; gap:1rem; flex-wrap:wrap;
        }
        .page-title-row .page-title { margin-bottom:0; }
        .page-title-actions { display:flex; gap:.6rem; align-items:center; flex-wrap:wrap; }

        /* ── ALERTS ─────────────────────────────────────────────────── */
        .alert { display:flex; align-items:center; gap:10px; padding:.82rem 1.1rem; border-radius:10px; margin-bottom:1.25rem; font-size:.85rem; }
        .alert svg { width:15px; height:15px; stroke:currentColor; flex-shrink:0; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .alert-success { background:#f0fdf4; border:1px solid #86efac; color:#15803d; }
        .alert-error   { background:#fef2f2; border:1px solid #fca5a5; color:#c53030; }
        .alert-warn    { background:#fffbeb; border:1px solid #fde68a; color:#b45309; }
        .alert-info    { background:#eff6ff; border:1px solid #93c5fd; color:#2563eb; }

        /* ── STATS GRID ─────────────────────────────────────────────── */
        .stats-grid {
            display:grid;
            grid-template-columns:repeat(auto-fill,minmax(185px,1fr));
            gap:.85rem;
            margin-bottom:1.5rem;
        }
        .stat-card {
            background:#fff; border:1px solid var(--border); border-radius:12px;
            padding:1.15rem 1.3rem;
            transition:box-shadow .2s,transform .15s;
            position:relative; overflow:hidden;
        }
        .stat-card:hover { box-shadow:0 4px 20px rgba(15,31,61,.09); transform:translateY(-2px); }
        .stat-top { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:.7rem; }
        .stat-label { font-size:.74rem; font-weight:500; color:var(--muted); text-transform:uppercase; letter-spacing:.07em; }
        .stat-badge {
            width:34px; height:34px; background:rgba(61,127,255,.09);
            border-radius:8px; display:flex; align-items:center; justify-content:center; flex-shrink:0;
        }
        .stat-badge svg { width:16px; height:16px; stroke:var(--accent); fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .stat-badge.success-badge { background:rgba(21,128,61,.09); }
        .stat-badge.success-badge svg, .stat-badge.success-badge text { stroke:var(--success); fill:var(--success); }
        .stat-badge.warn-badge    { background:rgba(180,83,9,.09); }
        .stat-badge.warn-badge    svg { stroke:var(--warn); }
        .stat-badge.error-badge   { background:rgba(197,48,48,.09); }
        .stat-badge.error-badge   svg { stroke:var(--error); }
        .stat-value { font-size:1.95rem; font-weight:600; color:var(--navy); line-height:1; margin-bottom:.35rem; }
        .stat-sub { display:flex; align-items:center; gap:5px; font-size:.75rem; color:var(--muted); }
        .stat-sub svg { width:11px; height:11px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .stat-sub.warn  { color:var(--warn); }
        .stat-sub.good  { color:var(--success); }
        .stat-sub.pend  { color:#6366f1; }
        .stat-sub.bad, .stat-sub.error { color:var(--error); }

        /* ── TWO-COL LAYOUT ─────────────────────────────────────────── */
        .layout-cols {
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:1rem;
            margin-bottom:1rem;
        }
        .layout-cols-3 {
            display:grid;
            grid-template-columns:1fr 1fr 1fr;
            gap:1rem;
            margin-bottom:1rem;
        }
        .layout-main-side {
            display:grid;
            grid-template-columns:1fr 340px;
            gap:1rem;
            margin-bottom:1rem;
        }
        .layout-side-main {
            display:grid;
            grid-template-columns:340px 1fr;
            gap:1rem;
            margin-bottom:1rem;
        }
        .col-span-2 { grid-column:span 2; }

        /* ── PANEL / CARD ───────────────────────────────────────────── */
        .panel {
            background:#fff; border:1px solid var(--border);
            border-radius:12px; padding:1.35rem 1.5rem;
            margin-bottom:1rem;
        }
        .panel-head {
            display:flex; justify-content:space-between; align-items:center;
            margin-bottom:1.1rem; padding-bottom:.9rem; border-bottom:1px solid var(--border);
        }
        .panel-head h2 { font-size:.95rem; font-weight:600; color:var(--navy); display:flex; align-items:center; gap:8px; }
        .panel-head h2 svg { width:15px; height:15px; stroke:var(--accent); fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .panel-head a { font-size:.8rem; font-weight:500; color:var(--accent); text-decoration:none; }
        .panel-head a:hover { text-decoration:underline; }

        /* ── SECTION LABEL ──────────────────────────────────────────── */
        .section-label { font-size:.72rem; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.1em; margin-bottom:.8rem; }

        /* ── FORM CONTROLS ──────────────────────────────────────────── */
        .form-control {
            width:100%; padding:.58rem .85rem;
            border:1.5px solid var(--border); border-radius:8px;
            font-size:.85rem; font-family:'DM Sans',sans-serif;
            color:var(--text); background:#fff;
            transition:border-color .2s,box-shadow .2s; outline:none;
        }
        .form-control:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(61,127,255,.1); }
        select.form-control { cursor:pointer; }
        textarea.form-control { min-height:88px; resize:vertical; }
        .search-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(175px,1fr)); gap:.7rem; margin-bottom:1rem; }
        .field label { display:block; font-size:.78rem; font-weight:500; color:var(--text); margin-bottom:.35rem; }

        /* ── BUTTONS ────────────────────────────────────────────────── */
        .btn {
            display:inline-flex; align-items:center; gap:6px;
            padding:.58rem 1.05rem; border-radius:8px;
            font-size:.83rem; font-weight:500; font-family:'DM Sans',sans-serif;
            cursor:pointer; text-decoration:none; border:none;
            transition:all .18s; line-height:1.2;
        }
        .btn svg { width:13px; height:13px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .btn-primary { background:var(--navy); color:#fff; }
        .btn-primary:hover { background:var(--steel); box-shadow:0 3px 12px rgba(15,31,61,.25); }
        .btn-accent  { background:var(--accent); color:#fff; }
        .btn-accent:hover { background:#2563eb; box-shadow:0 3px 12px rgba(61,127,255,.3); }
        .btn-success { background:#15803d; color:#fff; }
        .btn-success:hover { background:#166534; }
        .btn-warning { background:#b45309; color:#fff; }
        .btn-warning:hover { background:#92400e; }
        .btn-danger  { background:#c53030; color:#fff; }
        .btn-danger:hover  { background:#9b1c1c; }
        .btn-outline { background:none; border:1.5px solid var(--border); color:var(--text); }
        .btn-outline:hover { border-color:var(--accent); color:var(--accent); background:#f0f4ff; }
        .btn-sm { padding:.35rem .7rem; font-size:.76rem; }
        .btn-row { display:flex; gap:.5rem; flex-wrap:wrap; }
        .controls-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:1.15rem; flex-wrap:wrap; gap:.75rem; }
        .controls-bar h2 { font-size:.98rem; font-weight:600; color:var(--navy); }

        /* ── BADGES ─────────────────────────────────────────────────── */
        .badge { display:inline-block; padding:.17rem .52rem; border-radius:99px; font-size:.7rem; font-weight:600; letter-spacing:.04em; }
        .badge-active, .status-active     { background:#dcfce7; color:#15803d; }
        .badge-inactive, .status-inactive { background:#f1f5f9; color:#6b7a99; }
        .badge-pending, .status-pending, .status-pending_approval { background:#ede9fe; color:#6366f1; }
        .badge-warn, .status-on_hold      { background:#fef3c7; color:#b45309; }
        .badge-error, .status-cancelled, .status-rejected, .status-expired { background:#fee2e2; color:#c53030; }
        .status-completed, .status-confirmed { background:#dcfce7; color:#15803d; }
        .status-draft      { background:#f1f5f9; color:#6b7a99; }
        .status-in_progress{ background:#dbeafe; color:#2563eb; }
        .badge-out, .status-low-stock     { background:#fef3c7; color:#b45309; }

        /* ── TABLE ──────────────────────────────────────────────────── */
        .data-table { width:100%; border-collapse:collapse; }
        .data-table th {
            padding:.7rem 1rem; text-align:left;
            font-size:.72rem; font-weight:600; color:var(--muted);
            text-transform:uppercase; letter-spacing:.06em;
            border-bottom:1px solid var(--border); background:#fafbfe; white-space:nowrap;
        }
        .data-table td {
            padding:.85rem 1rem; font-size:.84rem; color:var(--text);
            border-bottom:1px solid var(--off); vertical-align:middle;
        }
        .data-table tr:last-child td { border-bottom:none; }
        .data-table tr:hover td { background:#fafbfe; }
        .table-actions { display:flex; gap:.35rem; }
        .qa-btn {
            display:inline-flex; align-items:center; gap:5px;
            padding:.32rem .65rem; border-radius:7px;
            font-size:.76rem; font-weight:500; font-family:'DM Sans',sans-serif;
            border:none; cursor:pointer; text-decoration:none; transition:all .15s;
        }
        .qa-btn svg { width:12px; height:12px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .qa-blue  { background:#dbeafe; color:#2563eb; }
        .qa-blue:hover  { background:#2563eb; color:#fff; }
        .qa-green { background:#dcfce7; color:#15803d; }
        .qa-green:hover { background:#15803d; color:#fff; }
        .qa-teal  { background:#ccfbf1; color:#0d9488; }
        .qa-teal:hover  { background:#0d9488; color:#fff; }
        .qa-red   { background:#fee2e2; color:#c53030; }
        .qa-red:hover   { background:#c53030; color:#fff; }
        .qa-warn  { background:#fef3c7; color:#b45309; }
        .qa-warn:hover  { background:#b45309; color:#fff; }

        /* ── MODAL ──────────────────────────────────────────────────── */
        .modal { display:none; position:fixed; inset:0; background:rgba(15,31,61,.48); z-index:1000; align-items:center; justify-content:center; padding:1rem; backdrop-filter:blur(2px); }
        .modal.open { display:flex; }
        .modal-box { background:#fff; border-radius:14px; width:100%; max-width:580px; max-height:92vh; overflow-y:auto; box-shadow:0 24px 60px rgba(15,31,61,.22); animation:modalIn .2s ease; }
        @keyframes modalIn { from{opacity:0;transform:scale(.97)} to{opacity:1;transform:scale(1)} }
        .modal-head { display:flex; justify-content:space-between; align-items:center; padding:1.2rem 1.5rem; border-bottom:1px solid var(--border); }
        .modal-head h3 { font-size:1rem; font-weight:600; color:var(--navy); }
        .modal-close { background:none; border:none; font-size:1.4rem; cursor:pointer; color:var(--muted); line-height:1; padding:.2rem .4rem; border-radius:5px; }
        .modal-close:hover { color:var(--error); background:#fff0f0; }
        .modal-body { padding:1.5rem; }
        .form-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:.8rem; }
        .form-field { margin-bottom:.85rem; }
        .form-field label { display:block; font-size:.78rem; font-weight:500; color:var(--text); margin-bottom:.34rem; }
        .modal-footer { display:flex; gap:.7rem; justify-content:flex-end; margin-top:1.4rem; }
        .modal-lg { max-width:720px; }
        .modal-xl { max-width:900px; }

        /* ── FEED ROWS ──────────────────────────────────────────────── */
        .feed-row { display:flex; align-items:center; gap:11px; padding:.8rem 0; border-bottom:1px solid var(--off); }
        .feed-row:last-child { border-bottom:none; }
        .feed-icon { width:34px; height:34px; border-radius:8px; background:linear-gradient(135deg,var(--navy),var(--steel)); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .feed-icon svg { width:15px; height:15px; stroke:rgba(255,255,255,.9); fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .feed-body h4 { font-size:.85rem; font-weight:500; color:var(--text); margin-bottom:.12rem; }
        .feed-body p  { font-size:.76rem; color:var(--muted); }
        .feed-time { margin-left:auto; font-size:.72rem; color:var(--muted); font-family:'DM Mono',monospace; white-space:nowrap; }

        /* ── EMPTY / NO-DATA ────────────────────────────────────────── */
        .empty-state { text-align:center; padding:3rem 2rem; }
        .empty-state svg { width:46px; height:46px; stroke:var(--border); margin-bottom:.85rem; fill:none; stroke-width:1.5; stroke-linecap:round; stroke-linejoin:round; }
        .empty-state h3 { font-size:.92rem; color:var(--text); margin-bottom:.35rem; }
        .empty-state p  { font-size:.8rem; color:var(--muted); }
        .no-data { text-align:center; padding:1.75rem; color:var(--muted); font-size:.85rem; }

        /* ── MODULE CARD GRID ───────────────────────────────────────── */
        .module-grid {
            display:grid;
            grid-template-columns:repeat(auto-fill,minmax(260px,1fr));
            gap:.85rem;
            margin-bottom:1.5rem;
        }
        .module-card {
            display:block; background:#fff; border:1px solid var(--border);
            border-radius:12px; padding:1.15rem 1.3rem;
            text-decoration:none; color:inherit;
            transition:box-shadow .2s,transform .15s,border-color .2s;
        }
        .module-card:hover {
            box-shadow:0 6px 24px rgba(15,31,61,.1);
            transform:translateY(-2px);
            border-color:rgba(61,127,255,.3);
        }
        .module-card-icon {
            width:36px; height:36px;
            background:linear-gradient(135deg,#0f1f3d,#2c4a8a);
            border-radius:8px; display:flex; align-items:center; justify-content:center;
            margin-bottom:.9rem;
        }
        .module-card-icon svg { width:17px; height:17px; stroke:rgba(255,255,255,.92); fill:none; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
        .module-card h3 { font-size:.9rem; font-weight:600; color:var(--navy); margin-bottom:.3rem; }
        .module-card p  { font-size:.79rem; color:var(--muted); line-height:1.55; }

        /* ── PROGRESS BAR ───────────────────────────────────────────── */
        .progress-wrap { background:#f1f5f9; border-radius:99px; height:7px; overflow:hidden; }
        .progress-bar  { height:100%; border-radius:99px; background:linear-gradient(90deg,var(--accent),#60a5fa); transition:width .5s ease; }
        .progress-bar.success { background:linear-gradient(90deg,#15803d,#4ade80); }
        .progress-bar.warn    { background:linear-gradient(90deg,#b45309,#fbbf24); }
        .progress-bar.error   { background:linear-gradient(90deg,#c53030,#f87171); }

        /* ── PAGINATION ─────────────────────────────────────────────── */
        .pagination { display:flex; gap:.35rem; align-items:center; justify-content:center; padding:1.25rem 0 .5rem; flex-wrap:wrap; }
        .page-btn {
            display:inline-flex; align-items:center; justify-content:center;
            width:32px; height:32px; border-radius:7px;
            font-size:.8rem; font-weight:500; font-family:'DM Mono',monospace;
            border:1.5px solid var(--border); background:#fff; color:var(--muted);
            cursor:pointer; text-decoration:none; transition:all .15s;
        }
        .page-btn:hover { border-color:var(--accent); color:var(--accent); }
        .page-btn.active { background:var(--navy); color:#fff; border-color:var(--navy); }
        .page-btn.disabled { opacity:.4; cursor:not-allowed; pointer-events:none; }

        /* ── RESPONSIVE ─────────────────────────────────────────────── */
        @media(max-width:1100px){
            .layout-main-side, .layout-side-main { grid-template-columns:1fr; }
        }
        @media(max-width:900px){
            :root { --sidebar-w:0px; }
            .sidebar { transform:translateX(-240px); transition:transform .3s; width:240px; }
            .sidebar.open { transform:translateX(0); }
            .topbar { padding-left:1rem; }
            .main { padding:1.25rem 1rem 2rem; }
            .stats-grid { grid-template-columns:1fr 1fr; }
            .search-grid, .form-grid-2 { grid-template-columns:1fr; }
            .layout-cols, .layout-cols-3 { grid-template-columns:1fr; }
            .page-wrapper { margin-left:0; }
        }
        <?php echo $extra_css ?? ''; ?>
    </style>
</head>
<body>

<!-- ── SIDEBAR ──────────────────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <div class="sidebar-brand-mark">
            <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        </div>
        <div class="sidebar-brand-text">
            <h1>BRIGHTPATH</h1>
            <p>Staff Portal</p>
        </div>
    </a>

    <div class="sidebar-section">
        <div class="sidebar-section-label">Overview</div>
        <a href="dashboard.php" class="nav-item <?php echo $current_page==='dashboard.php'?'active':''; ?>">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
        </a>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-section-label">Operations</div>
        <a href="inventory.php" class="nav-item <?php echo $current_page==='inventory.php'?'active':''; ?>">
            <svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
            Inventory
        </a>
        <a href="assets.php" class="nav-item <?php echo in_array($current_page,['assets.php','check_in_out.php','alms.php'])?'active':''; ?>">
            <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/><line x1="12" y1="12" x2="12" y2="16"/><line x1="10" y1="14" x2="14" y2="14"/></svg>
            Assets
        </a>
        <a href="projects.php" class="nav-item <?php echo $current_page==='projects.php'?'active':''; ?>">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Projects
        </a>
        <a href="documents.php" class="nav-item <?php echo $current_page==='documents.php'?'active':''; ?>">
            <svg viewBox="0 0 24 24"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg>
            Documents
        </a>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-section-label">Procurement</div>
        <a href="suppliers.php" class="nav-item <?php echo in_array($current_page,['suppliers.php','supplier_management.php','vendor_evaluation.php'])?'active':''; ?>">
            <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            Suppliers
        </a>
        <a href="procurement.php" class="nav-item <?php echo in_array($current_page,['procurement.php','purchase_requests.php','purchase_orders.php','rfq_management.php'])?'active':''; ?>">
            <svg viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.97-1.67L23 6H6"/></svg>
            Procurement
        </a>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-section-label">Reports</div>
        <a href="reports.php" class="nav-item <?php echo in_array($current_page,['reports.php','procurement_reports.php','cost_analysis.php'])?'active':''; ?>">
            <svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            Reports
        </a>
    </div>

    <div class="sidebar-footer">
        <a href="logout.php" class="nav-item nav-item-danger">
            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Sign Out
        </a>
    </div>
</aside>

<!-- ── TOPBAR ────────────────────────────────────────────────────────── -->
<header class="topbar">
    <div class="topbar-left">
        <span class="topbar-title"><?php echo h($page_title); ?></span>
        <?php if ($page_sub && $page_sub !== 'Staff Portal'): ?>
        <span class="topbar-sub">/ <?php echo h($page_sub); ?></span>
        <?php endif; ?>
    </div>
    <div class="topbar-right">
        <?php if ($back_url): ?>
        <a href="<?php echo h($back_url); ?>" class="btn-back">
            <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            Dashboard
        </a>
        <?php endif; ?>

        <?php
        if (!function_exists('render_notification_bell')) {
            require_once dirname(__DIR__) . '/notifications.php';
        }
        echo render_notification_bell();
        ?>

        <div class="profile-wrap" id="profileWrap">
            <div class="user-pill">
                <div class="user-avatar"><?php echo current_user_initials(); ?></div>
                <span class="user-name"><?php echo current_user_name(); ?></span>
                <svg class="pill-caret" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div class="profile-dropdown">
                <div class="pd-head">
                    <div class="pd-avatar"><?php echo current_user_initials(); ?></div>
                    <div>
                        <div class="pd-info-name"><?php echo current_user_name(); ?></div>
                        <div class="pd-info-email"><?php echo current_user_email(); ?></div>
                    </div>
                </div>
                <div class="pd-body">
                    <div class="pd-row">
                        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span class="pd-row-label">Role</span>
                        <span class="pd-row-val"><span class="pd-role-badge"><?php echo current_user_role(); ?></span></span>
                    </div>
                    <div class="pd-row">
                        <svg viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 7l10 7 10-7"/></svg>
                        <span class="pd-row-label">Email</span>
                        <span class="pd-row-val" style="font-size:.73rem;word-break:break-all"><?php echo current_user_email(); ?></span>
                    </div>
                    <div class="pd-row">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span class="pd-row-label">Session</span>
                        <span class="pd-row-val" style="font-size:.72rem;font-family:'DM Mono',monospace"><?php echo date('M j, g:i A'); ?></span>
                    </div>
                </div>
                <div class="pd-foot">
                    <a href="logout.php" class="pd-logout">
                        <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Sign Out
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="page-wrapper">
<script>
(function(){
    var w=document.getElementById('profileWrap');
    if(!w)return;
    w.querySelector('.user-pill').addEventListener('click',function(e){e.stopPropagation();w.classList.toggle('open');});
    document.addEventListener('click',function(e){if(w&&!w.contains(e.target))w.classList.remove('open');});
    document.addEventListener('keydown',function(e){if(e.key==='Escape'&&w)w.classList.remove('open');});
})();
</script>

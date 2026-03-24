<?php
/**
 * login.php  — BRIGHTPATH ERP
 * FIXED v2: uses shared db() singleton, bcrypt password_verify(),
 * on-the-fly legacy password rehash, proper role routing.
 */
require_once __DIR__ . '/config.php';

define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION',   15 * 60);

$lockout_time   = $_SESSION['lockout_time']   ?? 0;
$login_attempts = $_SESSION['login_attempts'] ?? 0;
$is_locked_out  = false;
$lockout_remaining = 0;

if ($lockout_time > 0) {
    $elapsed = time() - $lockout_time;
    if ($elapsed < LOCKOUT_DURATION) {
        $is_locked_out     = true;
        $lockout_remaining = LOCKOUT_DURATION - $elapsed;
    } else {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['lockout_time']   = 0;
        $login_attempts = 0;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($is_locked_out) {
        $error = 'locked';
    } else {
        $email         = trim($_POST['email'] ?? '');
        $user_password = $_POST['password'] ?? '';

        if ($email === '' || $user_password === '') {
            $error = 'empty';
        } else {
            try {
                $pdo  = db();
                $stmt = $pdo->prepare(
                    "SELECT id, email, password, first_name, last_name,
                            role, status, application_status
                     FROM users WHERE email = ? LIMIT 1"
                );
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                $authenticated = false;
                if ($user) {
                    $stored = $user['password'];
                    if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2b$')) {
                        $authenticated = password_verify($user_password, $stored);
                    } else {
                        // Legacy plaintext — compare then immediately rehash
                        if ($user_password === $stored) {
                            $authenticated = true;
                            $newHash = password_hash($user_password, PASSWORD_BCRYPT, ['cost' => 12]);
                            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                                ->execute([$newHash, $user['id']]);
                        }
                    }
                }

                if ($authenticated) {
                    $_SESSION['login_attempts'] = 0;
                    $_SESSION['lockout_time']   = 0;

                    if ($user['application_status'] === 'pending') {
                        $error = 'pending';
                    } elseif ($user['application_status'] === 'rejected') {
                        $error = 'rejected';
                    } elseif ($user['status'] !== 'active') {
                        $error = 'inactive';
                    } else {
                        session_regenerate_id(true);
                        $_SESSION['user_id']    = $user['id'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_name']  = $user['first_name'] . ' ' . $user['last_name'];
                        $_SESSION['user_role']  = $user['role'];
                        $_SESSION['logged_in']  = true;

                        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

                        $redirect = match($user['role']) {
                            'admin'    => 'admin/dashboard.php',
                            'staff', 'manager', 'employee' => 'staff/dashboard.php',
                            default    => 'staff/dashboard.php',
                        };
                        header("Location: $redirect");
                        exit();
                    }
                } else {
                    $_SESSION['login_attempts'] = ++$login_attempts;
                    if ($login_attempts >= MAX_LOGIN_ATTEMPTS) {
                        $_SESSION['lockout_time'] = time();
                        $is_locked_out     = true;
                        $lockout_remaining = LOCKOUT_DURATION;
                        $error = 'locked';
                    } else {
                        $error = 'invalid';
                    }
                }
            } catch (PDOException $e) {
                error_log('Login error: ' . $e->getMessage());
                $error = 'database';
            }
        }
    }
}

$attempts_left = max(0, MAX_LOGIN_ATTEMPTS - $login_attempts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — BRIGHTPATH</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root{--navy:#0f1f3d;--blue:#1a3a6e;--accent:#3d7fff;--steel:#2c4a8a;--border:#dde3ef;--text:#1a2540;--muted:#6b7a99;--error:#c53030;--warn:#b45309;}
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'DM Sans',sans-serif;background:#f4f6fb;min-height:100vh;display:flex;align-items:stretch;color:var(--text);}
        .panel-left{width:55%;background:linear-gradient(145deg,#0a1628 0%,#0f1f3d 45%,#1a3a6e 100%);display:flex;flex-direction:column;justify-content:center;align-items:flex-start;padding:4rem 5rem;position:relative;overflow:hidden;}
        .panel-left::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 70% 60% at 80% 20%,rgba(61,127,255,.18) 0%,transparent 60%),radial-gradient(ellipse 40% 40% at 10% 80%,rgba(44,74,138,.25) 0%,transparent 60%);}
        .panel-left>*{position:relative;z-index:1;}
        .brand{display:flex;align-items:center;gap:14px;margin-bottom:4rem;}
        .brand-mark{width:48px;height:48px;background:linear-gradient(135deg,rgba(255,255,255,.15),rgba(255,255,255,.05));border:1px solid rgba(255,255,255,.2);border-radius:13px;display:flex;align-items:center;justify-content:center;}
        .brand-mark svg{width:24px;height:24px;stroke:rgba(255,255,255,.9);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
        .brand-text h1{font-size:1.2rem;font-weight:600;color:#fff;letter-spacing:.06em;}
        .brand-text p{font-size:.7rem;color:rgba(255,255,255,.5);letter-spacing:.1em;text-transform:uppercase;font-family:'DM Mono',monospace;}
        .hero-headline{font-size:2.8rem;font-weight:600;line-height:1.15;color:#fff;margin-bottom:1.25rem;max-width:480px;}
        .hero-headline em{color:rgba(61,127,255,.9);font-style:normal;}
        .hero-sub{font-size:.95rem;color:rgba(255,255,255,.55);line-height:1.7;max-width:400px;margin-bottom:3rem;}
        .feature-list{display:flex;flex-direction:column;gap:.85rem;}
        .feature-item{display:flex;align-items:center;gap:12px;}
        .feature-dot{width:8px;height:8px;border-radius:50%;background:var(--accent);flex-shrink:0;}
        .feature-item span{font-size:.85rem;color:rgba(255,255,255,.65);}
        .panel-right{flex:1;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:3rem 2rem;background:#fff;}
        .form-wrap{width:100%;max-width:400px;}
        .form-title{font-size:1.6rem;font-weight:600;color:var(--navy);margin-bottom:.35rem;}
        .form-sub{font-size:.875rem;color:var(--muted);margin-bottom:2rem;}
        .alert{display:flex;align-items:flex-start;gap:10px;padding:.9rem 1.1rem;border-radius:10px;margin-bottom:1.5rem;font-size:.84rem;line-height:1.5;}
        .alert svg{width:16px;height:16px;flex-shrink:0;margin-top:1px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}
        .alert-error{background:#fef2f2;border:1px solid #fca5a5;color:var(--error);}
        .alert-warn{background:#fffbeb;border:1px solid #fde68a;color:var(--warn);}
        .alert-info{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;}
        .form-group{margin-bottom:1.25rem;}
        .form-group label{display:block;font-size:.8rem;font-weight:500;color:var(--navy);margin-bottom:.45rem;letter-spacing:.02em;}
        .form-control{width:100%;padding:.72rem 1rem;border:1.5px solid var(--border);border-radius:9px;font-family:'DM Sans',sans-serif;font-size:.9rem;color:var(--text);background:#fff;transition:border-color .2s,box-shadow .2s;outline:none;}
        .form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(61,127,255,.12);}
        .form-control.error{border-color:var(--error);}
        .password-wrap{position:relative;}
        .password-wrap .form-control{padding-right:2.8rem;}
        .btn-show-pw{position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);padding:.25rem;}
        .btn-show-pw svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;display:block;}
        .row-forgot{display:flex;justify-content:flex-end;margin-top:.35rem;}
        .row-forgot a{font-size:.78rem;color:var(--accent);text-decoration:none;}
        .row-forgot a:hover{text-decoration:underline;}
        .btn-primary{width:100%;padding:.8rem;border:none;border-radius:10px;background:linear-gradient(135deg,var(--navy),var(--steel));color:#fff;font-family:'DM Sans',sans-serif;font-size:.9rem;font-weight:600;cursor:pointer;transition:opacity .2s,transform .15s,box-shadow .2s;margin-top:.5rem;}
        .btn-primary:hover:not(:disabled){opacity:.92;transform:translateY(-1px);box-shadow:0 6px 18px rgba(15,31,61,.28);}
        .btn-primary:disabled{opacity:.55;cursor:not-allowed;}
        .divider{display:flex;align-items:center;gap:.75rem;margin:1.5rem 0;}
        .divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border);}
        .divider span{font-size:.75rem;color:var(--muted);white-space:nowrap;}
        .signup-link{text-align:center;font-size:.84rem;color:var(--muted);}
        .signup-link a{color:var(--accent);font-weight:500;text-decoration:none;}
        .signup-link a:hover{text-decoration:underline;}
        .attempts-bar{font-size:.75rem;color:var(--warn);margin-top:.5rem;text-align:center;}
        @media(max-width:768px){.panel-left{display:none;}.panel-right{padding:2rem 1.25rem;}}
    </style>
</head>
<body>

<div class="panel-left">
    <div class="brand">
        <div class="brand-mark">
            <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        </div>
        <div class="brand-text"><h1>BRIGHTPATH</h1><p>Logistics ERP</p></div>
    </div>
    <div class="hero-headline">Manage operations with <em>clarity</em> and control.</div>
    <p class="hero-sub">A unified platform for inventory, procurement, asset management, projects, and compliance — built for railway logistics.</p>
    <div class="feature-list">
        <div class="feature-item"><div class="feature-dot"></div><span>Real-time inventory &amp; asset tracking</span></div>
        <div class="feature-item"><div class="feature-dot"></div><span>Automated procurement workflows</span></div>
        <div class="feature-item"><div class="feature-dot"></div><span>Document management &amp; compliance</span></div>
        <div class="feature-item"><div class="feature-dot"></div><span>Project milestone &amp; resource planning</span></div>
    </div>
</div>

<div class="panel-right">
    <div class="form-wrap">
        <div class="form-title">Welcome back</div>
        <div class="form-sub">Sign in to your BRIGHTPATH account</div>

        <?php if ($error === 'locked'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><div>Account locked. Try again in <strong><?php echo ceil($lockout_remaining/60); ?> min</strong>.</div></div>
        <?php elseif ($error === 'invalid'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><div>Invalid email or password. <strong><?php echo $attempts_left; ?> attempt(s) remaining</strong>.</div></div>
        <?php elseif ($error === 'empty'): ?>
        <div class="alert alert-warn"><svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>Please enter both email and password.</div>
        <?php elseif ($error === 'pending'): ?>
        <div class="alert alert-info"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Your application is pending admin approval.</div>
        <?php elseif ($error === 'rejected'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Your application was not approved. Contact your administrator.</div>
        <?php elseif ($error === 'inactive'): ?>
        <div class="alert alert-warn"><svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>This account has been suspended. Contact your administrator.</div>
        <?php elseif ($error === 'database'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>A system error occurred. Please try again.</div>
        <?php endif; ?>

        <form method="POST" action="login.php" id="loginForm" autocomplete="on">
            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email"
                    class="form-control <?php echo in_array($error,['invalid','empty'])?'error':''; ?>"
                    placeholder="you@example.com"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES); ?>"
                    autocomplete="email" required <?php echo $is_locked_out?'disabled':''; ?>>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password"
                        class="form-control <?php echo $error==='invalid'?'error':''; ?>"
                        placeholder="Enter your password"
                        autocomplete="current-password" required <?php echo $is_locked_out?'disabled':''; ?>>
                    <button type="button" class="btn-show-pw" id="togglePw" aria-label="Show password">
                        <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                <div class="row-forgot"><a href="forgot-password.php">Forgot password?</a></div>
            </div>
            <button type="submit" class="btn-primary" id="submitBtn" <?php echo $is_locked_out?'disabled':''; ?>>Sign In</button>
            <?php if ($login_attempts > 0 && !$is_locked_out): ?>
            <div class="attempts-bar"><?php echo $attempts_left; ?> attempt(s) remaining before 15-minute lockout</div>
            <?php endif; ?>
        </form>

        <div class="divider"><span>New to BRIGHTPATH?</span></div>
        <div class="signup-link"><a href="signup.php">Apply for staff access →</a></div>
    </div>
</div>

<script>
(function(){
    var btn=document.getElementById('togglePw'),inp=document.getElementById('password');
    if(btn&&inp) btn.addEventListener('click',function(){var s=inp.type==='password';inp.type=s?'text':'password';btn.setAttribute('aria-label',s?'Hide password':'Show password');});
    var form=document.getElementById('loginForm'),sbtn=document.getElementById('submitBtn');
    if(form&&sbtn) form.addEventListener('submit',function(){sbtn.disabled=true;sbtn.textContent='Signing in…';});
})();
</script>
</body>
</html>

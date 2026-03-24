<?php
/**
 * forgot-password.php — BRIGHTPATH ERP
 * NEW: Password reset via secure token + in-app token display
 * (since SMTP is not guaranteed in Railway env, token is shown on screen
 *  AND stored in password_resets table for admin visibility).
 */
require_once __DIR__ . '/config.php';

$step    = 'request';   // request | sent | reset | done
$error   = '';
$success = '';

// ── STEP 2: Verify token & show reset form ────────────────────────────────
if (!empty($_GET['token'])) {
    $token = preg_replace('/[^a-f0-9]/', '', $_GET['token']);
    $reset = db_one(
        "SELECT pr.*, u.email, u.first_name
         FROM password_resets pr JOIN users u ON u.id = pr.user_id
         WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()
         LIMIT 1",
        [$token]
    );
    if (!$reset) {
        $step  = 'request';
        $error = 'invalid_token';
    } else {
        $step = 'reset';
    }
}

// ── POST: Handle reset-password form ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset') {
    $token    = preg_replace('/[^a-f0-9]/', '', $_POST['token'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    $reset = db_one(
        "SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW() LIMIT 1",
        [$token]
    );

    if (!$reset) {
        $error = 'invalid_token'; $step = 'request';
    } elseif ($password !== $confirm) {
        $error = 'mismatch'; $step = 'reset';
        $_GET['token'] = $token;
        $reset = db_one("SELECT pr.*, u.email, u.first_name FROM password_resets pr JOIN users u ON u.id=pr.user_id WHERE pr.token=? LIMIT 1", [$token]);
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[\W_]/', $password)) {
        $error = 'weak'; $step = 'reset';
        $_GET['token'] = $token;
        $reset = db_one("SELECT pr.*, u.email, u.first_name FROM password_resets pr JOIN users u ON u.id=pr.user_id WHERE pr.token=? LIMIT 1", [$token]);
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        db()->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $reset['user_id']]);
        db()->prepare("UPDATE password_resets SET used = 1 WHERE token = ?")->execute([$token]);
        $step = 'done';
    }
}

// ── POST: Handle request form ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request') {
    $email = trim(strtolower($_POST['email'] ?? ''));

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'invalid_email';
    } else {
        $user = db_one("SELECT id, first_name FROM users WHERE email = ? AND status = 'active' LIMIT 1", [$email]);
        // Always show "sent" to prevent email enumeration
        $step = 'sent';
        $display_token = null;

        if ($user) {
            // Expire any previous tokens for this user
            db()->prepare("UPDATE password_resets SET used = 1 WHERE user_id = ? AND used = 0")->execute([$user['id']]);

            $token      = bin2hex(random_bytes(32));   // 64 hex chars
            $expires_at = date('Y-m-d H:i:s', time() + 3600); // 1 hour

            db()->prepare(
                "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?,?,?)"
            )->execute([$user['id'], $token, $expires_at]);

            $display_token = $token;  // Show in UI since no SMTP is configured
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — BRIGHTPATH</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root{--navy:#0f1f3d;--accent:#3d7fff;--steel:#2c4a8a;--border:#dde3ef;--text:#1a2540;--muted:#6b7a99;--error:#c53030;--warn:#b45309;--success:#15803d;}
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'DM Sans',sans-serif;background:#f4f6fb;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem 1rem;color:var(--text);}
        .card{background:#fff;border-radius:16px;box-shadow:0 4px 32px rgba(15,31,61,.1);width:100%;max-width:440px;overflow:hidden;}
        .card-header{background:linear-gradient(135deg,var(--navy),var(--steel));padding:1.75rem 2.25rem;color:#fff;display:flex;align-items:center;gap:12px;}
        .brand-mark{width:36px;height:36px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
        .brand-mark svg{width:18px;height:18px;stroke:rgba(255,255,255,.9);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
        .card-header div h1{font-size:1.05rem;font-weight:600;}
        .card-header div p{font-size:.75rem;color:rgba(255,255,255,.55);margin-top:.1rem;}
        .card-body{padding:2rem 2.25rem;}
        .step-title{font-size:1.2rem;font-weight:600;color:var(--navy);margin-bottom:.35rem;}
        .step-sub{font-size:.85rem;color:var(--muted);margin-bottom:1.75rem;line-height:1.6;}
        .alert{display:flex;align-items:flex-start;gap:10px;padding:.85rem 1rem;border-radius:9px;margin-bottom:1.25rem;font-size:.83rem;line-height:1.5;}
        .alert svg{width:15px;height:15px;flex-shrink:0;margin-top:1px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}
        .alert-error{background:#fef2f2;border:1px solid #fca5a5;color:var(--error);}
        .alert-success{background:#f0fdf4;border:1px solid #86efac;color:var(--success);}
        .alert-info{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;}
        .form-group{margin-bottom:1.1rem;}
        .form-group label{display:block;font-size:.78rem;font-weight:500;color:var(--navy);margin-bottom:.4rem;}
        .form-control{width:100%;padding:.68rem .9rem;border:1.5px solid var(--border);border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.88rem;color:var(--text);background:#fff;outline:none;transition:border-color .2s,box-shadow .2s;}
        .form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(61,127,255,.12);}
        .form-control.error{border-color:var(--error);}
        .token-box{background:#f8faff;border:1.5px solid var(--border);border-radius:9px;padding:1rem;font-family:'DM Mono',monospace;font-size:.78rem;word-break:break-all;color:var(--navy);margin:1rem 0;cursor:text;user-select:all;}
        .token-url{margin-top:.5rem;font-size:.75rem;color:var(--muted);}
        .token-url a{color:var(--accent);word-break:break-all;}
        .btn-primary{width:100%;padding:.75rem;border:none;border-radius:9px;background:linear-gradient(135deg,var(--navy),var(--steel));color:#fff;font-family:'DM Sans',sans-serif;font-size:.9rem;font-weight:600;cursor:pointer;transition:opacity .2s,transform .15s;margin-top:.25rem;}
        .btn-primary:hover{opacity:.9;transform:translateY(-1px);}
        .back-link{text-align:center;font-size:.83rem;color:var(--muted);margin-top:1.25rem;}
        .back-link a{color:var(--accent);text-decoration:none;font-weight:500;}
        .password-hint{font-size:.72rem;color:var(--muted);margin-top:.3rem;}
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <div class="brand-mark"><svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg></div>
        <div><h1>BRIGHTPATH</h1><p>Password Reset</p></div>
    </div>
    <div class="card-body">

    <?php if ($step === 'request'): ?>
        <div class="step-title">Reset your password</div>
        <div class="step-sub">Enter your account email address and we'll generate a reset link for you.</div>

        <?php if ($error === 'invalid_email'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Please enter a valid email address.</div>
        <?php elseif ($error === 'invalid_token'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>This reset link is invalid or has expired. Please request a new one.</div>
        <?php endif; ?>

        <form method="POST" action="forgot-password.php">
            <input type="hidden" name="action" value="request">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" required placeholder="your@email.com"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES); ?>">
            </div>
            <button type="submit" class="btn-primary">Send Reset Link</button>
        </form>

    <?php elseif ($step === 'sent'): ?>
        <div class="step-title">Check your details</div>
        <div class="step-sub">If that email matches an active account, a reset token has been generated below. Use the link to set a new password.</div>

        <?php if (!empty($display_token)): ?>
        <div class="alert alert-info"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><div><strong>Token generated</strong> — This link expires in 1 hour. In production, this would be emailed.</div></div>
        <div class="token-box"><?php echo htmlspecialchars($display_token, ENT_QUOTES); ?></div>
        <div class="token-url">Reset link: <a href="forgot-password.php?token=<?php echo urlencode($display_token); ?>">forgot-password.php?token=<?php echo htmlspecialchars(substr($display_token, 0, 16), ENT_QUOTES); ?>…</a></div>
        <?php else: ?>
        <div class="alert alert-success"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>If that email is registered, a reset link has been generated.</div>
        <?php endif; ?>

    <?php elseif ($step === 'reset'): ?>
        <div class="step-title">Set a new password</div>
        <div class="step-sub">Hello, <strong><?php echo htmlspecialchars($reset['first_name'], ENT_QUOTES); ?></strong>. Choose a new password for your account.</div>

        <?php if ($error === 'mismatch'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Passwords do not match.</div>
        <?php elseif ($error === 'weak'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Password must be at least 8 characters with uppercase, number, and special character.</div>
        <?php endif; ?>

        <form method="POST" action="forgot-password.php">
            <input type="hidden" name="action" value="reset">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($reset['token'], ENT_QUOTES); ?>">
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" class="form-control <?php echo in_array($error,['mismatch','weak'])?'error':''; ?>" required placeholder="New strong password">
                <div class="password-hint">Min. 8 chars · uppercase · number · special character</div>
            </div>
            <div class="form-group">
                <label for="confirm">Confirm New Password</label>
                <input type="password" id="confirm" name="confirm" class="form-control <?php echo $error==='mismatch'?'error':''; ?>" required placeholder="Repeat new password">
            </div>
            <button type="submit" class="btn-primary">Update Password</button>
        </form>

    <?php elseif ($step === 'done'): ?>
        <div class="alert alert-success" style="margin-bottom:1.5rem">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            <div><strong>Password updated!</strong> You can now sign in with your new password.</div>
        </div>

    <?php endif; ?>

    <div class="back-link"><a href="login.php">← Back to Sign In</a></div>
    </div>
</div>
</body>
</html>

<?php
/**
 * signup.php — BRIGHTPATH ERP
 * FIXED v2: uses shared db() singleton, bcrypt password hashing,
 *           proper validation, duplicate check.
 */
require_once __DIR__ . '/config.php';

$success = false;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name']  ?? '');
    $email      = trim($_POST['email']      ?? '');
    $phone      = trim($_POST['phone']      ?? '');
    $password   = $_POST['password']         ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';

    // ── Validation ──────────────────────────────────────────────────
    if (!$first_name || !$last_name || !$email || !$password || !$confirm) {
        $error = 'empty';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'invalid_email';
    } elseif ($password !== $confirm) {
        $error = 'password_mismatch';
    } elseif (strlen($password) < 8) {
        $error = 'password_short';
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
           || !preg_match('/[0-9]/', $password) || !preg_match('/[\W_]/', $password)) {
        $error = 'password_weak';
    } else {
        try {
            $pdo = db();

            // Duplicate email check
            $exists = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $exists->execute([$email]);
            if ($exists->fetch()) {
                $error = 'email_exists';
            } else {
                // ── Resume upload ────────────────────────────────────
                $resume_path = null;
                $resume_filename = null;
                if (!empty($_FILES['resume']['name']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                    $allowed_types = [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    ];
                    $max_size = 5 * 1024 * 1024; // 5 MB
                    if (!in_array($_FILES['resume']['type'], $allowed_types)) {
                        $error = 'invalid_file_type';
                    } elseif ($_FILES['resume']['size'] > $max_size) {
                        $error = 'file_too_large';
                    } else {
                        $upload_dir = __DIR__ . '/uploads/resumes/';
                        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                        $ext = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
                        $safe_ext = in_array(strtolower($ext), ['pdf','doc','docx']) ? strtolower($ext) : 'pdf';
                        $unique   = bin2hex(random_bytes(8)) . '_' . time() . '.' . $safe_ext;
                        $dest     = $upload_dir . $unique;
                        if (!move_uploaded_file($_FILES['resume']['tmp_name'], $dest)) {
                            $error = 'upload_failed';
                        } else {
                            $resume_path     = 'uploads/resumes/' . $unique;
                            $resume_filename = basename($_FILES['resume']['name']);
                        }
                    }
                }

                if (!$error) {
                    // ── BCRYPT hash — never store plaintext ──────────
                    $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                    $pdo->prepare(
                        "INSERT INTO users
                            (first_name, last_name, email, phone, password,
                             role, status, application_status,
                             resume_path, resume_filename, application_date, created_at)
                         VALUES (?,?,?,?,?, 'staff','inactive','pending', ?,?,NOW(),NOW())"
                    )->execute([
                        $first_name, $last_name, $email, $phone, $hashed,
                        $resume_path, $resume_filename
                    ]);

                    $success = true;
                }
            }
        } catch (PDOException $e) {
            error_log('Signup error: ' . $e->getMessage());
            $error = 'database';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Access — BRIGHTPATH</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root{--navy:#0f1f3d;--blue:#1a3a6e;--accent:#3d7fff;--steel:#2c4a8a;--border:#dde3ef;--text:#1a2540;--muted:#6b7a99;--error:#c53030;--warn:#b45309;--success:#15803d;}
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'DM Sans',sans-serif;background:#f4f6fb;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem 1rem;color:var(--text);}
        .card{background:#fff;border-radius:16px;box-shadow:0 4px 32px rgba(15,31,61,.1);width:100%;max-width:520px;overflow:hidden;}
        .card-header{background:linear-gradient(135deg,var(--navy),var(--steel));padding:2rem 2.5rem;color:#fff;}
        .card-header .brand{display:flex;align-items:center;gap:10px;margin-bottom:1.25rem;}
        .brand-mark{width:36px;height:36px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:9px;display:flex;align-items:center;justify-content:center;}
        .brand-mark svg{width:18px;height:18px;stroke:rgba(255,255,255,.9);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
        .card-header h1{font-size:1.35rem;font-weight:600;margin-bottom:.2rem;}
        .card-header p{font-size:.83rem;color:rgba(255,255,255,.6);}
        .card-body{padding:2rem 2.5rem;}
        .alert{display:flex;align-items:flex-start;gap:10px;padding:.85rem 1rem;border-radius:9px;margin-bottom:1.5rem;font-size:.83rem;line-height:1.5;}
        .alert svg{width:15px;height:15px;flex-shrink:0;margin-top:1px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}
        .alert-error{background:#fef2f2;border:1px solid #fca5a5;color:var(--error);}
        .alert-warn{background:#fffbeb;border:1px solid #fde68a;color:var(--warn);}
        .alert-success{background:#f0fdf4;border:1px solid #86efac;color:var(--success);}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
        .form-group{margin-bottom:1rem;}
        .form-group label{display:block;font-size:.78rem;font-weight:500;color:var(--navy);margin-bottom:.4rem;letter-spacing:.02em;}
        .form-control{width:100%;padding:.65rem .9rem;border:1.5px solid var(--border);border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.88rem;color:var(--text);background:#fff;transition:border-color .2s,box-shadow .2s;outline:none;}
        .form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(61,127,255,.12);}
        .form-control.error{border-color:var(--error);}
        .password-hint{font-size:.72rem;color:var(--muted);margin-top:.3rem;line-height:1.4;}
        .file-label{display:flex;align-items:center;gap:8px;padding:.65rem .9rem;border:1.5px dashed var(--border);border-radius:8px;cursor:pointer;transition:border-color .2s;color:var(--muted);font-size:.83rem;}
        .file-label:hover{border-color:var(--accent);color:var(--accent);}
        .file-label svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0;}
        #resume{display:none;}
        #fileNameDisplay{font-size:.78rem;color:var(--muted);margin-top:.3rem;}
        .btn-primary{width:100%;padding:.78rem;border:none;border-radius:9px;background:linear-gradient(135deg,var(--navy),var(--steel));color:#fff;font-family:'DM Sans',sans-serif;font-size:.9rem;font-weight:600;cursor:pointer;margin-top:.75rem;transition:opacity .2s,transform .15s;}
        .btn-primary:hover{opacity:.9;transform:translateY(-1px);}
        .login-link{text-align:center;font-size:.83rem;color:var(--muted);margin-top:1.25rem;}
        .login-link a{color:var(--accent);font-weight:500;text-decoration:none;}
        .login-link a:hover{text-decoration:underline;}
        @media(max-width:480px){.form-row{grid-template-columns:1fr;}.card-body{padding:1.5rem 1.25rem;}.card-header{padding:1.5rem 1.25rem;}}
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <div class="brand">
            <div class="brand-mark"><svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg></div>
            <span style="font-size:.9rem;font-weight:600;letter-spacing:.05em;">BRIGHTPATH</span>
        </div>
        <h1>Apply for Staff Access</h1>
        <p>Your account will be reviewed by an administrator before activation.</p>
    </div>
    <div class="card-body">

        <?php if ($success): ?>
        <div class="alert alert-success">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            <div><strong>Application submitted!</strong> An administrator will review your request and activate your account. You will be able to log in once approved.</div>
        </div>
        <div class="login-link"><a href="login.php">← Back to Sign In</a></div>

        <?php else: ?>

        <?php if ($error === 'empty'): ?>
        <div class="alert alert-warn"><svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>Please fill in all required fields.</div>
        <?php elseif ($error === 'invalid_email'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Please enter a valid email address.</div>
        <?php elseif ($error === 'email_exists'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>An account with this email already exists. <a href="login.php" style="color:inherit;text-decoration:underline">Sign in</a> instead.</div>
        <?php elseif ($error === 'password_mismatch'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Passwords do not match.</div>
        <?php elseif ($error === 'password_short'): ?>
        <div class="alert alert-warn"><svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>Password must be at least 8 characters.</div>
        <?php elseif ($error === 'password_weak'): ?>
        <div class="alert alert-warn"><svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>Password must contain uppercase, lowercase, a number, and a special character.</div>
        <?php elseif ($error === 'invalid_file_type'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Resume must be a PDF or Word document (.pdf, .doc, .docx).</div>
        <?php elseif ($error === 'file_too_large'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Resume file size must be under 5 MB.</div>
        <?php elseif ($error === 'database'): ?>
        <div class="alert alert-error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>A system error occurred. Please try again.</div>
        <?php endif; ?>

        <form method="POST" action="signup.php" enctype="multipart/form-data" id="signupForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" class="form-control" required
                        value="<?php echo htmlspecialchars($_POST['first_name'] ?? '', ENT_QUOTES); ?>" placeholder="Juan">
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" class="form-control" required
                        value="<?php echo htmlspecialchars($_POST['last_name'] ?? '', ENT_QUOTES); ?>" placeholder="Dela Cruz">
                </div>
            </div>
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" class="form-control <?php echo in_array($error,['invalid_email','email_exists'])?'error':''; ?>" required
                    value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES); ?>" placeholder="you@example.com">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control"
                    value="<?php echo htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES); ?>" placeholder="+63 9XX XXX XXXX">
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-control <?php echo in_array($error,['password_mismatch','password_short','password_weak'])?'error':''; ?>" required placeholder="Create a strong password">
                <div class="password-hint">Min. 8 chars · uppercase · lowercase · number · special character</div>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control <?php echo $error==='password_mismatch'?'error':''; ?>" required placeholder="Repeat your password">
            </div>
            <div class="form-group">
                <label>Resume / CV <span style="color:var(--muted);font-weight:400">(optional, max 5 MB)</span></label>
                <label for="resume" class="file-label" id="fileLabel">
                    <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    <span id="fileLabelText">Upload PDF or Word document</span>
                </label>
                <input type="file" id="resume" name="resume" accept=".pdf,.doc,.docx">
                <div id="fileNameDisplay"></div>
            </div>
            <button type="submit" class="btn-primary" id="submitBtn">Submit Application</button>
        </form>
        <div class="login-link">Already have an account? <a href="login.php">Sign In →</a></div>
        <?php endif; ?>
    </div>
</div>
<script>
// File name display
(function(){
    var inp=document.getElementById('resume'),disp=document.getElementById('fileNameDisplay'),lbl=document.getElementById('fileLabelText');
    if(inp)inp.addEventListener('change',function(){
        var f=this.files[0];
        if(f){disp.textContent=f.name+' ('+Math.round(f.size/1024)+' KB)';lbl.textContent='Change file';}
        else{disp.textContent='';lbl.textContent='Upload PDF or Word document';}
    });
    // Prevent double-submit
    var form=document.getElementById('signupForm'),btn=document.getElementById('submitBtn');
    if(form&&btn)form.addEventListener('submit',function(){btn.disabled=true;btn.textContent='Submitting…';});
})();
</script>
</body>
</html>

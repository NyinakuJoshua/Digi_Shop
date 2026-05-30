<?php
// ─────────────────────────────────────────────
//  Digi Shop — Login Page (with Social Auth)
//  Path: /digishop/login.php
// ─────────────────────────────────────────────
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role']==='admin' ? 'admin/index.php' : 'index.php'));
    exit();
}
require_once 'admin/includes/db.php';

$error        = '';
$social_error = htmlspecialchars($_GET['social_error'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $conn->prepare("SELECT id,name,email,password,role,status FROM users WHERE email=?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user)                           $error = 'No account found with that email.';
        elseif ($user['status']==='banned')   $error = 'Your account has been suspended.';
        elseif (!password_verify($password, $user['password'])) $error = 'Incorrect password.';
        else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            header('Location: '.($user['role']==='admin'?'admin/index.php':'index.php'));
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — Digi Shop</title>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--amber:#F59E0B;--amber-dk:#D97706;--amber-lt:#FEF3C7;--dark:#1A1A2E;--text:#1F2937;--muted:#6B7280;--border:#E5E7EB;--bg:#FAFAF8;--white:#FFFFFF;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;position:relative;overflow-x:hidden;overflow-y:auto;}

/* blobs */
.blob{position:fixed;border-radius:50%;pointer-events:none;filter:blur(60px);}
.blob-1{width:500px;height:500px;background:rgba(245,158,11,0.07);top:-200px;right:-150px;}
.blob-2{width:400px;height:400px;background:rgba(99,102,241,0.05);bottom:-150px;left:-100px;}
.blob-3{width:300px;height:300px;background:rgba(16,185,129,0.04);top:40%;left:30%;}

/* floating dots */
.dot{position:fixed;border-radius:50%;animation:float 6s ease-in-out infinite;pointer-events:none;}
.d1{width:10px;height:10px;background:#F59E0B;top:12%;left:8%;opacity:.6;}
.d2{width:7px;height:7px;background:#6366F1;top:68%;left:6%;opacity:.5;animation-delay:1.2s;}
.d3{width:9px;height:9px;background:#10B981;top:22%;right:7%;opacity:.5;animation-delay:2s;}
.d4{width:6px;height:6px;background:#F59E0B;bottom:22%;right:10%;opacity:.4;animation-delay:.6s;}
.d5{width:12px;height:12px;background:#EC4899;top:52%;left:4%;opacity:.3;animation-delay:1.8s;}
.d6{width:8px;height:8px;background:#6366F1;bottom:35%;right:5%;opacity:.35;animation-delay:.3s;}
@keyframes float{0%,100%{transform:translateY(0) rotate(0deg);}50%{transform:translateY(-14px) rotate(180deg);}}

/* card */
.card{background:var(--white);border-radius:24px;padding:40px 38px 34px;width:100%;max-width:440px;box-shadow:0 2px 4px rgba(0,0,0,.02),0 24px 64px rgba(0,0,0,.08);position:relative;animation:cardIn .5s cubic-bezier(.175,.885,.32,1.1);}
@keyframes cardIn{from{opacity:0;transform:translateY(20px) scale(.97);}to{opacity:1;transform:translateY(0) scale(1);}}

/* logo */
.logo-wrap{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:28px;text-decoration:none;}
.logo-mark{width:42px;height:42px;border-radius:13px;background:var(--dark);display:flex;align-items:center;justify-content:center;font-family:'Nunito',sans-serif;font-size:21px;font-weight:900;color:var(--amber);}
.logo-name{font-family:'Nunito',sans-serif;font-size:24px;font-weight:900;color:var(--dark);letter-spacing:-.02em;}
.logo-name span{color:var(--amber);}

/* heading */
.heading{text-align:center;margin-bottom:24px;}
.heading h1{font-family:'Nunito',sans-serif;font-size:24px;font-weight:900;color:var(--text);letter-spacing:-.02em;margin-bottom:5px;}
.heading p{font-size:13.5px;color:var(--muted);}

/* alerts */
.alert{display:flex;align-items:flex-start;gap:9px;padding:12px 14px;border-radius:12px;font-size:13px;margin-bottom:16px;animation:shake .35s ease;}
.alert-error{background:#FFF1F2;border:1.5px solid #FECDD3;color:#BE123C;}
.alert-warn{background:#FFFBEB;border:1.5px solid #FDE68A;color:#92400E;}
@keyframes shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-5px)}75%{transform:translateX(5px)}}

/* social */
.social-stack{display:flex;flex-direction:column;gap:9px;margin-bottom:18px;}
.social-row{display:grid;grid-template-columns:1fr 1fr;gap:9px;}

.soc-btn{display:flex;align-items:center;justify-content:center;gap:8px;padding:11px 10px;border:1.5px solid var(--border);border-radius:12px;background:var(--white);color:var(--text);font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:700;text-decoration:none;transition:all .18s;cursor:pointer;white-space:nowrap;}
.soc-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.1);}
.soc-btn:active{transform:translateY(0);}
.soc-btn.apple:hover{background:#000;color:#fff;border-color:#000;}
.soc-btn.google:hover{background:#4285F4;color:#fff;border-color:#4285F4;}
.soc-btn.facebook:hover{background:#1877F2;color:#fff;border-color:#1877F2;}
.soc-btn.github:hover{background:#24292e;color:#fff;border-color:#24292e;}
.soc-icon{width:18px;height:18px;flex-shrink:0;}

/* divider */
.divider{display:flex;align-items:center;gap:12px;margin:18px 0;font-size:11.5px;font-weight:700;color:var(--muted);letter-spacing:.05em;text-transform:uppercase;}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border);}

/* form */
.fgroup{margin-bottom:14px;}
.flabel{display:block;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--text);margin-bottom:6px;}
.iwrap{position:relative;}
.iwrap .ico{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#C0C4CC;font-size:15px;pointer-events:none;}
.iwrap .eye{left:auto;right:13px;cursor:pointer;pointer-events:all;transition:color .15s;}
.iwrap .eye:hover{color:var(--text);}
.finput{width:100%;border:1.5px solid var(--border);border-radius:12px;padding:11px 14px 11px 40px;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;color:var(--text);background:#FCFCFB;transition:border-color .15s,box-shadow .15s,background .15s;}
.finput:focus{border-color:var(--amber);background:var(--white);box-shadow:0 0 0 4px rgba(245,158,11,.1);outline:none;}
.finput::placeholder{color:#D1D5DB;}

/* forgot */
.forgot{display:block;text-align:right;font-size:12px;font-weight:700;color:var(--amber-dk);text-decoration:none;margin:-6px 0 16px;transition:color .15s;}
.forgot:hover{color:var(--dark);}

/* submit */
.btn-submit{width:100%;padding:13px;background:var(--dark);color:var(--amber);border:none;border-radius:13px;font-family:'Nunito',sans-serif;font-size:15px;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:all .18s;letter-spacing:.02em;}
.btn-submit:hover{background:#2D2D4A;transform:translateY(-1px);box-shadow:0 8px 24px rgba(26,26,46,.3);}
.btn-submit:active{transform:translateY(0);}

/* footer */
.auth-foot{text-align:center;font-size:13px;color:var(--muted);margin-top:20px;}
.auth-foot a{color:var(--dark);font-weight:800;text-decoration:none;}
.auth-foot a:hover{color:var(--amber-dk);}

/* demo */
.demo{background:var(--amber-lt);border:1.5px solid #FDE68A;border-radius:12px;padding:11px 14px;font-size:12px;color:#78350F;margin-top:16px;line-height:1.8;}
.demo strong{font-weight:800;display:block;margin-bottom:1px;}
code{font-size:12px;background:rgba(0,0,0,.07);padding:1px 6px;border-radius:4px;}

@media(max-width:768px){body{padding:18px;align-items:flex-start;}.card{max-width:100%;padding:32px 26px 28px;}.blob{filter:blur(46px);opacity:.85;}}
@media(max-width:480px){body{padding:14px;}.card{padding:26px 18px 22px;border-radius:20px;}.logo-wrap{margin-bottom:22px;}.heading{margin-bottom:20px;}.heading h1{font-size:22px;}.social-row{grid-template-columns:1fr;}.soc-btn{padding:10px 12px;font-size:12.5px;}}
</style>
</head>
<body>
<div class="blob blob-1"></div>
<div class="blob blob-2"></div>
<div class="blob blob-3"></div>
<div class="dot d1"></div><div class="dot d2"></div><div class="dot d3"></div>
<div class="dot d4"></div><div class="dot d5"></div><div class="dot d6"></div>

<div class="card">

  <a href="index.php" class="logo-wrap">
    <div class="logo-mark">D</div>
    <div class="logo-name">Digi<span>Shop</span></div>
  </a>

  <div class="heading">
    <h1>Welcome back 👋</h1>
    <p>Sign in to continue shopping</p>
  </div>

  <?php if ($social_error): ?>
  <div class="alert alert-warn"><i class="bi bi-exclamation-triangle-fill"></i><?= $social_error ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert alert-error"><i class="bi bi-x-circle-fill"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- SOCIAL BUTTONS -->
  <div class="social-stack">
    <!-- Apple — full width, premium -->
    <a href="social_auth.php?provider=apple" class="soc-btn apple">
      <svg class="soc-icon" viewBox="0 0 24 24"><path d="M17.05 20.28c-.98.95-2.05.8-3.08.35-1.09-.46-2.09-.48-3.24 0-1.44.62-2.2.44-3.06-.35C2.79 15.25 3.51 7.7 9.05 7.42c1.27.06 2.15.71 2.89.73.9-.12 1.76-.78 2.73-.84 1.17.1 2.05.58 2.61 1.45-2.25 1.4-1.73 4.39.55 5.46-.6 1.64-1.4 3.27-2.78 4.06zM12.03 7.25c-.15-2.23 1.66-4.07 3.74-4.25.29 2.58-2.34 4.5-3.74 4.25z" fill="currentColor"/></svg>
      Continue with Apple
    </a>
    <!-- Google + Facebook -->
    <div class="social-row">
      <a href="social_auth.php?provider=google" class="soc-btn google">
        <svg class="soc-icon" viewBox="0 0 24 24">
          <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
          <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
          <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
          <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
        </svg>
        Google
      </a>
      <a href="social_auth.php?provider=facebook" class="soc-btn facebook">
        <svg class="soc-icon" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" fill="#1877F2"/></svg>
        Facebook
      </a>
    </div>
    <!-- GitHub -->
    <a href="social_auth.php?provider=github" class="soc-btn github">
      <svg class="soc-icon" viewBox="0 0 24 24"><path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" fill="currentColor"/></svg>
      Continue with GitHub
    </a>
  </div>

  <div class="divider">or sign in with email</div>

  <form method="POST" novalidate>
    <div class="fgroup">
      <label class="flabel">Email Address</label>
      <div class="iwrap">
        <i class="bi bi-envelope ico"></i>
        <input type="email" name="email" class="finput" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email']??'') ?>" autocomplete="email" required>
      </div>
    </div>
    <div class="fgroup">
      <label class="flabel">Password</label>
      <div class="iwrap">
        <i class="bi bi-lock ico"></i>
        <input type="password" name="password" class="finput" id="pwd" placeholder="••••••••" autocomplete="current-password" required>
        <i class="bi bi-eye eye ico" id="eye-icon" onclick="togglePwd()"></i>
      </div>
    </div>
    <a href="#" class="forgot">Forgot password?</a>
    <button type="submit" class="btn-submit">
      <i class="bi bi-arrow-right-circle-fill"></i> Sign In
    </button>
  </form>

  <div class="demo">
    <strong>🔑 Demo Admin Credentials</strong>
    Email: <code>admin@digishop.com</code> &nbsp;·&nbsp; Password: <code>password</code>
  </div>

  <div class="auth-foot">
    No account? <a href="register.php">Create one free →</a>
  </div>
</div>

<script>
function togglePwd(){
  const f=document.getElementById('pwd'),e=document.getElementById('eye-icon');
  const isP=f.type==='password';
  f.type=isP?'text':'password';
  e.className=isP?'bi bi-eye-slash eye ico':'bi bi-eye eye ico';
}
</script>
<?php include __DIR__ . '/includes/compact_ui.php'; ?>
<?php include __DIR__ . '/includes/elite_motion.php'; ?>
<?php include __DIR__ . '/includes/loading_ui.php'; ?>
<?php include __DIR__ . '/includes/help_widget.php'; ?>
</body>
</html>

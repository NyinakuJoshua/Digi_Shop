<?php
// ─────────────────────────────────────────────
//  Digi Shop — Register Page (with Social Auth)
//  Path: /digishop/register.php
// ─────────────────────────────────────────────
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit(); }
require_once 'admin/includes/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');

    if (!$name || !$email || !$password || !$confirm) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'An account with that email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
            $stmt->bind_param('sss', $name, $email, $hash);
            if ($stmt->execute()) {
                $_SESSION['user_id'] = $conn->insert_id;
                $_SESSION['name']    = $name;
                $_SESSION['email']   = $email;
                $_SESSION['role']    = 'customer';
                header('Location: index.php');
                exit();
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account — Digi Shop</title>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--amber:#F59E0B;--amber-dk:#D97706;--amber-lt:#FEF3C7;--dark:#1A1A2E;--text:#1F2937;--muted:#6B7280;--border:#E5E7EB;--bg:#FAFAF8;--white:#FFFFFF;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;position:relative;overflow-x:hidden;overflow-y:auto;}
.blob{position:fixed;border-radius:50%;pointer-events:none;filter:blur(60px);}
.blob-1{width:500px;height:500px;background:rgba(245,158,11,.07);top:-200px;right:-150px;}
.blob-2{width:400px;height:400px;background:rgba(99,102,241,.05);bottom:-150px;left:-100px;}
.blob-3{width:300px;height:300px;background:rgba(236,72,153,.04);top:30%;right:20%;}
.dot{position:fixed;border-radius:50%;animation:float 6s ease-in-out infinite;pointer-events:none;}
.d1{width:10px;height:10px;background:#F59E0B;top:10%;left:7%;opacity:.6;}
.d2{width:7px;height:7px;background:#6366F1;top:72%;left:5%;opacity:.5;animation-delay:1.2s;}
.d3{width:9px;height:9px;background:#10B981;top:18%;right:6%;opacity:.5;animation-delay:2s;}
.d4{width:6px;height:6px;background:#EC4899;bottom:28%;right:9%;opacity:.4;animation-delay:.6s;}
.d5{width:11px;height:11px;background:#F59E0B;top:55%;left:3%;opacity:.3;animation-delay:1.8s;}
.d6{width:8px;height:8px;background:#6366F1;bottom:40%;right:4%;opacity:.35;animation-delay:.3s;}
@keyframes float{0%,100%{transform:translateY(0) rotate(0deg);}50%{transform:translateY(-14px) rotate(180deg);}}

.card{background:var(--white);border-radius:24px;padding:38px 38px 32px;width:100%;max-width:460px;box-shadow:0 2px 4px rgba(0,0,0,.02),0 24px 64px rgba(0,0,0,.08);position:relative;animation:cardIn .5s cubic-bezier(.175,.885,.32,1.1);}
@keyframes cardIn{from{opacity:0;transform:translateY(20px) scale(.97);}to{opacity:1;transform:translateY(0) scale(1);}}

.logo-wrap{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:24px;text-decoration:none;}
.logo-mark{width:42px;height:42px;border-radius:13px;background:var(--dark);display:flex;align-items:center;justify-content:center;font-family:'Nunito',sans-serif;font-size:21px;font-weight:900;color:var(--amber);}
.logo-name{font-family:'Nunito',sans-serif;font-size:24px;font-weight:900;color:var(--dark);letter-spacing:-.02em;}
.logo-name span{color:var(--amber);}

.heading{text-align:center;margin-bottom:22px;}
.heading h1{font-family:'Nunito',sans-serif;font-size:23px;font-weight:900;color:var(--text);letter-spacing:-.02em;margin-bottom:5px;}
.heading p{font-size:13px;color:var(--muted);}

.alert{display:flex;align-items:flex-start;gap:9px;padding:12px 14px;border-radius:12px;font-size:13px;margin-bottom:14px;animation:shake .35s ease;}
.alert-error{background:#FFF1F2;border:1.5px solid #FECDD3;color:#BE123C;}
@keyframes shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-5px)}75%{transform:translateX(5px)}}

/* social */
.social-stack{display:flex;flex-direction:column;gap:9px;margin-bottom:16px;}
.social-row{display:grid;grid-template-columns:1fr 1fr;gap:9px;}
.soc-btn{display:flex;align-items:center;justify-content:center;gap:8px;padding:11px 10px;border:1.5px solid var(--border);border-radius:12px;background:var(--white);color:var(--text);font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:700;text-decoration:none;transition:all .18s;cursor:pointer;white-space:nowrap;}
.soc-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.1);}
.soc-btn:active{transform:translateY(0);}
.soc-btn.apple:hover{background:#000;color:#fff;border-color:#000;}
.soc-btn.google:hover{background:#4285F4;color:#fff;border-color:#4285F4;}
.soc-btn.facebook:hover{background:#1877F2;color:#fff;border-color:#1877F2;}
.soc-btn.github:hover{background:#24292e;color:#fff;border-color:#24292e;}
.soc-icon{width:18px;height:18px;flex-shrink:0;}

.divider{display:flex;align-items:center;gap:12px;margin:16px 0;font-size:11.5px;font-weight:700;color:var(--muted);letter-spacing:.05em;text-transform:uppercase;}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border);}

/* form */
.frow{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
@media(max-width:420px){.frow{grid-template-columns:1fr;}}
.fgroup{margin-bottom:12px;}
.flabel{display:block;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--text);margin-bottom:5px;}
.iwrap{position:relative;}
.iwrap .ico{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#C0C4CC;font-size:14px;pointer-events:none;}
.iwrap .eye{left:auto;right:12px;cursor:pointer;pointer-events:all;transition:color .15s;}
.iwrap .eye:hover{color:var(--text);}
.finput{width:100%;border:1.5px solid var(--border);border-radius:12px;padding:10px 14px 10px 38px;font-family:'Plus Jakarta Sans',sans-serif;font-size:13.5px;color:var(--text);background:#FCFCFB;transition:border-color .15s,box-shadow .15s,background .15s;}
.finput:focus{border-color:var(--amber);background:var(--white);box-shadow:0 0 0 4px rgba(245,158,11,.1);outline:none;}
.finput::placeholder{color:#D1D5DB;}

/* strength */
.strength-bar{height:3px;border-radius:2px;background:var(--border);margin-top:6px;overflow:hidden;}
.strength-fill{height:100%;border-radius:2px;transition:width .3s,background .3s;width:0;}

.btn-submit{width:100%;padding:13px;background:var(--dark);color:var(--amber);border:none;border-radius:13px;font-family:'Nunito',sans-serif;font-size:15px;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:all .18s;letter-spacing:.02em;margin-top:4px;}
.btn-submit:hover{background:#2D2D4A;transform:translateY(-1px);box-shadow:0 8px 24px rgba(26,26,46,.3);}
.btn-submit:active{transform:translateY(0);}

/* perks */
.perks{display:flex;flex-direction:column;gap:7px;margin:14px 0;}
.perk{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--muted);}
.perk-dot{width:20px;height:20px;border-radius:50%;background:#D1FAE5;display:flex;align-items:center;justify-content:center;font-size:10px;color:#059669;flex-shrink:0;}

.auth-foot{text-align:center;font-size:13px;color:var(--muted);margin-top:18px;}
.auth-foot a{color:var(--dark);font-weight:800;text-decoration:none;}
.auth-foot a:hover{color:var(--amber-dk);}
@media(max-width:768px){body{padding:18px;align-items:flex-start;}.card{max-width:100%;padding:32px 26px 28px;}.social-row{grid-template-columns:1fr;}.blob{filter:blur(46px);opacity:.85;}}
@media(max-width:480px){body{padding:14px;}.card{padding:24px 18px 22px;border-radius:20px;}.heading h1{font-size:21px;}.perks{margin:12px 0;}.perk{align-items:flex-start;}.soc-btn{padding:10px 12px;font-size:12.5px;}}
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
    <h1>Join Digi Shop ✨</h1>
    <p>Create your free account in seconds</p>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-error"><i class="bi bi-x-circle-fill"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- SOCIAL BUTTONS -->
  <div class="social-stack">
    <a href="social_auth.php?provider=apple" class="soc-btn apple">
      <svg class="soc-icon" viewBox="0 0 24 24"><path d="M17.05 20.28c-.98.95-2.05.8-3.08.35-1.09-.46-2.09-.48-3.24 0-1.44.62-2.2.44-3.06-.35C2.79 15.25 3.51 7.7 9.05 7.42c1.27.06 2.15.71 2.89.73.9-.12 1.76-.78 2.73-.84 1.17.1 2.05.58 2.61 1.45-2.25 1.4-1.73 4.39.55 5.46-.6 1.64-1.4 3.27-2.78 4.06zM12.03 7.25c-.15-2.23 1.66-4.07 3.74-4.25.29 2.58-2.34 4.5-3.74 4.25z" fill="currentColor"/></svg>
      Continue with Apple
    </a>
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
    <a href="social_auth.php?provider=github" class="soc-btn github">
      <svg class="soc-icon" viewBox="0 0 24 24"><path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" fill="currentColor"/></svg>
      Continue with GitHub
    </a>
  </div>

  <div class="divider">or sign up with email</div>

  <!-- Why join? -->
  <div class="perks">
    <div class="perk"><div class="perk-dot">✓</div> Shop thousands of products across Ghana</div>
    <div class="perk"><div class="perk-dot">✓</div> Pay with MTN MoMo, card & more</div>
    <div class="perk"><div class="perk-dot">✓</div> Track orders to your door</div>
  </div>

  <form method="POST" novalidate>
    <div class="frow">
      <div class="fgroup">
        <label class="flabel">First Name</label>
        <div class="iwrap">
          <i class="bi bi-person ico"></i>
          <input type="text" name="name" class="finput" placeholder="Kwame" value="<?= htmlspecialchars($_POST['name']??'') ?>" required>
        </div>
      </div>
      <div class="fgroup">
        <label class="flabel">Email</label>
        <div class="iwrap">
          <i class="bi bi-envelope ico"></i>
          <input type="email" name="email" class="finput" placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
        </div>
      </div>
    </div>

    <div class="fgroup">
      <label class="flabel">Password</label>
      <div class="iwrap">
        <i class="bi bi-lock ico"></i>
        <input type="password" name="password" id="pwd" class="finput" placeholder="Min. 6 characters" required oninput="updateStrength(this.value)">
        <i class="bi bi-eye eye ico" id="eye1" onclick="togglePwd('pwd','eye1')"></i>
      </div>
      <div class="strength-bar"><div class="strength-fill" id="sbar"></div></div>
    </div>

    <div class="fgroup">
      <label class="flabel">Confirm Password</label>
      <div class="iwrap">
        <i class="bi bi-lock-fill ico"></i>
        <input type="password" name="confirm" id="cpwd" class="finput" placeholder="Repeat password" required>
        <i class="bi bi-eye eye ico" id="eye2" onclick="togglePwd('cpwd','eye2')"></i>
      </div>
    </div>

    <button type="submit" class="btn-submit">
      <i class="bi bi-person-plus-fill"></i> Create Account
    </button>
  </form>

  <div class="auth-foot">Already have an account? <a href="login.php">Sign in →</a></div>
</div>

<script>
function togglePwd(id,iconId){
  const f=document.getElementById(id),e=document.getElementById(iconId);
  const isP=f.type==='password';
  f.type=isP?'text':'password';
  e.className=isP?'bi bi-eye-slash eye ico':'bi bi-eye eye ico';
}
function updateStrength(v){
  const bar=document.getElementById('sbar');
  let s=0;
  if(v.length>=6)s++;
  if(v.length>=10)s++;
  if(/[A-Z]/.test(v)&&/[0-9]/.test(v))s++;
  if(/[^A-Za-z0-9]/.test(v))s++;
  const c=['#EF4444','#F59E0B','#3B82F6','#10B981'];
  const w=['25%','50%','75%','100%'];
  bar.style.width=v.length?w[Math.min(s,3)]:'0';
  bar.style.background=v.length?c[Math.min(s,3)]:''; 
}
</script>
<?php include __DIR__ . '/includes/compact_ui.php'; ?>
<?php include __DIR__ . '/includes/elite_motion.php'; ?>
<?php include __DIR__ . '/includes/loading_ui.php'; ?>
<?php include __DIR__ . '/includes/help_widget.php'; ?>
</body>
</html>

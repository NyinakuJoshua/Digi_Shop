<?php
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($userId) {
        if ($action === 'ban_user') {
            $conn->query("UPDATE users SET status='banned' WHERE id=$userId AND role!='admin'");
        } elseif ($action === 'activate_user') {
            $conn->query("UPDATE users SET status='active' WHERE id=$userId");
        }
    }

    header('Location: users.php');
    exit();
}

$filterRole = $_GET['role'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = ['1=1'];
if ($filterRole) {
    $safeRole = $conn->real_escape_string($filterRole);
    $where[] = "role = '$safeRole'";
}
if ($filterStatus) {
    $safeStatus = $conn->real_escape_string($filterStatus);
    $where[] = "status = '$safeStatus'";
}
if ($search) {
    $safeSearch = $conn->real_escape_string("%$search%");
    $where[] = "(name LIKE '$safeSearch' OR email LIKE '$safeSearch')";
}
$whereSql = implode(' AND ', $where);

$users = $conn->query("SELECT id, name, email, role, status, created_at FROM users WHERE $whereSql ORDER BY created_at DESC");

$counts = [];
foreach (['customer','vendor','admin'] as $role) {
    $row = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='$role'")->fetch_assoc();
    $counts[$role] = (int)$row['c'];
}
$activeCount = $conn->query("SELECT COUNT(*) AS c FROM users WHERE status='active'")->fetch_assoc();
$adminName = htmlspecialchars($_SESSION['name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Users - Digi Shop Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--sidebar-w:240px;--accent:#F59E0B;--dark:#0E1117;--bg:#F3F4F8;--white:#fff;--border:#E5E7EB;--muted:#6B7280;--text:#111827;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);display:flex;min-height:100vh;}
#sidebar{width:var(--sidebar-w);min-height:100vh;background:var(--dark);position:fixed;top:0;left:0;bottom:0;overflow-y:auto;display:flex;flex-direction:column;}
.slogo{padding:20px 16px;border-bottom:1px solid rgba(255,255,255,.06);display:flex;align-items:center;gap:8px;}
.slogo-icon{width:32px;height:32px;border-radius:7px;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:900;font-size:15px;color:#000;}
.slogo-text{font-size:16px;font-weight:800;color:#fff;letter-spacing:-.02em;}.slogo-text span{color:var(--accent);}
.snav{padding:16px 12px;}
.snav-label{font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.28);padding:0 8px;margin:14px 0 6px;}
.snav a{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:7px;color:rgba(255,255,255,.55);text-decoration:none;font-size:13px;font-weight:500;margin-bottom:2px;transition:all .15s;}
.snav a:hover{background:rgba(255,255,255,.08);color:#fff;}
.snav a.active{background:#1E2540;color:#fff;}.snav a.active i{color:var(--accent);}
.sbottom{margin-top:auto;padding:14px;border-top:1px solid rgba(255,255,255,.06);}
.admin-chip{display:flex;align-items:center;gap:8px;padding:10px;border-radius:8px;background:rgba(255,255,255,.06);}
.admin-av{width:30px;height:30px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#000;}
#main{margin-left:var(--sidebar-w);width:calc(100% - var(--sidebar-w));min-width:0;flex:0 0 auto;}
.topbar{background:var(--white);border-bottom:1px solid var(--border);height:58px;display:flex;align-items:center;padding:0 24px;position:sticky;top:0;z-index:50;}
.content{padding:24px;max-width:100%;}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:18px;}
.card{background:var(--white);border:1px solid var(--border);border-radius:14px;padding:18px;}
.stat-label{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;}
.stat-value{font-size:28px;font-weight:800;color:var(--text);}
.section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;}
.section-head h4{font-size:18px;font-weight:800;margin:0;}
.section-head p{font-size:12px;color:var(--muted);margin:4px 0 0;}
.filters{display:flex;gap:10px;flex-wrap:wrap;max-width:100%;}
.filters input,.filters select{border:1px solid var(--border);border-radius:10px;padding:10px 12px;font-size:13px;background:#fff;min-width:0;}
.filters button,.clear-btn{border:none;border-radius:10px;padding:10px 14px;font-size:13px;font-weight:700;text-decoration:none;}
.filters button{background:var(--dark);color:#fff;}
.clear-btn{background:#fff;color:var(--text);border:1px solid var(--border);}
.data-table{background:var(--white);border:1px solid var(--border);border-radius:14px;overflow-x:auto;max-width:100%;}
table{width:100%;border-collapse:collapse;table-layout:fixed;}
thead th{background:#F9FAFB;padding:11px 14px;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border);}
tbody td{padding:14px;font-size:13px;border-bottom:1px solid var(--border);vertical-align:middle;word-break:break-word;}
tbody tr:last-child td{border-bottom:none;}
.badge-s{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;}
.badge-s::before{content:'';width:5px;height:5px;border-radius:50%;}
.s-active{background:#D1FAE5;color:#065F46;}.s-active::before{background:#10B981;}
.s-banned{background:#FEE2E2;color:#991B1B;}.s-banned::before{background:#EF4444;}
.sub{font-size:11px;color:var(--muted);margin-top:3px;}
.btn-sm-approve,.btn-sm-reject{font-size:11px;font-weight:700;padding:7px 10px;border-radius:8px;border:none;cursor:pointer;}
.btn-sm-approve{background:#D1FAE5;color:#065F46;}
.btn-sm-reject{background:#FEE2E2;color:#991B1B;}
@media(max-width:1024px){
  :root{--sidebar-w:200px;}
}
@media(max-width:820px){
  :root{--sidebar-w:86px;}
  .slogo{justify-content:center;padding:14px 8px;}
  .slogo-text,.snav-label,.admin-chip > div:last-child{display:none;}
  .snav{padding:12px 8px;}
  .snav a{justify-content:center;padding:10px 0;font-size:0;gap:0;}
  .snav a i{font-size:17px;width:auto;}
  .sbottom{padding:10px 8px;}
  .admin-chip{justify-content:center;padding:8px;}
  .admin-av{width:28px;height:28px;}
  .topbar{padding:0 16px;}
  .content{padding:16px;}
}
@media(max-width:720px){
  .section-head{flex-direction:column;align-items:flex-start;}
  .filters{width:100%;}
  .filters input,.filters select,.filters button,.clear-btn{width:100%;}
  .hide-sm{display:none;}
  table{table-layout:auto;}
  thead th,tbody td{padding:10px 10px;font-size:12px;}
}
</style>
</head>
<body>
<nav id="sidebar">
  <div class="slogo"><div class="slogo-icon">D</div><div class="slogo-text">Digi<span>Shop</span></div></div>
  <div class="snav">
    <div class="snav-label">Main</div>
    <a href="index.php"><i class="bi bi-grid-fill"></i> Dashboard</a>
    <a href="analytics.php"><i class="bi bi-bar-chart-fill"></i> Analytics</a>
    <a href="orders.php"><i class="bi bi-bag-fill"></i> Orders</a>
    <a href="products.php"><i class="bi bi-box-seam-fill"></i> Products</a>
    <a href="categories.php"><i class="bi bi-tags-fill"></i> Categories</a>
    <a href="users.php" class="active"><i class="bi bi-people-fill"></i> Users</a>
    <div class="snav-label">System</div>
    <a href="settings.php"><i class="bi bi-gear-fill"></i> Settings</a>
    <a href="../logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
  </div>
  <div class="sbottom">
    <div class="admin-chip">
      <div class="admin-av"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
      <div><div style="font-size:12px;font-weight:600;color:#fff;"><?= $adminName ?></div><div style="font-size:10px;color:rgba(255,255,255,.4);">Administrator</div></div>
    </div>
  </div>
</nav>
<div id="main">
  <div class="topbar"><h5 style="font-size:15px;font-weight:700;">Users</h5></div>
  <div class="content">
    <div class="stats">
      <div class="card"><div class="stat-label">Customers</div><div class="stat-value"><?= $counts['customer'] ?></div></div>
      <div class="card"><div class="stat-label">Vendors</div><div class="stat-value"><?= $counts['vendor'] ?></div></div>
      <div class="card"><div class="stat-label">Admins</div><div class="stat-value"><?= $counts['admin'] ?></div></div>
      <div class="card"><div class="stat-label">Active</div><div class="stat-value"><?= (int)$activeCount['c'] ?></div></div>
    </div>

    <div class="section-head">
      <div>
        <h4>Manage users</h4>
        <p>Search accounts, review roles and activate or ban non-admin users.</p>
      </div>
      <form method="GET" class="filters">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search name or email">
        <select name="role">
          <option value="">All roles</option>
          <?php foreach (['customer','vendor','admin'] as $role): ?>
            <option value="<?= $role ?>"<?= $filterRole === $role ? ' selected' : '' ?>><?= ucfirst($role) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status">
          <option value="">All status</option>
          <?php foreach (['active','banned'] as $status): ?>
            <option value="<?= $status ?>"<?= $filterStatus === $status ? ' selected' : '' ?>><?= ucfirst($status) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit">Filter</button>
        <a href="users.php" class="clear-btn">Clear</a>
      </form>
    </div>

    <div class="data-table">
      <table>
        <thead>
          <tr>
            <th>User</th>
            <th class="hide-sm">Role</th>
            <th>Status</th>
            <th class="hide-sm">Joined</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($users && $users->num_rows): ?>
            <?php while ($user = $users->fetch_assoc()): ?>
              <tr>
                <td>
                  <div style="font-weight:700;"><?= htmlspecialchars($user['name']) ?></div>
                  <div class="sub"><?= htmlspecialchars($user['email']) ?></div>
                </td>
                <td class="hide-sm" style="text-transform:uppercase;font-size:11px;font-weight:800;"><?= htmlspecialchars($user['role']) ?></td>
                <td><span class="badge-s s-<?= $user['status'] === 'active' ? 'active' : 'banned' ?>"><?= ucfirst($user['status']) ?></span></td>
                <td class="hide-sm"><?= htmlspecialchars($user['created_at']) ?></td>
                <td>
                  <?php if ($user['role'] === 'admin'): ?>
                    <span style="color:var(--muted);font-size:12px;">Protected</span>
                  <?php elseif ($user['status'] === 'active'): ?>
                    <form method="POST">
                      <input type="hidden" name="action" value="ban_user">
                      <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                      <button type="submit" class="btn-sm-reject">Ban User</button>
                    </form>
                  <?php else: ?>
                    <form method="POST">
                      <input type="hidden" name="action" value="activate_user">
                      <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                      <button type="submit" class="btn-sm-approve">Activate</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:28px;">No users found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/compact_ui.php'; ?>
<?php include __DIR__ . '/../includes/elite_motion.php'; ?>
<?php include __DIR__ . '/../includes/loading_ui.php'; ?>
<?php include 'includes/admin_zoom_controls.php'; ?>
</body>
</html>

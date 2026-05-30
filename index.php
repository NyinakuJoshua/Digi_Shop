<?php
// Digi Shop Admin Dashboard — download the full version from the previous build
// This is a placeholder - use the full admin/index.php from digishop_admin.zip
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';

$r = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='customer'"); $customers = $r->fetch_assoc()['c'];
$r = $conn->query("SELECT COUNT(*) AS c FROM products WHERE status='approved'"); $products = $r->fetch_assoc()['c'];
$r = $conn->query("SELECT COUNT(*) AS c FROM orders"); $orders = $r->fetch_assoc()['c'];
$r = $conn->query("SELECT COALESCE(SUM(total),0) AS rev FROM orders WHERE status!='cancelled'"); $revenue = number_format($r->fetch_assoc()['rev'],2);

// Handle actions
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=($_POST['action']??''); $pid=(int)($_POST['product_id']??0); $uid2=(int)($_POST['user_id']??0); $oid=(int)($_POST['order_id']??0);
    if ($action==='approve_product'&&$pid) $conn->query("UPDATE products SET status='approved' WHERE id=$pid");
    elseif ($action==='reject_product'&&$pid) $conn->query("UPDATE products SET status='rejected' WHERE id=$pid");
    elseif ($action==='ban_user'&&$uid2) $conn->query("UPDATE users SET status='banned' WHERE id=$uid2 AND role!='admin'");
    elseif ($action==='activate_user'&&$uid2) $conn->query("UPDATE users SET status='active' WHERE id=$uid2");
    elseif ($action==='update_order_status'&&$oid) { $s=$conn->real_escape_string($_POST['status']??'pending'); $conn->query("UPDATE orders SET status='$s' WHERE id=$oid"); }
    header('Location: index.php'); exit();
}

$recent_orders=$conn->query("SELECT o.id,u.name AS customer,o.total,o.status,o.payment,o.created_at FROM orders o JOIN users u ON u.id=o.customer_id ORDER BY o.created_at DESC LIMIT 8");
$pending_products=$conn->query("SELECT p.id,p.name,p.price,p.stock,u.name AS vendor FROM products p JOIN users u ON u.id=p.vendor_id WHERE p.status='pending' LIMIT 6");
$recent_users=$conn->query("SELECT id,name,email,role,status,created_at FROM users ORDER BY created_at DESC LIMIT 8");
$admin_name=htmlspecialchars($_SESSION['name']??'Admin');
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Digi Shop Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--sidebar-w:200px;--accent:#F59E0B;--dark:#0E1117;--bg:#F3F4F8;--white:#fff;--border:#E5E7EB;--muted:#6B7280;--text:#111827;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);display:flex;overflow-x:hidden;}
#sidebar{width:var(--sidebar-w);min-height:100vh;background:var(--dark);position:fixed;top:0;left:0;bottom:0;overflow-y:auto;display:flex;flex-direction:column;}
.slogo{padding:20px 16px;border-bottom:1px solid rgba(255,255,255,0.06);display:flex;align-items:center;gap:8px;}
.slogo-icon{width:32px;height:32px;border-radius:7px;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:900;font-size:15px;color:#000;}
.slogo-text{font-size:16px;font-weight:800;color:#fff;letter-spacing:-0.02em;}.slogo-text span{color:var(--accent);}
.snav{padding:16px 12px;}
.snav-label{font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.28);padding:0 8px;margin:14px 0 6px;}
.snav a{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:7px;color:rgba(255,255,255,.55);text-decoration:none;font-size:13px;font-weight:500;margin-bottom:2px;transition:all .15s;}
.snav a:hover{background:rgba(255,255,255,.08);color:#fff;}
.snav a.active{background:#1E2540;color:#fff;}.snav a.active i{color:var(--accent);}
.snav a i{font-size:15px;width:18px;}
#main{margin-left:var(--sidebar-w);flex:1;}
.topbar{background:var(--white);border-bottom:1px solid var(--border);height:52px;display:flex;align-items:center;padding:0 18px;position:sticky;top:0;z-index:50;}
.topbar h5{font-size:14px;font-weight:700;}
.content{padding:18px;}
.stat-card{background:var(--white);border:1px solid var(--border);border-radius:12px;padding:14px 16px;border-top:3px solid;}
.stat-icon{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;margin-bottom:10px;}
.stat-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:3px;}
.stat-value{font-size:22px;font-weight:800;letter-spacing:-.03em;line-height:1.05;}
.data-table{background:var(--white);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
.data-table table{width:100%;border-collapse:collapse;table-layout:fixed;}
.data-table thead th{background:#F9FAFB;padding:8px 12px;font-size:10px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border);}
.data-table tbody td{padding:9px 12px;font-size:12px;border-bottom:1px solid var(--border);vertical-align:middle;line-height:1.35;word-break:break-word;}
.data-table tbody tr:last-child td{border-bottom:none;}
.data-table tbody tr:hover{background:#FAFAFA;}
.data-table form{display:flex;align-items:center;gap:4px;flex-wrap:wrap;}
.badge-s{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:20px;font-size:10px;font-weight:700;}
.badge-s::before{content:'';width:5px;height:5px;border-radius:50%;}
.s-delivered{background:#D1FAE5;color:#065F46;}.s-delivered::before{background:#10B981;}
.s-processing{background:#DBEAFE;color:#1E40AF;}.s-processing::before{background:#3B82F6;}
.s-pending{background:#FEF3C7;color:#92400E;}.s-pending::before{background:#F59E0B;}
.s-shipped{background:#EDE9FE;color:#5B21B6;}.s-shipped::before{background:#8B5CF6;}
.s-cancelled{background:#FEE2E2;color:#991B1B;}.s-cancelled::before{background:#EF4444;}
.s-active{background:#D1FAE5;color:#065F46;}.s-active::before{background:#10B981;}
.s-banned{background:#FEE2E2;color:#991B1B;}.s-banned::before{background:#EF4444;}
.btn-sm-approve{font-size:10px;font-weight:700;padding:4px 8px;border-radius:5px;border:none;cursor:pointer;background:#D1FAE5;color:#065F46;}
.btn-sm-reject{font-size:10px;font-weight:700;padding:4px 8px;border-radius:5px;border:none;cursor:pointer;background:#FEE2E2;color:#991B1B;}
.sbottom{margin-top:auto;padding:14px;border-top:1px solid rgba(255,255,255,.06);}
.admin-chip{display:flex;align-items:center;gap:8px;padding:10px;border-radius:8px;background:rgba(255,255,255,.06);}
.admin-av{width:30px;height:30px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#000;}
.ssel{font-size:11px;padding:3px 7px;border-radius:5px;border:1px solid var(--border);background:var(--bg);color:var(--text);font-family:inherit;cursor:pointer;}
.sec-h{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;}
.sec-h h6{font-size:13px;font-weight:700;display:flex;align-items:center;gap:6px;}
.sec-h h6 i{color:var(--accent);}
.sec-h a{font-size:11px;color:var(--accent);font-weight:600;text-decoration:none;}
@media(max-width:1024px){:root{--sidebar-w:180px;}.content{padding:16px;}.stat-value{font-size:20px;}}
@media(max-width:900px){
:root{--sidebar-w:88px;}
.slogo{justify-content:center;padding:14px 8px;}
.slogo-text,.snav-label,.admin-chip > div:last-child{display:none;}
.snav{padding:12px 8px;}
.snav a{justify-content:center;padding:10px 0;font-size:0;gap:0;}
.snav a i{font-size:17px;width:auto;}
.sbottom{padding:10px 8px;}
.admin-chip{justify-content:center;padding:8px;}
.admin-av{width:28px;height:28px;}
.topbar{padding:0 14px;}
.topbar h5 span{display:none;}
.content{padding:14px;}
.hide-md{display:none;}
}
@media(max-width:768px){
:root{--sidebar-w:76px;}
.topbar{height:auto;padding:12px;}
.content{padding:12px;}
.sec-h{flex-wrap:wrap;gap:8px;}
.data-table{overflow:hidden;}
.data-table table{min-width:0;table-layout:fixed;}
.data-table thead th,.data-table tbody td{padding:8px 8px;font-size:11px;}
.data-table .ssel{width:100%;min-width:0;max-width:none;}
.hide-sm{display:none;}
}
@media(max-width:480px){
.slogo{padding:16px 14px;}
.snav{padding:12px 10px;}
.stat-value{font-size:18px;}
}
</style></head><body>
<nav id="sidebar">
  <div class="slogo"><div class="slogo-icon">D</div><div class="slogo-text">Digi<span>Shop</span></div></div>
  <div class="snav">
    <div class="snav-label">Main</div>
    <a href="index.php" class="active"><i class="bi bi-grid-fill"></i> Dashboard</a>
    <a href="analytics.php"><i class="bi bi-bar-chart-fill"></i> Analytics</a>
    <a href="orders.php"><i class="bi bi-bag-fill"></i> Orders</a>
    <a href="products.php"><i class="bi bi-box-seam-fill"></i> Products</a>
    <a href="categories.php"><i class="bi bi-tags-fill"></i> Categories</a>
    <a href="users.php"><i class="bi bi-people-fill"></i> Users</a>
    <div class="snav-label">System</div>
    <a href="settings.php"><i class="bi bi-gear-fill"></i> Settings</a>
    <a href="../logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
  </div>
  <div class="sbottom">
    <div class="admin-chip">
      <div class="admin-av"><?=strtoupper(substr($admin_name,0,1))?></div>
      <div><div style="font-size:12px;font-weight:600;color:#fff;"><?=$admin_name?></div><div style="font-size:10px;color:rgba(255,255,255,.4);">Administrator</div></div>
    </div>
  </div>
</nav>
<div id="main">
  <div class="topbar"><h5>Dashboard &nbsp;<span style="font-size:13px;color:var(--muted);font-weight:400;">Welcome back, <?=$admin_name?> 👋</span></h5></div>
  <div class="content">
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3"><div class="stat-card" style="border-top-color:#3B82F6;"><div class="stat-icon" style="background:#DBEAFE;color:#1D4ED8;"><i class="bi bi-people-fill"></i></div><div class="stat-label">Customers</div><div class="stat-value"><?=$customers?></div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card" style="border-top-color:#10B981;"><div class="stat-icon" style="background:#D1FAE5;color:#059669;"><i class="bi bi-box-seam-fill"></i></div><div class="stat-label">Products</div><div class="stat-value"><?=$products?></div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card" style="border-top-color:#8B5CF6;"><div class="stat-icon" style="background:#EDE9FE;color:#6D28D9;"><i class="bi bi-bag-fill"></i></div><div class="stat-label">Orders</div><div class="stat-value"><?=$orders?></div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card" style="border-top-color:#F59E0B;"><div class="stat-icon" style="background:#FEF3C7;color:#D97706;"><i class="bi bi-currency-dollar"></i></div><div class="stat-label">Revenue</div><div class="stat-value" style="font-size:20px;">₵<?=$revenue?></div></div></div>
    </div>
    <div class="mb-4">
      <div class="sec-h"><h6><i class="bi bi-bag-fill"></i>Recent Orders</h6><a href="orders.php">View all →</a></div>
      <div class="data-table"><table><thead><tr><th class="hide-sm">#</th><th>Customer</th><th>Amount</th><th class="hide-md">Payment</th><th>Status</th><th>Action</th></tr></thead><tbody>
      <?php while($o=$recent_orders->fetch_assoc()):?>
      <tr><td class="hide-sm" style="font-family:monospace;color:var(--muted);">#<?=str_pad($o['id'],4,'0',STR_PAD_LEFT)?></td>
      <td style="font-weight:600;"><?=htmlspecialchars($o['customer'])?></td>
      <td style="font-weight:700;">₵<?=number_format($o['total'],2)?></td>
      <td class="hide-md"><span style="font-size:11px;font-weight:600;background:#F3F4F6;padding:2px 7px;border-radius:4px;text-transform:uppercase;"><?=$o['payment']?></span></td>
      <td><span class="badge-s s-<?=$o['status']?>"><?=ucfirst($o['status'])?></span></td>
      <td><form method="POST" style="display:flex;gap:4px;"><input type="hidden" name="action" value="update_order_status"><input type="hidden" name="order_id" value="<?=$o['id']?>">
      <select name="status" class="ssel" onchange="this.form.submit()"><?php foreach(['pending','processing','shipped','delivered','cancelled'] as $s):?><option value="<?=$s?>"<?=$o['status']===$s?' selected':''?>><?=ucfirst($s)?></option><?php endforeach;?></select></form></td></tr>
      <?php endwhile;?>
      </tbody></table></div>
    </div>
    <div class="row g-3">
      <div class="col-12 col-xl-6">
        <div class="sec-h"><h6><i class="bi bi-box-seam-fill"></i>Pending Approvals</h6><a href="products.php">All →</a></div>
        <div class="data-table"><table><thead><tr><th>Product</th><th>Price</th><th>Action</th></tr></thead><tbody>
        <?php $hp=false; while($p=$pending_products->fetch_assoc()): $hp=true;?>
        <tr><td><div style="font-weight:600;font-size:13px;"><?=htmlspecialchars($p['name'])?></div><div style="font-size:11px;color:var(--muted);">by <?=htmlspecialchars($p['vendor'])?></div></td>
        <td style="font-weight:700;">₵<?=number_format($p['price'],2)?></td>
        <td><form method="POST" style="display:inline;"><input type="hidden" name="product_id" value="<?=$p['id']?>"><input type="hidden" name="action" value="approve_product"><button type="submit" class="btn-sm-approve">✓ Approve</button></form>
        <form method="POST" style="display:inline;margin-left:4px;"><input type="hidden" name="product_id" value="<?=$p['id']?>"><input type="hidden" name="action" value="reject_product"><button type="submit" class="btn-sm-reject">✕ Reject</button></form></td></tr>
        <?php endwhile; if(!$hp):?><tr><td colspan="3" style="text-align:center;padding:28px;color:var(--muted);font-size:13px;">✓ No pending products</td></tr><?php endif;?>
        </tbody></table></div>
      </div>
      <div class="col-12 col-xl-6">
        <div class="sec-h"><h6><i class="bi bi-people-fill"></i>Recent Users</h6><a href="users.php">All →</a></div>
        <div class="data-table"><table><thead><tr><th>Name</th><th class="hide-sm">Role</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php while($u=$recent_users->fetch_assoc()):?>
        <tr><td><div style="font-weight:600;"><?=htmlspecialchars($u['name'])?></div><div style="font-size:11px;color:var(--muted);"><?=htmlspecialchars($u['email'])?></div></td>
        <td class="hide-sm" style="font-size:11px;font-weight:700;text-transform:uppercase;"><?=$u['role']?></td>
        <td><span class="badge-s s-<?=$u['status']==='active'?'active':'banned'?>"><?=ucfirst($u['status'])?></span></td>
        <td><?php if($u['role']!=='admin'):?><?php if($u['status']==='active'):?>
        <form method="POST" style="display:inline;"><input type="hidden" name="user_id" value="<?=$u['id']?>"><input type="hidden" name="action" value="ban_user"><button type="submit" class="btn-sm-reject" style="font-size:10px;padding:3px 8px;">Ban</button></form>
        <?php else:?><form method="POST" style="display:inline;"><input type="hidden" name="user_id" value="<?=$u['id']?>"><input type="hidden" name="action" value="activate_user"><button type="submit" class="btn-sm-approve" style="font-size:10px;padding:3px 8px;">Activate</button></form><?php endif;?><?php else:?>—<?php endif;?></td></tr>
        <?php endwhile;?>
        </tbody></table></div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php include __DIR__ . '/../includes/compact_ui.php'; ?>
<?php include __DIR__ . '/../includes/elite_motion.php'; ?>
<?php include __DIR__ . '/../includes/loading_ui.php'; ?>
<?php include 'includes/admin_zoom_controls.php'; ?>
</body></html>

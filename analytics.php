<?php
require_once 'includes/auth_guard.php';
require_once 'includes/db.php';

$adminName = htmlspecialchars($_SESSION['name'] ?? 'Admin');

$summary = [
    'revenue' => (float)($conn->query("SELECT COALESCE(SUM(total),0) AS amount FROM orders WHERE status != 'cancelled'")->fetch_assoc()['amount'] ?? 0),
    'orders' => (int)($conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'] ?? 0),
    'customers' => (int)($conn->query("SELECT COUNT(*) AS c FROM users WHERE role='customer'")->fetch_assoc()['c'] ?? 0),
    'products' => (int)($conn->query("SELECT COUNT(*) AS c FROM products WHERE status='approved'")->fetch_assoc()['c'] ?? 0),
];

$salesTrend = [];
$trendRes = $conn->query("
    SELECT DATE(created_at) AS day, COUNT(*) AS order_count, COALESCE(SUM(total),0) AS revenue
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
");
while ($row = $trendRes->fetch_assoc()) $salesTrend[] = $row;
$maxTrendRevenue = 0;
foreach ($salesTrend as $row) $maxTrendRevenue = max($maxTrendRevenue, (float)$row['revenue']);

$statusBreakdown = [];
$statusRes = $conn->query("SELECT status, COUNT(*) AS total FROM orders GROUP BY status ORDER BY total DESC");
while ($row = $statusRes->fetch_assoc()) $statusBreakdown[] = $row;
$statusTotal = array_sum(array_map(fn($row) => (int)$row['total'], $statusBreakdown));

$categoryPerformance = [];
$catRes = $conn->query("
    SELECT COALESCE(c.name, 'Uncategorized') AS category_name,
           COUNT(p.id) AS product_count,
           COALESCE(SUM(CASE WHEN p.status='approved' THEN p.stock ELSE 0 END),0) AS stock_total
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY product_count DESC, category_name ASC
");
while ($row = $catRes->fetch_assoc()) $categoryPerformance[] = $row;
$maxCategoryProducts = 0;
foreach ($categoryPerformance as $row) $maxCategoryProducts = max($maxCategoryProducts, (int)$row['product_count']);

$topProducts = [];
$topRes = $conn->query("
    SELECT p.name, COUNT(oi.id) AS units_sold, COALESCE(SUM(oi.quantity * oi.unit_price),0) AS sales
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    GROUP BY p.id, p.name
    ORDER BY units_sold DESC, sales DESC
    LIMIT 6
");
while ($row = $topRes->fetch_assoc()) $topProducts[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Analytics - Digi Shop Admin</title>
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
.hero{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:18px;}
.hero h3{font-size:24px;font-weight:800;margin:0 0 6px;}
.hero p{font-size:13px;color:var(--muted);max-width:720px;margin:0;}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:18px;}
.card{background:var(--white);border:1px solid var(--border);border-radius:14px;padding:18px;}
.stat-label{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;}
.stat-value{font-size:28px;font-weight:800;color:var(--text);}
.grid{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:18px;}
.panel-title{font-size:15px;font-weight:800;margin-bottom:4px;}
.panel-sub{font-size:12px;color:var(--muted);margin-bottom:14px;}
.chart-card{display:flex;flex-direction:column;}
.chart-wrap{height:260px;border:1px solid var(--border);border-radius:14px;background:linear-gradient(180deg,#fff 0%,#FBFBFD 100%);padding:18px 14px 12px;display:flex;align-items:flex-end;gap:12px;overflow-x:auto;}
.chart-cluster{min-width:72px;flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:10px;height:100%;}
.cluster-bars{width:100%;height:180px;display:flex;align-items:flex-end;justify-content:center;gap:8px;}
.cluster-bar{width:24px;border-radius:10px 10px 4px 4px;min-height:8px;position:relative;}
.cluster-bar.primary{background:linear-gradient(180deg,#F59E0B 0%,#D97706 100%);}
.cluster-bar.secondary{background:linear-gradient(180deg,#1D4ED8 0%,#60A5FA 100%);}
.cluster-bar.tertiary{background:linear-gradient(180deg,#10B981 0%,#6EE7B7 100%);}
.bar-tip{position:absolute;top:-24px;left:50%;transform:translateX(-50%);font-size:10px;font-weight:700;color:var(--text);white-space:nowrap;}
.cluster-label{font-size:11px;font-weight:700;color:var(--text);text-align:center;line-height:1.35;}
.cluster-sub{font-size:10px;color:var(--muted);text-align:center;}
.chart-legend{display:flex;flex-wrap:wrap;gap:14px;margin-top:14px;}
.legend-item{display:flex;align-items:center;gap:7px;font-size:12px;color:var(--muted);font-weight:600;}
.legend-swatch{width:12px;height:12px;border-radius:4px;}
.metric-stack{display:grid;gap:12px;}
.metric-row{display:grid;grid-template-columns:1fr auto auto;gap:12px;align-items:center;padding:12px 0;border-bottom:1px solid var(--border);}
.metric-row:last-child{border-bottom:none;}
.metric-name{font-size:12px;font-weight:700;color:var(--text);text-transform:capitalize;}
.metric-pill{padding:5px 10px;border-radius:999px;background:#FEF3C7;color:#92400E;font-size:11px;font-weight:700;}
.metric-value{font-size:12px;font-weight:800;color:var(--text);}
.muted{font-size:12px;color:var(--muted);}
.table-lite{width:100%;border-collapse:collapse;table-layout:fixed;}
.table-lite th,.table-lite td{padding:12px 0;border-bottom:1px solid var(--border);font-size:13px;text-align:left;word-break:break-word;}
.table-lite th{font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);}
.table-lite tr:last-child td{border-bottom:none;}
@media(max-width:1024px){
  :root{--sidebar-w:200px;}
  .grid{grid-template-columns:1fr;}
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
  .hero{flex-direction:column;}
}
@media(max-width:720px){
  .chart-wrap{height:220px;}
  .chart-cluster{min-width:64px;}
  .cluster-bars{height:150px;}
}
</style>
</head>
<body>
<nav id="sidebar">
  <div class="slogo"><div class="slogo-icon">D</div><div class="slogo-text">Digi<span>Shop</span></div></div>
  <div class="snav">
    <div class="snav-label">Main</div>
    <a href="index.php"><i class="bi bi-grid-fill"></i> Dashboard</a>
    <a href="analytics.php" class="active"><i class="bi bi-bar-chart-fill"></i> Analytics</a>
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
      <div class="admin-av"><?= strtoupper(substr($adminName,0,1)) ?></div>
      <div><div style="font-size:12px;font-weight:600;color:#fff;"><?= $adminName ?></div><div style="font-size:10px;color:rgba(255,255,255,.4);">Administrator</div></div>
    </div>
  </div>
</nav>
<div id="main">
  <div class="topbar"><h5 style="font-size:15px;font-weight:700;">Analytics</h5></div>
  <div class="content">
    <div class="hero">
      <div>
        <h3>Store analytics</h3>
        <p>Track revenue, order flow, category distribution and top-selling products from one admin page.</p>
      </div>
    </div>

    <div class="stats">
      <div class="card"><div class="stat-label">Revenue</div><div class="stat-value">GHs<?= number_format($summary['revenue'],2) ?></div></div>
      <div class="card"><div class="stat-label">Orders</div><div class="stat-value"><?= $summary['orders'] ?></div></div>
      <div class="card"><div class="stat-label">Customers</div><div class="stat-value"><?= $summary['customers'] ?></div></div>
      <div class="card"><div class="stat-label">Approved Products</div><div class="stat-value"><?= $summary['products'] ?></div></div>
    </div>

    <div class="grid">
      <div class="card chart-card">
        <div class="panel-title">Revenue Trend</div>
        <div class="panel-sub">Clustered columns for the last 7 days of revenue and order count.</div>
        <?php if ($salesTrend): ?>
          <?php $maxTrendOrders = 0; foreach ($salesTrend as $row) $maxTrendOrders = max($maxTrendOrders, (int)$row['order_count']); ?>
          <div class="chart-wrap">
            <?php foreach ($salesTrend as $row): ?>
              <?php
                $revenueHeight = $maxTrendRevenue > 0 ? max(8, ((float)$row['revenue'] / $maxTrendRevenue) * 100) : 8;
                $orderHeight = $maxTrendOrders > 0 ? max(8, ((int)$row['order_count'] / $maxTrendOrders) * 100) : 8;
              ?>
              <div class="chart-cluster">
                <div class="cluster-bars">
                  <div class="cluster-bar primary" style="height:<?= $revenueHeight ?>%;">
                    <div class="bar-tip">GHs<?= number_format((float)$row['revenue'],0) ?></div>
                  </div>
                  <div class="cluster-bar secondary" style="height:<?= $orderHeight ?>%;">
                    <div class="bar-tip"><?= (int)$row['order_count'] ?></div>
                  </div>
                </div>
                <div class="cluster-label"><?= htmlspecialchars(date('M j', strtotime($row['day']))) ?></div>
                <div class="cluster-sub"><?= (int)$row['order_count'] ?> orders</div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="chart-legend">
            <div class="legend-item"><span class="legend-swatch" style="background:#D97706;"></span> Revenue</div>
            <div class="legend-item"><span class="legend-swatch" style="background:#3B82F6;"></span> Orders</div>
          </div>
        <?php else: ?>
          <div class="muted">No order data yet.</div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="panel-title">Order Status Mix</div>
        <div class="panel-sub">Compact clustered columns for current order state distribution.</div>
        <div class="chart-wrap" style="height:220px;">
          <?php $maxStatus = 0; foreach ($statusBreakdown as $row) $maxStatus = max($maxStatus, (int)$row['total']); ?>
          <?php foreach ($statusBreakdown as $row): ?>
            <?php
              $barHeight = $maxStatus > 0 ? max(8, ((int)$row['total'] / $maxStatus) * 100) : 8;
              $pct = $statusTotal > 0 ? round(((int)$row['total'] / $statusTotal) * 100) : 0;
            ?>
            <div class="chart-cluster">
              <div class="cluster-bars" style="gap:0;">
                <div class="cluster-bar tertiary" style="height:<?= $barHeight ?>%;width:34px;">
                  <div class="bar-tip"><?= (int)$row['total'] ?></div>
                </div>
              </div>
              <div class="cluster-label"><?= htmlspecialchars(ucfirst($row['status'])) ?></div>
              <div class="cluster-sub"><?= $pct ?>%</div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card chart-card">
        <div class="panel-title">Category Performance</div>
        <div class="panel-sub">Clustered columns comparing product count and stock by category.</div>
        <?php $maxCategoryStock = 0; foreach ($categoryPerformance as $row) $maxCategoryStock = max($maxCategoryStock, (int)$row['stock_total']); ?>
        <div class="chart-wrap">
          <?php foreach ($categoryPerformance as $row): ?>
            <?php
              $productHeight = $maxCategoryProducts > 0 ? max(8, ((int)$row['product_count'] / $maxCategoryProducts) * 100) : 8;
              $stockHeight = $maxCategoryStock > 0 ? max(8, ((int)$row['stock_total'] / $maxCategoryStock) * 100) : 8;
            ?>
            <div class="chart-cluster">
              <div class="cluster-bars">
                <div class="cluster-bar primary" style="height:<?= $productHeight ?>%;">
                  <div class="bar-tip"><?= (int)$row['product_count'] ?></div>
                </div>
                <div class="cluster-bar tertiary" style="height:<?= $stockHeight ?>%;">
                  <div class="bar-tip"><?= (int)$row['stock_total'] ?></div>
                </div>
              </div>
              <div class="cluster-label"><?= htmlspecialchars($row['category_name']) ?></div>
              <div class="cluster-sub">prod / stock</div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="chart-legend">
          <div class="legend-item"><span class="legend-swatch" style="background:#D97706;"></span> Product Count</div>
          <div class="legend-item"><span class="legend-swatch" style="background:#10B981;"></span> Stock Total</div>
        </div>
      </div>

      <div class="card">
        <div class="panel-title">Top Products</div>
        <div class="panel-sub">Best performers by units sold.</div>
        <table class="table-lite">
          <thead><tr><th>Product</th><th>Units</th><th>Sales</th></tr></thead>
          <tbody>
          <?php if ($topProducts): ?>
            <?php foreach ($topProducts as $row): ?>
              <tr>
                <td style="font-weight:700;"><?= htmlspecialchars($row['name']) ?></td>
                <td><?= (int)$row['units_sold'] ?></td>
                <td>GHs<?= number_format((float)$row['sales'],2) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="3" class="muted">No sales data yet.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/compact_ui.php'; ?>
<?php include __DIR__ . '/../includes/elite_motion.php'; ?>
<?php include __DIR__ . '/../includes/loading_ui.php'; ?>
<?php include 'includes/admin_zoom_controls.php'; ?>
</body>
</html>

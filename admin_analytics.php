<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../admin/includes/db.php';
require_once 'auth.php';

$user = get_auth_user($conn);
if (!$user || $user['role'] !== 'admin' || $user['status'] !== 'active') {
    http_response_code(401);
    echo json_encode(['error' => 'Admin authorization required.']);
    exit();
}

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

$statusBreakdown = [];
$statusRes = $conn->query("SELECT status, COUNT(*) AS total FROM orders GROUP BY status ORDER BY total DESC");
while ($row = $statusRes->fetch_assoc()) $statusBreakdown[] = $row;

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

echo json_encode([
    'summary' => $summary,
    'sales_trend' => $salesTrend,
    'status_breakdown' => $statusBreakdown,
    'category_performance' => $categoryPerformance,
    'top_products' => $topProducts,
]);

<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $status = trim($_GET['status'] ?? '');
    $search = trim($_GET['q'] ?? '');

    $where = ['1=1'];
    if ($status) {
        $safeStatus = $conn->real_escape_string($status);
        $where[] = "o.status = '$safeStatus'";
    }
    if ($search) {
        $safeSearch = $conn->real_escape_string("%$search%");
        $where[] = "(u.name LIKE '$safeSearch' OR u.email LIKE '$safeSearch' OR CAST(o.id AS CHAR) LIKE '$safeSearch')";
    }
    $whereSql = implode(' AND ', $where);

    $result = $conn->query("
        SELECT o.*, u.name AS customer_name, u.email AS customer_email, COUNT(oi.id) AS item_count
        FROM orders o
        JOIN users u ON u.id = o.customer_id
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE $whereSql
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");

    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    echo json_encode(['orders' => $orders]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $body['action'] ?? '';
    $orderId = (int)($body['order_id'] ?? 0);

    if ($action !== 'update_status' || !$orderId) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid request.']);
        exit();
    }

    $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    $status = $body['status'] ?? 'pending';
    if (!in_array($status, $allowed, true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid order status.']);
        exit();
    }

    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $orderId);
    $stmt->execute();

    echo json_encode(['message' => 'Order status updated successfully.']);
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed.']);

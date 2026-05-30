<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../admin/includes/db.php';
require_once 'auth.php';

$user = get_auth_user($conn);
if (!$user) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit(); }
$uid = (int)$user['id'];

// GET orders list
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id) {
        $o = $conn->query("SELECT * FROM orders WHERE id=$id AND customer_id=$uid")->fetch_assoc();
        if (!$o) { http_response_code(404); echo json_encode(['error'=>'Not found']); exit(); }
        $items = [];
        $r = $conn->query("SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=$id");
        while ($row = $r->fetch_assoc()) $items[] = $row;
        $o['items'] = $items;
        echo json_encode($o); exit();
    }
    $result = $conn->query("
        SELECT o.*, COUNT(oi.id) AS item_count
        FROM orders o LEFT JOIN order_items oi ON oi.order_id=o.id
        WHERE o.customer_id=$uid GROUP BY o.id ORDER BY o.created_at DESC
    ");
    $orders = [];
    while ($row = $result->fetch_assoc()) $orders[] = $row;
    echo json_encode(['orders' => $orders]);
    exit();
}

// POST — place order
$body = json_decode(file_get_contents('php://input'), true) ?? [];
$fname   = trim($body['fname']   ?? '');
$lname   = trim($body['lname']   ?? '');
$phone   = trim($body['phone']   ?? '');
$region  = trim($body['region']  ?? '');
$city    = trim($body['city']    ?? '');
$address = trim($body['address'] ?? '');
$payment = $conn->real_escape_string($body['payment'] ?? 'mock');
$total   = (float)($body['total'] ?? 0);

if (!$fname || !$phone || !$address || $total <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields.']);
    exit();
}

$full_address = $conn->real_escape_string("$fname $lname\n$phone\n$address, $city, $region");
$conn->query("INSERT INTO orders (customer_id, total, status, payment, address) VALUES ($uid, $total, 'pending', '$payment', '$full_address')");
$order_id = $conn->insert_id;

// Move cart to order items
$cart = $conn->query("SELECT c.product_id, c.quantity, p.price FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=$uid AND p.status='approved'");
while ($item = $cart->fetch_assoc()) {
    $pid = (int)$item['product_id']; $qty = (int)$item['quantity']; $price = (float)$item['price'];
    $conn->query("INSERT INTO order_items (order_id,product_id,quantity,unit_price) VALUES ($order_id,$pid,$qty,$price)");
    $conn->query("UPDATE products SET stock=GREATEST(0,stock-$qty) WHERE id=$pid");
}
$conn->query("DELETE FROM cart WHERE user_id=$uid");

echo json_encode(['success'=>true, 'order_id'=>$order_id, 'ref'=>'DS-'.str_pad($order_id,5,'0',STR_PAD_LEFT)]);
?>

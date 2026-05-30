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

$conn->query("CREATE TABLE IF NOT EXISTS wishlist (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, product_id INT NOT NULL, added_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_wish(user_id,product_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE)");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $r = $conn->query("SELECT p.id,p.name,p.price,p.image,c.name AS category FROM wishlist w JOIN products p ON p.id=w.product_id LEFT JOIN categories c ON c.id=p.category_id WHERE w.user_id=$uid");
    $items = [];
    while ($row = $r->fetch_assoc()) $items[] = $row;
    echo json_encode(['items'=>$items]);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $pid  = (int)($body['product_id'] ?? 0);
    if (!$pid) { http_response_code(400); echo json_encode(['error'=>'product_id required']); exit(); }
    $exists = $conn->query("SELECT id FROM wishlist WHERE user_id=$uid AND product_id=$pid")->num_rows > 0;
    if ($exists) { $conn->query("DELETE FROM wishlist WHERE user_id=$uid AND product_id=$pid"); echo json_encode(['in_wishlist'=>false]); }
    else         { $conn->query("INSERT IGNORE INTO wishlist(user_id,product_id) VALUES($uid,$pid)"); echo json_encode(['in_wishlist'=>true]); }
    exit();
}
?>

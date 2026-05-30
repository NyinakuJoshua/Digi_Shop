<?php
// ─────────────────────────────────────────────
//  Digi Shop API — Cart
//  Path: /digishop/api/cart.php
// ─────────────────────────────────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../admin/includes/db.php';
require_once 'auth.php'; // reuse jwt helpers — include only functions, not output

// Auth required
$user = get_auth_user($conn);
if (!$user) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit(); }
$uid = (int)$user['id'];

define('BASE_URL_CART', 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/digishop');

// Ensure cart table
$conn->query("CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL, product_id INT NOT NULL, quantity INT NOT NULL DEFAULT 1, added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)");

function fetch_cart($conn, $uid): array {
    $r = $conn->query("
        SELECT c.product_id, c.quantity, p.name, p.price, p.image, cat.name AS category
        FROM cart c
        JOIN products p ON p.id = c.product_id
        LEFT JOIN categories cat ON cat.id = p.category_id
        WHERE c.user_id = $uid AND p.status = 'approved'
    ");
    $items = [];
    while ($row = $r->fetch_assoc()) {
        $row['price']     = (float)$row['price'];
        $row['quantity']  = (int)$row['quantity'];
        $row['image_url'] = $row['image'] ? BASE_URL_CART . '/uploads/' . $row['image'] : null;
        $items[] = $row;
    }
    return $items;
}

// GET
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $items    = fetch_cart($conn, $uid);
    $subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
    echo json_encode(['items' => $items, 'subtotal' => round($subtotal, 2), 'count' => array_sum(array_column($items, 'quantity'))]);
    exit();
}

// POST
$body       = json_decode(file_get_contents('php://input'), true) ?? [];
$action     = $body['action']     ?? '';
$product_id = (int)($body['product_id'] ?? 0);
$qty        = max(1, (int)($body['qty'] ?? 1));

switch ($action) {
    case 'add':
        if (!$product_id) break;
        $r = $conn->query("SELECT stock FROM products WHERE id=$product_id AND status='approved'");
        if (!$r->num_rows) { http_response_code(404); echo json_encode(['error'=>'Product not found']); exit(); }
        $stmt = $conn->prepare("INSERT INTO cart (user_id,product_id,quantity) VALUES(?,?,?) ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity)");
        $stmt->bind_param('iii', $uid, $product_id, $qty);
        $stmt->execute();
        break;
    case 'update':
        if ($qty <= 0) $conn->query("DELETE FROM cart WHERE user_id=$uid AND product_id=$product_id");
        else           $conn->query("UPDATE cart SET quantity=$qty WHERE user_id=$uid AND product_id=$product_id");
        break;
    case 'remove':
        $conn->query("DELETE FROM cart WHERE user_id=$uid AND product_id=$product_id");
        break;
    case 'clear':
        $conn->query("DELETE FROM cart WHERE user_id=$uid");
        break;
}

$items    = fetch_cart($conn, $uid);
$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
echo json_encode(['success'=>true, 'items'=>$items, 'subtotal'=>round($subtotal,2), 'count'=>array_sum(array_column($items,'quantity'))]);
?>

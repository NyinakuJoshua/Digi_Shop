<?php
// ─────────────────────────────────────────────
//  Digi Shop — Cart Action Handler (AJAX)
//  Path: /digishop/cart_action.php
//  Handles: add, remove, update, clear
// ─────────────────────────────────────────────
session_start();
require_once 'admin/includes/db.php';

header('Content-Type: application/json');

$action     = $_POST['action']     ?? '';
$product_id = (int)($_POST['product_id'] ?? 0);
$qty        = max(1, (int)($_POST['qty'] ?? 1));

$is_logged = isset($_SESSION['user_id']);
$uid       = (int)($_SESSION['user_id'] ?? 0);

// ── Ensure cart table exists ──────────────────
$conn->query("CREATE TABLE IF NOT EXISTS cart (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    product_id  INT NOT NULL,
    quantity    INT NOT NULL DEFAULT 1,
    added_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)");

function get_cart_count($conn, $uid, $is_logged, &$session_cart) {
    if ($is_logged) {
        $r = $conn->query("SELECT COALESCE(SUM(quantity),0) AS c FROM cart WHERE user_id=$uid");
        return (int)$r->fetch_assoc()['c'];
    }
    return array_sum($session_cart);
}

if ($is_logged) {
    // ── LOGGED IN: use DB cart ────────────────
    switch ($action) {
        case 'add':
            if (!$product_id) break;
            // Check product exists & approved
            $r = $conn->query("SELECT id, stock FROM products WHERE id=$product_id AND status='approved'");
            if (!$r->num_rows) { echo json_encode(['error'=>'Product not found']); exit(); }
            $prod = $r->fetch_assoc();
            if ($prod['stock'] <= 0) { echo json_encode(['error'=>'Out of stock']); exit(); }

            $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)");
            $stmt->bind_param('iii', $uid, $product_id, $qty);
            $stmt->execute();
            break;

        case 'update':
            if (!$product_id) break;
            if ($qty <= 0) {
                $conn->query("DELETE FROM cart WHERE user_id=$uid AND product_id=$product_id");
            } else {
                $conn->query("UPDATE cart SET quantity=$qty WHERE user_id=$uid AND product_id=$product_id");
            }
            break;

        case 'remove':
            $conn->query("DELETE FROM cart WHERE user_id=$uid AND product_id=$product_id");
            break;

        case 'clear':
            $conn->query("DELETE FROM cart WHERE user_id=$uid");
            break;
    }
    $dummy = [];
    $count = get_cart_count($conn, $uid, true, $dummy);

} else {
    // ── GUEST: use session cart ───────────────
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    switch ($action) {
        case 'add':
            if ($product_id) {
                $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + $qty;
            }
            break;
        case 'update':
            if ($qty <= 0) unset($_SESSION['cart'][$product_id]);
            else $_SESSION['cart'][$product_id] = $qty;
            break;
        case 'remove':
            unset($_SESSION['cart'][$product_id]);
            break;
        case 'clear':
            $_SESSION['cart'] = [];
            break;
    }
    $count = array_sum($_SESSION['cart']);
}

// ── Get cart total for response ───────────────
$cart_total = 0;
if ($is_logged) {
    $r = $conn->query("
        SELECT COALESCE(SUM(p.price * c.quantity),0) AS total
        FROM cart c JOIN products p ON p.id = c.product_id
        WHERE c.user_id = $uid
    ");
    $cart_total = (float)$r->fetch_assoc()['total'];
}

echo json_encode([
    'success'    => true,
    'cart_count' => $count,
    'cart_total' => number_format($cart_total, 2),
    'action'     => $action,
]);
?>

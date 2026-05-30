<?php
// ─────────────────────────────────────────────
//  Digi Shop API — Products
//  Path: /digishop/api/products.php
// ─────────────────────────────────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../admin/includes/db.php';

define('BASE_URL', 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/digishop');

$conn->query("CREATE TABLE IF NOT EXISTS product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)");

function product_gallery(mysqli $conn, int $productId): array {
    $images = [];
    $result = $conn->query("SELECT image FROM product_images WHERE product_id = $productId ORDER BY sort_order ASC, id ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['image'])) {
                $images[] = BASE_URL . '/uploads/' . $row['image'];
            }
        }
    }
    return $images;
}

function product_row(array $p): array {
    global $conn;
    $gallery = product_gallery($conn, (int)$p['id']);
    if (!$gallery && !empty($p['image'])) {
        $gallery[] = BASE_URL . '/uploads/' . $p['image'];
    }
    return [
        'id'          => (int)$p['id'],
        'name'        => $p['name'],
        'description' => $p['description'] ?? '',
        'price'       => (float)$p['price'],
        'stock'       => (int)$p['stock'],
        'image'       => $p['image'],
        'image_url'   => $p['image'] ? BASE_URL . '/uploads/' . $p['image'] : null,
        'gallery_urls'=> $gallery,
        'category'    => $p['category'] ?? null,
        'category_id' => (int)($p['category_id'] ?? 0),
        'vendor'      => $p['vendor'] ?? null,
        'vendor_id'   => (int)($p['vendor_id'] ?? 0),
        'created_at'  => $p['created_at'],
    ];
}

// ── Single product ────────────────────────────
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $r = $conn->query("
        SELECT p.*, c.name AS category, u.name AS vendor
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN users u ON u.id = p.vendor_id
        WHERE p.id = $id AND p.status = 'approved'
    ");
    $p = $r->fetch_assoc();
    if (!$p) { http_response_code(404); echo json_encode(['error' => 'Product not found']); exit(); }
    echo json_encode(['product' => product_row($p)]);
    exit();
}

// ── Product list ──────────────────────────────
$where  = ["p.status = 'approved'"];
$search = trim($_GET['q']        ?? '');
$cat    = trim($_GET['category'] ?? '');
$cat_id = (int)($_GET['cat_id']  ?? 0);
$sort   = $_GET['sort']          ?? 'newest';
$min_p  = (float)($_GET['min']   ?? 0);
$max_p  = (float)($_GET['max']   ?? 999999);
$limit  = min(50, max(1, (int)($_GET['limit'] ?? 20)));
$offset = max(0,  (int)($_GET['offset'] ?? 0));

if ($search) {
    $s = $conn->real_escape_string("%$search%");
    $where[] = "(p.name LIKE '$s' OR p.description LIKE '$s')";
}
if ($cat) {
    $sc = $conn->real_escape_string($cat);
    $where[] = "c.name = '$sc'";
}
if ($cat_id) $where[] = "p.category_id = $cat_id";
if ($min_p > 0)       $where[] = "p.price >= $min_p";
if ($max_p < 999999)  $where[] = "p.price <= $max_p";

$order = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    default      => 'p.created_at DESC',
};

$where_sql = implode(' AND ', $where);
$total = (int)$conn->query("SELECT COUNT(*) AS c FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE $where_sql")->fetch_assoc()['c'];

$result = $conn->query("
    SELECT p.*, c.name AS category, u.name AS vendor
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN users u ON u.id = p.vendor_id
    WHERE $where_sql
    ORDER BY $order
    LIMIT $limit OFFSET $offset
");

$products = [];
while ($row = $result->fetch_assoc()) $products[] = product_row($row);

echo json_encode([
    'products' => $products,
    'total'    => $total,
    'limit'    => $limit,
    'offset'   => $offset,
]);
?>

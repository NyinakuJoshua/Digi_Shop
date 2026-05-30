<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../admin/includes/db.php';
require_once 'auth.php';

$pid = (int)($_GET['product_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $pid) {
    $r = $conn->query("SELECT r.id, r.rating, r.comment, r.created_at, u.name AS reviewer FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=$pid ORDER BY r.created_at DESC");
    $reviews = [];
    while ($row = $r->fetch_assoc()) {
        $row['date'] = date('M j, Y', strtotime($row['created_at']));
        $reviews[] = $row;
    }
    $avg = count($reviews) ? round(array_sum(array_column($reviews,'rating'))/count($reviews),1) : 0;
    echo json_encode(['reviews'=>$reviews,'avg_rating'=>$avg,'count'=>count($reviews)]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = get_auth_user($conn);
    if (!$user) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit(); }
    $body    = json_decode(file_get_contents('php://input'), true) ?? [];
    $pid     = (int)($body['product_id'] ?? 0);
    $rating  = max(1, min(5, (int)($body['rating'] ?? 5)));
    $comment = trim($body['comment'] ?? '');
    $uid     = (int)$user['id'];
    if (!$pid || !$comment) { http_response_code(400); echo json_encode(['error'=>'Missing fields']); exit(); }
    $safe_comment = $conn->real_escape_string($comment);
    $conn->query("INSERT INTO reviews (product_id,user_id,rating,comment) VALUES ($pid,$uid,$rating,'$safe_comment') ON DUPLICATE KEY UPDATE rating=$rating, comment='$safe_comment', created_at=NOW()");
    echo json_encode(['success'=>true]);
    exit();
}
http_response_code(400); echo json_encode(['error'=>'Bad request']);
?>
